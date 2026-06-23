<?php
/**
 * Singles Events archive template.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$events = WP_Simple_Events::instance();
$now = current_time('Y-m-d\TH:i');

$upcoming = new WP_Query([
    'post_type' => WP_Simple_Events::POST_TYPE,
    'posts_per_page' => -1,
    'meta_key' => WP_Simple_Events::EVENT_DATETIME_META,
    'orderby' => 'meta_value',
    'order' => 'ASC',
    'meta_query' => [
        [
            'key' => WP_Simple_Events::EVENT_DATETIME_META,
            'value' => $now,
            'compare' => '>=',
            'type' => 'CHAR',
        ],
    ],
]);

$past = new WP_Query([
    'post_type' => WP_Simple_Events::POST_TYPE,
    'posts_per_page' => -1,
    'meta_key' => WP_Simple_Events::EVENT_DATETIME_META,
    'orderby' => 'meta_value',
    'order' => 'DESC',
    'meta_query' => [
        [
            'key' => WP_Simple_Events::EVENT_DATETIME_META,
            'value' => $now,
            'compare' => '<',
            'type' => 'CHAR',
        ],
    ],
]);
?>

<main id="primary" class="wse-events-page">
    <header class="wse-page-header">
        <p class="wse-eyebrow"><?php esc_html_e('Offline Dating Events', 'wp-simple-events'); ?></p>
        <h1><?php esc_html_e('Singles Events', 'wp-simple-events'); ?></h1>
    </header>

    <section class="wse-events-section" aria-labelledby="wse-upcoming-events">
        <h2 id="wse-upcoming-events"><?php esc_html_e('Upcoming Events', 'wp-simple-events'); ?></h2>
        <div class="wse-event-grid">
            <?php if ($upcoming->have_posts()) : ?>
                <?php while ($upcoming->have_posts()) : $upcoming->the_post(); ?>
                    <?php $events->render_event_card(get_the_ID()); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p><?php esc_html_e('No upcoming events are currently scheduled.', 'wp-simple-events'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="wse-events-section" aria-labelledby="wse-past-events">
        <h2 id="wse-past-events"><?php esc_html_e('Past Events', 'wp-simple-events'); ?></h2>
        <div class="wse-event-grid">
            <?php if ($past->have_posts()) : ?>
                <?php while ($past->have_posts()) : $past->the_post(); ?>
                    <?php $events->render_event_card(get_the_ID(), false, false); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p><?php esc_html_e('No past events yet.', 'wp-simple-events'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php
wp_reset_postdata();
get_footer();
