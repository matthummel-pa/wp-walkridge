<?php

defined('ABSPATH') || exit;

/**
 * Shortcode, assets and hooks.
 */
final class WRFM_Plugin
{
    private static ?WRFM_Plugin $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
            self::$instance->hooks();
        }

        return self::$instance;
    }

    private function hooks(): void
    {
        add_action('init', [WRFM_Store::class, 'maybe_upgrade'], 5);
        add_action('wp_initialize_site', [WRFM_Store::class, 'activate_new_site'], 20);
        add_action('init', fn () => add_shortcode('wr_field_map', [$this, 'render_shortcode']));
        add_action('rest_api_init', [WRFM_REST::class, 'register_routes']);
        add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_assets']);
        add_action('admin_menu', [WRFM_Admin::class, 'register_menu']);
        add_filter('plugin_action_links_'.plugin_basename(WRFM_FILE), [WRFM_Admin::class, 'action_links']);
    }

    /**
     * [wr_field_map height="480px" category="Parking" heading="no" list="no" lat="" lng="" zoom=""]
     *
     * @param  array<string, string>|string  $atts  WordPress sends '' when there are none.
     */
    public function render_shortcode($atts): string
    {
        $atts = shortcode_atts([
            'height' => '480px',
            'class' => '',
            'category' => '',
            'heading' => 'yes',
            'list' => 'yes',
            'lat' => '',
            'lng' => '',
            'zoom' => '',
        ], (array) $atts, 'wr_field_map');

        $settings = WRFM_Store::settings();
        $places = WRFM_Store::places(true);
        if ($atts['category'] !== '') {
            $places = array_values(array_filter($places, fn ($p) => strcasecmp($p['category'], $atts['category']) === 0));
        }

        // A point set on the shortcode wins over the saved view.
        $point = WRFM_Store::clean_point($atts);
        $view = $point ? $point + ['zoom' => is_numeric($atts['zoom']) ? max(2, min(19, (float) $atts['zoom'])) : 13] : WRFM_Store::view();

        if (! $places && ! $point) {
            if (! current_user_can('manage_options')) {
                return '';
            }

            return sprintf(
                '<p class="wrfm-empty">%s <a href="%s">%s</a></p>',
                esc_html__('This map has no pins yet, so visitors don’t see it.', 'wr-field-map'),
                esc_url(admin_url('tools.php?page=wr-field-map')),
                esc_html__('Add your first pin', 'wr-field-map')
            );
        }

        // Only a plain CSS length, so the shortcode can't add other styles.
        $height = preg_match('/^\d{1,4}(\.\d{1,4})?(px|em|rem|vh|svh|lvh|dvh|vw)$/D', (string) $atts['height']) ? $atts['height'] : '480px';
        $class = implode(' ', array_map('sanitize_html_class', explode(' ', (string) $atts['class'])));
        $show_heading = $atts['heading'] !== 'no';
        $show_list = $atts['list'] !== 'no' && $places;
        $id = wp_unique_id('wrfm-');

        $this->enqueue_assets();
        ob_start();
        include WRFM_DIR.'templates/map.php';

        return (string) ob_get_clean();
    }

    /** Load styles in the head when the page is known to hold a map, so it doesn't flash unstyled. */
    public function maybe_enqueue_assets(): void
    {
        $post = is_singular() ? get_post() : null;
        if ($post && (has_shortcode($post->post_content, 'wr_field_map') || (has_block('walkridge/area-map', $post) && str_contains($post->post_content, 'field-map')))) {
            $this->enqueue_assets();
        }
    }

    public static function register_leaflet(): void
    {
        $vendor = WRFM_URL.'assets/vendor/';
        $footer = ['in_footer' => true, 'strategy' => 'defer'];
        wp_register_style('wrfm-leaflet', $vendor.'leaflet.css', [], '1.9.4');
        wp_register_script('wrfm-leaflet', $vendor.'leaflet.js', [], '1.9.4', $footer);
        wp_register_script('wrfm-cluster', $vendor.'leaflet.markercluster.js', ['wrfm-leaflet'], '1.5.3', $footer);
    }

    private function enqueue_assets(): void
    {
        if (wp_script_is('wrfm-map', 'enqueued')) {
            return;
        }

        self::register_leaflet();
        $deps = WRFM_Store::settings()['monuments'] ? ['wrfm-cluster'] : ['wrfm-leaflet'];
        wp_enqueue_style('wrfm-map', WRFM_URL.'assets/field-map.css', ['wrfm-leaflet'], WRFM_VERSION);
        wp_enqueue_script('wrfm-map', WRFM_URL.'assets/field-map.js', $deps, WRFM_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
        wp_localize_script('wrfm-map', 'wrfmText', [
            'directions' => __('Directions', 'wr-field-map'),
            'newTab' => __('(opens in a new tab)', 'wr-field-map'),
            'details' => __('See details', 'wr-field-map'),
            'add' => __('Add to my stops', 'wr-field-map'),
            'added' => __('In my stops', 'wr-field-map'),
            /* translators: %s: place name */
            'addedMsg' => __('Added %s.', 'wr-field-map'),
            /* translators: %s: place name */
            'removedMsg' => __('Removed %s.', 'wr-field-map'),
            'remove' => __('Remove', 'wr-field-map'),
            'moveUp' => __('Move up', 'wr-field-map'),
            'full' => __('Your list is full. Remove a stop to add another.', 'wr-field-map'),
            /* translators: %d: number of places */
            'count' => __('%d places shown', 'wr-field-map'),
            'map' => __('Map', 'wr-field-map'),
            'satellite' => __('Satellite', 'wr-field-map'),
            'monument' => __('Monument', 'wr-field-map'),
            'monuments' => __('Monuments', 'wr-field-map'),
            /* translators: %d: number of monuments */
            'cluster' => __('%d monuments. Zoom in.', 'wr-field-map'),
            'route' => __('Open route in Google Maps', 'wr-field-map'),
            /* translators: 1: first stop number, 2: last stop number */
            'routePart' => __('Google Maps: stops %1$d to %2$d', 'wr-field-map'),
            'myStops' => __('My stops', 'wr-field-map'),
        ]);
    }

    /**
     * Map tiles. OpenStreetMap's free tiles suit normal site traffic. A busy site should
     * use its own tile provider through the wrfm_tiles filter.
     *
     * @return array<string, array{url: string, attribution: string, maxZoom: int}>
     */
    public static function tiles(bool $satellite): array
    {
        $tiles = [
            'map' => [
                'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                'maxZoom' => 19,
            ],
        ];
        if ($satellite) {
            $tiles['satellite'] = [
                'url' => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                'attribution' => 'Imagery: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
                'maxZoom' => 19,
            ];
        }

        return (array) apply_filters('wrfm_tiles', $tiles);
    }
}
