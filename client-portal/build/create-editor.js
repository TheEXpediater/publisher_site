/**
 * Entry point for the shared article document editor bundle.
 *
 * Built with esbuild (see build.mjs) into
 * client-portal/assets/js/vendor/create-editor.js, which exposes this module
 * on window.CPCreateEditor. The bundle is committed so production never
 * loads the editor from a CDN or from node_modules.
 *
 * Both Create Article and Edit Article load this same bundle so authors get
 * one document editor experience.
 */
import { Editor } from '@tiptap/core';
import { Node } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Placeholder from '@tiptap/extension-placeholder';
import { TextStyle, FontFamily, FontSize, Color, BackgroundColor } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import { Table, TableRow, TableHeader, TableCell } from '@tiptap/extension-table';

// Custom block nodes used by the editor. They keep image and video blocks
// inside the document so the same save/serialization flow can turn them into
// the existing article block contract.
var IMAGE_ALIGNMENTS = ['left', 'center', 'right'];
var IMAGE_LAYOUTS = ['inline', 'wrap', 'break'];

function acceptedValue(value, allowed) {
    return allowed.indexOf(value) !== -1 ? value : '';
}

/*
 * Image blocks carry their own placement so the author can align a picture
 * and choose how it sits in the text without deleting and reinserting it.
 * Both values are stored as block attributes (see article-create.js) and as
 * data-* attributes here, which is the single source the editor parses back.
 */
var CpImage = Node.create({
    name: 'cpImage',
    group: 'block',
    atom: true,
    draggable: true,
    selectable: true,
    addAttributes: function () {
        return {
            source: { default: 'media' },
            attachmentId: { default: 0, parseHTML: function (element) { return Number(element.getAttribute('data-attachment-id') || 0); } },
            url: { default: '', parseHTML: function (element) { return element.getAttribute('data-url') || ''; } },
            alt: { default: '', parseHTML: function (element) { return element.getAttribute('data-alt') || ''; } },
            caption: { default: '', parseHTML: function (element) { return element.getAttribute('data-caption') || ''; } },
            align: {
                default: '',
                parseHTML: function (element) { return acceptedValue(element.getAttribute('data-align') || '', IMAGE_ALIGNMENTS); }
            },
            layout: {
                default: '',
                parseHTML: function (element) { return acceptedValue(element.getAttribute('data-layout') || '', IMAGE_LAYOUTS); }
            }
        };
    },
    parseHTML: function () { return [{ tag: 'div[data-cp-block="image"]' }]; },
    renderHTML: function (props) {
        var attrs = props.node.attrs || {};
        var align = acceptedValue(attrs.align, IMAGE_ALIGNMENTS);
        var layout = acceptedValue(attrs.layout, IMAGE_LAYOUTS);
        var classes = ['cp-editor-image'];
        if (align) {
            classes.push('cp-image-align-' + align);
        }
        if (layout) {
            classes.push('cp-image-layout-' + layout);
        }
        return ['div', {
            class: classes.join(' '),
            'data-cp-block': 'image',
            'data-source': attrs.source || 'media',
            'data-attachment-id': String(attrs.attachmentId || 0),
            'data-url': attrs.url || '',
            'data-alt': attrs.alt || '',
            'data-caption': attrs.caption || '',
            'data-align': align,
            'data-layout': layout
        }, ['img', { src: attrs.url || '', alt: attrs.alt || '', loading: 'lazy' }]];
    }
});

var CpVideo = Node.create({
    name: 'cpVideo',
    group: 'block',
    atom: true,
    draggable: true,
    selectable: true,
    addAttributes: function () {
        return {
            url: { default: '', parseHTML: function (element) { return element.getAttribute('data-url') || ''; } },
            caption: { default: '', parseHTML: function (element) { return element.getAttribute('data-caption') || ''; } }
        };
    },
    parseHTML: function () { return [{ tag: 'div[data-cp-block="video"]' }]; },
    renderHTML: function (props) {
        var attrs = props.node.attrs || {};
        return ['div', {
            class: 'cp-editor-video',
            'data-cp-block': 'video',
            'data-url': attrs.url || '',
            'data-caption': attrs.caption || ''
        }, ['strong', 'VIDEO'], ['span', attrs.url || '']];
    }
});

export function create(options) {
    var settings = options || {};
    var placeholder = settings.placeholder || '';

    return new Editor({
        element: settings.element,
        extensions: [
            CpImage,
            CpVideo,
            StarterKit.configure({
                code: false,
                codeBlock: false,
                strike: false,
                // The article block contract supports heading levels 1-6, so
                // keep them parseable even though the toolbar exposes H1-H3.
                heading: { levels: [1, 2, 3, 4, 5, 6] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    linkOnPaste: true,
                    HTMLAttributes: { rel: 'noopener nofollow', target: '_blank' }
                }
            }),
            TextStyle,
            FontFamily,
            FontSize,
            // Text colour and highlight, stored as allowlisted inline styles on
            // the same textStyle mark the font controls already use.
            Color,
            BackgroundColor,
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            Table.configure({ resizable: false, lastColumnResizable: false }),
            TableRow,
            TableHeader,
            TableCell,
            Placeholder.configure({
                placeholder: placeholder,
                // "Start writing your story..." should be visible before the
                // author focuses the document, not only while it is focused.
                showOnlyCurrent: false,
                emptyNodeClass: 'is-editor-empty'
            })
        ],
        content: settings.content || '',
        editorProps: {
            attributes: {
                class: 'tiptap cp-tiptap',
                role: 'textbox',
                'aria-multiline': 'true',
                'aria-label': settings.label || 'Article body'
            }
        },
        onUpdate: function (event) {
            if (settings.onUpdate) {
                settings.onUpdate(event.editor);
            }
        },
        onSelectionUpdate: function () {
            if (settings.onSelectionUpdate) {
                settings.onSelectionUpdate();
            }
        }
    });
}
