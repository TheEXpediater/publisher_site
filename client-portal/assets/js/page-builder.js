(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('cp-page-builder-form');
        if (!form) {
            return;
        }

        var blockList = form.querySelector('[data-cp-block-list]');
        var staffBlockList = form.querySelector('[data-cp-staff-block-list]');
        var emptyState = form.querySelector('[data-cp-builder-empty]');
        var blockCount = form.querySelector('[data-cp-block-count]');
        var addBlockArea = form.querySelector('[data-cp-add-block]');
        var addToggle = form.querySelector('[data-cp-add-toggle]');
        var blocksField = document.getElementById('cp-page-blocks');
        var titleField = document.getElementById('cp-page-title');
        var slugField = document.getElementById('cp-page-slug');
        var permalinkPreview = form.querySelector('[data-cp-permalink-preview]');
        var chooser = document.querySelector('[data-cp-block-chooser]');
        var chooserTitle = chooser ? chooser.querySelector('[data-cp-chooser-title]') : null;
        var blockMenu = document.querySelector('[data-cp-block-menu]');
        var config = window.cpPageBuilder && 'object' === typeof window.cpPageBuilder ? window.cpPageBuilder : {};
        var strings = config.strings || {};
        var EDITOR_SELECTOR = '[data-cp-heading-editor], [data-cp-paragraph-editor]';
        var TEXT_TYPES = ['heading', 'richtext'];
        var nextId = 0;
        var draggedBlock = null;
        var failureTimers = {};
        var editorFailureLogged = false;
        var chooserState = null;
        var menuState = null;
        var dirtyBadge = form.querySelector('[data-cp-unsaved]');
        var isDirty = false;

        function markDirty() {
            if (isDirty) {
                return;
            }
            isDirty = true;
            if (dirtyBadge) {
                dirtyBadge.hidden = false;
            }
        }

        function dismissPortalToast(toast) {
            if (!toast || toast.dataset.cpToastDismissed) {
                return;
            }
            toast.dataset.cpToastDismissed = '1';
            toast.classList.add('cp-toast-hiding');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 180);
        }

        function showPortalToast(message, type, key) {
            type = type || 'info';
            var region = document.querySelector('.cp-toast-region');
            if (!region) {
                region = document.createElement('div');
                region.className = 'cp-toast-region';
                region.setAttribute('aria-label', 'Portal notifications');
                (document.querySelector('.cp-app') || document.body).appendChild(region);
            }
            if (key) {
                region.querySelectorAll('[data-cp-toast-key="' + key + '"]').forEach(function (existing) {
                    if (existing.parentNode) {
                        existing.parentNode.removeChild(existing);
                    }
                });
            }
            var toast = document.createElement('div');
            toast.className = 'cp-toast cp-toast-' + type;
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            toast.setAttribute('aria-atomic', 'true');
            toast.setAttribute('data-cp-toast', '');
            toast.setAttribute('data-cp-toast-delay', '4000');
            if (key) {
                toast.setAttribute('data-cp-toast-key', key);
            }
            var icon = document.createElement('span');
            icon.className = 'cp-toast-icon';
            icon.setAttribute('aria-hidden', 'true');
            var iconClass = 'bi bi-info-circle-fill';
            if ('success' === type) {
                iconClass = 'bi bi-check-circle-fill';
            } else if ('danger' === type) {
                iconClass = 'bi bi-exclamation-triangle-fill';
            } else if ('warning' === type) {
                iconClass = 'bi bi-exclamation-circle-fill';
            }
            icon.innerHTML = '<i class="' + iconClass + '"></i>';
            var msg = document.createElement('div');
            msg.className = 'cp-toast-message';
            msg.textContent = message;
            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'cp-toast-close';
            close.setAttribute('aria-label', 'Dismiss notification');
            close.innerHTML = '<i class="bi bi-x" aria-hidden="true"></i>';
            close.addEventListener('click', function () {
                dismissPortalToast(toast);
            });
            toast.appendChild(icon);
            toast.appendChild(msg);
            toast.appendChild(close);
            region.appendChild(toast);
            window.setTimeout(function () {
                dismissPortalToast(toast);
            }, 4000);
        }

        function text(key, fallback) {
            return strings[key] || fallback;
        }

        /* ------------------------------------------------------------------
         * Visual editor (WordPress TinyMCE via wp.editor)
         *
         * wp.editor.initialize() only starts TinyMCE when the settings carry
         * a `tinymce` key (wp-admin/js/editor.js: `if ( window.tinymce &&
         * settings.tinymce )`) - the same {mediaButtons, quicktags, tinymce}
         * shape the Article Builder uses. Font families are the Article
         * Builder's existing whitelist; valid_elements mirror the server
         * sanitizers (includes/article-builder.php) so what the editor shows
         * is what a save keeps.
         * ---------------------------------------------------------------- */

        var FONT_FORMATS = 'Default=-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;Arial=Arial,Helvetica,sans-serif;Arial Black="Arial Black",Arial,sans-serif;Georgia=Georgia,serif;Times New Roman="Times New Roman",Times,serif;Verdana=Verdana,Geneva,sans-serif;Tahoma=Tahoma,Geneva,sans-serif;Trebuchet MS="Trebuchet MS",Helvetica,sans-serif;Courier New="Courier New",Courier,monospace';
        var HEADING_ELEMENTS = 'br,strong[style],b[style],em[style],i[style],u[style],a[href|title|target|rel|style],span[class|style]';
        var RICH_TEXT_ELEMENTS = 'p[class|style],br,strong[style],b[style],em[style],i[style],u[style],a[href|title|target|rel|style],ul[class|style],ol[class|style],li[style],blockquote[class|style],span[class|style],table[class|style],caption[style],thead,tbody,tfoot,tr[style],th[colspan|rowspan|scope|style],td[colspan|rowspan|style]';
        // A fixed publication palette (color only - no arbitrary CSS).
        var TEXT_COLORS = ['000029', 'Enterprise Navy', '640D00', 'Enterprise Maroon', '11111C', 'Ink', '475467', 'Slate', '686872', 'Gray', 'B42318', 'Red', 'B54708', 'Amber', '067647', 'Green', '175CD3', 'Blue', 'FFFFFF', 'White'];
        var ALIGN_CSS = '.cp-align-left{text-align:left}.cp-align-center{text-align:center}.cp-align-right{text-align:right}';

        function richTextSettings() {
            return {
                mediaButtons: false,
                quicktags: false,
                tinymce: {
                    menubar: false,
                    statusbar: false,
                    branding: false,
                    elementpath: false,
                    wpautop: false,
                    // No newlines added between blocks, so saving unchanged
                    // content stores exactly what was loaded.
                    indent: false,
                    height: 220,
                    toolbar1: 'fontselect fontsizeselect | bold italic underline strikethrough forecolor removeformat | alignleft aligncenter alignright | bullist numlist | link unlink | undo redo',
                    toolbar2: '',
                    font_formats: FONT_FORMATS,
                    fontsize_formats: '12px 14px 16px 17px 18px 20px 24px 28px 32px',
                    textcolor_map: TEXT_COLORS,
                    textcolor_cols: 5,
                    custom_colors: false,
                    valid_elements: RICH_TEXT_ELEMENTS,
                    formats: {
                        alignleft: { selector: 'p,ul,ol,blockquote', classes: 'cp-align-left' },
                        aligncenter: { selector: 'p,ul,ol,blockquote', classes: 'cp-align-center' },
                        alignright: { selector: 'p,ul,ol,blockquote', classes: 'cp-align-right' },
                        // WordPress's default is <del>, which the sanitizer strips.
                        strikethrough: { inline: 'span', styles: { textDecoration: 'line-through' }, exact: true }
                    },
                    content_style: 'body{font-family:Georgia,"Times New Roman",serif;font-size:17px;line-height:1.75;padding:14px 18px;margin:0;color:#11111c;background:#fff}p{margin:0 0 1em}ul,ol{margin:0 0 1em;padding-left:1.5em}a{color:#000029}blockquote{border-left:4px solid #d0d5dd;margin:1em 0;padding:.25em 1em}' + ALIGN_CSS,
                    setup: function (editor) {
                        watchEditor(editor);
                    }
                }
            };
        }

        function headingSettings() {
            return {
                mediaButtons: false,
                quicktags: false,
                tinymce: {
                    menubar: false,
                    statusbar: false,
                    branding: false,
                    elementpath: false,
                    wpautop: false,
                    forced_root_block: false,
                    height: 76,
                    toolbar1: 'fontselect fontsizeselect | bold italic underline | cp_align_left cp_align_center cp_align_right | undo redo',
                    toolbar2: '',
                    font_formats: FONT_FORMATS,
                    fontsize_formats: '16px 18px 20px 24px 26px 28px 32px 36px 40px 48px 56px',
                    valid_elements: HEADING_ELEMENTS,
                    // Mirrors the public heading sizes (assets/css/frontend-pages.css).
                    content_style: 'body{font-family:Georgia,"Times New Roman",serif;font-weight:700;line-height:1.25;padding:12px 18px;margin:0;color:#000029;background:#fff;font-size:20px}body.cp-level-1{font-size:40px}body.cp-level-2{font-size:26px}a{color:#000029}',
                    setup: function (editor) {
                        addHeadingAlignButtons(editor);
                        watchEditor(editor);
                    }
                }
            };
        }

        function editorApiAvailable() {
            return !!(window.wp && window.wp.editor && 'function' === typeof window.wp.editor.initialize && window.tinymce);
        }

        function getEditor(textarea) {
            return textarea && textarea.id && window.tinymce ? window.tinymce.get(textarea.id) : null;
        }

        function editorsIn(root) {
            if (!root) {
                return [];
            }
            if (root.matches && root.matches(EDITOR_SELECTOR)) {
                return [root];
            }
            return Array.prototype.slice.call(root.querySelectorAll(EDITOR_SELECTOR));
        }

        function blockForEditor(editor) {
            var textarea = editor && editor.id ? document.getElementById(editor.id) : null;
            return textarea ? textarea.closest('[data-cp-block]') : null;
        }

        function watchEditor(editor) {
            editor.on('init', function () {
                var textarea = document.getElementById(editor.id);
                if (!textarea) {
                    return;
                }
                textarea.setAttribute('data-cp-editor-state', 'ready');
                window.clearTimeout(failureTimers[editor.id]);
                hideEditorNotice(textarea);
                var block = blockForEditor(editor);
                if (block && 'heading' === block.getAttribute('data-block-type')) {
                    applyHeadingPresentation(block);
                }
                if (textarea.hasAttribute('data-cp-focus-on-init')) {
                    textarea.removeAttribute('data-cp-focus-on-init');
                    editor.focus();
                }
            });
            editor.on('focus', function () {
                setActiveBlock(blockForEditor(editor));
            });
            // Key presses inside the editor iframe never reach this document.
            editor.on('keydown', function (event) {
                var block = blockForEditor(editor);
                if ('Escape' === event.key && block && block.classList.contains('cp-block-fullscreen')) {
                    event.preventDefault();
                    exitFullscreen(block);
                }
            });
        }

        function showEditorNotice(textarea) {
            var field = textarea.parentNode;
            if (!field || field.querySelector('[data-cp-editor-notice]')) {
                return;
            }
            var notice = document.createElement('div');
            notice.className = 'cp-editor-fallback-notice';
            notice.setAttribute('role', 'alert');
            notice.setAttribute('data-cp-editor-notice', '');
            notice.innerHTML = '<i class="bi bi-exclamation-triangle" aria-hidden="true"></i>';
            var message = document.createElement('span');
            message.textContent = text('editorFailed', 'The visual editor could not load, so this block is showing its underlying HTML. Reload the page to try again.');
            notice.appendChild(message);
            field.insertBefore(notice, textarea);
        }

        function hideEditorNotice(textarea) {
            var notice = textarea.parentNode ? textarea.parentNode.querySelector('[data-cp-editor-notice]') : null;
            if (notice) {
                notice.remove();
            }
            textarea.classList.remove('cp-paragraph-editor-fallback');
        }

        function markEditorFailed(textarea, reason) {
            textarea.setAttribute('data-cp-editor-state', 'failed');
            textarea.classList.add('cp-paragraph-editor-fallback');
            showEditorNotice(textarea);
            if (!editorFailureLogged && window.console) {
                editorFailureLogged = true;
                window.console.warn('Page Builder: visual editor unavailable (' + reason + ').');
            }
        }

        function initEditor(textarea) {
            if (!textarea || !textarea.id) {
                return;
            }
            var state = textarea.getAttribute('data-cp-editor-state');
            if ('ready' === state || 'pending' === state || getEditor(textarea)) {
                return;
            }
            if (!editorApiAvailable()) {
                markEditorFailed(textarea, 'wp.editor/TinyMCE not loaded');
                return;
            }
            textarea.setAttribute('data-cp-editor-state', 'pending');
            try {
                window.wp.editor.initialize(textarea.id, textarea.matches('[data-cp-heading-editor]') ? headingSettings() : richTextSettings());
            } catch (error) {
                markEditorFailed(textarea, error && error.message ? error.message : 'initialize threw');
                return;
            }
            failureTimers[textarea.id] = window.setTimeout(function () {
                if ('pending' === textarea.getAttribute('data-cp-editor-state')) {
                    markEditorFailed(textarea, 'initialization timed out');
                }
            }, 12000);
        }

        /* Copies the live editor HTML back into its textarea - the textarea
           is what serialization reads. Never reads an editor that hasn't
           finished loading (that would return empty content). */
        function syncEditor(textarea) {
            var editor = getEditor(textarea);
            if (editor && editor.initialized) {
                textarea.value = editor.getContent();
            }
        }

        function removeEditor(textarea) {
            syncEditor(textarea);
            window.clearTimeout(failureTimers[textarea.id]);
            var editor = getEditor(textarea);
            if (editor) {
                var value = textarea.value;
                try {
                    window.wp.editor.remove(textarea.id);
                } catch (error) {
                    try {
                        editor.remove();
                    } catch (innerError) {
                        // Already gone.
                    }
                }
                textarea.value = value;
            }
            textarea.removeAttribute('data-cp-editor-state');
        }

        /* ---- Heading: level presentation + alignment ---- */

        function headingAlignField(block) {
            return block ? block.querySelector('[data-cp-field="align"]') : null;
        }

        function effectiveHeadingAlign(block) {
            var field = headingAlignField(block);
            var level = block.querySelector('[data-cp-field="level"]');
            if (field && field.value) {
                return field.value;
            }
            // Matches the public default: H1 centered, others left.
            return level && '1' === level.value ? 'center' : 'left';
        }

        function applyHeadingPresentation(block) {
            var textarea = block.querySelector('[data-cp-heading-editor]');
            var editor = getEditor(textarea);
            if (!editor || !editor.initialized) {
                return;
            }
            var body = editor.getBody();
            var level = block.querySelector('[data-cp-field="level"]');
            [1, 2, 3, 4, 5, 6].forEach(function (value) {
                body.classList.remove('cp-level-' + value);
            });
            body.classList.add('cp-level-' + (level ? level.value : '2'));
            body.style.textAlign = effectiveHeadingAlign(block);
            editor.fire('cp-align-change');
        }

        function setHeadingAlign(editor, align) {
            var block = blockForEditor(editor);
            var field = headingAlignField(block);
            if (field) {
                field.value = align;
                applyHeadingPresentation(block);
            }
        }

        function addHeadingAlignButtons(editor) {
            // The heading allows inline markup only, so the core Justify
            // commands (also bound to Shift+Alt+L/C/R by WordPress) set the
            // block's align field instead of wrapping text in a block.
            editor.on('init', function () {
                ['Left', 'Center', 'Right'].forEach(function (name) {
                    editor.addCommand('Justify' + name, function () {
                        setHeadingAlign(editor, name.toLowerCase());
                    });
                });
            });
            [
                ['left', 'alignleft', text('alignLeft', 'Align left')],
                ['center', 'aligncenter', text('alignCenter', 'Align center')],
                ['right', 'alignright', text('alignRight', 'Align right')]
            ].forEach(function (entry) {
                editor.addButton('cp_align_' + entry[0], {
                    icon: entry[1],
                    tooltip: entry[2],
                    onclick: function () {
                        setHeadingAlign(editor, entry[0]);
                    },
                    onPostRender: function () {
                        var button = this;
                        editor.on('cp-align-change', function () {
                            var block = blockForEditor(editor);
                            button.active(!!block && effectiveHeadingAlign(block) === entry[0]);
                        });
                    }
                });
            });
        }

        /* ------------------------------------------------------------------
         * Block data <-> DOM
         * ---------------------------------------------------------------- */

        /* Blocks can live in the normal canvas and, on a Staff page, in the
           separate Staff Grid panel. Both are read in document order so the
           saved block list keeps its shape regardless of which tab is open. */
        function blockContainers() {
            return [blockList, staffBlockList].filter(function (container) {
                return !!container;
            });
        }

        function isBlockContainer(node) {
            return blockContainers().indexOf(node) !== -1;
        }

        function allBlocks() {
            var blocks = [];
            blockContainers().forEach(function (container) {
                blocks = blocks.concat(Array.prototype.slice.call(container.querySelectorAll(':scope > [data-cp-block]')));
            });
            return blocks;
        }

        function previousBlock(block) {
            var node = block.previousElementSibling;
            return node && node.matches('[data-cp-block]') ? node : null;
        }

        function nextBlock(block) {
            var node = block.nextElementSibling;
            return node && node.matches('[data-cp-block]') ? node : null;
        }

        function isTextBlock(block) {
            return TEXT_TYPES.indexOf(block.getAttribute('data-block-type')) !== -1;
        }

        function readBlockData(block) {
            var type = block.getAttribute('data-block-type');
            var data = { type: type };

            block.querySelectorAll('[data-cp-field]').forEach(function (field) {
                data[field.getAttribute('data-cp-field')] = field.value;
            });

            if ('image' === type) {
                // Client-only hint so a duplicated block can preview its image;
                // ignored by the server sanitizer.
                var image = block.querySelector('[data-cp-image-preview] img');
                if (image) {
                    data._previewUrl = image.getAttribute('src');
                }
            }

            if ('staff_grid' === type) {
                data.people = [];
                data.sections = [];
                block.querySelectorAll('[data-cp-staff-section]').forEach(function (section) {
                    data.sections.push({ name: section.getAttribute('data-cp-staff-group') || 'Staff' });
                });
                block.querySelectorAll('[data-cp-staff-person]').forEach(function (personEl) {
                    var person = {};
                    personEl.querySelectorAll('[data-cp-staff-field]').forEach(function (field) {
                        person[field.getAttribute('data-cp-staff-field')] = field.value;
                    });
                    var idField = personEl.querySelector('[data-cp-staff-field="attachment_id"]');
                    if (idField && idField.getAttribute('data-preview-url')) {
                        person._previewUrl = idField.getAttribute('data-preview-url');
                    }
                    data.people.push(person);
                });
            }

            return data;
        }

        function applyBlockData(block, data) {
            block.querySelectorAll('[data-cp-field]').forEach(function (field) {
                var key = field.getAttribute('data-cp-field');
                if (Object.prototype.hasOwnProperty.call(data, key) && null !== data[key] && undefined !== data[key]) {
                    field.value = String(data[key]);
                }
            });

            var type = block.getAttribute('data-block-type');
            if ('image' === type) {
                setImagePreview(block, parseInt(data.attachment_id, 10) > 0 ? (data._previewUrl || '') : '');
            }
            if ('staff_grid' === type) {
                var staffEditor = block.querySelector('[data-cp-staff-editor]');
                var sectionTemplate = document.querySelector('template[data-cp-staff-section-template]');
                if (staffEditor && sectionTemplate && Array.isArray(data.sections) && data.sections.length) {
                    staffEditor.querySelectorAll('[data-cp-staff-section]').forEach(function (section) {
                        section.remove();
                    });
                    data.sections.forEach(function (section) {
                        var name = (section && section.name) ? String(section.name) : (section ? String(section) : 'Staff');
                        ensureStaffSection(block, name);
                    });
                }
                if (Array.isArray(data.people)) {
                    data.people.forEach(function (person) {
                        appendStaffPerson(block, person);
                    });
                }
            }
            refreshDivider(block);
            refreshButtonPreview(block);
        }

        function serializeBlocks() {
            editorsIn(form).forEach(syncEditor);
            blocksField.value = JSON.stringify(allBlocks().map(readBlockData));
        }

        /* New blocks are copies of the server-rendered <template> for their
           type (templates/page-builder.php), with a unique ID swapped in. */
        function createBlock(type, data) {
            var template = document.querySelector('template[data-cp-block-template="' + type + '"]');
            if (!template) {
                return null;
            }
            nextId += 1;
            var uid = 'cp-page-block-new-' + Date.now().toString(36) + '-' + nextId;
            var holder = document.createElement('div');
            holder.innerHTML = template.innerHTML.split('__CPID__').join(uid);
            var block = holder.querySelector('[data-cp-block]');
            if (block && data) {
                applyBlockData(block, data);
            }
            return block;
        }

        function createStaffCard(person) {
            var template = document.querySelector('template[data-cp-staff-person-template]');
            if (!template) {
                return null;
            }
            var holder = document.createElement('div');
            holder.innerHTML = template.innerHTML;
            var card = holder.querySelector('[data-cp-staff-person]');
            person = person || {};
            card.querySelectorAll('[data-cp-staff-field]').forEach(function (field) {
                var key = field.getAttribute('data-cp-staff-field');
                if (Object.prototype.hasOwnProperty.call(person, key) && null !== person[key] && undefined !== person[key]) {
                    field.value = String(person[key]);
                }
            });
            var idField = card.querySelector('[data-cp-staff-field="attachment_id"]');
            if (idField && parseInt(idField.value, 10) > 0 && person._previewUrl) {
                idField.setAttribute('data-preview-url', person._previewUrl);
            }
            refreshStaffCard(card);
            return card;
        }

        /* ------------------------------------------------------------------
         * Block list state
         * ---------------------------------------------------------------- */

        function refreshBlocks() {
            var blocks = allBlocks();
            blocks.forEach(function (block, index) {
                var numberEl = block.querySelector('.cp-block-number');
                if (numberEl) {
                    numberEl.textContent = String(index + 1);
                }
                var up = block.querySelector('[data-cp-move-up]');
                var down = block.querySelector('[data-cp-move-down]');
                if (up) {
                    up.disabled = 0 === index;
                }
                if (down) {
                    down.disabled = index === blocks.length - 1;
                }
            });
            if (emptyState) {
                emptyState.hidden = blocks.length > 0;
            }
            if (blockCount) {
                blockCount.textContent = String(blocks.length);
            }
        }

        function setActiveBlock(block) {
            allBlocks().forEach(function (other) {
                other.classList.toggle('cp-block-active', other === block);
            });
        }

        function flash(block, className, duration) {
            block.classList.add(className);
            window.setTimeout(function () {
                block.classList.remove(className);
            }, duration);
        }

        function focusBlock(block) {
            var textarea = block.querySelector(EDITOR_SELECTOR);
            var editor = getEditor(textarea);
            block.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setActiveBlock(block);
            if (editor && editor.initialized) {
                editor.focus();
                return;
            }
            if (textarea && 'pending' === textarea.getAttribute('data-cp-editor-state')) {
                textarea.setAttribute('data-cp-focus-on-init', '');
                return;
            }
            var field = block.querySelector('.cp-builder-block-body input:not([type="hidden"]), .cp-builder-block-body textarea, .cp-builder-block-body select, .cp-builder-block-body button');
            if (field) {
                field.focus({ preventScroll: true });
            }
        }

        function initBlock(block) {
            editorsIn(block).forEach(initEditor);
        }

        function insertBlock(type, reference, position, data) {
            var block = createBlock(type, data || null);
            if (!block) {
                return null;
            }
            if (reference && isBlockContainer(reference.parentNode)) {
                reference.parentNode.insertBefore(block, 'before' === position ? reference : reference.nextElementSibling);
            } else {
                (blockList || staffBlockList).appendChild(block);
            }
            initBlock(block);
            refreshBlocks();
            flash(block, 'cp-block-new', 1400);
            focusBlock(block);
            return block;
        }

        function duplicateBlock(block) {
            exitFullscreen(block);
            editorsIn(block).forEach(syncEditor);
            var data = readBlockData(block);
            return insertBlock(data.type, block, 'after', data);
        }

        /* Moving a TinyMCE iframe in the DOM reloads it blank, so the moved
           block's editors are synced, removed, and re-created around the
           move. Only `block` itself is ever re-parented - never a sibling -
           so other blocks' editors are untouched. */
        function moveBlock(block, direction, focusTarget) {
            var sibling = 'up' === direction ? previousBlock(block) : nextBlock(block);
            if (!sibling) {
                return;
            }
            exitFullscreen(block);
            var editors = editorsIn(block);
            editors.forEach(removeEditor);
            block.parentNode.insertBefore(block, 'up' === direction ? sibling : sibling.nextElementSibling);
            editors.forEach(initEditor);
            refreshBlocks();
            flash(block, 'cp-block-just-moved', 600);
            if (focusTarget && block.contains(focusTarget)) {
                if (focusTarget.disabled) {
                    focusTarget = block.querySelector('up' === direction ? '[data-cp-move-down]' : '[data-cp-move-up]') || focusTarget;
                }
                focusTarget.focus({ preventScroll: true });
            }
            block.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function deleteBlock(block) {
            // The confirm dialog would otherwise open underneath the full-screen block.
            exitFullscreen(block);
            var remove = function () {
                editorsIn(block).forEach(removeEditor);
                var neighbor = nextBlock(block) || previousBlock(block);
                block.remove();
                refreshBlocks();
                var focusTarget = neighbor ? neighbor.querySelector('[data-cp-block-menu-toggle]') : addToggle;
                if (focusTarget) {
                    focusTarget.focus({ preventScroll: true });
                }
            };
            if ('function' === typeof window.cpConfirmAction) {
                window.cpConfirmAction({
                    title: text('deleteTitle', 'Delete Block'),
                    message: text('deleteMessage', 'Remove this block from the page?'),
                    confirmLabel: text('deleteLabel', 'Delete Block'),
                    tone: 'danger',
                    onConfirm: remove
                });
            } else if (window.confirm(text('deleteMessage', 'Remove this block from the page?'))) {
                remove();
            }
        }

        /* ---- Full Screen / Focus (reuses the Article Builder's styles) ---- */

        function setFullscreenButton(block, expanded) {
            var button = block.querySelector('[data-cp-fullscreen]');
            if (!button) {
                return;
            }
            var label = expanded ? text('exitFullScreen', 'Exit Full Screen') : text('fullScreen', 'Full Screen');
            button.title = label;
            button.setAttribute('aria-label', label);
            button.setAttribute('aria-pressed', expanded ? 'true' : 'false');
            var icon = button.querySelector('i');
            if (icon) {
                icon.className = 'bi ' + (expanded ? 'bi-fullscreen-exit' : 'bi-arrows-fullscreen');
            }
        }

        function exitFullscreen(block) {
            if (!block || !block.classList.contains('cp-block-fullscreen')) {
                return;
            }
            block.classList.remove('cp-block-fullscreen');
            document.body.classList.remove('cp-builder-fullscreen-open');
            setFullscreenButton(block, false);
        }

        function toggleFullscreen(block) {
            if (!block || !isTextBlock(block)) {
                return;
            }
            if (block.classList.contains('cp-block-fullscreen')) {
                exitFullscreen(block);
                return;
            }
            allBlocks().forEach(exitFullscreen);
            block.classList.add('cp-block-fullscreen');
            document.body.classList.add('cp-builder-fullscreen-open');
            setFullscreenButton(block, true);
            setActiveBlock(block);
            var editor = getEditor(block.querySelector(EDITOR_SELECTOR));
            if (editor && editor.initialized) {
                editor.focus();
            }
        }

        /* ------------------------------------------------------------------
         * Block-specific controls
         * ---------------------------------------------------------------- */

        function openImagePicker(onSelect) {
            if (!window.wp || !window.wp.media) {
                window.alert(text('mediaUnavailable', 'The Media Library is unavailable on this page.'));
                return;
            }
            var frame = window.wp.media({
                title: text('selectImage', 'Select Image'),
                multiple: false,
                library: { type: 'image' }
            });
            frame.on('select', function () {
                onSelect(frame.state().get('selection').first().toJSON());
            });
            frame.open();
        }

        function attachmentPreviewUrl(attachment, size) {
            return attachment.sizes && attachment.sizes[size] ? attachment.sizes[size].url : attachment.url;
        }

        function setImagePreview(block, url) {
            var preview = block.querySelector('[data-cp-image-preview]');
            var empty = block.querySelector('[data-cp-image-empty]');
            var removeButton = block.querySelector('[data-cp-remove-image]');
            var label = block.querySelector('[data-cp-select-image-label]');
            var idField = block.querySelector('[data-cp-field="attachment_id"]');
            var hasImage = idField && parseInt(idField.value, 10) > 0;
            if (preview) {
                preview.textContent = '';
                if (url) {
                    var image = document.createElement('img');
                    image.src = url;
                    image.alt = '';
                    preview.appendChild(image);
                }
                preview.hidden = !url;
            }
            if (empty) {
                empty.hidden = !!url;
            }
            if (removeButton) {
                removeButton.hidden = !hasImage;
            }
            if (label) {
                label.textContent = hasImage ? text('replaceImage', 'Replace Image') : text('selectImage', 'Select Image');
            }
        }

        function selectBlockImage(block) {
            openImagePicker(function (attachment) {
                var idField = block.querySelector('[data-cp-field="attachment_id"]');
                var altField = block.querySelector('[data-cp-field="alt"]');
                if (idField) {
                    idField.value = String(attachment.id);
                }
                if (altField && !altField.value && attachment.alt) {
                    altField.value = attachment.alt;
                }
                setImagePreview(block, attachmentPreviewUrl(attachment, 'medium_large'));
            });
        }

        function removeBlockImage(block) {
            var idField = block.querySelector('[data-cp-field="attachment_id"]');
            if (idField) {
                idField.value = '0';
            }
            setImagePreview(block, '');
        }

        function refreshButtonPreview(block) {
            var preview = block.querySelector('[data-cp-button-preview]');
            if (!preview) {
                return;
            }
            var label = block.querySelector('[data-cp-field="label"]');
            var style = block.querySelector('[data-cp-field="style"]');
            preview.textContent = label && label.value.trim() ? label.value : (preview.getAttribute('data-placeholder') || '');
            preview.classList.toggle('is-placeholder', !(label && label.value.trim()));
            preview.classList.toggle('is-outline', !!style && 'outline' === style.value);
            preview.classList.toggle('is-primary', !style || 'outline' !== style.value);
        }

        function refreshDivider(block) {
            var field = block.querySelector('[data-cp-field="size"]');
            if (!field) {
                return;
            }
            block.querySelectorAll('[data-cp-divider-size]').forEach(function (choice) {
                choice.setAttribute('aria-pressed', choice.getAttribute('data-cp-divider-size') === field.value ? 'true' : 'false');
            });
        }

        /* ------------------------------------------------------------------
         * Visual Staff Grid
         *
         * The visual editor shows one section per Staff group, exactly like
         * the public page. Every card keeps the same structured metadata in
         * hidden inputs (name, position, group, alt, attachment ID, bundled
         * artwork), so the saved block data is unchanged - only the way an
         * administrator edits it. Profile details live in the modal in
         * templates/page-builder.php.
         * ---------------------------------------------------------------- */

        var PLACEHOLDER_HTML = '<span class="cp-staff-portrait-placeholder" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5Zm0 2c-4.42 0-8 2.24-8 5v2h16v-2c0-2.76-3.58-5-8-5Z"/></svg></span>';

        /* Trusted bundled Staff artwork (key => URL), localized by
           includes/helpers.php from assets/images/staff/. */
        var STAFF_ARTWORK = config.staffArtwork && 'object' === typeof config.staffArtwork ? config.staffArtwork : {};

        var staffModalElement = document.getElementById('cp-staff-profile-modal');
        var staffModalInstance = null;
        var staffModalState = null;
        var draggedStaffCard = null;
        var staffDraggedAt = 0;

        function staffJustDragged() {
            return Date.now() - staffDraggedAt < 350;
        }

        function staffSectionOf(card) {
            return card ? card.closest('[data-cp-staff-section]') : null;
        }

        function staffGridOf(section) {
            return section ? section.querySelector('[data-cp-staff-grid]') : null;
        }

        function staffCardsIn(section) {
            var grid = staffGridOf(section);
            return grid ? Array.prototype.slice.call(grid.querySelectorAll('[data-cp-staff-person]')) : [];
        }

        function staffField(card, key) {
            return card ? card.querySelector('[data-cp-staff-field="' + key + '"]') : null;
        }

        function staffPreviewUrl(card) {
            var idField = staffField(card, 'attachment_id');
            var attachmentUrl = idField && parseInt(idField.value, 10) > 0 ? (idField.getAttribute('data-preview-url') || '') : '';
            if (attachmentUrl) {
                return attachmentUrl;
            }
            var bundledField = staffField(card, 'bundled');
            var bundledKey = bundledField ? bundledField.value : '';
            return bundledKey && Object.prototype.hasOwnProperty.call(STAFF_ARTWORK, bundledKey) ? STAFF_ARTWORK[bundledKey] : '';
        }

        /* Rebuilds a section's data-driven rows: at most six cards per row,
           each row tagged with its own count so four-card rows read larger
           than six-card rows, and an incomplete final row stays centered -
           the same rule the public page applies (assets/css/frontend-pages.css). */
        function reflowStaffRows(section) {
            var grid = staffGridOf(section);
            if (!grid) {
                return;
            }
            var cards = staffCardsIn(section);
            cards.forEach(function (card) {
                card.remove();
            });
            Array.prototype.slice.call(grid.querySelectorAll('[data-cp-staff-row]')).forEach(function (row) {
                row.remove();
            });

            var index = 0;
            while (index < cards.length) {
                var chunk = cards.slice(index, index + 6);
                var row = document.createElement('div');
                row.className = 'cp-staff-admin-row cp-staff-admin-row-' + chunk.length;
                row.setAttribute('data-cp-staff-row', '');
                if (index + chunk.length >= cards.length && chunk.length < 6) {
                    row.classList.add('cp-staff-admin-row-partial');
                }
                chunk.forEach(function (card) {
                    row.appendChild(card);
                });
                grid.appendChild(row);
                index += 6;
            }

            var count = section.querySelector('[data-cp-staff-count]');
            if (count) {
                count.textContent = String(cards.length);
            }
            updateStaffCounts();
        }

        /* Header totals on the Staff Grid tab (profiles + sections). */
        function updateStaffCounts() {
            var totalEl = form.querySelector('[data-cp-staff-total]');
            var sectionEl = form.querySelector('[data-cp-staff-section-total]');
            if (totalEl) {
                totalEl.textContent = String(form.querySelectorAll('[data-cp-staff-person]').length);
            }
            if (sectionEl) {
                sectionEl.textContent = String(form.querySelectorAll('[data-cp-staff-section]').length);
            }
            var empty = form.querySelector('[data-cp-staff-empty]');
            if (empty) {
                empty.hidden = form.querySelectorAll('[data-cp-staff-section]').length > 0;
            }
        }

        function refreshStaffCard(card) {
            if (!card) {
                return;
            }
            var nameField = staffField(card, 'name');
            var positionField = staffField(card, 'position');
            var name = nameField ? nameField.value.trim() : '';
            var position = positionField ? positionField.value.trim() : '';
            var displayName = name || 'New profile';

            card.setAttribute('data-cp-staff-display-name', displayName);

            var nameLabel = card.querySelector('[data-cp-staff-name-label]');
            if (nameLabel) {
                nameLabel.textContent = displayName;
            }
            var positionLabel = card.querySelector('[data-cp-staff-position-label]');
            if (positionLabel) {
                positionLabel.textContent = position;
                positionLabel.hidden = '' === position;
            }

            var editButton = card.querySelector('[data-cp-staff-edit-card]');
            if (editButton) {
                editButton.setAttribute('aria-label', 'Edit ' + displayName);
            }
            var deleteButton = card.querySelector('[data-cp-staff-delete-card]');
            if (deleteButton) {
                deleteButton.setAttribute('aria-label', 'Delete ' + displayName);
                deleteButton.setAttribute('title', 'Delete ' + displayName);
            }
            var leftButton = card.querySelector('[data-cp-staff-move-left]');
            var rightButton = card.querySelector('[data-cp-staff-move-right]');
            if (leftButton) {
                leftButton.setAttribute('aria-label', 'Move ' + displayName + ' left');
            }
            if (rightButton) {
                rightButton.setAttribute('aria-label', 'Move ' + displayName + ' right');
            }

            var preview = card.querySelector('[data-cp-staff-portrait-preview]');
            var url = staffPreviewUrl(card);
            if (preview) {
                if (url) {
                    preview.textContent = '';
                    var image = document.createElement('img');
                    image.src = url;
                    image.alt = '';
                    image.loading = 'lazy';
                    image.decoding = 'async';
                    image.draggable = false;
                    preview.appendChild(image);
                    preview.removeAttribute('data-empty');
                } else {
                    preview.innerHTML = PLACEHOLDER_HTML;
                    preview.setAttribute('data-empty', '');
                }
            }
        }

        function staffSectionsIn(block) {
            var editor = block ? block.querySelector('[data-cp-staff-editor]') : null;
            return editor ? Array.prototype.slice.call(editor.querySelectorAll('[data-cp-staff-section]')) : [];
        }

        /* Finds the section for a group, or creates one from the existing
           section chrome so newly added groups match the saved markup. */
        function ensureStaffSection(block, groupName) {
            var sections = staffSectionsIn(block);
            var editor = block ? block.querySelector('[data-cp-staff-editor]') : null;
            if (!sections.length && editor) {
                var tmpl = document.querySelector('template[data-cp-staff-section-template]');
                if (tmpl) {
                    var holder = document.createElement('div');
                    holder.innerHTML = tmpl.innerHTML;
                    var created = holder.querySelector('[data-cp-staff-section]');
                    if (created) {
                        editor.appendChild(created);
                        sections = [created];
                    }
                }
            }
            var label = groupName || 'Staff';
            var emptySection = null;
            for (var i = 0; i < sections.length; i += 1) {
                if (sections[i].getAttribute('data-cp-staff-group') === label) {
                    return sections[i];
                }
                if (!emptySection && 0 === staffCardsIn(sections[i]).length) {
                    emptySection = sections[i];
                }
            }
            if (!sections.length) {
                return null;
            }
            // An empty placeholder section (a new/duplicated block) is renamed
            // instead of leaving a stray "Staff" section behind.
            if (emptySection) {
                emptySection.setAttribute('data-cp-staff-group', label);
                var emptyTitle = emptySection.querySelector('h4');
                if (emptyTitle) {
                    emptyTitle.textContent = label;
                }
                var emptyMenu = emptySection.querySelector('[data-cp-staff-section-menu]');
                if (emptyMenu) {
                    emptyMenu.setAttribute('aria-label', 'Options for ' + label);
                }
                return emptySection;
            }
            var clone = sections[0].cloneNode(true);
            var grid = staffGridOf(clone);
            if (grid) {
                grid.textContent = '';
            }
            clone.setAttribute('data-cp-staff-group', label);
            clone.classList.remove('is-editing');
            var title = clone.querySelector('h4');
            if (title) {
                title.textContent = label;
            }
            var count = clone.querySelector('[data-cp-staff-count]');
            if (count) {
                count.textContent = '0';
            }
            var done = clone.querySelector('[data-cp-staff-section-done]');
            if (done) {
                done.hidden = true;
            }
            var menu = clone.querySelector('[data-cp-staff-section-menu]');
            if (menu) {
                menu.setAttribute('aria-label', 'Options for ' + label);
            }
            var panel = clone.querySelector('[data-cp-staff-section-menu-panel]');
            if (panel) {
                panel.hidden = true;
            }
            var editor = block.querySelector('[data-cp-staff-editor]');
            if (!editor) {
                return null;
            }
            editor.appendChild(clone);
            return clone;
        }

        function appendStaffPerson(block, person) {
            var card = createStaffCard(person);
            if (!card) {
                return null;
            }
            var group = person && person.group ? String(person.group) : '';
            var section = ensureStaffSection(block, group);
            var grid = staffGridOf(section);
            if (!grid) {
                return null;
            }
            var groupField = staffField(card, 'group');
            if (groupField) {
                groupField.value = section.getAttribute('data-cp-staff-group');
            }
            card.setAttribute('data-cp-staff-section-group', section.getAttribute('data-cp-staff-group'));
            grid.appendChild(card);
            reflowStaffRows(section);
            return card;
        }

        function closeStaffSectionMenus() {
            form.querySelectorAll('[data-cp-staff-section-menu]').forEach(function (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            });
            form.querySelectorAll('[data-cp-staff-section-menu-panel]').forEach(function (panel) {
                panel.hidden = true;
            });
        }

        function setStaffSectionEditing(section, editing) {
            if (!section) {
                return;
            }
            section.classList.toggle('is-editing', editing);
            var done = section.querySelector('[data-cp-staff-section-done]');
            if (done) {
                done.hidden = !editing;
            }
            // The profile X stays visible on every card, in every mode: it is
            // the single-profile delete control, not a rearrangement tool.
            section.querySelectorAll('[data-cp-staff-delete-card]').forEach(function (button) {
                button.hidden = false;
            });
            section.querySelectorAll('[data-cp-staff-drag]').forEach(function (handle) {
                handle.hidden = !editing;
            });
            section.querySelectorAll('[data-cp-staff-moves]').forEach(function (moves) {
                moves.hidden = !editing;
            });
            staffCardsIn(section).forEach(function (card) {
                if (editing) {
                    card.setAttribute('draggable', 'true');
                } else {
                    card.removeAttribute('draggable');
                }
            });
            closeStaffSectionMenus();
        }

        function moveStaffCard(card, delta) {
            if (!card) {
                return;
            }
            var section = staffSectionOf(card);
            var cards = staffCardsIn(section);
            var index = cards.indexOf(card);
            var target = cards[index + delta];
            if (!target) {
                return;
            }
            // Cards live inside row wrappers, so reorder relative to the
            // target card's own parent (the row), then let reflowStaffRows()
            // rebuild the data-driven rows.
            var row = target.parentNode;
            row.insertBefore(card, delta < 0 ? target : target.nextSibling);
            reflowStaffRows(section);
            markDirty();
            var button = card.querySelector(delta < 0 ? '[data-cp-staff-move-left]' : '[data-cp-staff-move-right]');
            if (button) {
                button.focus({ preventScroll: true });
            }
        }

        /* ---- Profile modal ---- */

        function ensureStaffModal() {
            if (staffModalInstance || !staffModalElement || !window.bootstrap || !window.bootstrap.Modal) {
                return staffModalInstance;
            }
            staffModalInstance = new window.bootstrap.Modal(staffModalElement);
            staffModalElement.addEventListener('hidden.bs.modal', function () {
                var state = staffModalState;
                staffModalState = null;
                if (state && state.isNew && state.card) {
                    var section = staffSectionOf(state.card);
                    state.card.remove();
                    if (section) {
                        reflowStaffRows(section);
                    }
                }
            });
            return staffModalInstance;
        }

        function staffModalFieldElements() {
            var fields = {};
            if (!staffModalElement) {
                return fields;
            }
            staffModalElement.querySelectorAll('[data-cp-staff-modal-field]').forEach(function (field) {
                fields[field.getAttribute('data-cp-staff-modal-field')] = field;
            });
            return fields;
        }

        function syncStaffModalPreview() {
            if (!staffModalElement || !staffModalState) {
                return;
            }
            var card = staffModalState.card;
            var preview = staffModalElement.querySelector('[data-cp-staff-modal-preview]');
            var source = staffModalElement.querySelector('[data-cp-staff-modal-source]');
            var removeButton = staffModalElement.querySelector('[data-cp-staff-modal-remove]');
            var selectLabel = staffModalElement.querySelector('[data-cp-staff-modal-select-label]');
            var idField = staffField(card, 'attachment_id');
            var hasAttachment = !!(idField && parseInt(idField.value, 10) > 0);
            var url = staffPreviewUrl(card);
            var bundledField = staffField(card, 'bundled');
            var hasBundled = !!(bundledField && bundledField.value && Object.prototype.hasOwnProperty.call(STAFF_ARTWORK, bundledField.value));

            if (preview) {
                if (url) {
                    preview.textContent = '';
                    var image = document.createElement('img');
                    image.src = url;
                    image.alt = '';
                    preview.appendChild(image);
                } else {
                    preview.innerHTML = PLACEHOLDER_HTML;
                }
            }
            if (source) {
                source.textContent = hasAttachment ? 'Profile image' : (hasBundled ? 'Existing artwork' : 'No profile image selected');
            }
            if (removeButton) {
                removeButton.hidden = !hasAttachment;
            }
            if (selectLabel) {
                selectLabel.textContent = hasAttachment ? 'Replace Image' : 'Select Image';
            }
        }

        function openStaffModal(card, options) {
            if (!card || !ensureStaffModal()) {
                return;
            }
            options = options || {};
            staffModalState = { card: card, isNew: !!options.isNew };
            var fields = staffModalFieldElements();
            var section = staffSectionOf(card);
            var groupName = section ? section.getAttribute('data-cp-staff-group') : '';

            ['name', 'position', 'alt'].forEach(function (key) {
                var source = staffField(card, key);
                if (fields[key]) {
                    fields[key].value = source ? source.value : '';
                }
            });

            if (fields.group) {
                fields.group.textContent = '';
                var names = staffSectionsIn(card.closest('[data-cp-block]')).map(function (item) {
                    return item.getAttribute('data-cp-staff-group');
                });
                if (groupName && names.indexOf(groupName) === -1) {
                    names.push(groupName);
                }
                names.forEach(function (name) {
                    var option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    fields.group.appendChild(option);
                });
                fields.group.value = groupName;
            }

            var error = staffModalElement.querySelector('[data-cp-staff-modal-error]');
            if (error) {
                error.hidden = true;
            }
            var title = staffModalElement.querySelector('.modal-title');
            if (title) {
                title.textContent = options.isNew ? 'Add Profile' : 'Profile Information';
            }
            syncStaffModalPreview();
            staffModalInstance.show();

            window.setTimeout(function () {
                if (fields.name) {
                    fields.name.focus();
                }
            }, 200);
        }

        function saveStaffModal() {
            if (!staffModalState) {
                return;
            }
            var card = staffModalState.card;
            var fields = staffModalFieldElements();
            var name = fields.name ? fields.name.value.trim() : '';
            var error = staffModalElement.querySelector('[data-cp-staff-modal-error]');
            if (!name) {
                if (error) {
                    error.hidden = false;
                }
                if (fields.name) {
                    fields.name.focus();
                }
                return;
            }

            var position = fields.position ? fields.position.value.trim() : '';
            var alt = fields.alt ? fields.alt.value.trim() : '';
            var group = fields.group ? fields.group.value : '';

            var nameField = staffField(card, 'name');
            var positionField = staffField(card, 'position');
            var altField = staffField(card, 'alt');
            var groupField = staffField(card, 'group');
            if (nameField) {
                nameField.value = name;
            }
            if (positionField) {
                positionField.value = position;
            }
            if (altField) {
                altField.value = alt;
            }
            if (groupField && group) {
                groupField.value = group;
            }

            if (group) {
                var targetSection = ensureStaffSection(card.closest('[data-cp-block]'), group);
                if (targetSection && targetSection !== staffSectionOf(card)) {
                    var previousSection = staffSectionOf(card);
                    staffGridOf(targetSection).appendChild(card);
                    reflowStaffRows(targetSection);
                    if (previousSection) {
                        reflowStaffRows(previousSection);
                    }
                    var targetEditButton = card.querySelector('[data-cp-staff-edit-card]');
                    if (targetEditButton) {
                        targetEditButton.hidden = false;
                    }
                    setStaffSectionEditing(targetSection, false);
                }
            }

            refreshStaffCard(card);
            var section = staffSectionOf(card);
            if (section) {
                reflowStaffRows(section);
            }
            staffModalState.isNew = false;
            markDirty();
            staffModalInstance.hide();
        }

        function deleteStaffCard(card) {
            var nameField = staffField(card, 'name');
            var name = nameField && nameField.value.trim() ? nameField.value.trim() : 'this profile';
            var remove = function () {
                var section = staffSectionOf(card);
                card.remove();
                if (section) {
                    reflowStaffRows(section);
                    var done = section.querySelector('[data-cp-staff-section-done]');
                    if (done && !done.hidden) {
                        done.focus({ preventScroll: true });
                    } else {
                        var menuToggle = section.querySelector('[data-cp-staff-section-menu]');
                        if (menuToggle) {
                            menuToggle.focus({ preventScroll: true });
                        }
                    }
                }
                markDirty();
            };
            var message = 'Would you like to delete ' + name + '?';
            if ('function' === typeof window.cpConfirmAction) {
                window.cpConfirmAction({
                    title: 'Delete Profile',
                    message: message,
                    confirmLabel: 'Delete',
                    tone: 'danger',
                    onConfirm: remove
                });
            } else if (window.confirm(message)) { // eslint-disable-line no-alert
                remove();
            }
        }

        function deleteStaffSection(section) {
            if (!section) {
                return;
            }
            var name = section.getAttribute('data-cp-staff-group') || 'Staff';
            var remove = function () {
                section.remove();
                updateStaffCounts();
                markDirty();
            };
            var message = 'Delete the ' + name + ' section and all profiles in it?';
            if ('function' === typeof window.cpConfirmAction) {
                window.cpConfirmAction({
                    title: 'Delete Section',
                    message: message,
                    confirmLabel: 'Delete Section',
                    tone: 'danger',
                    onConfirm: remove
                });
            } else if (window.confirm(message)) { // eslint-disable-line no-alert
                remove();
            }
        }

        function handleStaffClick(event, block) {
            var section = event.target.closest('[data-cp-staff-section]');

            if (event.target.closest('[data-cp-staff-section-menu]') && section) {
                var panel = section.querySelector('[data-cp-staff-section-menu-panel]');
                var toggle = section.querySelector('[data-cp-staff-section-menu]');
                var willOpen = panel ? panel.hidden : false;
                closeStaffSectionMenus();
                if (panel && willOpen) {
                    panel.hidden = false;
                    toggle.setAttribute('aria-expanded', 'true');
                    var firstItem = panel.querySelector('[role="menuitem"]');
                    if (firstItem) {
                        firstItem.focus({ preventScroll: true });
                    }
                }
                return true;
            }

            if (event.target.closest('[data-cp-staff-section-rearrange]') && section) {
                closeStaffSectionMenus();
                setStaffSectionEditing(section, true);
                showPortalToast('Rearrangement mode enabled. Drag profiles to change their order.', 'info', 'staff-rearrange');
                var doneButton = section.querySelector('[data-cp-staff-section-done]');
                if (doneButton) {
                    doneButton.focus({ preventScroll: true });
                }
                return true;
            }

            if (event.target.closest('[data-cp-staff-section-delete]') && section) {
                closeStaffSectionMenus();
                deleteStaffSection(section);
                return true;
            }

            if (event.target.closest('[data-cp-staff-section-done]') && section) {
                setStaffSectionEditing(section, false);
                var menuToggle = section.querySelector('[data-cp-staff-section-menu]');
                if (menuToggle) {
                    menuToggle.focus({ preventScroll: true });
                }
                return true;
            }

            if (event.target.closest('[data-cp-staff-add-profile]') && section) {
                closeStaffSectionMenus();
                var groupName = section.getAttribute('data-cp-staff-group');
                var card = createStaffCard({
                    name: '',
                    position: '',
                    group: groupName,
                    alt: '',
                    attachment_id: 0,
                    bundled: ''
                });
                if (card) {
                    var groupField = staffField(card, 'group');
                    if (groupField) {
                        groupField.value = groupName;
                    }
                    card.setAttribute('data-cp-staff-section-group', groupName);
                    staffGridOf(section).appendChild(card);
                    reflowStaffRows(section);
                    openStaffModal(card, { isNew: true });
                }
                return true;
            }

            var cardEl = event.target.closest('[data-cp-staff-person]');
            if (!cardEl) {
                return false;
            }
            if (staffJustDragged()) {
                return true;
            }
            if (event.target.closest('[data-cp-staff-edit-card]')) {
                openStaffModal(cardEl, { isNew: false });
                return true;
            }
            if (event.target.closest('[data-cp-staff-delete-card]')) {
                deleteStaffCard(cardEl);
                return true;
            }
            if (event.target.closest('[data-cp-staff-move-left]')) {
                moveStaffCard(cardEl, -1);
                return true;
            }
            if (event.target.closest('[data-cp-staff-move-right]')) {
                moveStaffCard(cardEl, 1);
                return true;
            }
            // Whole card clickable (excluding buttons and the drag handle).
            if (!event.target.closest('button, [data-cp-staff-drag]')) {
                openStaffModal(cardEl, { isNew: false });
                return true;
            }
            return false;
        }

        /* ------------------------------------------------------------------
         * Floating panels: Insert Block chooser + block context menu
         * ---------------------------------------------------------------- */

        function placePanel(panel, x, y) {
            panel.style.left = '0px';
            panel.style.top = '0px';
            var width = panel.offsetWidth;
            var height = panel.offsetHeight;
            var maxX = window.innerWidth - width - 8;
            var maxY = window.innerHeight - height - 8;
            panel.style.left = Math.max(8, Math.min(x, maxX)) + 'px';
            panel.style.top = Math.max(8, Math.min(y, maxY)) + 'px';
        }

        function placeBelow(panel, anchor, centered) {
            var rect = anchor.getBoundingClientRect();
            panel.style.left = '0px';
            panel.style.top = '0px';
            var below = rect.bottom + 6;
            var y = below + panel.offsetHeight > window.innerHeight - 8 ? rect.top - panel.offsetHeight - 6 : below;
            var x = centered ? rect.left + (rect.width - panel.offsetWidth) / 2 : rect.right - panel.offsetWidth;
            placePanel(panel, x, y);
        }

        function setAddPanel(open) {
            if (!addBlockArea || !addToggle) {
                return;
            }
            addBlockArea.classList.toggle('cp-add-block-open', open);
            addToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function openChooser(block, position, anchor) {
            if (!chooser) {
                return;
            }
            closeMenu(false);
            setAddPanel(false);
            chooserState = { block: block, position: position, returnFocus: anchor };
            if (chooserTitle) {
                chooserTitle.textContent = 'before' === position ? text('insertAbove', 'Insert block above') : text('insertBelow', 'Insert block below');
            }
            chooser.hidden = false;
            var fromInsertButton = !!(anchor && anchor.hasAttribute('data-cp-insert-below'));
            placeBelow(chooser, anchor && document.body.contains(anchor) ? anchor : block, fromInsertButton);
            setActiveBlock(block);
            var first = chooser.querySelector('[data-cp-add-type]');
            if (first) {
                first.focus({ preventScroll: true });
            }
        }

        function closeChooser(restoreFocus) {
            if (!chooser || chooser.hidden) {
                return;
            }
            chooser.hidden = true;
            var target = chooserState ? chooserState.returnFocus : null;
            chooserState = null;
            if (restoreFocus && target && document.body.contains(target)) {
                target.focus({ preventScroll: true });
            }
        }

        function menuItems() {
            return Array.prototype.slice.call(blockMenu.querySelectorAll('[role="menuitem"]')).filter(function (item) {
                return !item.hidden && !item.disabled;
            });
        }

        function openMenu(block, options) {
            if (!blockMenu) {
                return;
            }
            closeChooser(false);
            closeMenu(false);
            var toggle = block.querySelector('[data-cp-block-menu-toggle]');
            menuState = { block: block, returnFocus: options.returnFocus || toggle, toggle: options.fromToggle ? toggle : null };

            var textBlock = isTextBlock(block);
            var fullscreenItem = blockMenu.querySelector('[data-cp-menu-action="fullscreen"]');
            var fullscreenLabel = blockMenu.querySelector('[data-cp-menu-fullscreen-label]');
            fullscreenItem.hidden = !textBlock;
            if (fullscreenLabel) {
                fullscreenLabel.textContent = block.classList.contains('cp-block-fullscreen') ? text('exitFullScreen', 'Exit Full Screen') : text('fullScreen', 'Full Screen');
            }
            blockMenu.querySelector('[data-cp-menu-action="move-up"]').disabled = !previousBlock(block);
            blockMenu.querySelector('[data-cp-menu-action="move-down"]').disabled = !nextBlock(block);

            blockMenu.hidden = false;
            if (menuState.toggle) {
                menuState.toggle.setAttribute('aria-expanded', 'true');
            }
            if ('number' === typeof options.x) {
                placePanel(blockMenu, options.x, options.y);
            } else {
                placeBelow(blockMenu, toggle || block);
            }
            setActiveBlock(block);
            var items = menuItems();
            if (items.length) {
                items[0].focus({ preventScroll: true });
            }
        }

        function closeMenu(restoreFocus) {
            if (!blockMenu || blockMenu.hidden) {
                return;
            }
            blockMenu.hidden = true;
            var state = menuState;
            menuState = null;
            if (state && state.toggle) {
                state.toggle.setAttribute('aria-expanded', 'false');
            }
            if (restoreFocus && state && state.returnFocus && document.body.contains(state.returnFocus)) {
                state.returnFocus.focus({ preventScroll: true });
            }
        }

        function runMenuAction(action, block) {
            var toggle = block.querySelector('[data-cp-block-menu-toggle]');
            closeMenu(false);
            if ('focus' !== action && 'fullscreen' !== action) {
                exitFullscreen(block);
            }
            if ('focus' === action) {
                focusBlock(block);
            } else if ('fullscreen' === action) {
                toggleFullscreen(block);
            } else if ('insert-above' === action) {
                openChooser(block, 'before', toggle);
            } else if ('insert-below' === action) {
                openChooser(block, 'after', toggle);
            } else if ('duplicate' === action) {
                duplicateBlock(block);
            } else if ('move-up' === action) {
                moveBlock(block, 'up', toggle);
            } else if ('move-down' === action) {
                moveBlock(block, 'down', toggle);
            } else if ('delete' === action) {
                deleteBlock(block);
            }
        }

        function moveFocusWithin(items, event) {
            var index = items.indexOf(document.activeElement);
            var next = null;
            if ('ArrowDown' === event.key || 'ArrowRight' === event.key) {
                next = items[(index + 1) % items.length];
            } else if ('ArrowUp' === event.key || 'ArrowLeft' === event.key) {
                next = items[(index - 1 + items.length) % items.length];
            } else if ('Home' === event.key) {
                next = items[0];
            } else if ('End' === event.key) {
                next = items[items.length - 1];
            }
            if (next) {
                event.preventDefault();
                next.focus();
            }
        }

        if (blockMenu) {
            blockMenu.addEventListener('click', function (event) {
                var item = event.target.closest('[data-cp-menu-action]');
                if (item && !item.disabled && menuState) {
                    runMenuAction(item.getAttribute('data-cp-menu-action'), menuState.block);
                }
            });
            blockMenu.addEventListener('keydown', function (event) {
                if ('Escape' === event.key) {
                    event.preventDefault();
                    event.stopPropagation();
                    closeMenu(true);
                } else if ('Tab' === event.key) {
                    event.preventDefault();
                    closeMenu(true);
                } else {
                    moveFocusWithin(menuItems(), event);
                }
            });
        }

        if (chooser) {
            chooser.addEventListener('click', function (event) {
                if (event.target.closest('[data-cp-chooser-close]')) {
                    closeChooser(true);
                    return;
                }
                var choice = event.target.closest('[data-cp-add-type]');
                if (choice && chooserState) {
                    var state = chooserState;
                    closeChooser(false);
                    insertBlock(choice.getAttribute('data-cp-add-type'), state.block, state.position);
                }
            });
            chooser.addEventListener('keydown', function (event) {
                if ('Escape' === event.key) {
                    event.preventDefault();
                    event.stopPropagation();
                    closeChooser(true);
                } else if (event.target.closest('[data-cp-add-type]')) {
                    moveFocusWithin(Array.prototype.slice.call(chooser.querySelectorAll('[data-cp-add-type]')), event);
                }
            });
            chooser.addEventListener('focusout', function (event) {
                if (event.relatedTarget && !chooser.contains(event.relatedTarget)) {
                    closeChooser(false);
                }
            });
        }

        document.addEventListener('pointerdown', function (event) {
            if (blockMenu && !blockMenu.hidden && !blockMenu.contains(event.target) && !event.target.closest('[data-cp-block-menu-toggle]')) {
                closeMenu(false);
            }
            if (chooser && !chooser.hidden && !chooser.contains(event.target) && !event.target.closest('[data-cp-insert-below]')) {
                closeChooser(false);
            }
        });

        window.addEventListener('resize', function () {
            closeMenu(false);
            closeChooser(false);
        });

        document.addEventListener('keydown', function (event) {
            if ('Escape' !== event.key) {
                return;
            }
            if (addBlockArea && addBlockArea.classList.contains('cp-add-block-open')) {
                setAddPanel(false);
                addToggle.focus();
                return;
            }
            var fullscreenBlock = form.querySelector('.cp-block-fullscreen');
            if (fullscreenBlock) {
                event.preventDefault();
                exitFullscreen(fullscreenBlock);
                var button = fullscreenBlock.querySelector('[data-cp-fullscreen]');
                if (button) {
                    button.focus({ preventScroll: true });
                }
            }
        });

        /* ------------------------------------------------------------------
         * Delegated block events - one set of listeners for saved and newly
         * added blocks alike, so nothing needs re-wiring after DOM changes.
         * ---------------------------------------------------------------- */

        form.addEventListener('click', function (event) {
            if (event.target.closest('[data-cp-open-staff-tab]')) {
                activatePageTab('staff', false);
                return;
            }
            if (event.target.closest('[data-cp-open-details-tab]')) {
                activatePageTab('details', false);
                return;
            }
            var block = event.target.closest('[data-cp-block]');
            if (!block || !isBlockContainer(block.parentNode)) {
                return;
            }
            var button = event.target.closest('button');

            if (event.target.closest('[data-cp-move-up]')) {
                moveBlock(block, 'up', button);
            } else if (event.target.closest('[data-cp-move-down]')) {
                moveBlock(block, 'down', button);
            } else if (event.target.closest('[data-cp-duplicate]')) {
                duplicateBlock(block);
            } else if (event.target.closest('[data-cp-fullscreen]')) {
                toggleFullscreen(block);
            } else if (event.target.closest('[data-cp-block-menu-toggle]')) {
                if (menuState && menuState.block === block) {
                    closeMenu(true);
                } else {
                    openMenu(block, { fromToggle: true, returnFocus: button });
                }
            } else if (event.target.closest('[data-cp-remove]')) {
                deleteBlock(block);
            } else if (event.target.closest('[data-cp-insert-below]')) {
                if (chooserState && chooserState.block === block) {
                    closeChooser(true);
                } else {
                    openChooser(block, 'after', button);
                }
            } else if (event.target.closest('[data-cp-select-image]')) {
                selectBlockImage(block);
            } else if (event.target.closest('[data-cp-remove-image]')) {
                removeBlockImage(block);
            } else if (event.target.closest('[data-cp-divider-size]')) {
                var sizeField = block.querySelector('[data-cp-field="size"]');
                if (sizeField) {
                    sizeField.value = event.target.closest('[data-cp-divider-size]').getAttribute('data-cp-divider-size');
                    refreshDivider(block);
                }
            } else if ('staff_grid' === block.getAttribute('data-block-type')) {
                handleStaffClick(event, block);
            }
        });

        /* Right-click on the block's own chrome (header, number, toolbar)
           opens the block menu. Text inside fields - and inside the editor
           iframe, whose events never reach this document - keeps the normal
           browser/TinyMCE context menu. Shift+F10 / the Menu key on a
           focused toolbar button opens it too. */
        form.addEventListener('contextmenu', function (event) {
            var chrome = event.target.closest('[data-cp-block-chrome]');
            var block = chrome ? chrome.closest('[data-cp-block]') : null;
            if (!block || block.classList.contains('cp-block-fullscreen')) {
                return;
            }
            event.preventDefault();
            var fromKeyboard = 0 === event.clientX && 0 === event.clientY;
            openMenu(block, fromKeyboard
                ? { returnFocus: document.activeElement }
                : { x: event.clientX, y: event.clientY, returnFocus: block.querySelector('[data-cp-block-menu-toggle]') });
        });

        form.addEventListener('input', function (event) {
            if (event.target.matches('[data-cp-field="label"]')) {
                refreshButtonPreview(event.target.closest('[data-cp-block]'));
            }
        });

        form.addEventListener('change', function (event) {
            var block = event.target.closest('[data-cp-block]');
            if (!block) {
                return;
            }
            if (event.target.matches('[data-cp-field="level"]')) {
                applyHeadingPresentation(block);
            } else if (event.target.matches('[data-cp-field="style"]')) {
                refreshButtonPreview(block);
            } else if (event.target.matches('[data-cp-staff-field="bundled"]')) {
                refreshStaffCard(event.target.closest('[data-cp-staff-person]'));
            }
        });

        form.addEventListener('focusin', function (event) {
            var block = event.target.closest('[data-cp-block]');
            if (block) {
                setActiveBlock(block);
            }
        });

        /* ---- Drag to reorder (from the grip handle only, so text in the
           block's own fields stays selectable) ---- */

        form.addEventListener('pointerdown', function (event) {
            var handle = event.target.closest('[data-cp-drag-handle]');
            if (handle) {
                handle.closest('[data-cp-block]').setAttribute('draggable', 'true');
            }
        });

        document.addEventListener('pointerup', function () {
            if (!draggedBlock) {
                allBlocks().forEach(function (block) {
                    block.removeAttribute('draggable');
                });
            }
        });

        form.addEventListener('dragstart', function (event) {
            var block = event.target.closest && event.target.closest('[data-cp-block]');
            if (!block || 'true' !== block.getAttribute('draggable')) {
                return;
            }
            draggedBlock = block;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', '');
            }
            closeMenu(false);
            closeChooser(false);
            // After the browser has captured the drag image.
            window.setTimeout(function () {
                if (draggedBlock !== block) {
                    return;
                }
                editorsIn(block).forEach(removeEditor);
                block.classList.add('is-dragging');
                form.classList.add('cp-is-dragging-block');
            }, 0);
        });

        form.addEventListener('dragover', function (event) {
            if (!draggedBlock) {
                return;
            }
            event.preventDefault();
            var target = event.target.closest && event.target.closest('[data-cp-block]');
            if (!target || target === draggedBlock || !isBlockContainer(target.parentNode)) {
                return;
            }
            var rect = target.getBoundingClientRect();
            var before = (event.clientY - rect.top) < rect.height / 2;
            target.parentNode.insertBefore(draggedBlock, before ? target : target.nextElementSibling);
        });

        form.addEventListener('drop', function (event) {
            if (draggedBlock) {
                event.preventDefault();
            }
        });

        form.addEventListener('dragend', function () {
            var block = draggedBlock;
            draggedBlock = null;
            form.classList.remove('cp-is-dragging-block');
            if (!block) {
                return;
            }
            block.classList.remove('is-dragging');
            block.removeAttribute('draggable');
            editorsIn(block).forEach(initEditor);
            refreshBlocks();
            flash(block, 'cp-block-just-moved', 600);
        });

        /* ---- Add Block (bottom of the page) ---- */

        if (addToggle && addBlockArea) {
            addToggle.addEventListener('click', function () {
                closeChooser(false);
                closeMenu(false);
                setAddPanel(!addBlockArea.classList.contains('cp-add-block-open'));
            });
            addBlockArea.addEventListener('click', function (event) {
                var choice = event.target.closest('[data-cp-add-type]');
                if (choice) {
                    setAddPanel(false);
                    insertBlock(choice.getAttribute('data-cp-add-type'), null, 'after');
                }
            });
        }

        /* ---- Slug preview ---- */

        function slugifyPreview(value) {
            return value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        }

        function updatePermalinkPreview() {
            if (!permalinkPreview) {
                return;
            }
            var base = permalinkPreview.getAttribute('data-cp-base') || permalinkPreview.textContent.replace(/[a-z0-9-]*\/?$/i, '');
            var slug = slugField && slugField.value ? slugField.value : (titleField ? slugifyPreview(titleField.value) : '');
            permalinkPreview.textContent = base + slug + (slug ? '/' : '');
        }

        if (permalinkPreview && !permalinkPreview.getAttribute('data-cp-base')) {
            var currentText = permalinkPreview.textContent;
            permalinkPreview.setAttribute('data-cp-base', currentText.replace(/[a-z0-9-]*\/?$/i, ''));
        }

        if (titleField) {
            titleField.addEventListener('input', updatePermalinkPreview);
        }
        if (slugField) {
            slugField.addEventListener('input', updatePermalinkPreview);
        }

        /* ---- Page tabs (Staff pages: Page Details / Staff Grid) ---- */

        var pageTabButtons = Array.prototype.slice.call(form.querySelectorAll('[data-cp-page-tab]'));
        var pageTabPanels = Array.prototype.slice.call(form.querySelectorAll('[data-cp-page-panel]'));

        function activatePageTab(name, focus) {
            pageTabButtons.forEach(function (button) {
                var active = button.getAttribute('data-cp-page-tab') === name;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', active ? 'true' : 'false');
                button.tabIndex = active ? 0 : -1;
                if (active && focus) {
                    button.focus({ preventScroll: true });
                }
            });
            pageTabPanels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-cp-page-panel') !== name;
            });
        }

        pageTabButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                activatePageTab(button.getAttribute('data-cp-page-tab'), false);
            });
            button.addEventListener('keydown', function (event) {
                if ('ArrowRight' === event.key || 'ArrowLeft' === event.key) {
                    event.preventDefault();
                    var index = pageTabButtons.indexOf(button);
                    var next = pageTabButtons[(index + ('ArrowRight' === event.key ? 1 : pageTabButtons.length - 1)) % pageTabButtons.length];
                    activatePageTab(next.getAttribute('data-cp-page-tab'), true);
                }
            });
        });

        /* ---- Staff section menus + profile modal ---- */

        document.addEventListener('pointerdown', function (event) {
            if (!event.target.closest('.cp-staff-section-menu-wrap')) {
                closeStaffSectionMenus();
            }
        });

        form.addEventListener('keydown', function (event) {
            var item = event.target.closest('[data-cp-staff-section-menu] [role="menuitem"]');
            if (!item) {
                return;
            }
            var panel = item.closest('[data-cp-staff-section-menu]');
            var items = Array.prototype.slice.call(panel.querySelectorAll('[role="menuitem"]'));
            var index = items.indexOf(item);
            var next = null;
            if ('ArrowDown' === event.key) {
                next = items[(index + 1) % items.length];
            } else if ('ArrowUp' === event.key) {
                next = items[(index - 1 + items.length) % items.length];
            }
            if (next) {
                event.preventDefault();
                next.focus({ preventScroll: true });
            }
        });

        document.addEventListener('keydown', function (event) {
            if ('Escape' === event.key) {
                closeStaffSectionMenus();
            }
        });

        if (staffModalElement) {
            ensureStaffModal();

            var modalSelect = staffModalElement.querySelector('[data-cp-staff-modal-select]');
            if (modalSelect) {
                modalSelect.addEventListener('click', function () {
                    if (!staffModalState) {
                        return;
                    }
                    var card = staffModalState.card;
                    openImagePicker(function (attachment) {
                        var idField = staffField(card, 'attachment_id');
                        if (idField) {
                            idField.value = String(attachment.id);
                            idField.setAttribute('data-preview-url', attachmentPreviewUrl(attachment, 'medium'));
                        }
                        refreshStaffCard(card);
                        syncStaffModalPreview();
                        markDirty();
                    });
                });
            }

            var modalRemove = staffModalElement.querySelector('[data-cp-staff-modal-remove]');
            if (modalRemove) {
                modalRemove.addEventListener('click', function () {
                    if (!staffModalState) {
                        return;
                    }
                    var card = staffModalState.card;
                    var idField = staffField(card, 'attachment_id');
                    if (idField) {
                        idField.value = '0';
                        idField.removeAttribute('data-preview-url');
                    }
                    refreshStaffCard(card);
                    syncStaffModalPreview();
                    markDirty();
                });
            }

            var modalSave = staffModalElement.querySelector('[data-cp-staff-modal-save]');
            if (modalSave) {
                modalSave.addEventListener('click', saveStaffModal);
            }

            staffModalElement.addEventListener('keydown', function (event) {
                if ('Enter' === event.key && event.target.matches('[data-cp-staff-modal-field="name"]')) {
                    event.preventDefault();
                    saveStaffModal();
                }
            });
        }

        /* ---- Staff drag reordering (within one section only) ---- */

        form.addEventListener('dragstart', function (event) {
            var card = event.target.closest('[data-cp-staff-person]');
            if (!card || 'true' !== card.getAttribute('draggable')) {
                return;
            }
            draggedStaffCard = card;
            card.classList.add('is-dragging');
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', '');
            }
        });

        form.addEventListener('dragover', function (event) {
            if (!draggedStaffCard) {
                return;
            }
            var target = event.target.closest('[data-cp-staff-person]');
            if (!target || target === draggedStaffCard || staffSectionOf(target) !== staffSectionOf(draggedStaffCard)) {
                return;
            }
            event.preventDefault();
            var rect = target.getBoundingClientRect();
            var before = (event.clientX - rect.left) < rect.width / 2;
            target.parentNode.insertBefore(draggedStaffCard, before ? target : target.nextSibling);
        });

        form.addEventListener('drop', function (event) {
            if (draggedStaffCard) {
                event.preventDefault();
            }
        });

        form.addEventListener('dragend', function () {
            if (!draggedStaffCard) {
                return;
            }
            var card = draggedStaffCard;
            draggedStaffCard = null;
            card.classList.remove('is-dragging');
            var section = staffSectionOf(card);
            if (section) {
                reflowStaffRows(section);
            }
            staffDraggedAt = Date.now();
            markDirty();
        });

        /* ---- Init existing staff sections ---- */

        form.querySelectorAll('[data-cp-staff-section]').forEach(function (section) {
            staffCardsIn(section).forEach(refreshStaffCard);
            reflowStaffRows(section);
            setStaffSectionEditing(section, false);
        });

        /* ---- Init existing blocks + dirty tracking + submit ---- */

        allBlocks().forEach(function (block) {
            initBlock(block);
            refreshDivider(block);
            refreshButtonPreview(block);
        });
        refreshBlocks();

        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);

        form.addEventListener('submit', function () {
            // Document-editor Pages serialize themselves from the Tiptap
            // document (serializeDocumentPage below), never from the block
            // canvas - which those Pages do not render.
            if (form.hasAttribute('data-cp-document-page')) {
                return;
            }
            serializeBlocks();
        });

        /* ------------------------------------------------------------------
         * Document-editor Pages: dedicated Page Content document (+ Staff Grid)
         *
         * Join the Publication and the Staff page are not edited as independent
         * Heading/Rich Text blocks. Their Page Content tab is one Tiptap
         * document (the same shared bundle Create Article uses). The Staff page
         * additionally has a standalone Staff Grid tab and section/profile
         * manager. On save the document is serialized back into the existing
         * block contract, so the frontend renderer and the stored
         * _cp_page_blocks data stay unchanged.
         * ---------------------------------------------------------------- */

        var documentMode = form.hasAttribute('data-cp-document-page');
        if (!documentMode) {
            return;
        }

        var hasStaffGrid = form.hasAttribute('data-cp-staff-page');

        var docMount = form.querySelector('[data-cp-content-document]');
        var docToolbar = form.querySelector('[data-cp-doc-toolbar]');
        var docFallback = form.querySelector('[data-cp-content-fallback]');
        var docInitialField = form.querySelector('[data-cp-content-initial]');
        var preservedField = form.querySelector('[data-cp-preserved-blocks]');
        var docEditor = null;
        var docFallbackEdited = false;

        function escapeDocText(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character];
            });
        }

        function initialDocumentHtml() {
            var source = document.getElementById('cp-page-content-json');
            if (!source) {
                return '';
            }
            try {
                return JSON.parse(source.textContent || '""') || '';
            } catch (error) {
                return '';
            }
        }

        function plainTextFromHtml(html) {
            var holder = document.createElement('div');
            holder.innerHTML = html || '';
            Array.prototype.forEach.call(holder.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote'), function (node) {
                node.appendChild(document.createTextNode('\n\n'));
            });
            return String(holder.textContent || '').replace(/\n{3,}/g, '\n\n').trim();
        }

        function enableDocFallback() {
            var alertEl = form.querySelector('[data-cp-editor-fallback]');
            if (alertEl) {
                alertEl.hidden = false;
            }
            var errorEl = form.querySelector('[data-cp-editor-error]');
            if (errorEl) {
                errorEl.hidden = true;
            }
            if (docToolbar) {
                docToolbar.hidden = true;
            }
            if (docMount) {
                docMount.hidden = true;
            }
            if (docFallback) {
                docFallback.value = plainTextFromHtml(initialDocumentHtml());
                docFallback.hidden = false;
            }
        }

        function docSizeValue() {
            var sizeInput = form.querySelector('[data-cp-doc-size]');
            var size = parseInt(sizeInput ? sizeInput.value : '', 10);
            return isFinite(size) ? Math.min(96, Math.max(8, size)) : 17;
        }

        function refreshDocToolbar() {
            if (!docEditor) {
                return;
            }
            var alignments = { alignLeft: 'left', alignCenter: 'center', alignRight: 'right' };
            docToolbar.querySelectorAll('[data-cp-doc-cmd]').forEach(function (button) {
                var command = button.getAttribute('data-cp-doc-cmd');
                if (['bold', 'italic', 'underline', 'bulletList', 'orderedList', 'blockquote'].indexOf(command) !== -1) {
                    var active = docEditor.isActive(command);
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-pressed', active ? 'true' : 'false');
                } else if (alignments[command]) {
                    var aligned = docEditor.isActive({ textAlign: alignments[command] });
                    button.classList.toggle('is-active', aligned);
                    button.setAttribute('aria-pressed', aligned ? 'true' : 'false');
                } else if ('undo' === command) {
                    button.disabled = !docEditor.can().undo();
                } else if ('redo' === command) {
                    button.disabled = !docEditor.can().redo();
                } else if ('unlink' === command) {
                    button.disabled = !docEditor.isActive('link');
                }
            });

            var blockSelect = form.querySelector('[data-cp-doc-block]');
            if (blockSelect) {
                var value = 'paragraph';
                [1, 2, 3, 4, 5, 6].forEach(function (level) {
                    if (docEditor.isActive('heading', { level: level })) {
                        value = String(level);
                    }
                });
                blockSelect.value = value;
            }

            var fontSelect = form.querySelector('[data-cp-doc-font]');
            if (fontSelect) {
                var fontValue = '';
                var attributes = docEditor.getAttributes('textStyle');
                if (attributes.fontFamily) {
                    fontValue = String(attributes.fontFamily).replace(/["']/g, '').replace(/\s*,\s*/g, ', ');
                }
                var matches = Array.prototype.some.call(fontSelect.options, function (option) {
                    return option.value === fontValue;
                });
                fontSelect.value = matches ? fontValue : '';
            }

            var sizeInput = form.querySelector('[data-cp-doc-size]');
            if (sizeInput && document.activeElement !== sizeInput) {
                var fontSize = docEditor.getAttributes('textStyle').fontSize;
                var numeric = parseInt(fontSize, 10);
                sizeInput.value = String(isFinite(numeric) ? numeric : 17);
            }
        }

        function runDocCommand(command) {
            if (!docEditor) {
                return;
            }
            var chain = docEditor.chain().focus();
            if ('bold' === command) {
                chain.toggleBold();
            } else if ('italic' === command) {
                chain.toggleItalic();
            } else if ('underline' === command) {
                chain.toggleUnderline();
            } else if ('bulletList' === command) {
                chain.toggleBulletList();
            } else if ('orderedList' === command) {
                chain.toggleOrderedList();
            } else if ('blockquote' === command) {
                chain.toggleBlockquote();
            } else if ('alignLeft' === command) {
                chain.setTextAlign('left');
            } else if ('alignCenter' === command) {
                chain.setTextAlign('center');
            } else if ('alignRight' === command) {
                chain.setTextAlign('right');
            } else if ('undo' === command) {
                chain.undo();
            } else if ('redo' === command) {
                chain.redo();
            } else if ('unlink' === command) {
                chain.extendMarkRange('link').unsetLink();
            }
            chain.run();
            refreshDocToolbar();
            markDirty();
        }

        function setDocFontSize(value) {
            if (!docEditor) {
                return;
            }
            var size = Math.min(96, Math.max(8, Math.round(Number(value)) || 17));
            docEditor.chain().focus().setFontSize(size + 'px').run();
            refreshDocToolbar();
            markDirty();
        }

        var docLinkPopover = form.querySelector('[data-cp-doc-link]');
        var docLinkInput = form.querySelector('[data-cp-doc-link-url]');
        var docLinkError = form.querySelector('[data-cp-doc-link-error]');

        function openDocLink() {
            if (!docLinkPopover || !docEditor) {
                return;
            }
            if (docLinkError) {
                docLinkError.hidden = true;
            }
            var attrs = docEditor.getAttributes('link');
            docLinkInput.value = attrs.href ? String(attrs.href) : '';
            docLinkPopover.hidden = false;
            docLinkInput.focus();
        }

        function closeDocLink() {
            if (docLinkPopover) {
                docLinkPopover.hidden = true;
            }
        }

        function applyDocLink() {
            if (!docEditor || !docLinkInput) {
                return;
            }
            var href = String(docLinkInput.value || '').trim();
            if (!/^(https?:\/\/|mailto:|\/)/i.test(href)) {
                if (docLinkError) {
                    docLinkError.hidden = false;
                }
                docLinkInput.focus();
                return;
            }
            docEditor.chain().focus().extendMarkRange('link').setLink({
                href: href,
                target: /^mailto:/i.test(href) ? null : '_blank'
            }).run();
            closeDocLink();
            refreshDocToolbar();
            markDirty();
        }

        function bindDocToolbar() {
            if (!docToolbar) {
                return;
            }
            docToolbar.querySelectorAll('[data-cp-doc-cmd]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var command = button.getAttribute('data-cp-doc-cmd');
                    if ('link' === command) {
                        openDocLink();
                        return;
                    }
                    runDocCommand(command);
                });
            });

            var blockSelect = form.querySelector('[data-cp-doc-block]');
            if (blockSelect) {
                blockSelect.addEventListener('change', function () {
                    if (!docEditor) {
                        return;
                    }
                    if ('paragraph' === blockSelect.value) {
                        docEditor.chain().focus().setParagraph().run();
                    } else {
                        docEditor.chain().focus().toggleHeading({ level: Number(blockSelect.value) }).run();
                    }
                    refreshDocToolbar();
                    markDirty();
                });
            }

            var fontSelect = form.querySelector('[data-cp-doc-font]');
            if (fontSelect) {
                fontSelect.addEventListener('change', function () {
                    if (!docEditor) {
                        return;
                    }
                    if (fontSelect.value) {
                        docEditor.chain().focus().setFontFamily(fontSelect.value).run();
                    } else {
                        docEditor.chain().focus().unsetFontFamily().run();
                    }
                    refreshDocToolbar();
                    markDirty();
                });
            }

            var sizeInput = form.querySelector('[data-cp-doc-size]');
            if (sizeInput) {
                sizeInput.addEventListener('change', function () {
                    setDocFontSize(sizeInput.value);
                });
            }
            form.querySelectorAll('[data-cp-doc-size-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    setDocFontSize(docSizeValue() + Number(button.getAttribute('data-cp-doc-size-step')));
                });
            });

            var applyButton = form.querySelector('[data-cp-doc-link-apply]');
            if (applyButton) {
                applyButton.addEventListener('click', applyDocLink);
            }
            var cancelButton = form.querySelector('[data-cp-doc-link-cancel]');
            if (cancelButton) {
                cancelButton.addEventListener('click', closeDocLink);
            }
            if (docLinkInput) {
                docLinkInput.addEventListener('keydown', function (event) {
                    if ('Enter' === event.key) {
                        event.preventDefault();
                        applyDocLink();
                    } else if ('Escape' === event.key) {
                        event.preventDefault();
                        closeDocLink();
                    }
                });
            }
        }

        function initDocumentEditor() {
            if (!docMount) {
                return;
            }
            if (docFallback) {
                docFallback.addEventListener('input', function () {
                    docFallbackEdited = true;
                });
            }
            if (!window.CPCreateEditor || 'function' !== typeof window.CPCreateEditor.create) {
                enableDocFallback();
                return;
            }
            try {
                docEditor = window.CPCreateEditor.create({
                    element: docMount,
                    content: initialDocumentHtml(),
                    placeholder: 'Write the page content...',
                    label: 'Page content',
                    onUpdate: function () {
                        refreshDocToolbar();
                        markDirty();
                    },
                    onSelectionUpdate: refreshDocToolbar
                });
            } catch (error) {
                docEditor = null;
                enableDocFallback();
                if (window.console && window.console.error) {
                    window.console.error('Page content editor failed to start.', error);
                }
                return;
            }
            if (!docEditor) {
                enableDocFallback();
                return;
            }
            docMount.hidden = false;
            if (docToolbar) {
                docToolbar.hidden = false;
            }
            if (docFallback) {
                docFallback.hidden = true;
            }
            bindDocToolbar();
            refreshDocToolbar();
        }

        /* Converts the Tiptap document into the existing block contract:
           top-level headings become heading blocks, every other run of
           top-level block HTML becomes one rich-text block. */
        function documentHtmlToBlocks(html) {
            var holder = document.createElement('div');
            holder.innerHTML = html || '';
            var blocks = [];
            var buffer = '';

            function flush() {
                if (buffer.trim()) {
                    blocks.push({ type: 'richtext', content: buffer.trim() });
                    buffer = '';
                }
            }

            Array.prototype.forEach.call(holder.childNodes, function (node) {
                if (3 === node.nodeType) {
                    if (node.textContent.trim()) {
                        buffer += escapeDocText(node.textContent);
                    }
                    return;
                }
                if (1 !== node.nodeType) {
                    return;
                }
                var tag = node.tagName.toLowerCase();

                // A Tiptap image node serializes as an image block (with its
                // alignment, layout and drag-resized width), not as rich text.
                if (node.getAttribute && 'image' === node.getAttribute('data-cp-block')) {
                    flush();
                    var imageAttrs = {
                        source: node.getAttribute('data-source') || 'media',
                        attachment_id: parseInt(node.getAttribute('data-attachment-id') || '0', 10) || 0,
                        url: node.getAttribute('data-url') || '',
                        alt: node.getAttribute('data-alt') || '',
                        caption: node.getAttribute('data-caption') || '',
                        align: node.getAttribute('data-align') || '',
                        layout: node.getAttribute('data-layout') || '',
                        width: parseInt(node.getAttribute('data-width') || '0', 10) || 0
                    };
                    blocks.push({
                        type: 'image',
                        source: 'url' === imageAttrs.source ? 'url' : 'media',
                        attachment_id: imageAttrs.attachment_id,
                        url: imageAttrs.url,
                        alt: imageAttrs.alt,
                        caption: imageAttrs.caption,
                        align: ['left', 'center', 'right'].indexOf(imageAttrs.align) !== -1 ? imageAttrs.align : '',
                        layout: ['inline', 'wrap', 'break'].indexOf(imageAttrs.layout) !== -1 ? imageAttrs.layout : '',
                        width: imageAttrs.width
                    });
                    return;
                }

                // A horizontal rule in the document is the existing Divider
                // block, kept at its position in the reading order.
                if ('hr' === tag) {
                    flush();
                    blocks.push({ type: 'divider', size: 'medium' });
                    return;
                }
                if (/^h[1-6]$/.test(tag)) {
                    flush();
                    if (!node.textContent.trim() && !node.querySelector('img')) {
                        return;
                    }
                    var heading = {
                        type: 'heading',
                        level: parseInt(tag.charAt(1), 10),
                        content: node.innerHTML.trim()
                    };
                    var align = node.style && node.style.textAlign ? node.style.textAlign.toLowerCase() : '';
                    if (['left', 'center', 'right'].indexOf(align) !== -1) {
                        heading.align = align;
                    }
                    blocks.push(heading);
                    return;
                }
                // Empty paragraphs are layout noise, not content - skipping
                // them keeps the save from failing on a blank rich-text block.
                if (!node.textContent.trim() && !node.querySelector('img, hr, table')) {
                    return;
                }
                buffer += node.outerHTML;
            });
            flush();
            return blocks;
        }

        function fallbackDocumentHtml() {
            if (!docFallback) {
                return '';
            }
            if (!docFallbackEdited && docInitialField) {
                return docInitialField.value || '';
            }
            return String(docFallback.value || '')
                .split(/\n{2,}/)
                .map(function (chunk) {
                    return chunk.trim();
                })
                .filter(Boolean)
                .map(function (chunk) {
                    return '<p>' + escapeDocText(chunk).replace(/\n/g, '<br>') + '</p>';
                })
                .join('');
        }

        function currentDocumentHtml() {
            if (docEditor) {
                return docEditor.getHTML();
            }
            return fallbackDocumentHtml();
        }

        function readStaffSections() {
            var sections = [];
            form.querySelectorAll('[data-cp-staff-section]').forEach(function (section) {
                sections.push({ name: section.getAttribute('data-cp-staff-group') || 'Staff' });
            });
            return sections;
        }

        function readStaffPeople() {
            var people = [];
            form.querySelectorAll('[data-cp-staff-section]').forEach(function (section) {
                var group = section.getAttribute('data-cp-staff-group') || 'Staff';
                section.querySelectorAll('[data-cp-staff-person]').forEach(function (card) {
                    var person = {};
                    card.querySelectorAll('[data-cp-staff-field]').forEach(function (field) {
                        person[field.getAttribute('data-cp-staff-field')] = field.value;
                    });
                    person.group = group;
                    var idField = card.querySelector('[data-cp-staff-field="attachment_id"]');
                    if (idField && idField.getAttribute('data-preview-url')) {
                        person._previewUrl = idField.getAttribute('data-preview-url');
                    }
                    people.push(person);
                });
            });
            return people;
        }

        function serializeDocumentPage() {
            var blocks = documentHtmlToBlocks(currentDocumentHtml());
            if (hasStaffGrid) {
                blocks.push({ type: 'staff_grid', sections: readStaffSections(), people: readStaffPeople() });
            }

            var preserved = [];
            try {
                preserved = JSON.parse(preservedField ? preservedField.value : '[]') || [];
            } catch (error) {
                preserved = [];
            }
            if (Array.isArray(preserved)) {
                // The preserved Button / CTA stays in its own card in the Page
                // Content tab (the document cannot represent it), so apply any
                // edits made there before the page is serialized.
                form.querySelectorAll('[data-cp-preserved-block]').forEach(function (card) {
                    var index = parseInt(card.getAttribute('data-cp-preserved-index'), 10);
                    if (isNaN(index) || !preserved[index]) {
                        return;
                    }
                    card.querySelectorAll('[data-cp-preserved-field]').forEach(function (field) {
                        preserved[index][field.getAttribute('data-cp-preserved-field')] = field.value;
                    });
                });
                blocks = blocks.concat(preserved);
            }

            blocksField.value = JSON.stringify(blocks);
        }

        /* ---- Add Section ---- */

        var sectionModalElement = document.getElementById('cp-staff-section-modal');
        var sectionModal = sectionModalElement && window.bootstrap && window.bootstrap.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(sectionModalElement)
            : null;

        function openSectionModal() {
            if (!sectionModalElement || !sectionModal) {
                return;
            }
            var nameInput = sectionModalElement.querySelector('[data-cp-staff-section-name]');
            var errorEl = sectionModalElement.querySelector('[data-cp-staff-section-error]');
            if (nameInput) {
                nameInput.value = '';
            }
            if (errorEl) {
                errorEl.hidden = true;
            }
            sectionModal.show();
            window.setTimeout(function () {
                if (nameInput) {
                    nameInput.focus();
                }
            }, 200);
        }

        function addStaffSection() {
            if (!sectionModalElement) {
                return;
            }
            var nameInput = sectionModalElement.querySelector('[data-cp-staff-section-name]');
            var errorEl = sectionModalElement.querySelector('[data-cp-staff-section-error]');
            var name = nameInput ? nameInput.value.trim() : '';
            var duplicate = Array.prototype.some.call(form.querySelectorAll('[data-cp-staff-section]'), function (section) {
                return (section.getAttribute('data-cp-staff-group') || '').toLowerCase() === name.toLowerCase();
            });
            if (!name || duplicate) {
                if (errorEl) {
                    errorEl.hidden = false;
                }
                if (nameInput) {
                    nameInput.focus();
                }
                return;
            }

            var template = document.querySelector('template[data-cp-staff-section-template]');
            var editor = form.querySelector('[data-cp-staff-editor]');
            if (!template || !editor) {
                return;
            }
            var holder = document.createElement('div');
            holder.innerHTML = template.innerHTML;
            var section = holder.querySelector('[data-cp-staff-section]');
            if (!section) {
                return;
            }
            section.setAttribute('data-cp-staff-group', name);
            var title = section.querySelector('h4');
            if (title) {
                title.textContent = name;
            }
            var menu = section.querySelector('[data-cp-staff-section-menu]');
            if (menu) {
                menu.setAttribute('aria-label', 'Options for ' + name);
            }
            var panel = section.querySelector('[data-cp-staff-section-menu-panel]');
            if (panel) {
                panel.hidden = true;
            }
            var empty = form.querySelector('[data-cp-staff-empty]');
            if (empty) {
                empty.hidden = true;
            }
            editor.appendChild(section);
            reflowStaffRows(section);
            updateStaffCounts();
            markDirty();
            section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            sectionModal.hide();
            if (menu) {
                menu.focus({ preventScroll: true });
            }
        }

        if (sectionModalElement) {
            var createSectionButton = sectionModalElement.querySelector('[data-cp-staff-section-create]');
            if (createSectionButton) {
                createSectionButton.addEventListener('click', addStaffSection);
            }
            var sectionNameInput = sectionModalElement.querySelector('[data-cp-staff-section-name]');
            if (sectionNameInput) {
                sectionNameInput.addEventListener('keydown', function (event) {
                    if ('Enter' === event.key) {
                        event.preventDefault();
                        addStaffSection();
                    }
                });
            }
        }

        /* ---- Rearrange Staff Sections modal (whole sections) ---- */

        var rearrangeSectionsModalElement = document.getElementById('cp-staff-rearrange-sections-modal');
        var rearrangeSectionsModal = rearrangeSectionsModalElement && window.bootstrap && window.bootstrap.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(rearrangeSectionsModalElement)
            : null;
        var rearrangeSectionsList = rearrangeSectionsModalElement ? rearrangeSectionsModalElement.querySelector('[data-cp-staff-rearrange-list]') : null;
        var rearrangeSectionsEmpty = rearrangeSectionsModalElement ? rearrangeSectionsModalElement.querySelector('[data-cp-staff-rearrange-empty]') : null;
        var rearrangeSectionsApply = rearrangeSectionsModalElement ? rearrangeSectionsModalElement.querySelector('[data-cp-staff-rearrange-apply]') : null;
        var pendingSectionOrder = [];
        var draggedSection = null;

        function movePendingSection(fromIndex, toIndex) {
            if (toIndex < 0 || toIndex >= pendingSectionOrder.length || fromIndex === toIndex) {
                return;
            }
            var moved = pendingSectionOrder.splice(fromIndex, 1)[0];
            pendingSectionOrder.splice(toIndex, 0, moved);
            renderRearrangeSectionsList();
        }

        function renderRearrangeSectionsList() {
            if (!rearrangeSectionsList) {
                return;
            }
            rearrangeSectionsList.innerHTML = '';
            if (!pendingSectionOrder.length) {
                if (rearrangeSectionsEmpty) {
                    rearrangeSectionsEmpty.hidden = false;
                }
                return;
            }
            if (rearrangeSectionsEmpty) {
                rearrangeSectionsEmpty.hidden = true;
            }
            pendingSectionOrder.forEach(function (section, index) {
                var name = section.getAttribute('data-cp-staff-group') || 'Staff';
                var item = document.createElement('li');
                item.className = 'cp-menu-editor-item';
                item.draggable = true;
                item.setAttribute('data-section-index', String(index));

                var handle = document.createElement('span');
                handle.className = 'cp-menu-editor-drag-handle';
                handle.setAttribute('aria-hidden', 'true');
                handle.innerHTML = '<i class="bi bi-grip-vertical"></i>';

                var label = document.createElement('span');
                label.className = 'cp-menu-editor-item-name';
                label.textContent = name;

                var count = document.createElement('span');
                count.className = 'cp-menu-editor-item-badge';
                count.textContent = staffCardsIn(section).length + ' profiles';

                var controls = document.createElement('span');
                controls.className = 'cp-menu-editor-item-controls';

                var upButton = document.createElement('button');
                upButton.type = 'button';
                upButton.className = 'cp-menu-editor-move-btn';
                upButton.setAttribute('aria-label', 'Move ' + name + ' up');
                upButton.innerHTML = '<i class="bi bi-arrow-up" aria-hidden="true"></i>';
                upButton.disabled = 0 === index;
                upButton.addEventListener('click', function () {
                    movePendingSection(index, index - 1);
                });

                var downButton = document.createElement('button');
                downButton.type = 'button';
                downButton.className = 'cp-menu-editor-move-btn';
                downButton.setAttribute('aria-label', 'Move ' + name + ' down');
                downButton.innerHTML = '<i class="bi bi-arrow-down" aria-hidden="true"></i>';
                downButton.disabled = index === pendingSectionOrder.length - 1;
                downButton.addEventListener('click', function () {
                    movePendingSection(index, index + 1);
                });

                controls.appendChild(upButton);
                controls.appendChild(downButton);

                item.appendChild(handle);
                item.appendChild(label);
                item.appendChild(count);
                item.appendChild(controls);

                item.addEventListener('dragstart', function () {
                    draggedSection = section;
                    item.classList.add('is-dragging');
                });
                item.addEventListener('dragend', function () {
                    draggedSection = null;
                    item.classList.remove('is-dragging');
                    rearrangeSectionsList.querySelectorAll('.drag-over').forEach(function (el) {
                        el.classList.remove('drag-over');
                    });
                });
                item.addEventListener('dragover', function (event) {
                    event.preventDefault();
                    item.classList.add('drag-over');
                });
                item.addEventListener('dragleave', function () {
                    item.classList.remove('drag-over');
                });
                item.addEventListener('drop', function (event) {
                    event.preventDefault();
                    item.classList.remove('drag-over');
                    if (!draggedSection || draggedSection === section) {
                        return;
                    }
                    var fromIndex = pendingSectionOrder.indexOf(draggedSection);
                    var toIndex = pendingSectionOrder.indexOf(section);
                    if (fromIndex > -1 && toIndex > -1) {
                        movePendingSection(fromIndex, toIndex);
                    }
                });

                rearrangeSectionsList.appendChild(item);
            });
        }

        function populateRearrangeSectionsModal() {
            pendingSectionOrder = Array.prototype.slice.call(form.querySelectorAll('[data-cp-staff-section]'));
            renderRearrangeSectionsList();
        }

        function applyRearrangeSectionsOrder() {
            var editor = form.querySelector('[data-cp-staff-editor]');
            if (!editor) {
                if (rearrangeSectionsModal) {
                    rearrangeSectionsModal.hide();
                }
                return;
            }
            // Re-parent the actual section elements so each section keeps its
            // cards and internal order; never rebuild from names.
            pendingSectionOrder.forEach(function (section) {
                editor.appendChild(section);
            });
            updateStaffCounts();
            markDirty();
            if (rearrangeSectionsModal) {
                rearrangeSectionsModal.hide();
            }
        }

        if (rearrangeSectionsModalElement) {
            rearrangeSectionsModalElement.addEventListener('show.bs.modal', populateRearrangeSectionsModal);
            rearrangeSectionsModalElement.addEventListener('hidden.bs.modal', function () {
                pendingSectionOrder = [];
                if (rearrangeSectionsList) {
                    rearrangeSectionsList.innerHTML = '';
                }
            });
            if (rearrangeSectionsApply) {
                rearrangeSectionsApply.addEventListener('click', applyRearrangeSectionsOrder);
            }
        }

        /* ---- Staff tab interactions (sections, profiles, add section) ---- */

        form.addEventListener('click', function (event) {
            if (event.target.closest('[data-cp-add-section]')) {
                openSectionModal();
                return;
            }
            var block = event.target.closest('[data-cp-staff-block]');
            if (!block || !event.target.closest('[data-cp-staff-section]')) {
                return;
            }
            var mutating = event.target.closest('[data-cp-staff-add-profile], [data-cp-staff-section-delete], [data-cp-staff-delete-card], [data-cp-staff-move-left], [data-cp-staff-move-right], [data-cp-staff-section-rearrange]');
            if (handleStaffClick(event, block)) {
                updateStaffCounts();
                if (mutating) {
                    markDirty();
                }
            }
        });

        document.addEventListener('pointerdown', function (event) {
            if (docLinkPopover && !docLinkPopover.hidden && !docLinkPopover.contains(event.target) && !event.target.closest('[data-cp-doc-cmd="link"]')) {
                closeDocLink();
            }
        });

        initDocumentEditor();
        updateStaffCounts();

        form.addEventListener('submit', function () {
            serializeDocumentPage();
        });
    });
}());
