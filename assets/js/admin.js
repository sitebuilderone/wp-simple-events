(function ($) {
    'use strict';

    $(document).on('click', '.wse-upload-venue-image', function (event) {
        event.preventDefault();

        var $button = $(this);
        var $field = $('#wse_venue_image_id');
        var $preview = $('.wse-venue-image-preview');
        var $remove = $('.wse-remove-venue-image');
        var frame = wp.media({
            title: 'Choose venue image',
            button: {
                text: 'Use this image'
            },
            multiple: false
        });

        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            var imageUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

            $field.val(attachment.id);
            $preview.html('<img src="' + imageUrl + '" alt="">');
            $remove.prop('hidden', false);
            $button.text('Change Image');
        });

        frame.open();
    });

    $(document).on('click', '.wse-remove-venue-image', function (event) {
        event.preventDefault();

        $('#wse_venue_image_id').val('');
        $('.wse-venue-image-preview').empty();
        $('.wse-upload-venue-image').text('Choose Image');
        $(this).prop('hidden', true);
    });
})(jQuery);
