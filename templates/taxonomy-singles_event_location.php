<?php
/**
 * Singles Event Location taxonomy template.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$events = WP_Simple_Events::instance();
$term = get_queried_object();
$image_id = $term instanceof WP_Term ? (int) get_term_meta($term->term_id, WP_Simple_Events::VENUE_IMAGE_ID_META, true) : 0;
$address = $term instanceof WP_Term ? (string) get_term_meta($term->term_id, WP_Simple_Events::VENUE_ADDRESS_META, true) : '';
$map = $term instanceof WP_Term ? (string) get_term_meta($term->term_id, WP_Simple_Events::VENUE_MAP_META, true) : '';
?>

<main id="primary" class="wse-location-page">
    <?php if ($term instanceof WP_Term) : ?>
        <header class="wse-location-header">
            <?php if ($image_id) : ?>
                <div class="wse-location-logo"><?php echo wp_get_attachment_image($image_id, 'medium'); ?></div>
            <?php endif; ?>
            <div>
                <p class="wse-eyebrow"><?php esc_html_e('Singles Event Location', 'wp-simple-events'); ?></p>
                <h1><?php echo esc_html($term->name); ?></h1>
                <?php if ($address) : ?>
                    <p><?php echo nl2br(esc_html($address)); ?></p>
                <?php endif; ?>
            </div>
        </header>

        <?php $events->render_google_map($map); ?>
    <?php endif; ?>

    <section class="wse-events-section">
        <h2><?php esc_html_e('Events at this location', 'wp-simple-events'); ?></h2>
        <div class="wse-event-grid">
            <?php if (have_posts()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <?php $events->render_event_card(get_the_ID()); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p><?php esc_html_e('No events are listed for this location yet.', 'wp-simple-events'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php
get_footer();
