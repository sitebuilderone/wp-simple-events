<?php
/**
 * Singles Event single template.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$events = WP_Simple_Events::instance();
?>

<main id="primary" class="wse-single-event">
    <?php while (have_posts()) : the_post(); ?>
        <?php
        $post_id = get_the_ID();
        $datetime = $events->get_event_datetime($post_id);
        $ticket_url = $events->get_ticket_url($post_id);
        $is_past_event = $datetime !== '' && $datetime < current_time('Y-m-d\TH:i');
        $upcoming_events_url = get_post_type_archive_link(WP_Simple_Events::POST_TYPE) ?: home_url('/singles-events/');
        $venue = $events->get_primary_venue($post_id);
        $venue_address = $venue ? get_term_meta($venue->term_id, WP_Simple_Events::VENUE_ADDRESS_META, true) : '';
        $venue_map = $venue ? get_term_meta($venue->term_id, WP_Simple_Events::VENUE_MAP_META, true) : '';
        $event_url = get_permalink($post_id);
        $event_description = get_the_excerpt($post_id);

        if ($event_description === '') {
            $event_description = wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), 40);
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => get_the_title($post_id),
            'url' => $event_url,
            'description' => $event_description,
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'eventStatus' => 'https://schema.org/EventScheduled',
            'organizer' => [
                '@type' => 'Organization',
                'name' => get_bloginfo('name'),
                'url' => home_url('/'),
            ],
        ];

        if ($datetime !== '') {
            $event_datetime = date_create_immutable_from_format('Y-m-d\TH:i', $datetime, wp_timezone());
            $schema['startDate'] = $event_datetime ? $event_datetime->format(DATE_W3C) : $datetime;
        }

        if (has_post_thumbnail($post_id)) {
            $image_url = get_the_post_thumbnail_url($post_id, 'full');

            if ($image_url) {
                $schema['image'] = [$image_url];
            }
        }

        if ($venue) {
            $schema['location'] = [
                '@type' => 'Place',
                'name' => $venue->name,
            ];

            if ($venue_address) {
                $schema['location']['address'] = wp_strip_all_tags($venue_address);
            }
        }

        if ($ticket_url && !$is_past_event) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'url' => $ticket_url,
                'availability' => 'https://schema.org/InStock',
                'validFrom' => get_the_date(DATE_W3C, $post_id),
            ];
        }
        ?>
        <article <?php post_class('wse-event-detail'); ?>>
            <script type="application/ld+json">
                <?php echo wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </script>

            <header class="wse-event-hero">
                <?php if (has_post_thumbnail()) : ?>
                    <div class="wse-event-hero__image"><?php the_post_thumbnail('large'); ?></div>
                <?php endif; ?>
                <div class="wse-event-hero__content">
                    <time class="wse-eyebrow" datetime="<?php echo esc_attr($datetime); ?>"><?php echo esc_html($events->format_event_datetime($datetime)); ?></time>
                    <h1><?php the_title(); ?></h1>
                    <?php if ($venue) : ?>
                        <p class="wse-event-venue">
                            <a href="<?php echo esc_url(get_term_link($venue)); ?>"><?php echo esc_html($venue->name); ?></a>
                            <?php echo $venue_address ? ' · ' . esc_html($venue_address) : ''; ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($is_past_event) : ?>
                        <a class="wse-button" href="<?php echo esc_url($upcoming_events_url); ?>"><?php esc_html_e('View upcoming events', 'wp-simple-events'); ?></a>
                    <?php elseif ($ticket_url) : ?>
                        <a class="wse-button" href="<?php echo esc_url($ticket_url); ?>" rel="noopener noreferrer"><?php esc_html_e('Buy Tickets', 'wp-simple-events'); ?></a>
                    <?php endif; ?>
                </div>
            </header>

            <div class="wse-event-content">
                <?php the_content(); ?>
            </div>

            <?php if ($venue && ($venue_address || $venue_map)) : ?>
                <section class="wse-venue-details">
                    <h2><?php echo esc_html($venue->name); ?></h2>
                    <?php if ($venue_address) : ?>
                        <p><?php echo nl2br(esc_html($venue_address)); ?></p>
                    <?php endif; ?>
                    <?php $events->render_google_map((string) $venue_map); ?>
                </section>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
</main>

<?php
get_footer();
