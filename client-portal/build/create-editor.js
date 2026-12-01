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
// Drag-resize bounds, mirrored by cp_sanitize_image_width() on the server.
var IMAGE_MIN_WIDTH = 80;
var IMAGE_MAX_WIDTH = 2400;

function acceptedValue(value, allowed) {
    return allowed.indexOf(value) !== -1 ? value : '';
}

function sanitizeImageWidth(value) {
    var width = parseInt(value, 10);
    if (!isFinite(width) || width <= 0) {
        return 0;
    }
    return Math.max(IMAGE_MIN_WIDTH, Math.min(IMAGE_MAX_WIDTH, width));
}

function imageClasses(attrs) {
    var classes = ['cp-editor-image'];
    var align = acceptedValue(attrs.align, IMAGE_ALIGNMENTS);
    var layout = acceptedValue(attrs.layout, IMAGE_LAYOUTS);
    if (align) {
        classes.push('cp-image-align-' + align);
    }
    if (layout) {
        classes.push('cp-image-layout-' + layout);
    }
    return classes.join(' ');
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
            },
            /*
             * The width an author chose by dragging a resize handle. 0 means
             * "never resized", which keeps old articles on their original
             * full-width rendering.
             */
            width: {
                default: 0,
                parseHTML: function (element) { return sanitizeImageWidth(element.getAttribute('data-width')); }
            }
        };
    },
    parseHTML: function () { return [{ tag: 'div[data-cp-block="image"]' }]; },
    renderHTML: function (props) {
        var attrs = props.node.attrs || {};
        var align = acceptedValue(attrs.align, IMAGE_ALIGNMENTS);
        var layout = acceptedValue(attrs.layout, IMAGE_LAYOUTS);
        var width = sanitizeImageWidth(attrs.width);
        var imgAttributes = { src: attrs.url || '', alt: attrs.alt || '', loading: 'lazy' };
        if (width) {
            imgAttributes.style = 'width:' + width + 'px;height:auto;max-width:100%;';
        }
        return ['div', {
            class: imageClasses(attrs),
            'data-cp-block': 'image',
            'data-source': attrs.source || 'media',
            'data-attachment-id': String(attrs.attachmentId || 0),
            'data-url': attrs.url || '',
            'data-alt': attrs.alt || '',
            'data-caption': attrs.caption || '',
            'data-align': align,
            'data-layout': layout,
            'data-width': String(width)
        }, ['img', imgAttributes]];
    },
    /*
     * Editing-only rendering. Every image gets a frame that wraps just the
     * picture so the four corner handles sit on the image's own corners, and
     * the handles are only revealed while the node is the current selection.
     * Handles live purely in the editor DOM: they are never attributes, never
     * serialized, and therefore never reach the saved article HTML.
     */
    addNodeView: function () {
        return function (props) {
            var view = props.view;
            var getPos = props.getPos;
            var currentNode = props.node;
            var liveWidth = 0;

            var dom = document.createElement('div');
            var frame = document.createElement('span');
            var img = document.createElement('img');

            frame.className = 'cp-image-frame';
            img.className = 'cp-image-media';
            img.loading = 'lazy';
            img.setAttribute('draggable', 'false');
            frame.appendChild(img);
            dom.appendChild(frame);

            ['nw', 'ne', 'sw', 'se'].forEach(function (corner) {
                var handle = document.createElement('span');
                handle.className = 'cp-image-handle cp-image-handle-' + corner;
                handle.setAttribute('data-cp-image-handle', corner);
                handle.setAttribute('aria-hidden', 'true');
                frame.appendChild(handle);
                handle.addEventListener('pointerdown', function (event) {
                    beginResize(event, corner);
                });
            });

            function applyNode(node) {
                currentNode = node;
                var attrs = node.attrs || {};
                var width = sanitizeImageWidth(attrs.width);
                var align = acceptedValue(attrs.align, IMAGE_ALIGNMENTS);
                var layout = acceptedValue(attrs.layout, IMAGE_LAYOUTS);

                /*
                 * Rebuild the layout classes without losing the selection and
                 * resize markers ProseMirror and this node view add at runtime.
                 */
                var preserved = [];
                ['is-selected', 'is-resizing', 'ProseMirror-selectednode'].forEach(function (marker) {
                    if (dom.classList.contains(marker)) {
                        preserved.push(marker);
                    }
                });
                dom.className = imageClasses(attrs) + (preserved.length ? ' ' + preserved.join(' ') : '');
                dom.setAttribute('data-cp-block', 'image');
                dom.setAttribute('data-source', attrs.source || 'media');
                dom.setAttribute('data-align', align);
                dom.setAttribute('data-layout', layout);
                dom.setAttribute('data-width', String(width));
                dom.style.width = width ? width + 'px' : '';

                if (img.getAttribute('src') !== (attrs.url || '')) {
                    img.setAttribute('src', attrs.url || '');
                }
                img.setAttribute('alt', attrs.alt || '');
                img.style.width = width ? width + 'px' : '';
                img.style.height = width ? 'auto' : '';
                img.style.maxWidth = width ? '100%' : '';
            }

            function pageWidth() {
                var root = view && view.dom ? view.dom : null;
                if (!root) {
                    return IMAGE_MAX_WIDTH;
                }
                var available = root.clientWidth;
                var styles = window.getComputedStyle(root);
                available -= (parseFloat(styles.paddingLeft) || 0) + (parseFloat(styles.paddingRight) || 0);
                return Math.max(IMAGE_MIN_WIDTH, Math.floor(available) || IMAGE_MIN_WIDTH);
            }

            function beginResize(event, corner) {
                if ('mouse' === event.pointerType && 0 !== event.button) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();

                var startX = event.clientX;
                var measured = img.getBoundingClientRect().width;
                var startWidth = Math.round(measured || sanitizeImageWidth(currentNode.attrs.width));
                if (!startWidth) {
                    return;
                }
                // East corners grow with a rightward drag, west corners with a
                // leftward one. The page never allows overflow past the column.
                var direction = -1 !== corner.indexOf('e') ? 1 : -1;
                var limit = Math.max(startWidth, pageWidth());
                liveWidth = startWidth;

                dom.classList.add('is-resizing');
                document.body.classList.add('cp-image-resizing');

                function onMove(moveEvent) {
                    var next = startWidth + (moveEvent.clientX - startX) * direction;
                    next = Math.round(Math.max(IMAGE_MIN_WIDTH, Math.min(next, limit)));
                    liveWidth = next;
                    img.style.width = next + 'px';
                    img.style.height = 'auto';
                    img.style.maxWidth = '100%';
                    dom.style.width = next + 'px';
                }

                function onEnd() {
                    document.removeEventListener('pointermove', onMove);
                    document.removeEventListener('pointerup', onEnd);
                    document.removeEventListener('pointercancel', onEnd);
                    dom.classList.remove('is-resizing');
                    document.body.classList.remove('cp-image-resizing');

                    if (!liveWidth || Math.abs(liveWidth - startWidth) < 1) {
                        return;
                    }
                    var position = 'function' === typeof getPos ? getPos() : null;
                    if ('number' !== typeof position) {
                        return;
                    }
                    /*
                     * One transaction per completed resize, so a drag is a
                     * single undo step instead of one per pointer movement.
                     */
                    view.dispatch(view.state.tr.setNodeMarkup(
                        position,
                        undefined,
                        Object.assign({}, currentNode.attrs, { width: liveWidth })
                    ));
                    view.focus();
                }

                document.addEventListener('pointermove', onMove);
                document.addEventListener('pointerup', onEnd);
                document.addEventListener('pointercancel', onEnd);
            }

            applyNode(props.node);

            return {
                dom: dom,
                update: function (node) {
                    if (node.type !== currentNode.type) {
                        return false;
                    }
                    applyNode(node);
                    return true;
                },
                selectNode: function () {
                    dom.classList.add('is-selected');
                },
                deselectNode: function () {
                    dom.classList.remove('is-selected');
                },
                ignoreMutation: function () {
                    return true;
                },
                stopEvent: function (event) {
                    var target = event.target;
                    return !!target && 'function' === typeof target.hasAttribute && target.hasAttribute('data-cp-image-handle');
                }
            };
        };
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
