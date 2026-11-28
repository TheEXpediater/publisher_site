/**
 * Create Article workspace.
 *
 * Loaded only on the Create Article screen (cp-article-create). The Edit
 * Article builder keeps using assets/js/article-builder.js unchanged.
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
        var confirmed = false;
        var saving = false;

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
                saveLabel.textContent = 'Publish Article';
            } else if ('private' === status) {
                saveLabel.textContent = 'Save Private Article';
            } else {
                saveLabel.textContent = 'Save Draft';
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
                        library: { type: 'image' },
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
                authorHelp.textContent = 'custom' === mode ? 'Typed author name' : 'Linked to a WordPress account';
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
            authorConfirmElement.querySelector('[data-cp-author-confirm-type]').textContent = 'custom' === author.mode ? 'Typed author' : 'WordPress account';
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
         * Content serialization (Phase 1 temporary document textarea)
         * ---------------------------------------------------------------- */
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
            return draftBlocks();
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

        function submitWithBlocks(blocks) {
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

        updateSaveLabel();
        setSaveState('unsaved', 'Unsaved');
    });
}());
