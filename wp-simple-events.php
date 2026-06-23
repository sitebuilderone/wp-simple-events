<?php
/**
 * Plugin Name: WP Simple Events
 * Description: Adds Singles Events with venue locations, event dates, featured images, and ticket URLs.
 * Version: 0.1.0
 * Requires PHP: 7.2
 * Author: Offline Dating Events
 * Text Domain: wp-simple-events
 */

if (!defined('ABSPATH')) {
    exit;
}

final class WP_Simple_Events
{
    public const POST_TYPE = 'singles_event';
    public const TAXONOMY = 'singles_event_location';
    public const EVENT_DATETIME_META = '_wse_event_datetime';
    public const EVENT_TICKET_URL_META = '_wse_event_ticket_url';
    public const FEATURED_EVENT_META = '_wse_featured_event';
    public const VENUE_IMAGE_ID_META = '_wse_venue_image_id';
    public const VENUE_ADDRESS_META = '_wse_venue_address';
    public const VENUE_MAP_META = '_wse_venue_map';

    private static $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('init', [$this, 'register_content_types']);
        add_action('add_meta_boxes', [$this, 'add_event_meta_box']);
        add_action('save_post_' . self::POST_TYPE, [$this, 'save_event_meta']);
        add_action(self::TAXONOMY . '_add_form_fields', [$this, 'add_venue_fields']);
        add_action(self::TAXONOMY . '_edit_form_fields', [$this, 'edit_venue_fields']);
        add_action('created_' . self::TAXONOMY, [$this, 'save_venue_meta']);
        add_action('edited_' . self::TAXONOMY, [$this, 'save_venue_meta']);
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [$this, 'event_columns']);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [$this, 'event_column_content'], 10, 2);
        add_filter('manage_edit-' . self::POST_TYPE . '_sortable_columns', [$this, 'sortable_event_columns']);
        add_action('pre_get_posts', [$this, 'sort_admin_events']);
        add_filter('template_include', [$this, 'template_include']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_shortcode('ode_featured_event_card', [$this, 'featured_event_card_shortcode']);
    }

    public static function activate(): void
    {
        self::instance()->register_content_types();
        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }

    public function register_content_types(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => __('Singles Events', 'wp-simple-events'),
                'singular_name' => __('Singles Event', 'wp-simple-events'),
                'add_new_item' => __('Add New Singles Event', 'wp-simple-events'),
                'edit_item' => __('Edit Singles Event', 'wp-simple-events'),
                'new_item' => __('New Singles Event', 'wp-simple-events'),
                'view_item' => __('View Singles Event', 'wp-simple-events'),
                'search_items' => __('Search Singles Events', 'wp-simple-events'),
                'not_found' => __('No singles events found', 'wp-simple-events'),
                'all_items' => __('All Singles Events', 'wp-simple-events'),
                'archives' => __('Singles Events', 'wp-simple-events'),
            ],
            'public' => true,
            'has_archive' => 'singles-events',
            'rewrite' => [
                'slug' => 'singles-events',
                'with_front' => false,
            ],
            'menu_icon' => 'dashicons-calendar-alt',
            'menu_position' => 20,
            'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
            'show_in_rest' => true,
        ]);

        register_taxonomy(self::TAXONOMY, [self::POST_TYPE], [
            'labels' => [
                'name' => __('Singles Event Locations', 'wp-simple-events'),
                'singular_name' => __('Singles Event Location', 'wp-simple-events'),
                'search_items' => __('Search Locations', 'wp-simple-events'),
                'all_items' => __('All Locations', 'wp-simple-events'),
                'edit_item' => __('Edit Location', 'wp-simple-events'),
                'update_item' => __('Update Location', 'wp-simple-events'),
                'add_new_item' => __('Add New Location', 'wp-simple-events'),
                'new_item_name' => __('New Location Name', 'wp-simple-events'),
                'menu_name' => __('Locations', 'wp-simple-events'),
            ],
            'public' => true,
            'hierarchical' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'rewrite' => [
                'slug' => 'singles-event-locations',
                'with_front' => false,
            ],
        ]);

        register_post_meta(self::POST_TYPE, self::EVENT_DATETIME_META, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => static function () {
                return current_user_can('edit_posts');
            },
        ]);

        register_post_meta(self::POST_TYPE, self::EVENT_TICKET_URL_META, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => static function () {
                return current_user_can('edit_posts');
            },
        ]);

        register_post_meta(self::POST_TYPE, self::FEATURED_EVENT_META, [
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => static function () {
                return current_user_can('edit_posts');
            },
        ]);
    }

    public function add_event_meta_box(): void
    {
        add_meta_box(
            'wse_event_details',
            __('Event Details', 'wp-simple-events'),
            [$this, 'render_event_meta_box'],
            self::POST_TYPE,
            'side',
            'high'
        );
    }

    public function render_event_meta_box(WP_Post $post): void
    {
        wp_nonce_field('wse_save_event_meta', 'wse_event_meta_nonce');

        $datetime = get_post_meta($post->ID, self::EVENT_DATETIME_META, true);
        $ticket_url = get_post_meta($post->ID, self::EVENT_TICKET_URL_META, true);
        $featured = (bool) get_post_meta($post->ID, self::FEATURED_EVENT_META, true);
        ?>
        <p>
            <label for="wse_event_datetime"><strong><?php esc_html_e('Date and time', 'wp-simple-events'); ?></strong></label>
            <input type="datetime-local" id="wse_event_datetime" name="wse_event_datetime" value="<?php echo esc_attr($datetime); ?>" class="widefat">
        </p>
        <p>
            <label for="wse_event_ticket_url"><strong><?php esc_html_e('Ticket purchase URL', 'wp-simple-events'); ?></strong></label>
            <input type="url" id="wse_event_ticket_url" name="wse_event_ticket_url" value="<?php echo esc_url($ticket_url); ?>" class="widefat" placeholder="https://www.eventbrite.ca/...">
        </p>
        <p>
            <label>
                <input type="checkbox" name="wse_featured_event" value="1" <?php checked($featured); ?>>
                <strong><?php esc_html_e('Feature this event on the homepage card', 'wp-simple-events'); ?></strong>
            </label>
        </p>
        <?php
    }

    public function save_event_meta(int $post_id): void
    {
        if (!isset($_POST['wse_event_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wse_event_meta_nonce'])), 'wse_save_event_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $datetime = isset($_POST['wse_event_datetime']) ? sanitize_text_field(wp_unslash($_POST['wse_event_datetime'])) : '';
        $ticket_url = isset($_POST['wse_event_ticket_url']) ? esc_url_raw(wp_unslash($_POST['wse_event_ticket_url'])) : '';
        $featured = isset($_POST['wse_featured_event']) ? '1' : '';

        if ($datetime !== '') {
            update_post_meta($post_id, self::EVENT_DATETIME_META, $datetime);
        } else {
            delete_post_meta($post_id, self::EVENT_DATETIME_META);
        }

        if ($ticket_url !== '') {
            update_post_meta($post_id, self::EVENT_TICKET_URL_META, $ticket_url);
        } else {
            delete_post_meta($post_id, self::EVENT_TICKET_URL_META);
        }

        if ($featured) {
            update_post_meta($post_id, self::FEATURED_EVENT_META, '1');
        } else {
            delete_post_meta($post_id, self::FEATURED_EVENT_META);
        }
    }

    public function add_venue_fields(): void
    {
        ?>
        <div class="form-field term-group">
            <label for="wse_venue_image_id"><?php esc_html_e('Featured Image / Logo', 'wp-simple-events'); ?></label>
            <input type="hidden" id="wse_venue_image_id" name="wse_venue_image_id" value="">
            <div class="wse-venue-image-preview"></div>
            <button type="button" class="button wse-upload-venue-image"><?php esc_html_e('Choose Image', 'wp-simple-events'); ?></button>
            <button type="button" class="button wse-remove-venue-image" hidden><?php esc_html_e('Remove Image', 'wp-simple-events'); ?></button>
        </div>
        <div class="form-field term-group">
            <label for="wse_venue_address"><?php esc_html_e('Address', 'wp-simple-events'); ?></label>
            <textarea id="wse_venue_address" name="wse_venue_address" rows="3"></textarea>
        </div>
        <div class="form-field term-group">
            <label for="wse_venue_map"><?php esc_html_e('Google Map URL or embed', 'wp-simple-events'); ?></label>
            <textarea id="wse_venue_map" name="wse_venue_map" rows="4" placeholder="https://maps.google.com/..."></textarea>
        </div>
        <?php
    }

    public function edit_venue_fields(WP_Term $term): void
    {
        $image_id = (int) get_term_meta($term->term_id, self::VENUE_IMAGE_ID_META, true);
        $address = get_term_meta($term->term_id, self::VENUE_ADDRESS_META, true);
        $map = get_term_meta($term->term_id, self::VENUE_MAP_META, true);
        ?>
        <tr class="form-field term-group-wrap">
            <th scope="row"><label for="wse_venue_image_id"><?php esc_html_e('Featured Image / Logo', 'wp-simple-events'); ?></label></th>
            <td>
                <input type="hidden" id="wse_venue_image_id" name="wse_venue_image_id" value="<?php echo esc_attr((string) $image_id); ?>">
                <div class="wse-venue-image-preview"><?php echo $image_id ? wp_get_attachment_image($image_id, 'thumbnail') : ''; ?></div>
                <button type="button" class="button wse-upload-venue-image"><?php esc_html_e('Choose Image', 'wp-simple-events'); ?></button>
                <button type="button" class="button wse-remove-venue-image" <?php echo $image_id ? '' : 'hidden'; ?>><?php esc_html_e('Remove Image', 'wp-simple-events'); ?></button>
            </td>
        </tr>
        <tr class="form-field term-group-wrap">
            <th scope="row"><label for="wse_venue_address"><?php esc_html_e('Address', 'wp-simple-events'); ?></label></th>
            <td><textarea id="wse_venue_address" name="wse_venue_address" rows="3"><?php echo esc_textarea($address); ?></textarea></td>
        </tr>
        <tr class="form-field term-group-wrap">
            <th scope="row"><label for="wse_venue_map"><?php esc_html_e('Google Map URL or embed', 'wp-simple-events'); ?></label></th>
            <td><textarea id="wse_venue_map" name="wse_venue_map" rows="4"><?php echo esc_textarea($map); ?></textarea></td>
        </tr>
        <?php
    }

    public function save_venue_meta(int $term_id): void
    {
        if (!current_user_can('manage_categories')) {
            return;
        }

        $image_id = isset($_POST['wse_venue_image_id']) ? absint($_POST['wse_venue_image_id']) : 0;
        $address = isset($_POST['wse_venue_address']) ? sanitize_textarea_field(wp_unslash($_POST['wse_venue_address'])) : '';
        $map_raw = isset($_POST['wse_venue_map']) ? trim(wp_unslash($_POST['wse_venue_map'])) : '';
        $map = strpos($map_raw, '<iframe') !== false ? wp_kses($map_raw, $this->allowed_map_iframe_html()) : esc_url_raw($map_raw);

        $image_id ? update_term_meta($term_id, self::VENUE_IMAGE_ID_META, $image_id) : delete_term_meta($term_id, self::VENUE_IMAGE_ID_META);
        $address ? update_term_meta($term_id, self::VENUE_ADDRESS_META, $address) : delete_term_meta($term_id, self::VENUE_ADDRESS_META);
        $map ? update_term_meta($term_id, self::VENUE_MAP_META, $map) : delete_term_meta($term_id, self::VENUE_MAP_META);
    }

    public function event_columns(array $columns): array
    {
        $new_columns = [];

        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;

            if ($key === 'title') {
                $new_columns['wse_event_datetime'] = __('Event Date', 'wp-simple-events');
                $new_columns['wse_featured_event'] = __('Featured', 'wp-simple-events');
                $new_columns['wse_ticket_url'] = __('Tickets', 'wp-simple-events');
            }
        }

        return $new_columns;
    }

    public function event_column_content(string $column, int $post_id): void
    {
        if ($column === 'wse_event_datetime') {
            echo esc_html($this->format_event_datetime((string) get_post_meta($post_id, self::EVENT_DATETIME_META, true)));
        }

        if ($column === 'wse_ticket_url') {
            $url = get_post_meta($post_id, self::EVENT_TICKET_URL_META, true);
            echo $url ? '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View', 'wp-simple-events') . '</a>' : '&mdash;';
        }

        if ($column === 'wse_featured_event') {
            echo $this->is_featured_event($post_id) ? esc_html__('Yes', 'wp-simple-events') : '&mdash;';
        }
    }

    public function sortable_event_columns(array $columns): array
    {
        $columns['wse_event_datetime'] = 'wse_event_datetime';

        return $columns;
    }

    public function sort_admin_events(WP_Query $query): void
    {
        if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== self::POST_TYPE) {
            return;
        }

        if ($query->get('orderby') === 'wse_event_datetime') {
            $query->set('meta_key', self::EVENT_DATETIME_META);
            $query->set('orderby', 'meta_value');
        }
    }

    public function template_include(string $template): string
    {
        if (is_post_type_archive(self::POST_TYPE)) {
            return plugin_dir_path(__FILE__) . 'templates/archive-singles_event.php';
        }

        if (is_singular(self::POST_TYPE)) {
            return plugin_dir_path(__FILE__) . 'templates/single-singles_event.php';
        }

        if (is_tax(self::TAXONOMY)) {
            return plugin_dir_path(__FILE__) . 'templates/taxonomy-singles_event_location.php';
        }

        return $template;
    }

    public function enqueue_frontend_assets(): void
    {
        if (is_post_type_archive(self::POST_TYPE) || is_singular(self::POST_TYPE) || is_tax(self::TAXONOMY)) {
            wp_enqueue_style('wp-simple-events', plugin_dir_url(__FILE__) . 'assets/css/wp-simple-events.css', [], '0.1.0');
        }
    }

    public function enqueue_admin_assets(string $hook): void
    {
        $screen = get_current_screen();

        if (!$screen || $screen->taxonomy !== self::TAXONOMY) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('wp-simple-events-admin', plugin_dir_url(__FILE__) . 'assets/js/admin.js', ['jquery'], '0.1.0', true);
        wp_enqueue_style('wp-simple-events-admin', plugin_dir_url(__FILE__) . 'assets/css/admin.css', [], '0.1.0');
    }

    public function featured_event_card_shortcode($atts = []): string
    {
        $atts = is_array($atts) ? $atts : [];
        $provided_atts = $atts;

        $atts = shortcode_atts([
            'source' => 'auto',
            'event_id' => '',
            'countdown' => '2026-05-20T18:30:00',
            'image_id' => '',
            'image_url' => 'https://offlinedatingevents.local/wp-content/uploads/may-2026-singles-speed-dating.png',
            'image_alt' => 'May 2026 Singles Speed Dating Abbotsford',
            'eyebrow' => 'Featured · Selling Fast',
            'title' => '35+ Singles Speed Dating · Abbotsford',
            'date' => 'Wednesday, May 20, 2026',
            'time' => '6:30 PM — 9:45 PM',
            'location' => 'Trading Post Brewing · 3058 Gladwin Rd',
            'button_text' => 'Reserve a Seat',
            'button_url' => 'https://www.eventbrite.ca/e/35-speed-dating-trading-post-abbotsford-may-20-tickets-1988692267105?aff=website',
            'caption' => 'Doors open in',
        ], $atts, 'ode_featured_event_card');

        if ($atts['source'] !== 'manual') {
            $event = $this->get_featured_event_card_event(absint($atts['event_id']));

            if (!$event) {
                return '';
            }

            $atts = $this->event_to_featured_card_atts($event->ID, $atts, $provided_atts);
        }

        $image_id = absint($atts['image_id']);
        $image_html = '';

        if ($image_id) {
            $image_html = wp_get_attachment_image($image_id, 'large', false, [
                'alt' => $atts['image_alt'],
            ]);
        }

        if (!$image_html && $atts['image_url'] !== '') {
            $image_html = sprintf(
                '<img src="%s" alt="%s">',
                esc_url($atts['image_url']),
                esc_attr($atts['image_alt'])
            );
        }

        ob_start();
        ?>
        <div class="ode-feat-card" data-ode-countdown="<?php echo esc_attr($atts['countdown']); ?>">
            <div class="ode-feat-photo">
                <span class="ode-feat-tape"></span>
                <?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>

            <div class="mt-4">
                <span class="ode-eyebrow"><?php echo esc_html($atts['eyebrow']); ?></span>
                <h3 class="ode-feat-title"><?php echo esc_html($atts['title']); ?></h3>

                <?php echo $this->render_featured_event_row('calendar', $atts['date']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $this->render_featured_event_row('clock', $atts['time']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $this->render_featured_event_row('location', $atts['location']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                <div class="ode-feat-divider"></div>
                <div class="ode-cd-caption"><?php echo esc_html($atts['caption']); ?></div>
                <div class="ode-cd">
                    <div class="ode-cd-cell">
                        <div class="ode-cd-num" data-ode-cd="days">0</div>
                        <div class="ode-cd-lbl"><?php esc_html_e('Days', 'wp-simple-events'); ?></div>
                    </div>
                    <div class="ode-cd-cell">
                        <div class="ode-cd-num" data-ode-cd="hours">00</div>
                        <div class="ode-cd-lbl"><?php esc_html_e('Hours', 'wp-simple-events'); ?></div>
                    </div>
                    <div class="ode-cd-cell">
                        <div class="ode-cd-num" data-ode-cd="mins">00</div>
                        <div class="ode-cd-lbl"><?php esc_html_e('Mins', 'wp-simple-events'); ?></div>
                    </div>
                    <div class="ode-cd-cell">
                        <div class="ode-cd-num" data-ode-cd="secs">00</div>
                        <div class="ode-cd-lbl"><?php esc_html_e('Secs', 'wp-simple-events'); ?></div>
                    </div>
                </div>

                <?php if ($atts['button_url'] !== '') : ?>
                    <a href="<?php echo esc_url($atts['button_url']); ?>" class="btn btn-primary w-100 justify-content-center mt-3"><?php echo esc_html($atts['button_text']); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php

        return ob_get_clean() . $this->featured_event_countdown_script();
    }

    public function get_event_datetime(int $post_id): string
    {
        return (string) get_post_meta($post_id, self::EVENT_DATETIME_META, true);
    }

    public function get_ticket_url(int $post_id): string
    {
        return (string) get_post_meta($post_id, self::EVENT_TICKET_URL_META, true);
    }

    public function is_featured_event(int $post_id): bool
    {
        return (bool) get_post_meta($post_id, self::FEATURED_EVENT_META, true);
    }

    public function get_primary_venue(int $post_id): ?WP_Term
    {
        $terms = get_the_terms($post_id, self::TAXONOMY);

        if (empty($terms) || is_wp_error($terms)) {
            return null;
        }

        return array_values($terms)[0];
    }

    public function format_event_datetime(string $datetime, string $format = ''): string
    {
        if ($datetime === '') {
            return __('Date TBA', 'wp-simple-events');
        }

        $event_datetime = date_create_immutable_from_format('Y-m-d\TH:i', $datetime, wp_timezone());
        $timestamp = $event_datetime ? $event_datetime->getTimestamp() : strtotime($datetime);

        if (!$timestamp) {
            return $datetime;
        }

        return wp_date($format ?: get_option('date_format') . ' ' . get_option('time_format'), $timestamp);
    }

    public function render_event_card(int $post_id, bool $show_actions = true, bool $show_links = true): void
    {
        $datetime = $this->get_event_datetime($post_id);
        $venue = $this->get_primary_venue($post_id);
        $ticket_url = $this->get_ticket_url($post_id);
        $excerpt = get_post_field('post_excerpt', $post_id);

        if (!$excerpt) {
            $excerpt = get_post_field('post_content', $post_id);
        }
        ?>
        <article class="wse-event-card">
            <?php if ($show_links) : ?>
                <a class="wse-event-card__image" href="<?php echo esc_url(get_permalink($post_id)); ?>">
                    <?php
                    if (has_post_thumbnail($post_id)) {
                        echo get_the_post_thumbnail($post_id, 'large');
                    }
                    ?>
                </a>
            <?php else : ?>
                <div class="wse-event-card__image">
                    <?php
                    if (has_post_thumbnail($post_id)) {
                        echo get_the_post_thumbnail($post_id, 'large');
                    }
                    ?>
                </div>
            <?php endif; ?>
            <div class="wse-event-card__body">
                <time class="wse-event-card__date" datetime="<?php echo esc_attr($datetime); ?>"><?php echo esc_html($this->format_event_datetime($datetime)); ?></time>
                <h2 class="wse-event-card__title">
                <?php
                if ($show_links) {
                    echo '<a href="' . esc_url(get_permalink($post_id)) . '">' . esc_html(get_the_title($post_id)) . '</a>';
                } else {
                    echo esc_html(get_the_title($post_id));
                }
                ?>
                </h2>
                <?php if ($venue) : ?>
                    <p class="wse-event-card__venue"><?php echo esc_html($venue->name); ?></p>
                <?php endif; ?>
                <p class="wse-event-card__excerpt"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($excerpt), 24)); ?></p>
                <?php if ($show_actions) : ?>
                    <div class="wse-event-card__actions">
                        <a class="wse-button wse-button--secondary" href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php esc_html_e('View Details', 'wp-simple-events'); ?></a>
                        <?php if ($ticket_url) : ?>
                            <a class="wse-button" href="<?php echo esc_url($ticket_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Buy Tickets', 'wp-simple-events'); ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
        <?php
    }

    public function render_google_map(string $map): void
    {
        if ($map === '') {
            return;
        }

        if (strpos($map, '<iframe') !== false) {
            echo '<div class="wse-map">' . wp_kses($map, $this->allowed_map_iframe_html()) . '</div>';
            return;
        }

        echo '<p><a class="wse-button wse-button--secondary" href="' . esc_url($map) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View Map', 'wp-simple-events') . '</a></p>';
    }

    private function get_featured_event_card_event(int $event_id = 0): ?WP_Post
    {
        if ($event_id) {
            $event = get_post($event_id);

            if ($event instanceof WP_Post && $event->post_type === self::POST_TYPE && $event->post_status === 'publish') {
                return $event;
            }

            return null;
        }

        $featured = $this->get_next_upcoming_event(true);

        if ($featured) {
            return $featured;
        }

        return $this->get_next_upcoming_event(false);
    }

    private function get_next_upcoming_event(bool $featured_only): ?WP_Post
    {
        $meta_query = [
            [
                'key' => self::EVENT_DATETIME_META,
                'value' => current_time('Y-m-d\TH:i'),
                'compare' => '>=',
                'type' => 'CHAR',
            ],
        ];

        if ($featured_only) {
            $meta_query[] = [
                'key' => self::FEATURED_EVENT_META,
                'value' => '1',
                'compare' => '=',
            ];
        }

        $events = new WP_Query([
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'meta_key' => self::EVENT_DATETIME_META,
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_query' => $meta_query,
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
        ]);

        if (!$events->have_posts()) {
            wp_reset_postdata();
            return null;
        }

        $event = $events->posts[0];
        wp_reset_postdata();

        return $event instanceof WP_Post ? $event : null;
    }

    private function event_to_featured_card_atts(int $post_id, array $atts, array $provided_atts): array
    {
        $datetime = $this->get_event_datetime($post_id);
        $venue = $this->get_primary_venue($post_id);
        $venue_address = $venue ? (string) get_term_meta($venue->term_id, self::VENUE_ADDRESS_META, true) : '';
        $ticket_url = $this->get_ticket_url($post_id);

        $location = '';
        if ($venue) {
            $location = $venue->name;
            if ($venue_address !== '') {
                $location .= ' · ' . preg_replace('/\s+/', ' ', $venue_address);
            }
        }

        $event_atts = [
            'countdown' => $datetime,
            'image_id' => (string) get_post_thumbnail_id($post_id),
            'image_url' => '',
            'image_alt' => get_the_title($post_id),
            'eyebrow' => $this->is_featured_event($post_id) ? __('Featured · Selling Fast', 'wp-simple-events') : __('Next Upcoming Event', 'wp-simple-events'),
            'title' => get_the_title($post_id),
            'date' => $this->format_event_datetime($datetime, 'l, F j, Y'),
            'time' => $this->format_event_datetime($datetime, get_option('time_format')),
            'location' => $location,
            'button_url' => $ticket_url,
        ];

        foreach ($event_atts as $key => $value) {
            if (!array_key_exists($key, $provided_atts)) {
                $atts[$key] = $value;
            }
        }

        return $atts;
    }

    private function render_featured_event_row(string $icon, string $text): string
    {
        if ($text === '') {
            return '';
        }

        return sprintf(
            '<div class="ode-feat-row">%s%s</div>',
            $this->featured_event_icon($icon),
            esc_html($text)
        );
    }

    private function featured_event_icon(string $icon): string
    {
        $paths = [
            'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path>',
            'clock' => '<circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path>',
            'location' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle>',
        ];

        if (!isset($paths[$icon])) {
            return '';
        }

        return '<svg class="ode-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$icon] . '</svg>';
    }

    private function featured_event_countdown_script(): string
    {
        static $script_rendered = false;

        if ($script_rendered) {
            return '';
        }

        $script_rendered = true;

        ob_start();
        ?>
        <script>
          (function () {
            const initCountdowns = () => {
              const cards = document.querySelectorAll('[data-ode-countdown]:not([data-ode-countdown-ready])');

              cards.forEach((card) => {
                card.setAttribute('data-ode-countdown-ready', 'true');

                const end = new Date(card.getAttribute('data-ode-countdown'));
                if (isNaN(end)) return;

                const daysEl = card.querySelector('[data-ode-cd="days"]');
                const hoursEl = card.querySelector('[data-ode-cd="hours"]');
                const minsEl = card.querySelector('[data-ode-cd="mins"]');
                const secsEl = card.querySelector('[data-ode-cd="secs"]');
                const captionEl = card.querySelector('.ode-cd-caption');
                const pad = (num) => String(num).padStart(2, '0');

                const update = () => {
                  const diff = Math.max(0, end - new Date());
                  const totalSeconds = Math.floor(diff / 1000);
                  const days = Math.floor(totalSeconds / 86400);
                  const hours = Math.floor((totalSeconds % 86400) / 3600);
                  const mins = Math.floor((totalSeconds % 3600) / 60);
                  const secs = totalSeconds % 60;

                  if (daysEl) daysEl.textContent = days;
                  if (hoursEl) hoursEl.textContent = pad(hours);
                  if (minsEl) minsEl.textContent = pad(mins);
                  if (secsEl) secsEl.textContent = pad(secs);

                  if (!diff) {
                    if (captionEl) captionEl.textContent = 'Doors are open';
                    clearInterval(timer);
                  }
                };

                const timer = setInterval(update, 1000);
                update();
              });
            };

            if (document.readyState === 'loading') {
              document.addEventListener('DOMContentLoaded', initCountdowns);
            } else {
              initCountdowns();
            }
          })();
        </script>
        <?php

        return ob_get_clean();
    }

    private function allowed_map_iframe_html(): array
    {
        return [
            'iframe' => [
                'src' => true,
                'width' => true,
                'height' => true,
                'style' => true,
                'allowfullscreen' => true,
                'loading' => true,
                'referrerpolicy' => true,
            ],
        ];
    }
}

WP_Simple_Events::instance();

register_activation_hook(__FILE__, ['WP_Simple_Events', 'activate']);
register_deactivation_hook(__FILE__, ['WP_Simple_Events', 'deactivate']);
