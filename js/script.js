;(function($, window){
    'use strict';

    const l10n = Object.assign({
        frameTitle: 'Choose an image',
        frameButton: 'Set category image',
        addImage: 'Add Image',
        changeImage: 'Change Image',
        copied: 'Copied',
        copyFailed: 'Copy failed'
    }, window.rdvCategoryImageL10n || {});

    const RDVCategoryImage = {
        mediaFrame: null,
        currentRow: null,
        placeholder: null,

        init() {
            this.placeholder = $('.rdv-image-placeholder-input').attr('value') || '';
            this.bindUI();
            this.bindQuickEdit();
            this.setupInitialState();
            this.bindAjaxEvents();
        },

        bindQuickEdit() {
            const self = this;

            if (typeof window.inlineEditTax !== 'undefined') {
                const wpInlineEditTax = window.inlineEditTax.edit;
                window.inlineEditTax.edit = function(id) {
                    wpInlineEditTax.apply(this, arguments);

                    let tagId = 0;
                    if (typeof id === 'object') {
                        tagId = parseInt(this.getId(id), 10);
                    } else {
                        tagId = parseInt(id, 10);
                    }

                    if (tagId > 0) {
                        self.populateQuickEdit(tagId);
                    }
                };
            }

            $(document).on('click', '.editinline', function() {
                const $tr = $(this).closest('tr');
                const tagId = $tr.attr('id') ? parseInt($tr.attr('id').replace('tag-', ''), 10) : 0;
                if (tagId > 0) {
                    setTimeout(() => {
                        self.populateQuickEdit(tagId);
                    }, 50);
                }
            });
        },

        populateQuickEdit(tagId) {
            const $row = $('#tag-' + tagId);
            const $editRow = $('#edit-' + tagId);
            if (!$editRow.length) return;

            const $wrapper = $row.find('.rdv-category-image-wrapper');
            const imageId = $wrapper.data('image-id') ? String($wrapper.data('image-id')) : '';
            const imageUrl = $wrapper.data('image-url') ? String($wrapper.data('image-url')) : '';
            const placeholder = $editRow.find('.rdv-image-placeholder-input').val() || this.placeholder;

            const $input = $editRow.find('.rdv-category-image-id');
            const $img = $editRow.find('.rdv-category-thumbnail img');
            const $button = $editRow.find('.rdv_cat_tax_media_button');
            const $removeButton = $editRow.find('.rdv_cat_tax_media_remove');

            $input.val(imageId);
            if (imageId && imageUrl) {
                $img.attr('src', imageUrl);
                this.setMediaButtonLabel($button, true);
                $removeButton.show();
            } else {
                $img.attr('src', placeholder);
                this.setMediaButtonLabel($button, false);
                $removeButton.hide();
            }
        },

        bindUI() {
            $(document)
                .on('click', '.rdv_cat_tax_media_button', (e) => this.openMediaFrame(e))
                .on('click', '.rdv_cat_tax_media_remove', (e) => this.removeImage(e))
                .on('change', '.select-category-thumbnail', (e) => this.updateShortcode(e))
                .on('click', '.rdv-copy-text', (e) => this.handleCopyClick(e))
                .on('keydown', '.rdv-copy-text', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.handleCopyClick(e);
                    }
                });
        },

        setupInitialState() {
            $('.rdv-cat-img-row').each(function() {
                const $row = $(this);
                const $input = $row.find('.rdv-category-image-id');
                const $button = $row.find('.rdv_cat_tax_media_button');
                const $removeButton = $row.find('.rdv_cat_tax_media_remove');
                if ($input.val()) {
                    RDVCategoryImage.setMediaButtonLabel($button, true);
                    $removeButton.show();
                } else {
                    RDVCategoryImage.setMediaButtonLabel($button, false);
                    $removeButton.hide();
                }
            });
        },

        setMediaButtonLabel($button, hasImage) {
            if (!$button || !$button.length) return;

            const addLabel = $button.data('label-add') || l10n.addImage;
            const changeLabel = $button.data('label-change') || l10n.changeImage;
            $button.val(hasImage ? changeLabel : addLabel);
        },

        openMediaFrame(event) {
            event.preventDefault();
            const wpMedia = window.wp && window.wp.media ? window.wp.media : null;
            if (!wpMedia) return;

            this.currentRow = $(event.currentTarget).closest('.rdv-cat-img-row');

            const refreshSelection = () => {
                if (!this.mediaFrame) return;
                const selection = this.mediaFrame.state().get('selection');
                selection.reset();

                const hiddenInput = this.currentRow.find('.rdv-category-image-id');
                const imageId = parseInt(hiddenInput.val(), 10);
                if (imageId > 0) {
                    const attachment = wpMedia.attachment(imageId);
                    if (attachment) {
                        const addToSelection = () => selection.add(attachment);
                        // If the attachment is already loaded, add immediately; otherwise fetch then add
                        if (attachment.get && attachment.get('url')) {
                            addToSelection();
                        } else if (attachment.fetch) {
                            attachment.fetch().done(addToSelection);
                        } else {
                            selection.add(attachment);
                        }
                    }
                }
            };

            if (this.mediaFrame) {
                refreshSelection();
                this.mediaFrame.open();
                return;
            }

            this.mediaFrame = wpMedia({
                title: l10n.frameTitle,
                button: { text: l10n.frameButton },
                multiple: false
            });

            const setCustomImage = () => {
                const attachment = this.mediaFrame.state().get('selection').first().toJSON();
                const sizes = attachment && attachment.sizes ? attachment.sizes : {};
                const thumbUrl = (sizes.thumbnail && sizes.thumbnail.url)
                    || (sizes.full && sizes.full.url)
                    || attachment.url
                    || '';
                this.currentRow.find('.rdv-category-image-id').val(attachment.id);
                if (thumbUrl) {
                    this.currentRow.find('img').attr('src', thumbUrl);
                }
                this.setMediaButtonLabel(this.currentRow.find('.rdv_cat_tax_media_button'), true);
                this.currentRow.find('.rdv_cat_tax_media_remove').show();
            };

            this.mediaFrame.on('open', refreshSelection);

            this.mediaFrame.off('select');
            this.mediaFrame.on('select', setCustomImage);
            this.mediaFrame.open();
        },

        removeImage(event) {
            event.preventDefault();
            this.currentRow = $(event.currentTarget).closest('.rdv-cat-img-row');
            this.currentRow.find('img').attr('src', this.placeholder);
            this.currentRow.find('.rdv-category-image-id').val('');
            this.setMediaButtonLabel(this.currentRow.find('.rdv_cat_tax_media_button'), false);
            this.currentRow.find('.rdv_cat_tax_media_remove').hide();
        },

        bindAjaxEvents() {
            // Prefer ajaxSuccess over ajaxComplete; filter specifically for add-tag
            $(document).on('ajaxSuccess', (evt, xhr, settings) => {
                if (!settings || typeof settings.data !== 'string') return;
                if (settings.data.indexOf('action=add-tag') === -1) return;

                // Parse and check WP AJAX response
                let ok = true;
                try {
                    const res = window.wpAjax ? window.wpAjax.parseAjaxResponse(xhr.responseXML, 'ajax-response') : null;
                    ok = !!(res && !res.errors);
                } catch (e) { ok = false; }
                if (!ok) return;

                // Clear Thumbnail fields on submit
                const $new = $('.rdv-cat-img-new');
                $new.find('.rdv-category-thumbnail img').attr('src', this.placeholder);
                $new.find('.rdv-category-image-id').val('');
                $new.find('.rdv_cat_tax_media_remove').hide();
                this.setMediaButtonLabel($new.find('.rdv_cat_tax_media_button'), false);
            });
        },

        updateShortcode(event) {
            const selectEl = $(event.currentTarget);
            const termId = selectEl.data('term-id');
            const size = selectEl.val();
            const shortcode = size ? `[rdv_category_image term_id="${termId}" size="${size}"]` : `[rdv_category_image term_id="${termId}"]`;
            $('#category-shortcode-term_' + termId).text(shortcode);
        },

        async handleCopyClick(event) {
            event.preventDefault();
            const $el = $(event.currentTarget);
            const copyData = $el.data('copy');
            const text = (copyData !== undefined && copyData !== null ? copyData : $el.text()).trim();
            const ok = await this.copyToClipboard(text);
            if (ok) {
                $el.addClass('copied').attr('aria-label', l10n.copied);
                setTimeout(() => $el.removeClass('copied'), 1200);
            } else {
                $el.attr('aria-label', l10n.copyFailed);
                if (window.console) console.error('Copy failed:', text);
            }
        },

        async copyToClipboard(text) {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    return true;
                }
            } catch (e) {}

            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            return ok;
        }
    };

    $(function(){ RDVCategoryImage.init(); });
})(jQuery, window);