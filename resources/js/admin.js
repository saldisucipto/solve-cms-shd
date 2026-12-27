import $ from 'jquery';

window.$ = window.jQuery = $;

$(function () {
    const closeSidebar = function () {
        $('#admin-sidebar').addClass('-translate-x-full');
        $('#admin-sidebar-overlay').addClass('hidden');
    };

    $(document).on('click', '[data-sidebar-toggle]', function () {
        $('#admin-sidebar').toggleClass('-translate-x-full');
        $('#admin-sidebar-overlay').toggleClass('hidden');
    });

    $(document).on('click', '[data-sidebar-close]', closeSidebar);

    $(document).on('click', '[data-modal-open]', function () {
        $('#' + $(this).data('modal-open')).removeClass('hidden');
    });

    $(document).on('click', '[data-modal-close]', function () {
        $(this).closest('[data-modal]').addClass('hidden');
    });

    $(document).on('keydown', function (event) {
        if (event.key === 'Escape') {
            $('[data-modal]').addClass('hidden');
            closeSidebar();
        }
    });

    $(document).on('submit', 'form[data-confirm]', function (event) {
        if (! window.confirm($(this).data('confirm'))) {
            event.preventDefault();
        }
    });

    $(document).on('click', '[data-alert-dismiss]', function () {
        $(this).closest('[data-alert]').remove();
    });

    const mediaPicker = {
        searchTimer: null,
        target: null,
        preview: null,

        load: function (search) {
            const grid = $('#media-picker-grid');

            $.getJSON(grid.data('url'), { search: search || '' }, function (response) {
                grid.empty();

                if (! response.data.length) {
                    grid.append('<p class="col-span-full py-8 text-center text-sm text-neutral-500">No media found.</p>');
                    return;
                }

                response.data.forEach(function (item) {
                    const extension = $('<div>').text(item.extension || 'FILE').html();
                    const preview = item.is_image
                        ? '<img src="' + item.url + '" alt="" class="h-24 w-full object-cover">'
                        : '<div class="flex h-24 items-center justify-center bg-neutral-100 text-xs font-semibold text-neutral-500">' + extension + '</div>';

                    const button = $(
                        '<button type="button" class="media-picker-item overflow-hidden rounded-md border border-neutral-200 bg-white text-left transition hover:border-neutral-900">' +
                            preview +
                            '<span class="block truncate px-2 py-1.5 text-xs text-neutral-700"></span>' +
                        '</button>'
                    );

                    button.attr('data-media-path', item.path);
                    button.attr('data-media-url', item.url);
                    button.find('span').text(item.name);

                    grid.append(button);
                });
            });
        },
    };

    $(document).on('click', '[data-media-picker]', function () {
        mediaPicker.target = $('#' + $(this).data('media-picker'));
        mediaPicker.preview = $(this).data('media-preview') ? $('#' + $(this).data('media-preview')) : null;

        $('[data-media-picker-search]').val('');
        mediaPicker.load('');
        $('#media-picker-modal').removeClass('hidden');
    });

    $(document).on('click', '.media-picker-item', function () {
        if (mediaPicker.target) {
            mediaPicker.target.val($(this).data('media-path')).trigger('change');
        }

        if (mediaPicker.preview) {
            mediaPicker.preview.attr('src', $(this).data('media-url')).removeClass('hidden');
        }

        $('#media-picker-modal').addClass('hidden');
    });

    $(document).on('input', '[data-media-picker-search]', function () {
        const value = $(this).val();

        window.clearTimeout(mediaPicker.searchTimer);
        mediaPicker.searchTimer = window.setTimeout(function () {
            mediaPicker.load(value);
        }, 250);
    });

    const updateRepeaterState = function ($wrapper) {
        const count = $wrapper.find('[data-repeater-item]').length;
        const min = parseInt($wrapper.attr('data-min-items') || '0', 10) || 0;
        const max = parseInt($wrapper.attr('data-max-items') || '0', 10) || 0;

        $wrapper.find('[data-repeater-empty]').toggleClass('hidden', count > 0);
        $wrapper.find('[data-repeater-add]').prop('disabled', max > 0 && count >= max);
        $wrapper.find('[data-repeater-remove]').prop('disabled', count <= min);
    };

    $('[data-repeater]').each(function () {
        updateRepeaterState($(this));
    });

    $(document).on('click', '[data-repeater-add]', function () {
        const $wrapper = $(this).closest('[data-repeater]');
        const $items = $wrapper.find('[data-repeater-items]');
        const $template = $wrapper.find('template[data-repeater-template]');
        const max = parseInt($wrapper.attr('data-max-items') || '0', 10) || 0;

        if (max > 0 && $items.find('[data-repeater-item]').length >= max) {
            return;
        }

        let index = parseInt($wrapper.attr('data-next-index') || '0', 10);

        if (Number.isNaN(index)) {
            index = 0;
        }

        const html = ($template.html() || '').replace(/__INDEX__/g, String(index));

        $items.append(html);
        $wrapper.attr('data-next-index', index + 1);
        updateRepeaterState($wrapper);
    });

    $(document).on('click', '[data-repeater-remove]', function () {
        const $wrapper = $(this).closest('[data-repeater]');
        $(this).closest('[data-repeater-item]').remove();
        updateRepeaterState($wrapper);
    });

    const renumberSections = function ($list) {
        $list.find('[data-section-card]').each(function (index) {
            $(this).find('[data-section-order]').val(index);
        });
    };

    $(document).on('click', '[data-section-move]', function () {
        const direction = $(this).data('section-move');
        const $card = $(this).closest('[data-section-card]');
        const $list = $card.closest('[data-sections-list]');
        const $cards = $list.find('[data-section-card]');
        const current = $cards.index($card);

        if (direction === 'up' && current > 0) {
            $card.insertBefore($cards.eq(current - 1));
        } else if (direction === 'down' && current < $cards.length - 1) {
            $card.insertAfter($cards.eq(current + 1));
        } else {
            return;
        }

        renumberSections($list);
    });

    $(document).on('input change', '[data-color-picker]', function () {
        $(this).closest('div').find('[data-color-input]').val($(this).val());
    });

    $(document).on('input', '[data-color-input]', function () {
        const value = $(this).val();

        if (/^#[0-9a-fA-F]{6}$/.test(value)) {
            $(this).closest('div').find('[data-color-picker]').val(value.toLowerCase());
        }
    });

    const updateSeoPreview = function ($panel) {
        const value = function (name) {
            const $input = $panel.find('[data-seo-field="' + name + '"]');
            return $input.length ? ($input.val() || '').trim() : '';
        };

        const fallbackTitle = $panel.attr('data-seo-fallback-title') || '';
        const fallbackDescription = $panel.attr('data-seo-fallback-description') || '';
        const title = value('title') || fallbackTitle;
        const description = value('description') || fallbackDescription;
        const ogTitle = value('og_title') || title;
        const ogDescription = value('og_description') || description;
        const twitterTitle = value('twitter_title') || ogTitle;
        const twitterDescription = value('twitter_description') || ogDescription;

        $panel.find('[data-seo-preview="title"]').text(title);
        $panel.find('[data-seo-preview="description"]').text(description);
        $panel.find('[data-seo-preview="og-title"]').text(ogTitle);
        $panel.find('[data-seo-preview="og-description"]').text(ogDescription);
        $panel.find('[data-seo-preview="twitter-title"]').text(twitterTitle);
        $panel.find('[data-seo-preview="twitter-description"]').text(twitterDescription);

        const $form = $panel.closest('form');
        const slug = $form.length ? ($form.find('input[name="slug"]').val() || '').trim() : '';
        const baseUrl = $panel.attr('data-seo-base-url') || '';
        const prefix = $panel.attr('data-seo-path-prefix') || '/';

        if (slug !== '') {
            const path = prefix === '/' ? '/' + slug.replace(/^\/+/, '') : prefix + slug.replace(/^\/+/, '');
            $panel.find('[data-seo-preview="url"]').text(baseUrl + path);
        } else {
            $panel.find('[data-seo-preview="url"]').text($panel.attr('data-seo-fallback-url') || baseUrl);
        }
    };

    $(document).on('input change', '[data-seo-panel] [data-seo-field]', function () {
        updateSeoPreview($(this).closest('[data-seo-panel]'));
    });

    $(document).on('input change', 'form input[name="slug"]', function () {
        const $panel = $(this).closest('form').find('[data-seo-panel]');

        if ($panel.length) {
            updateSeoPreview($panel);
        }
    });

    $('[data-seo-panel]').each(function () {
        updateSeoPreview($(this));
    });
});
