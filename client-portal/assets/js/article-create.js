/**
 * Shared Create/Edit Article workspace.
 *
 * Loaded on both cp-article-create and cp-article-edit, so authors get the
 * same document editor in either mode. The Edit mode preloads the stored
 * Article blocks as editor HTML (see cp_article_blocks_to_editor_html()).
 *
 * The server-side contract is untouched: this script fills the existing
 * #cp-article-blocks hidden input with the same block JSON the article
 * builder submits, then lets the normal form POST run.
 */
(function () {
    'use strict';


    document.addEventListener('DOMContentLoaded', function () {
        var root = document.querySelector('[data-cp-create-root]');
        if (!root) {
            return;
        }

        var form = root.querySelector('#cp-create-article-form');
        var hiddenBlocks = root.querySelector('#cp-article-blocks');
        var draftInput = root.querySelector('[data-cp-doc-draft]');
        var saveButton = root.querySelector('[data-cp-save-button]');
        var saveLabel = root.querySelector('[data-cp-save-label]');
        var saveState = root.querySelector('[data-cp-save-state]');
        var statusSelect = root.querySelector('[data-cp-status]');
        var titleInput = root.querySelector('#cp-builder-title');
        var excerptInput = root.querySelector('#cp-builder-excerpt');
        var excerptCount = root.querySelector('[data-cp-excerpt-count]');
        var editorError = root.querySelector('[data-cp-editor-error]');
        var heroField = root.querySelector('[data-cp-hero-image]');
        var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-cp-tab]'));
        var panels = Array.prototype.slice.call(root.querySelectorAll('[data-cp-panel]'));
        var confirmElement = root.querySelector('#cp-confirm-article-modal');
        var confirmModal = window.bootstrap && confirmElement ? window.bootstrap.Modal.getOrCreateInstance(confirmElement) : null;
        var authorDisplayText = root.querySelector('[data-cp-author-display-text]');
        var authorDisplayInput = root.querySelector('[data-cp-author-display]');
        var authorMode = root.querySelector('[data-cp-author-mode]');
        var authorUserId = root.querySelector('[data-cp-author-user-id]');
        var authorCustom = root.querySelector('[data-cp-author-custom]');
        var authorHelp = root.querySelector('[data-cp-author-help]');
        var authorAvatar = root.querySelector('.cp-author-avatar');
        var authorAvatarOriginal = authorAvatar ? authorAvatar.innerHTML : '';
        var homepageFeatureInput = root.querySelector('[data-cp-homepage-feature]');
        var editorMount = root.querySelector('[data-cp-editor]');
        var toolbar = root.querySelector('[data-cp-toolbar]');
        var fallbackAlert = root.querySelector('[data-cp-editor-fallback]');
        var restoreBanner = root.querySelector('[data-cp-restore-banner]');
        var discardRestore = root.querySelector('[data-cp-discard-restore]');
        var editor = null;
        var confirmed = false;
        var saving = false;
        var editorMode = 'edit' === root.getAttribute('data-cp-mode') ? 'edit' : 'create';
        var editorArticleId = Number(root.getAttribute('data-cp-article-id') || 0);
        var editorArticleModified = root.getAttribute('data-cp-article-modified') || '';
        var draftStorageKey = 'cp-article-draft';

        function element(tag, className, text) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            if (typeof text === 'string') {
                node.textContent = text;
            }
            return node;
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function (character) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character];
            });
        }

        function stripHtml(html) {
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html || '';
            return (wrapper.textContent || '').replace(/\s+/g, ' ').trim();
        }

        /* ------------------------------------------------------------------
         * Tabs
         * ---------------------------------------------------------------- */
        function showTab(name, moveFocus) {
            tabs.forEach(function (tab) {
                var active = tab.getAttribute('data-cp-tab') === name;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                if (active) {
                    tab.removeAttribute('tabindex');
                } else {
                    tab.setAttribute('tabindex', '-1');
                }
                if (active && moveFocus) {
                    tab.focus();
                }
            });
            panels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-cp-panel') !== name;
            });
            // The image toolbar belongs to the document canvas only.
            if (imageToolbar && 'write' !== name) {
                imageToolbar.hidden = true;
            }
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () {
                showTab(tab.getAttribute('data-cp-tab'), false);
            });
            tab.addEventListener('keydown', function (event) {
                var direction = 'ArrowRight' === event.key ? 1 : ('ArrowLeft' === event.key ? -1 : 0);
                if (!direction) {
                    return;
                }
                event.preventDefault();
                var next = tabs[(index + direction + tabs.length) % tabs.length];
                showTab(next.getAttribute('data-cp-tab'), true);
            });
        });

        /* ------------------------------------------------------------------
         * Save state + primary action label
         * ---------------------------------------------------------------- */
        function setSaveState(state, text) {
            if (!saveState) {
                return;
            }
            saveState.setAttribute('data-state', state);
            saveState.textContent = text;
        }

        function markDirty() {
            if (saving) {
                return;
            }
            updateSaveLabel();
            setSaveState('dirty', 'Unsaved changes');
        }

        function updateSaveLabel() {
            if (!saveLabel || !statusSelect) {
                return;
            }
            var status = statusSelect.value;
            if ('publish' === status) {
                saveLabel.textContent = 'edit' === editorMode ? 'Update Article' : 'Publish Article';
            } else if ('pending' === status) {
                saveLabel.textContent = 'Submit for Review';
            } else {
                saveLabel.textContent = 'edit' === editorMode ? 'Save Changes' : 'Save Draft';
            }
        }

        function setSaving(isSaving) {
            saving = isSaving;
            if (!saveButton) {
                return;
            }
            saveButton.setAttribute('aria-busy', isSaving ? 'true' : 'false');
            saveButton.classList.toggle('is-disabled', isSaving);
            saveButton.disabled = false;
        }

        root.addEventListener('input', markDirty);
        root.addEventListener('change', markDirty);
        if (statusSelect) {
            statusSelect.addEventListener('change', updateSaveLabel);
        }

        /* ------------------------------------------------------------------
         * Details helpers
         * ---------------------------------------------------------------- */
        function updateExcerptCount() {
            if (!excerptCount || !excerptInput) {
                return;
            }
            var length = excerptInput.value.trim().length;
            excerptCount.textContent = 0 === length ? '0 characters' : length + ' characters';
        }

        if (excerptInput) {
            excerptInput.addEventListener('input', updateExcerptCount);
        }
        updateExcerptCount();

        function clearFieldErrors() {
            Array.prototype.forEach.call(root.querySelectorAll('.cp-input.is-invalid'), function (input) {
                input.classList.remove('is-invalid');
                input.removeAttribute('aria-invalid');
            });
            Array.prototype.forEach.call(root.querySelectorAll('[data-cp-error-for]'), function (message) {
                message.hidden = true;
            });
            if (editorError) {
                editorError.hidden = true;
                editorError.textContent = '';
            }
        }

        function showFieldError(field, message) {
            var target = root.querySelector('[data-cp-error-for="' + field + '"]');
            if (target) {
                if (message) {
                    target.textContent = message;
                }
                target.hidden = false;
            }
            if ('blocks' === field) {
                if (editorError) {
                    editorError.textContent = message || 'Write the article body before saving.';
                    editorError.hidden = false;
                }
                return;
            }
            if ('hero' === field) {
                if (!message && target) {
                    target.textContent = 'Check the hero image selection before saving.';
                }
                var urlPanel = heroField ? heroField.querySelector('[data-cp-hero-url]') : null;
                if (urlPanel && 'url' === heroSource()) {
                    urlPanel.classList.add('is-invalid');
                    urlPanel.setAttribute('aria-invalid', 'true');
                    urlPanel.focus();
                }
                return;
            }
            var input = 'title' === field ? titleInput : root.querySelector('[name="' + field + '"]');
            if (input) {
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
                input.focus();
            }
        }

        /* ------------------------------------------------------------------
         * Hero image
         * ---------------------------------------------------------------- */
        function heroSource() {
            var checked = heroField ? heroField.querySelector('[data-cp-hero-source]:checked') : null;
            return checked ? checked.value : 'none';
        }

        function setHeroPreview(url) {
            if (!heroField) {
                return;
            }
            var preview = heroField.querySelector('[data-cp-hero-preview]');
            var empty = heroField.querySelector('[data-cp-hero-empty]');
            if (!preview) {
                return;
            }
            preview.textContent = '';
            if (!url) {
                preview.hidden = true;
                if (empty) {
                    empty.hidden = false;
                }
                return;
            }
            var image = element('img');
            image.alt = '';
            image.addEventListener('error', function () {
                preview.textContent = '';
                preview.hidden = true;
                if (empty) {
                    empty.hidden = false;
                }
            });
            image.src = url;
            preview.appendChild(image);
            preview.hidden = false;
            if (empty) {
                empty.hidden = true;
            }
        }

        function refreshHeroControls() {
            if (!heroField) {
                return;
            }
            var source = heroSource();
            var attachmentId = Number(heroField.querySelector('[data-cp-hero-attachment]').value || 0);
            var media = heroField.querySelector('[data-cp-hero-media]');
            var urlPanel = heroField.querySelector('[data-cp-hero-url-panel]');
            var removeButton = heroField.querySelector('[data-cp-hero-remove]');
            var selectLabel = heroField.querySelector('[data-cp-hero-select-label]');

            if (media) {
                media.hidden = 'media' !== source;
            }
            if (urlPanel) {
                urlPanel.hidden = 'url' !== source;
            }
            if (removeButton) {
                removeButton.hidden = 'none' === source;
            }
            if (selectLabel) {
                selectLabel.textContent = attachmentId > 0 ? 'Replace image' : 'Select image';
            }

            if ('none' === source) {
                heroField.querySelector('[data-cp-hero-attachment]').value = '0';
                var urlInput = heroField.querySelector('[data-cp-hero-url]');
                if (urlInput) {
                    urlInput.value = '';
                }
                setHeroPreview('');
                return;
            }

            if ('url' === source) {
                var urlValue = heroField.querySelector('[data-cp-hero-url]');
                setHeroPreview(urlValue && /^https?:\/\//i.test(urlValue.value.trim()) ? urlValue.value.trim() : '');
            }
        }

        if (heroField) {
            heroField.addEventListener('change', function (event) {
                if (event.target.matches('[data-cp-hero-source]')) {
                    if ('media' !== event.target.value) {
                        heroField.querySelector('[data-cp-hero-attachment]').value = '0';
                    }
                    refreshHeroControls();
                }
                if (event.target.matches('[data-cp-hero-url]')) {
                    setHeroPreview(event.target.value.trim());
                    event.target.classList.remove('is-invalid');
                    event.target.removeAttribute('aria-invalid');
                    var heroError = root.querySelector('[data-cp-error-for="hero"]');
                    if (heroError) {
                        heroError.hidden = true;
                    }
                }
            });

            var heroSelect = heroField.querySelector('[data-cp-hero-select]');
            if (heroSelect) {
                heroSelect.addEventListener('click', function () {
                    if (!window.wp || !window.wp.media) {
                        showFieldError('hero', 'The Media Library is unavailable on this page. Reload the page and try again.');
                        return;
                    }
                    var frame = window.wp.media({
                        title: 'Select Hero Image',
                        button: { text: 'Use as hero image' },
                        library: { type: 'image', cp_exclude_profile: 1 },
                        multiple: false
                    });
                    frame.on('select', function () {
                        var attachment = frame.state().get('selection').first().toJSON();
                        heroField.querySelector('[data-cp-hero-attachment]').value = String(attachment.id);
                        var mediaRadio = heroField.querySelector('[data-cp-hero-source][value="media"]');
                        if (mediaRadio) {
                            mediaRadio.checked = true;
                        }
                        var previewUrl = attachment.sizes && attachment.sizes.medium_large ? attachment.sizes.medium_large.url : attachment.url;
                        setHeroPreview(previewUrl);
                        refreshHeroControls();
                        markDirty();
                    });
                    frame.open();
                });
            }

            var heroRemove = heroField.querySelector('[data-cp-hero-remove]');
            if (heroRemove) {
                heroRemove.addEventListener('click', function () {
                    var noneRadio = heroField.querySelector('[data-cp-hero-source][value="none"]');
                    if (noneRadio) {
                        noneRadio.checked = true;
                    }
                    refreshHeroControls();
                    markDirty();
                });
            }

            refreshHeroControls();
        }

        if (homepageFeatureInput) {
            homepageFeatureInput.addEventListener('change', function () {
                homepageFeatureInput.setAttribute('aria-checked', homepageFeatureInput.checked ? 'true' : 'false');
            });
        }

        /* ------------------------------------------------------------------
         * Author selection (capability-gated server-side as before)
         * ---------------------------------------------------------------- */
        var authorChoiceElement = root.querySelector('#cp-author-choice-modal');
        var authorAccountsElement = root.querySelector('#cp-author-accounts-modal');
        var authorCustomElement = root.querySelector('#cp-author-custom-modal');
        var authorConfirmElement = root.querySelector('#cp-author-confirm-modal');
        var authorChoiceModal = window.bootstrap && authorChoiceElement ? window.bootstrap.Modal.getOrCreateInstance(authorChoiceElement) : null;
        var authorAccountsModal = window.bootstrap && authorAccountsElement ? window.bootstrap.Modal.getOrCreateInstance(authorAccountsElement) : null;
        var authorCustomModal = window.bootstrap && authorCustomElement ? window.bootstrap.Modal.getOrCreateInstance(authorCustomElement) : null;
        var authorConfirmModal = window.bootstrap && authorConfirmElement ? window.bootstrap.Modal.getOrCreateInstance(authorConfirmElement) : null;
        var pendingAuthor = null;

        function applyAuthorName(name, mode) {
            if (authorDisplayInput) {
                authorDisplayInput.value = name;
            }
            if (authorDisplayText) {
                authorDisplayText.textContent = name;
            }
            if (authorHelp) {
                authorHelp.textContent = 'custom' === mode ? 'Typed author name' : 'Linked to a portal author profile';
            }
            if (authorAvatar) {
                if ('custom' === mode) {
                    authorAvatar.innerHTML = '<i class="bi bi-person"></i>';
                } else {
                    authorAvatar.innerHTML = authorAvatarOriginal;
                }
            }
        }

        function showModalAfterHidden(currentElement, currentModal, nextModal) {
            if (!nextModal) {
                return;
            }
            if (!currentElement || !currentModal) {
                nextModal.show();
                return;
            }
            currentElement.addEventListener('hidden.bs.modal', function handler() {
                currentElement.removeEventListener('hidden.bs.modal', handler);
                nextModal.show();
            });
            currentModal.hide();
        }

        function prepareAuthorConfirmation(author) {
            if (!authorConfirmElement || !authorConfirmModal) {
                return;
            }
            pendingAuthor = author;
            authorConfirmElement.querySelector('[data-cp-author-confirm-type]').textContent = 'custom' === author.mode ? 'Typed author' : 'Portal author';
            authorConfirmElement.querySelector('[data-cp-author-confirm-name]').textContent = author.name;
            var roleRow = authorConfirmElement.querySelector('[data-cp-author-confirm-role-row]');
            var roleValue = authorConfirmElement.querySelector('[data-cp-author-confirm-role]');
            var warning = authorConfirmElement.querySelector('[data-cp-author-confirm-warning]');
            if (roleRow) {
                roleRow.hidden = 'account' !== author.mode;
            }
            if (roleValue) {
                roleValue.textContent = author.role || '';
            }
            if (warning) {
                warning.hidden = 'custom' !== author.mode;
            }
        }

        var authorEditButton = root.querySelector('[data-cp-author-edit]');
        if (authorEditButton && authorChoiceModal) {
            authorEditButton.addEventListener('click', function () {
                authorChoiceModal.show();
            });
        }

        if (authorChoiceElement) {
            var openAccounts = authorChoiceElement.querySelector('[data-cp-author-open-accounts]');
            var openCustom = authorChoiceElement.querySelector('[data-cp-author-open-custom]');

            if (openAccounts) {
                openAccounts.addEventListener('click', function () {
                    showModalAfterHidden(authorChoiceElement, authorChoiceModal, authorAccountsModal);
                });
            }
            if (openCustom) {
                openCustom.addEventListener('click', function () {
                    var input = authorCustomElement ? authorCustomElement.querySelector('[data-cp-author-custom-input]') : null;
                    if (input) {
                        input.value = 'custom' === authorMode.value ? authorCustom.value : authorDisplayInput.value;
                        input.classList.remove('is-invalid');
                    }
                    showModalAfterHidden(authorChoiceElement, authorChoiceModal, authorCustomModal);
                });
            }
        }

        if (authorAccountsElement) {
            authorAccountsElement.addEventListener('click', function (event) {
                var selectButton = event.target.closest('[data-cp-author-select-account]');
                if (!selectButton) {
                    return;
                }
                prepareAuthorConfirmation({
                    mode: 'account',
                    userId: selectButton.getAttribute('data-author-id') || '',
                    name: selectButton.getAttribute('data-author-name') || '',
                    role: selectButton.getAttribute('data-author-role') || ''
                });
                showModalAfterHidden(authorAccountsElement, authorAccountsModal, authorConfirmModal);
            });
        }

        if (authorCustomElement) {
            var customInput = authorCustomElement.querySelector('[data-cp-author-custom-input]');
            var customReview = authorCustomElement.querySelector('[data-cp-author-review-custom]');
            var customError = authorCustomElement.querySelector('[data-cp-author-custom-error]');

            if (customInput) {
                customInput.addEventListener('input', function () {
                    customInput.classList.remove('is-invalid');
                    if (customError) {
                        customError.hidden = true;
                    }
                });
            }
            if (customReview) {
                customReview.addEventListener('click', function () {
                    var customName = customInput ? customInput.value.trim().replace(/\s+/g, ' ') : '';
                    if (!customName) {
                        if (customInput) {
                            customInput.classList.add('is-invalid');
                            customInput.focus();
                        }
                        if (customError) {
                            customError.hidden = false;
                        }
                        return;
                    }
                    prepareAuthorConfirmation({
                        mode: 'custom',
                        userId: authorUserId ? authorUserId.value : '',
                        name: customName,
                        role: ''
                    });
                    showModalAfterHidden(authorCustomElement, authorCustomModal, authorConfirmModal);
                });
            }
        }

        if (authorConfirmElement) {
            var applyAuthor = authorConfirmElement.querySelector('[data-cp-author-confirm-apply]');
            if (applyAuthor) {
                applyAuthor.addEventListener('click', function () {
                    if (!pendingAuthor || !authorMode || !authorUserId || !authorCustom) {
                        return;
                    }
                    authorMode.value = pendingAuthor.mode;
                    if ('account' === pendingAuthor.mode) {
                        authorUserId.value = pendingAuthor.userId;
                        authorCustom.value = '';
                    } else {
                        authorCustom.value = pendingAuthor.name;
                    }
                    applyAuthorName(pendingAuthor.name, pendingAuthor.mode);
                    pendingAuthor = null;
                    if (authorConfirmModal) {
                        authorConfirmModal.hide();
                    }
                    markDirty();
                });
            }
        }

        /* ------------------------------------------------------------------
         * Editor + formatting toolbar
         * ---------------------------------------------------------------- */
        var toolbarButtons = Array.prototype.slice.call(root.querySelectorAll('[data-cp-toolbar] button[data-cp-cmd]'));
        var blockSelect = root.querySelector('#cp-toolbar-block');
        var fontSelect = root.querySelector('[data-cp-font-select]');
        var sizeInput = root.querySelector('[data-cp-size-input]');
        var sizeStepButtons = Array.prototype.slice.call(root.querySelectorAll('[data-cp-size-step]'));
        var colorButton = root.querySelector('[data-cp-color-button]');
        var colorPalette = root.querySelector('[data-cp-color-palette]');
        var colorSwatch = root.querySelector('[data-cp-color-swatch]');
        var highlightButton = root.querySelector('[data-cp-highlight-button]');
        var highlightPalette = root.querySelector('[data-cp-highlight-palette]');
        var highlightSwatch = root.querySelector('[data-cp-highlight-swatch]');
        var linkToggleButton = root.querySelector('[data-cp-toolbar] [data-cp-cmd="link"]');
        var videoToggleButton = root.querySelector('[data-cp-toolbar] [data-cp-cmd="video"]');
        var insertToggle = root.querySelector('[data-cp-insert-toggle]');
        var insertMenu = root.querySelector('[data-cp-insert-menu]');
        var tableTools = root.querySelector('[data-cp-table-tools]');
        var linkDialog = root.querySelector('[data-cp-link-dialog]');
        var linkInput = root.querySelector('[data-cp-link-url]');
        var linkError = root.querySelector('[data-cp-link-error]');
        var videoDialog = root.querySelector('[data-cp-video-dialog]');
        var videoInput = root.querySelector('[data-cp-video-url]');
        var videoError = root.querySelector('[data-cp-video-error]');
        var imageToolbar = root.querySelector('[data-cp-image-toolbar]');
        var imageAlignButtons = Array.prototype.slice.call(root.querySelectorAll('[data-cp-image-align]'));
        var imageLayoutSelect = root.querySelector('[data-cp-image-layout]');
        var IMAGE_ALIGNMENTS = ['left', 'center', 'right'];
        var IMAGE_LAYOUTS = ['inline', 'wrap', 'break'];
        var lastImagePosition = -1;

        var DEFAULT_FONT_SIZE = 17;
        var MIN_FONT_SIZE = 8;
        var MAX_FONT_SIZE = 72;
        var DEFAULT_TEXT_COLOR = '#101828';

        function seedFallbackFromInitialContent() {
            if (!draftInput || '' !== draftInput.value.trim()) {
                return;
            }
            var source = root.querySelector('[data-cp-editor-content]');
            if (!source) {
                return;
            }
            var html = '';
            try {
                html = JSON.parse(source.textContent || '""') || '';
            } catch (error) {
                html = '';
            }
            if (!html) {
                return;
            }
            // Show existing article text instead of an empty plain-text box
            // when the visual editor cannot start.
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            Array.prototype.forEach.call(wrapper.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote'), function (node) {
                node.appendChild(document.createTextNode('\n\n'));
            });
            draftInput.value = String(wrapper.textContent || '').replace(/\n{3,}/g, '\n\n').trim();
        }

        function enableEditorFallback(message) {
            if (fallbackAlert) {
                fallbackAlert.hidden = false;
                if (message) {
                    fallbackAlert.textContent = message;
                }
            }
            if (toolbar) {
                toolbar.hidden = true;
            }
            if (editorMount) {
                editorMount.hidden = true;
            }
            if (draftInput) {
                seedFallbackFromInitialContent();
                draftInput.hidden = false;
            }
        }

        function refreshToolbar() {
            if (!editor) {
                return;
            }
            var alignmentCommands = {
                alignLeft: 'left',
                alignCenter: 'center',
                alignRight: 'right',
                alignJustify: 'justify'
            };

            toolbarButtons.forEach(function (button) {
                var command = button.getAttribute('data-cp-cmd');
                if ('bold' === command || 'italic' === command || 'underline' === command || 'bulletList' === command || 'orderedList' === command || 'blockquote' === command) {
                    var active = editor.isActive(command);
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-pressed', active ? 'true' : 'false');
                } else if (alignmentCommands[command]) {
                    var aligned = editor.isActive({ textAlign: alignmentCommands[command] });
                    button.classList.toggle('is-active', aligned);
                    button.setAttribute('aria-pressed', aligned ? 'true' : 'false');
                } else if ('undo' === command) {
                    button.disabled = !editor.can().undo();
                } else if ('redo' === command) {
                    button.disabled = !editor.can().redo();
                } else if ('unlink' === command) {
                    button.disabled = !editor.isActive('link');
                }
            });

            if (blockSelect) {
                var value = 'paragraph';
                [1, 2, 3, 4, 5, 6].forEach(function (level) {
                    if (editor.isActive('heading', { level: level })) {
                        value = String(level);
                    }
                });
                blockSelect.value = value;
            }

            if (fontSelect) {
                var fontValue = '';
                var fontAttributes = editor.getAttributes('textStyle');
                if (fontAttributes.fontFamily) {
                    fontValue = String(fontAttributes.fontFamily).replace(/["']/g, '').replace(/\s*,\s*/g, ', ');
                }
                var fontMatches = Array.prototype.some.call(fontSelect.options, function (option) {
                    return option.value === fontValue;
                });
                fontSelect.value = fontMatches ? fontValue : '';
            }

            if (sizeInput && document.activeElement !== sizeInput) {
                sizeInput.value = String(currentFontSize());
            }

            var textStyleAttributes = editor.getAttributes('textStyle');
            var textColor = textStyleAttributes.color ? String(textStyleAttributes.color) : '';
            var highlightColor = textStyleAttributes.backgroundColor ? String(textStyleAttributes.backgroundColor) : '';

            if (colorSwatch) {
                colorSwatch.style.background = textColor || DEFAULT_TEXT_COLOR;
            }
            if (colorButton) {
                colorButton.classList.toggle('is-active', !!textColor);
                colorButton.setAttribute('aria-pressed', textColor ? 'true' : 'false');
            }
            if (colorPalette) {
                Array.prototype.forEach.call(colorPalette.querySelectorAll('[data-cp-color]'), function (swatch) {
                    var selected = !!textColor && swatch.getAttribute('data-cp-color').toLowerCase() === textColor.toLowerCase();
                    swatch.classList.toggle('is-active', selected);
                    swatch.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
            }

            if (highlightSwatch) {
                highlightSwatch.style.background = highlightColor || 'transparent';
            }
            if (highlightButton) {
                highlightButton.classList.toggle('is-active', !!highlightColor);
                highlightButton.setAttribute('aria-pressed', highlightColor ? 'true' : 'false');
            }
            if (highlightPalette) {
                Array.prototype.forEach.call(highlightPalette.querySelectorAll('[data-cp-highlight]'), function (swatch) {
                    var selected = !!highlightColor && swatch.getAttribute('data-cp-highlight').toLowerCase() === highlightColor.toLowerCase();
                    swatch.classList.toggle('is-active', selected);
                    swatch.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
            }

            if (tableTools) {
                tableTools.hidden = !editor.isActive('table');
            }

            refreshImageToolbar();
        }

        /* ------------------------------------------------------------------
         * Image layout controls
         *
         * Selecting an image opens a small toolbar that changes the image's
         * own placement: left/centre/right alignment plus the layout mode
         * (in line, text wrap, or break text). Both values are node
         * attributes, so they survive save, reload and public rendering.
         * ---------------------------------------------------------------- */
        function currentImagePosition() {
            if (!editor) {
                return -1;
            }
            var selection = editor.state.selection;
            if (selection.node && 'cpImage' === selection.node.type.name) {
                return selection.from;
            }
            return editor.isActive('cpImage') ? selection.from : -1;
        }

        function positionImageToolbar() {
            if (!imageToolbar || imageToolbar.hidden || !editor) {
                return;
            }
            var position = currentImagePosition();
            var node = position >= 0 ? editor.view.nodeDOM(position) : null;
            var rect = node && node.getBoundingClientRect ? node.getBoundingClientRect() : null;
            if (!rect || (!rect.width && !rect.height)) {
                imageToolbar.hidden = true;
                return;
            }
            var margin = 8;
            var gap = 10;
            var width = imageToolbar.offsetWidth;
            var height = imageToolbar.offsetHeight;
            var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
            var left = rect.left + (rect.width - width) / 2;
            var top = rect.top - height - gap;
            if (top < margin) {
                top = rect.bottom + gap;
            }
            imageToolbar.style.left = Math.round(Math.max(margin, Math.min(left, viewportWidth - width - margin))) + 'px';
            imageToolbar.style.top = Math.round(top) + 'px';
        }

        function refreshImageToolbar() {
            if (!imageToolbar || !editor) {
                return;
            }
            if (!editor.isActive('cpImage')) {
                imageToolbar.hidden = true;
                lastImagePosition = -1;
                return;
            }

            lastImagePosition = currentImagePosition();
            var attributes = editor.getAttributes('cpImage');
            var align = IMAGE_ALIGNMENTS.indexOf(attributes.align) !== -1 ? attributes.align : 'left';
            var layout = IMAGE_LAYOUTS.indexOf(attributes.layout) !== -1 ? attributes.layout : 'break';

            imageAlignButtons.forEach(function (button) {
                var pressed = button.getAttribute('data-cp-image-align') === align;
                button.classList.toggle('is-active', pressed);
                button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            });

            if (imageLayoutSelect) {
                imageLayoutSelect.value = layout;
            }

            imageToolbar.hidden = false;
            positionImageToolbar();
        }

        function applyImageAttributes(attributes) {
            if (!editor) {
                return;
            }
            var chain = editor.chain().focus();
            if (!editor.isActive('cpImage') && lastImagePosition >= 0) {
                chain.setNodeSelection(lastImagePosition);
            }
            chain.updateAttributes('cpImage', attributes).run();
            refreshToolbar();
            markDirty();
        }

        function currentFontSize() {
            if (!editor) {
                return DEFAULT_FONT_SIZE;
            }
            var attributes = editor.getAttributes('textStyle');
            var match = attributes.fontSize ? String(attributes.fontSize).match(/^(\d+(?:\.\d+)?)(?:px)?$/i) : null;
            if (match) {
                var parsed = Math.round(parseFloat(match[1]));
                if (isFinite(parsed) && parsed >= MIN_FONT_SIZE && parsed <= MAX_FONT_SIZE) {
                    return parsed;
                }
            }
            return DEFAULT_FONT_SIZE;
        }

        /*
         * The link and video inputs float over the document instead of taking
         * part in the layout, so opening them never moves the page being
         * written. They are anchored to the current selection (or the toolbar
         * button when the cursor is not visible) and clamped to the viewport.
         */
        function selectionAnchorRect() {
            var selection = window.getSelection ? window.getSelection() : null;
            if (!selection || !selection.rangeCount || !editorMount || !selection.anchorNode) {
                return null;
            }
            if (!editorMount.contains(selection.anchorNode) && !editorMount.contains(selection.focusNode)) {
                return null;
            }
            var rect = selection.getRangeAt(0).getBoundingClientRect();
            return (rect && (rect.width || rect.height)) ? rect : null;
        }

        function toolbarButtonRect(button) {
            return button ? button.getBoundingClientRect() : null;
        }

        function popoverAnchor(command) {
            return selectionAnchorRect()
                || toolbarButtonRect('link' === command ? linkToggleButton : videoToggleButton);
        }

        function placePopover(popover, anchor) {
            if (!popover) {
                return;
            }
            var margin = 8;
            var gap = 8;
            popover.style.visibility = 'hidden';
            popover.hidden = false;
            var width = popover.offsetWidth;
            var height = popover.offsetHeight;
            var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
            var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
            var left = anchor ? (anchor.left + Math.min(anchor.width, 320) / 2) - width / 2 : (viewportWidth - width) / 2;
            var top = anchor ? anchor.bottom + gap : viewportHeight / 3;

            left = Math.max(margin, Math.min(left, viewportWidth - width - margin));
            if (top + height > viewportHeight - margin) {
                // No room underneath: flip above the anchor, then clamp.
                top = anchor ? anchor.top - height - gap : viewportHeight - height - margin;
                top = Math.max(margin, Math.min(top, viewportHeight - height - margin));
            }

            popover.style.left = Math.round(left) + 'px';
            popover.style.top = Math.round(top) + 'px';
            popover.style.visibility = '';
        }

        function repositionOpenPopovers() {
            if (linkDialog && !linkDialog.hidden) {
                placePopover(linkDialog, popoverAnchor('link'));
            }
            if (videoDialog && !videoDialog.hidden) {
                placePopover(videoDialog, popoverAnchor('video'));
            }
        }

        function closePalettes(returnFocus) {
            if (colorPalette && !colorPalette.hidden) {
                colorPalette.hidden = true;
                if (colorButton) {
                    colorButton.setAttribute('aria-expanded', 'false');
                }
            }
            if (highlightPalette && !highlightPalette.hidden) {
                highlightPalette.hidden = true;
                if (highlightButton) {
                    highlightButton.setAttribute('aria-expanded', 'false');
                }
            }
            if (returnFocus && editor) {
                editor.commands.focus();
            }
        }

        function closeLinkDialog(returnFocus) {
            if (!linkDialog) {
                return;
            }
            linkDialog.hidden = true;
            if (returnFocus && editor) {
                editor.commands.focus();
            }
        }

        function openImagePicker() {
            if (!editor) {
                return;
            }
            if (!window.wp || !window.wp.media) {
                showFieldError('blocks', 'The Media Library is unavailable. Reload the page and try again.');
                return;
            }
            /*
             * Article body images are editorial media, so account profile
             * photos are excluded here exactly as they are in the Hero Image
             * picker. cp_exclude_profile is forwarded to
             * ajax_query_attachments_args by the plugin's attachment filter.
             */
            var frame = window.wp.media({
                title: 'Select Image',
                button: { text: 'Insert image' },
                library: { type: 'image', cp_exclude_profile: 1 },
                multiple: false
            });
            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                var url = attachment.sizes && attachment.sizes.large ? attachment.sizes.large.url : attachment.url;
                /*
                 * New images start left-aligned in the text flow rather than
                 * forced to the centre; the author can change both placement
                 * and layout from the image toolbar.
                 */
                editor.chain().focus().insertContent({
                    type: 'cpImage',
                    attrs: {
                        source: 'media',
                        attachmentId: attachment.id,
                        url: url,
                        alt: attachment.alt || attachment.title || '',
                        caption: '',
                        align: 'left',
                        layout: 'inline'
                    }
                }).run();
                markDirty();
            });
            frame.open();
        }

        function closeVideoDialog(returnFocus) {
            if (!videoDialog) {
                return;
            }
            videoDialog.hidden = true;
            if (returnFocus && editor) {
                editor.commands.focus();
            }
        }

        function openVideoDialog() {
            if (!editor || !videoDialog) {
                return;
            }
            closePalettes(false);
            // The video popover belongs to its toolbar button, so it opens
            // there even when the cursor sits somewhere else in the document.
            var anchor = toolbarButtonRect(videoToggleButton) || popoverAnchor('video');
            videoDialog.hidden = false;
            if (videoError) {
                videoError.hidden = true;
            }
            if (videoInput) {
                videoInput.value = '';
                videoInput.classList.remove('is-invalid');
            }
            placePopover(videoDialog, anchor);
            if (videoInput) {
                videoInput.focus();
            }
        }

        function applyVideo() {
            if (!editor || !videoInput) {
                return;
            }
            var url = safeHref(videoInput.value);
            if (!url) {
                videoInput.classList.add('is-invalid');
                if (videoError) {
                    videoError.hidden = false;
                }
                videoInput.focus();
                return;
            }
            editor.chain().focus().insertContent({
                type: 'cpVideo',
                attrs: { url: url, caption: '' }
            }).run();
            closeVideoDialog(true);
            markDirty();
        }

        function openLinkDialog() {
            if (!editor || !linkDialog) {
                return;
            }
            closePalettes(false);
            var anchor = popoverAnchor('link');
            linkDialog.hidden = false;
            if (linkError) {
                linkError.hidden = true;
            }
            if (linkInput) {
                linkInput.value = (editor.getAttributes('link').href || '');
                linkInput.classList.remove('is-invalid');
            }
            placePopover(linkDialog, anchor);
            if (linkInput) {
                linkInput.focus();
                linkInput.select();
            }
        }

        function applyLink() {
            if (!editor || !linkInput) {
                return;
            }
            var href = safeHref(linkInput.value);
            if (!href) {
                linkInput.classList.add('is-invalid');
                if (linkError) {
                    linkError.hidden = false;
                }
                linkInput.focus();
                return;
            }
            var isMail = 0 === href.indexOf('mailto:');
            editor.chain().focus().extendMarkRange('link').setLink({
                href: href,
                target: isMail ? null : '_blank'
            }).run();
            closeLinkDialog(true);
            refreshToolbar();
            markDirty();
        }

        function runCommand(command) {
            if (!editor) {
                return;
            }
            var chain = editor.chain().focus();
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
            } else if ('horizontalRule' === command) {
                chain.setHorizontalRule();
            } else if ('alignLeft' === command) {
                chain.setTextAlign('left');
            } else if ('alignCenter' === command) {
                chain.setTextAlign('center');
            } else if ('alignRight' === command) {
                chain.setTextAlign('right');
            } else if ('alignJustify' === command) {
                chain.setTextAlign('justify');
            } else if ('table' === command) {
                chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true });
            } else if ('undo' === command) {
                chain.undo();
            } else if ('redo' === command) {
                chain.redo();
            } else if ('unlink' === command) {
                chain.extendMarkRange('link').unsetLink();
            } else if ('image' === command) {
                openImagePicker();
                return;
            } else if ('video' === command) {
                openVideoDialog();
                return;
            } else if ('link' === command) {
                openLinkDialog();
                return;
            }
            chain.run();
            refreshToolbar();
        }

        function closeInsertMenu(returnFocus) {
            if (!insertMenu || !insertToggle) {
                return;
            }
            insertMenu.hidden = true;
            insertToggle.setAttribute('aria-expanded', 'false');
            if (returnFocus) {
                insertToggle.focus();
            }
        }

        function toggleInsertMenu() {
            if (!insertMenu || !insertToggle) {
                return;
            }
            var willOpen = insertMenu.hidden;
            insertMenu.hidden = !willOpen;
            insertToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }

        /*
         * Focusing a <select> can leave the editor with a collapsed selection
         * by the time its change event runs, which would only style future
         * typing. Remember the highlighted range while the control is pressed
         * and re-apply it before formatting.
         */
        var pendingToolbarRange = null;
        var lastTextRange = null;

        function rememberToolbarRange() {
            if (!editor) {
                return;
            }
            var selection = editor.state.selection;
            var candidate = selection.from !== selection.to
                ? { from: selection.from, to: selection.to, at: Date.now() }
                : lastTextRange;
            // Ignore a range the author left long ago; a stale range must not
            // suddenly re-select and restyle other text.
            pendingToolbarRange = candidate && (Date.now() - candidate.at) < 4000 ? candidate : null;
        }

        function focusWithPendingRange() {
            var chain = editor.chain().focus();
            if (pendingToolbarRange && editor.state.selection.empty) {
                chain.setTextSelection(pendingToolbarRange);
            }
            pendingToolbarRange = null;
            return chain;
        }

        function applyFontFamily(value) {
            if (!editor) {
                return;
            }
            if (!value) {
                focusWithPendingRange().unsetFontFamily().run();
            } else {
                focusWithPendingRange().setFontFamily(value).run();
            }
            refreshToolbar();
            markDirty();
        }

        function applyFontSize(value) {
            if (!editor) {
                return;
            }
            var size = Math.round(Number(value));
            if (!isFinite(size)) {
                refreshToolbar();
                return;
            }
            size = Math.min(MAX_FONT_SIZE, Math.max(MIN_FONT_SIZE, size));
            focusWithPendingRange().setFontSize(size + 'px').run();
            refreshToolbar();
            markDirty();
        }

        function stepFontSize(delta) {
            var base = parseInt(sizeInput ? sizeInput.value : '', 10);
            if (!isFinite(base)) {
                base = currentFontSize();
            }
            applyFontSize(base + delta);
        }

        function applyTextColor(value) {
            if (!editor) {
                return;
            }
            var chain = focusWithPendingRange();
            if (value) {
                chain.setColor(value).run();
            } else {
                chain.unsetColor().run();
            }
            closePalettes(false);
            refreshToolbar();
            markDirty();
        }

        function applyHighlight(value) {
            if (!editor) {
                return;
            }
            var chain = focusWithPendingRange();
            if (value) {
                chain.setBackgroundColor(value).run();
            } else {
                chain.unsetBackgroundColor().run();
            }
            closePalettes(false);
            refreshToolbar();
            markDirty();
        }

        function togglePalette(palette, button) {
            if (!palette || !button) {
                return;
            }
            var willOpen = palette.hidden;
            closePalettes(false);
            palette.hidden = !willOpen;
            button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }

        function bindToolbar() {
            /*
             * Keep the editor focused (and its selection intact) when a
             * toolbar button is pressed. Without this the clicked button keeps
             * keyboard focus, so the next Enter re-activates the last command
             * instead of editing the document.
             */
            if (toolbar) {
                toolbar.addEventListener('mousedown', function (event) {
                    var button = event.target && event.target.closest ? event.target.closest('button') : null;
                    if (button && toolbar.contains(button)) {
                        event.preventDefault();
                    }
                });
            }

            toolbarButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    runCommand(button.getAttribute('data-cp-cmd'));
                });
            });

            if (blockSelect) {
                blockSelect.addEventListener('change', function () {
                    if (!editor) {
                        return;
                    }
                    if ('paragraph' === blockSelect.value) {
                        editor.chain().focus().setParagraph().run();
                    } else {
                        editor.chain().focus().setHeading({ level: Number(blockSelect.value) }).run();
                    }
                    refreshToolbar();
                    markDirty();
                });
            }

            if (linkDialog) {
                var applyButton = linkDialog.querySelector('[data-cp-link-apply]');
                var cancelButton = linkDialog.querySelector('[data-cp-link-cancel]');
                if (applyButton) {
                    applyButton.addEventListener('click', applyLink);
                }
                if (cancelButton) {
                    cancelButton.addEventListener('click', function () {
                        closeLinkDialog(true);
                    });
                }
                if (linkInput) {
                    linkInput.addEventListener('keydown', function (event) {
                        if ('Enter' === event.key) {
                            event.preventDefault();
                            applyLink();
                        }
                    });
                    linkInput.addEventListener('input', function () {
                        linkInput.classList.remove('is-invalid');
                        if (linkError) {
                            linkError.hidden = true;
                        }
                    });
                }
            }

            if (videoDialog) {
                var videoApply = videoDialog.querySelector('[data-cp-video-apply]');
                var videoCancel = videoDialog.querySelector('[data-cp-video-cancel]');
                if (videoApply) {
                    videoApply.addEventListener('click', applyVideo);
                }
                if (videoCancel) {
                    videoCancel.addEventListener('click', function () {
                        closeVideoDialog(true);
                    });
                }
                if (videoInput) {
                    videoInput.addEventListener('keydown', function (event) {
                        if ('Enter' === event.key) {
                            event.preventDefault();
                            applyVideo();
                        }
                    });
                    videoInput.addEventListener('input', function () {
                        videoInput.classList.remove('is-invalid');
                        if (videoError) {
                            videoError.hidden = true;
                        }
                    });
                }
            }

            if (fontSelect) {
                fontSelect.addEventListener('mousedown', rememberToolbarRange);
                fontSelect.addEventListener('focus', rememberToolbarRange);
                fontSelect.addEventListener('change', function () {
                    applyFontFamily(fontSelect.value);
                });
            }

            if (sizeInput) {
                sizeInput.addEventListener('mousedown', rememberToolbarRange);
                sizeInput.addEventListener('focus', rememberToolbarRange);
                sizeInput.addEventListener('input', function () {
                    // Keep the field numeric without fighting the author's typing.
                    var cleaned = sizeInput.value.replace(/[^\d]/g, '');
                    if (cleaned !== sizeInput.value) {
                        sizeInput.value = cleaned;
                    }
                });
                sizeInput.addEventListener('keydown', function (event) {
                    if ('Enter' === event.key) {
                        event.preventDefault();
                        sizeInput.blur();
                    }
                });
                sizeInput.addEventListener('change', function () {
                    applyFontSize(sizeInput.value);
                });
            }

            sizeStepButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    stepFontSize(Number(button.getAttribute('data-cp-size-step')) || 0);
                });
            });

            if (colorButton && colorPalette) {
                colorButton.addEventListener('click', function () {
                    rememberToolbarRange();
                    togglePalette(colorPalette, colorButton);
                });
                Array.prototype.forEach.call(colorPalette.querySelectorAll('[data-cp-color]'), function (swatch) {
                    swatch.addEventListener('click', function () {
                        applyTextColor(swatch.getAttribute('data-cp-color') || '');
                    });
                });
            }

            if (highlightButton && highlightPalette) {
                highlightButton.addEventListener('click', function () {
                    rememberToolbarRange();
                    togglePalette(highlightPalette, highlightButton);
                });
                Array.prototype.forEach.call(highlightPalette.querySelectorAll('[data-cp-highlight]'), function (swatch) {
                    swatch.addEventListener('click', function () {
                        applyHighlight(swatch.getAttribute('data-cp-highlight') || '');
                    });
                });
            }

            if (imageToolbar) {
                /*
                 * Keep the image selected while its toolbar is used; without
                 * this the click would move focus out of the document and the
                 * node selection would be lost before the command runs.
                 */
                imageToolbar.addEventListener('mousedown', function (event) {
                    if (event.target && event.target.closest && event.target.closest('button')) {
                        event.preventDefault();
                    }
                });

                imageAlignButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        var align = button.getAttribute('data-cp-image-align');
                        if (IMAGE_ALIGNMENTS.indexOf(align) === -1) {
                            return;
                        }
                        var attributes = { align: align };
                        /*
                         * Wrapping needs a side to float to. When the image is
                         * centred, wrapping falls back to the left side rather
                         * than exposing a mode that cannot render.
                         */
                        if (editor && 'wrap' === editor.getAttributes('cpImage').layout && 'center' === align) {
                            attributes.align = 'left';
                        }
                        applyImageAttributes(attributes);
                    });
                });

                if (imageLayoutSelect) {
                    imageLayoutSelect.addEventListener('change', function () {
                        var layout = imageLayoutSelect.value;
                        if (IMAGE_LAYOUTS.indexOf(layout) === -1) {
                            return;
                        }
                        var attributes = { layout: layout };
                        var currentAlign = editor ? editor.getAttributes('cpImage').align : '';
                        if ('wrap' === layout && 'center' === currentAlign) {
                            attributes.align = 'left';
                        }
                        applyImageAttributes(attributes);
                    });
                }
            }

            window.addEventListener('resize', repositionOpenPopovers);
            window.addEventListener('resize', positionImageToolbar);
            document.addEventListener('scroll', repositionOpenPopovers, true);
            document.addEventListener('scroll', positionImageToolbar, true);

            if (insertToggle) {
                insertToggle.addEventListener('click', function () {
                    toggleInsertMenu();
                });
            }

            if (insertMenu) {
                Array.prototype.forEach.call(insertMenu.querySelectorAll('[data-cp-insert-command]'), function (button) {
                    button.addEventListener('click', function () {
                        var command = button.getAttribute('data-cp-insert-command');
                        if ('table' === command) {
                            if (!editor.can().insertTable({ rows: 3, cols: 3, withHeaderRow: true })) {
                                return;
                            }
                        }
                        closeInsertMenu(false);
                        runCommand(command);
                    });
                });

                Array.prototype.forEach.call(insertMenu.querySelectorAll('[data-cp-table-command]'), function (button) {
                    button.addEventListener('click', function () {
                        if (!editor) {
                            return;
                        }
                        var command = button.getAttribute('data-cp-table-command');
                        var chain = editor.chain().focus();
                        if ('addRowAfter' === command) {
                            chain.addRowAfter();
                        } else if ('addColumnAfter' === command) {
                            chain.addColumnAfter();
                        } else if ('deleteRow' === command) {
                            chain.deleteRow();
                        } else if ('deleteColumn' === command) {
                            chain.deleteColumn();
                        } else if ('deleteTable' === command) {
                            chain.deleteTable();
                        }
                        chain.run();
                        closeInsertMenu(false);
                        refreshToolbar();
                        markDirty();
                    });
                });
            }

            document.addEventListener('click', function (event) {
                var target = event.target;
                var inside = function (node, button) {
                    return (node && node.contains(target)) || (button && button.contains(target));
                };
                if (insertMenu && !insertMenu.hidden && !inside(insertMenu, insertToggle)) {
                    closeInsertMenu(false);
                }
                if (colorPalette && !colorPalette.hidden && !inside(colorPalette, colorButton)) {
                    colorPalette.hidden = true;
                    colorButton.setAttribute('aria-expanded', 'false');
                }
                if (highlightPalette && !highlightPalette.hidden && !inside(highlightPalette, highlightButton)) {
                    highlightPalette.hidden = true;
                    highlightButton.setAttribute('aria-expanded', 'false');
                }
                if (linkDialog && !linkDialog.hidden && !inside(linkDialog, linkToggleButton)) {
                    closeLinkDialog(false);
                }
                if (videoDialog && !videoDialog.hidden && !inside(videoDialog, videoToggleButton)) {
                    closeVideoDialog(false);
                }
            });
        }

        function initEditor() {
            if (!editorMount) {
                return;
            }
            if (!window.CPCreateEditor || 'function' !== typeof window.CPCreateEditor.create) {
                enableEditorFallback();
                return;
            }
            var initialContent = '';
            var contentSource = root.querySelector('[data-cp-editor-content]');
            if (contentSource) {
                try {
                    initialContent = JSON.parse(contentSource.textContent || '""');
                } catch (error) {
                    initialContent = '';
                }
            }
            try {
                editor = window.CPCreateEditor.create({
                    element: editorMount,
                    content: initialContent || '',
                    placeholder: 'Start writing your story...',
                    label: 'Article body',
                    onUpdate: function () {
                        refreshToolbar();
                        markDirty();
                    },
                    onSelectionUpdate: refreshToolbar
                });
            } catch (error) {
                editor = null;
                enableEditorFallback();
                if (window.console && window.console.error) {
                    window.console.error('Create Article editor failed to start.', error);
                }
                return;
            }
            if (!editor) {
                enableEditorFallback();
                return;
            }
            editor.on('selectionUpdate', function () {
                var selection = editor.state.selection;
                if (selection.from !== selection.to) {
                    lastTextRange = { from: selection.from, to: selection.to, at: Date.now() };
                }
            });
            editorMount.hidden = false;
            if (draftInput) {
                draftInput.hidden = true;
            }
            if (toolbar) {
                toolbar.hidden = false;
            }
            bindToolbar();
            refreshToolbar();
        }

        /* ------------------------------------------------------------------
         * Document serialization
         *
         * The editor document is converted into the exact block list the
         * existing article save handler already accepts:
         *   heading  -> { type: 'heading', level, content }   (inline HTML)
         *   paragraph-> { type: 'paragraph', content }        (block HTML)
         *   image    -> { type: 'image', source, attachment_id, url, alt, caption }
         *   video    -> { type: 'video', url, caption }
         * Headings, lists, quotes and rules inside the canvas become the same
         * paragraph/heading blocks the Edit Article builder produces, so the
         * renderer and stored post content stay unchanged.
         * ---------------------------------------------------------------- */
        function escapeAttr(value) {
            return escapeHtml(value).replace(/`/g, '&#96;');
        }

        function safeHref(value) {
            var href = String(value || '').trim();
            return /^(https?:\/\/|mailto:|\/)/i.test(href) ? href : '';
        }

        function textStyleCss(mark) {
            var attrs = (mark && mark.attrs) || {};
            var declarations = [];
            if (attrs.fontFamily) {
                declarations.push('font-family: ' + String(attrs.fontFamily).replace(/["']/g, '').replace(/\s*,\s*/g, ', '));
            }
            if (attrs.fontSize) {
                declarations.push('font-size: ' + String(attrs.fontSize));
            }
            if (attrs.color) {
                declarations.push('color: ' + String(attrs.color));
            }
            if (attrs.backgroundColor) {
                declarations.push('background-color: ' + String(attrs.backgroundColor));
            }
            return declarations.join('; ');
        }

        function inlineHtml(nodes) {
            var html = '';
            (nodes || []).forEach(function (node) {
                if ('hardBreak' === node.type) {
                    html += '<br>';
                    return;
                }
                if ('text' !== node.type) {
                    return;
                }
                var text = escapeHtml(node.text || '');
                var link = null;
                var textStyle = '';
                (node.marks || []).forEach(function (mark) {
                    if ('bold' === mark.type) {
                        text = '<strong>' + text + '</strong>';
                    } else if ('italic' === mark.type) {
                        text = '<em>' + text + '</em>';
                    } else if ('underline' === mark.type) {
                        text = '<u>' + text + '</u>';
                    } else if ('link' === mark.type) {
                        link = mark.attrs || {};
                    } else if ('textStyle' === mark.type) {
                        textStyle = textStyleCss(mark);
                    }
                });
                if (textStyle) {
                    text = '<span style="' + escapeAttr(textStyle) + '">' + text + '</span>';
                }
                if (link) {
                    var href = safeHref(link.href);
                    if (href) {
                        text = '<a href="' + escapeAttr(href) + '"' +
                            (link.target ? ' target="' + escapeAttr(link.target) + '"' : '') +
                            ' rel="noopener nofollow">' + text + '</a>';
                    }
                }
                html += text;
            });
            return html;
        }

        function listHtml(node) {
            var tag = 'bulletList' === node.type ? 'ul' : 'ol';
            var items = (node.content || []).map(function (item) {
                var inner = (item.content || []).map(function (child) {
                    if ('paragraph' === child.type) {
                        return inlineHtml(child.content);
                    }
                    if ('bulletList' === child.type || 'orderedList' === child.type) {
                        return listHtml(child);
                    }
                    return '';
                }).join('');
                return '<li>' + inner + '</li>';
            }).join('');
            return '<' + tag + '>' + items + '</' + tag + '>';
        }

        function blockquoteHtml(node) {
            var inner = (node.content || []).map(function (child) {
                if ('paragraph' === child.type) {
                    var content = inlineHtml(child.content);
                    return content ? '<p>' + content + '</p>' : '';
                }
                if ('bulletList' === child.type || 'orderedList' === child.type) {
                    return listHtml(child);
                }
                return '';
            }).join('');
            return inner ? '<blockquote>' + inner + '</blockquote>' : '';
        }

        function nodePlainText(node) {
            if (!node) {
                return '';
            }
            if ('text' === node.type) {
                return node.text || '';
            }
            if ('hardBreak' === node.type) {
                return ' ';
            }
            return (node.content || []).map(nodePlainText).join('');
        }

        function tableBlock(node) {
            var rows = [];
            var hasHeader = false;
            (node.content || []).forEach(function (rowNode, rowIndex) {
                var cells = [];
                (rowNode.content || []).forEach(function (cellNode) {
                    var text = nodePlainText(cellNode).replace(/\s+/g, ' ').trim();
                    if (0 === rowIndex && 'tableHeader' === cellNode.type) {
                        hasHeader = true;
                    }
                    cells.push(text);
                });
                if (cells.length) {
                    rows.push(cells);
                }
            });

            if (!rows.length) {
                return null;
            }

            var columnCount = rows.reduce(function (max, row) {
                return Math.max(max, row.length);
            }, 0);

            rows = rows.map(function (row) {
                while (row.length < columnCount) {
                    row.push('');
                }
                return row;
            });

            return {
                type: 'table',
                caption: '',
                has_header: hasHeader,
                rows: rows
            };
        }

        function nestedTableBlocks(node) {
            var tables = [];
            (node.content || []).forEach(function (child) {
                if ('table' === child.type) {
                    var table = tableBlock(child);
                    if (table) {
                        tables.push(table);
                    }
                    return;
                }
                tables = tables.concat(nestedTableBlocks(child));
            });
            return tables;
        }

        function editorBlocks(json) {
            var blocks = [];
            var nodes = (json && json.content) || [];
            nodes.forEach(function (node, nodeIndex) {
                if ('heading' === node.type) {
                    var headingContent = inlineHtml(node.content);
                    var level = Number(node.attrs && node.attrs.level) || 2;
                    if (!stripHtml(headingContent)) {
                        return;
                    }
                    var headingAlign = node.attrs && node.attrs.textAlign;
                    blocks.push({
                        type: 'heading',
                        level: Math.min(6, Math.max(1, level)),
                        align: ['left', 'center', 'right', 'justify'].indexOf(headingAlign) !== -1 ? headingAlign : '',
                        content: headingContent
                    });
                    return;
                }
                if ('paragraph' === node.type) {
                    var content = inlineHtml(node.content);
                    var paragraphAlign = node.attrs && node.attrs.textAlign;
                    var alignStyle = ['left', 'center', 'right', 'justify'].indexOf(paragraphAlign) !== -1 ? ' style="text-align: ' + paragraphAlign + '"' : '';
                    if (!stripHtml(content)) {
                        // Blank paragraphs are deliberate spacing. Keep them,
                        // except for the empty trailing paragraph every
                        // document ends with.
                        var isTrailing = nodeIndex === nodes.length - 1 && blocks.length > 0;
                        if (!isTrailing) {
                            blocks.push({ type: 'paragraph', content: '<p></p>' });
                        }
                        return;
                    }
                    blocks.push({ type: 'paragraph', content: '<p' + alignStyle + '>' + content + '</p>' });
                    return;
                }
                if ('table' === node.type) {
                    var table = tableBlock(node);
                    if (table) {
                        blocks.push(table);
                    }
                    return;
                }
                if ('bulletList' === node.type || 'orderedList' === node.type) {
                    blocks.push({ type: 'paragraph', content: listHtml(node) });
                    // The editor allows a table to be inserted while the cursor
                    // sits in a list item. Emit it as its own block instead of
                    // dropping it during serialization.
                    blocks = blocks.concat(nestedTableBlocks(node));
                    return;
                }
                if ('blockquote' === node.type) {
                    var quote = blockquoteHtml(node);
                    if (quote) {
                        blocks.push({ type: 'paragraph', content: quote });
                    }
                    blocks = blocks.concat(nestedTableBlocks(node));
                    return;
                }
                if ('horizontalRule' === node.type) {
                    blocks.push({ type: 'paragraph', content: '<hr>' });
                    return;
                }
                if ('cpImage' === node.type) {
                    var imageAttrs = node.attrs || {};
                    blocks.push({
                        type: 'image',
                        source: 'url' === imageAttrs.source ? 'url' : 'media',
                        attachment_id: Number(imageAttrs.attachmentId) || 0,
                        url: imageAttrs.url || '',
                        alt: imageAttrs.alt || '',
                        caption: imageAttrs.caption || '',
                        align: IMAGE_ALIGNMENTS.indexOf(imageAttrs.align) !== -1 ? imageAttrs.align : '',
                        layout: IMAGE_LAYOUTS.indexOf(imageAttrs.layout) !== -1 ? imageAttrs.layout : '',
                        // Drag-resized width in pixels; 0 means never resized.
                        width: Number(imageAttrs.width) || 0
                    });
                    return;
                }
                if ('cpVideo' === node.type) {
                    var videoAttrs = node.attrs || {};
                    blocks.push({
                        type: 'video',
                        url: videoAttrs.url || '',
                        caption: videoAttrs.caption || ''
                    });
                    return;
                }
            });
            return blocks;
        }

        function draftParagraphs(value) {
            return String(value || '')
                .replace(/\r\n/g, '\n')
                .split(/\n\s*\n/)
                .map(function (chunk) {
                    return chunk.replace(/^\n+|\n+$/g, '');
                })
                .filter(function (chunk) {
                    return '' !== chunk.trim();
                });
        }

        function draftBlocks() {
            if (!draftInput) {
                return [];
            }
            return draftParagraphs(draftInput.value).map(function (paragraph) {
                return {
                    type: 'paragraph',
                    content: escapeHtml(paragraph).replace(/\n/g, '<br>')
                };
            });
        }

        function collectBlocks() {
            return editor ? editorBlocks(editor.getJSON()) : draftBlocks();
        }

        /* ------------------------------------------------------------------
         * Validation + submission
         * ---------------------------------------------------------------- */
        function validateBeforeSubmit(blocks) {
            clearFieldErrors();
            if (!titleInput || '' === titleInput.value.trim()) {
                showTab('details', false);
                showFieldError('title');
                return false;
            }
            var source = heroSource();
            if ('media' === source && heroField && Number(heroField.querySelector('[data-cp-hero-attachment]').value || 0) < 1) {
                showTab('details', false);
                showFieldError('hero', 'Select a hero image from the Media Library or switch the hero image to None.');
                return false;
            }
            if ('url' === source && heroField) {
                var heroUrl = heroField.querySelector('[data-cp-hero-url]');
                if (!heroUrl || !/^https?:\/\/[^\s]+$/i.test(heroUrl.value.trim())) {
                    showTab('details', false);
                    showFieldError('hero', 'Enter a full http:// or https:// hero image URL, or switch the hero image to None.');
                    return false;
                }
            }
            if (!blocks.length) {
                showTab('write', false);
                showFieldError('blocks');
                return false;
            }
            if (blocks.length > 100) {
                showTab('write', false);
                showFieldError('blocks', 'An article cannot contain more than 100 blocks.');
                return false;
            }
            // Intentional blank paragraphs are allowed, but the article still
            // needs real body content somewhere.
            var hasBodyContent = blocks.some(function (block) {
                if ('heading' === block.type) {
                    return !!stripHtml(block.content);
                }
                if ('paragraph' === block.type) {
                    if (/<(?:hr|table|ul|ol|blockquote)\b/i.test(block.content)) {
                        return true;
                    }
                    return !!stripHtml(block.content);
                }
                return true;
            });
            if (!hasBodyContent) {
                showTab('write', false);
                showFieldError('blocks', 'Add real article content before saving. Blank paragraphs alone are not enough.');
                return false;
            }
            for (var index = 0; index < blocks.length; index += 1) {
                if ('table' !== blocks[index].type) {
                    continue;
                }
                var rows = blocks[index].rows || [];
                var columns = rows.length ? rows[0].length : 0;
                var hasCellText = rows.some(function (row) {
                    return row.some(function (cell) {
                        return '' !== String(cell).trim();
                    });
                });
                if (!rows.length || columns < 1 || columns > 10 || rows.length > 20 || !hasCellText) {
                    showTab('write', false);
                    showFieldError('blocks', 'The table needs text in at least one cell and cannot exceed 20 rows or 10 columns.');
                    return false;
                }
            }
            return true;
        }

        function fillConfirmation(blocks) {
            if (!confirmElement) {
                return;
            }
            var statusOption = statusSelect ? statusSelect.options[statusSelect.selectedIndex] : null;
            var categorySelect = root.querySelector('[name="category"]');
            var categoryOption = categorySelect ? categorySelect.options[categorySelect.selectedIndex] : null;
            var setText = function (selector, value) {
                var node = confirmElement.querySelector(selector);
                if (node) {
                    node.textContent = value;
                }
            };
            setText('[data-cp-summary-title]', titleInput ? titleInput.value.trim() : '');
            setText('[data-cp-summary-status]', statusOption ? statusOption.textContent : '');
            setText('[data-cp-summary-category]', categoryOption ? categoryOption.textContent : '');
            setText('[data-cp-summary-author]', authorDisplayInput ? authorDisplayInput.value : '');
            setText('[data-cp-summary-body]', blocks.length + (1 === blocks.length ? ' section' : ' sections'));
            if (homepageFeatureInput) {
                setText('[data-cp-summary-homepage-feature]', homepageFeatureInput.checked ? 'Yes' : 'No');
            }

            var heroWarning = confirmElement.querySelector('[data-cp-hero-warning]');
            if (heroWarning) {
                var source = heroSource();
                var hasHero = false;
                if ('media' === source) {
                    hasHero = Number(heroField.querySelector('[data-cp-hero-attachment]').value || 0) > 0;
                } else if ('url' === source) {
                    var urlValue = heroField.querySelector('[data-cp-hero-url]');
                    hasHero = !!urlValue && /^https?:\/\//i.test(urlValue.value.trim());
                }
                heroWarning.hidden = hasHero;
            }
        }

        function currentHeroSource() {
            return heroSource();
        }

        function saveDraftBackup() {
            try {
                var backup = {
                    savedAt: Date.now(),
                    mode: editorMode,
                    articleId: editorArticleId,
                    articleModified: editorArticleModified,
                    title: titleInput ? titleInput.value : '',
                    excerpt: excerptInput ? excerptInput.value : '',
                    status: statusSelect ? statusSelect.value : 'draft',
                    category: (root.querySelector('[name="category"]') || {}).value || '',
                    heroSource: currentHeroSource(),
                    heroAttachment: heroField ? (heroField.querySelector('[data-cp-hero-attachment]').value || '0') : '0',
                    heroUrl: heroField ? ((heroField.querySelector('[data-cp-hero-url]') || {}).value || '') : '',
                    homepageFeatured: homepageFeatureInput ? !!homepageFeatureInput.checked : false,
                    authorMode: authorMode ? authorMode.value : 'account',
                    authorUserId: authorUserId ? authorUserId.value : '',
                    authorCustom: authorCustom ? authorCustom.value : '',
                    authorDisplay: authorDisplayInput ? authorDisplayInput.value : '',
                    body: editor ? editor.getJSON() : (draftInput ? draftInput.value : '')
                };
                window.sessionStorage.setItem(draftStorageKey, JSON.stringify(backup));
            } catch (error) {
                // Storage is a convenience; never block saving if it fails.
            }
        }

        function clearDraftBackup() {
            try {
                window.sessionStorage.removeItem(draftStorageKey);
            } catch (error) {
                // Ignore storage errors.
            }
        }

        function restoreDraftBackup() {
            var raw = null;
            try {
                raw = window.sessionStorage.getItem(draftStorageKey);
            } catch (error) {
                return;
            }
            if (!raw) {
                return;
            }
            var backup = null;
            try {
                backup = JSON.parse(raw);
            } catch (error) {
                clearDraftBackup();
                return;
            }
            if (!backup || !backup.savedAt || (Date.now() - backup.savedAt) > 7200000) {
                clearDraftBackup();
                return;
            }
            if ('edit' === editorMode) {
                /*
                 * An unsaved Edit Article copy is only valid for the exact
                 * stored revision it was taken from. Once the save succeeds
                 * post_modified changes and the stale copy is discarded.
                 */
                if ('edit' !== backup.mode || Number(backup.articleId) !== editorArticleId) {
                    return;
                }
                if ((backup.articleModified || '') !== editorArticleModified) {
                    clearDraftBackup();
                    return;
                }
            } else {
                if (backup.mode && 'create' !== backup.mode) {
                    return;
                }
                // Only restore when the form is effectively empty, so a normal
                // visit to Create Article is not overwritten.
                var titleEmpty = !titleInput || '' === titleInput.value.trim();
                var bodyEmpty = editor ? !editor.getText().trim() : (!draftInput || '' === draftInput.value.trim());
                if (!titleEmpty || !bodyEmpty) {
                    return;
                }
            }

            if (titleInput && backup.title) {
                titleInput.value = backup.title;
            }
            if (excerptInput && backup.excerpt) {
                excerptInput.value = backup.excerpt;
                updateExcerptCount();
            }
            if (statusSelect && backup.status) {
                statusSelect.value = backup.status;
                updateSaveLabel();
            }
            var categorySelect = root.querySelector('[name="category"]');
            if (categorySelect && backup.category) {
                categorySelect.value = backup.category;
            }
            if (heroField) {
                var noneRadio = heroField.querySelector('[data-cp-hero-source][value="none"]');
                var mediaRadio = heroField.querySelector('[data-cp-hero-source][value="media"]');
                var urlRadio = heroField.querySelector('[data-cp-hero-source][value="url"]');
                if ('media' === backup.heroSource && mediaRadio) {
                    mediaRadio.checked = true;
                } else if ('url' === backup.heroSource && urlRadio) {
                    urlRadio.checked = true;
                } else if (noneRadio) {
                    noneRadio.checked = true;
                }
                var attachmentInput = heroField.querySelector('[data-cp-hero-attachment]');
                if (attachmentInput) {
                    attachmentInput.value = backup.heroAttachment || '0';
                }
                var urlInput = heroField.querySelector('[data-cp-hero-url]');
                if (urlInput && backup.heroUrl) {
                    urlInput.value = backup.heroUrl;
                }
                refreshHeroControls();
            }
            if (homepageFeatureInput) {
                homepageFeatureInput.checked = !!backup.homepageFeatured;
            }
            if (authorMode && backup.authorMode) {
                authorMode.value = backup.authorMode;
            }
            if (authorUserId && backup.authorUserId) {
                authorUserId.value = backup.authorUserId;
            }
            if (authorCustom && backup.authorCustom) {
                authorCustom.value = backup.authorCustom;
            }
            if (authorDisplayInput && backup.authorDisplay) {
                authorDisplayInput.value = backup.authorDisplay;
            }
            if (authorDisplayText && backup.authorDisplay) {
                authorDisplayText.textContent = backup.authorDisplay;
            }
            if (editor && backup.body && 'object' === typeof backup.body) {
                try {
                    editor.commands.setContent(backup.body);
                } catch (error) {
                    // Fall back to leaving the editor empty.
                }
            } else if (!editor && draftInput && 'string' === typeof backup.body) {
                draftInput.value = backup.body;
            }

            if (restoreBanner) {
                restoreBanner.hidden = false;
            }
        }

        if (discardRestore) {
            discardRestore.addEventListener('click', function () {
                clearDraftBackup();
                if (restoreBanner) {
                    restoreBanner.hidden = true;
                }
            });
        }

        function submitWithBlocks(blocks) {
            saveDraftBackup();
            hiddenBlocks.value = JSON.stringify(blocks);
            setSaving(true);
            setSaveState('saving', 'Saving...');
            confirmed = true;
            form.submit();
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                if (confirmed) {
                    return;
                }
                event.preventDefault();
                clearFieldErrors();
                var blocks = collectBlocks();
                if (!validateBeforeSubmit(blocks)) {
                    return;
                }
                hiddenBlocks.value = JSON.stringify(blocks);
                fillConfirmation(blocks);
                if (confirmModal) {
                    confirmModal.show();
                    return;
                }
                submitWithBlocks(blocks);
            });
        }

        if (confirmElement) {
            var confirmSave = confirmElement.querySelector('[data-cp-confirm-save]');
            if (confirmSave) {
                confirmSave.addEventListener('click', function () {
                    clearFieldErrors();
                    var blocks = collectBlocks();
                    if (!validateBeforeSubmit(blocks)) {
                        if (confirmModal) {
                            confirmModal.hide();
                        }
                        return;
                    }
                    saveButton.disabled = true;
                    submitWithBlocks(blocks);
                });
            }
        }

        document.addEventListener('keydown', function (event) {
            if ('Escape' === event.key) {
                if (linkDialog && !linkDialog.hidden) {
                    closeLinkDialog(true);
                }
                if (videoDialog && !videoDialog.hidden) {
                    closeVideoDialog(true);
                }
                if (insertMenu && !insertMenu.hidden) {
                    closeInsertMenu(true);
                }
                closePalettes(false);
            }
        });

        initEditor();
        restoreDraftBackup();
        updateSaveLabel();
        setSaveState('unsaved', 'Unsaved');
    });
}());
