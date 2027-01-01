<?php

defined('ABSPATH') || exit;

/**
 * POST /wp-json/wr-field-map/v1/map        Save pins, view and settings (admins only).
 * GET  /wp-json/wr-field-map/v1/monuments  Optional Gettysburg monument layer.
 */
final class WRFM_REST
{
    public static function register_routes(): void
    {
        register_rest_route('wr-field-map/v1', '/map', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'save_map'],
            'permission_callback' => fn () => current_user_can('manage_options'),
            'args' => [
                'places' => ['required' => true, 'type' => 'array', 'maxItems' => WRFM_Store::MAX_PLACES, 'items' => ['type' => 'object']],
                'view' => ['required' => true, 'type' => 'object'],
                'settings' => ['required' => true, 'type' => 'object'],
            ],
        ]);

        register_rest_route('wr-field-map/v1', '/monuments', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'get_monuments'],
            'permission_callback' => '__return_true',
        ]);
    }

    public static function save_map(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $places = (array) $request['places'];

        // Refuse the whole save instead of quietly dropping a pin.
        foreach (array_values($places) as $i => $place) {
            if (! WRFM_Store::is_valid_place($place)) {
                return new WP_Error(
                    'wrfm_invalid_pin',
                    /* translators: %d: pin number */
                    sprintf(__('Pin %d needs a plain-text name and valid coordinates.', 'wr-field-map'), $i + 1),
                    ['status' => 400]
                );
            }
        }

        WRFM_Store::save($places, (array) $request['view'], (array) $request['settings']);

        // Send back what was stored, so the editor shows exactly that.
        return new WP_REST_Response([
            'places' => WRFM_Store::places(),
            'view' => WRFM_Store::view(),
            'settings' => WRFM_Store::settings(),
        ]);
    }

    public static function get_monuments(): WP_REST_Response
    {
        $data = WRFM_Store::settings()['monuments']
            ? wp_json_file_decode(WRFM_DIR.'data/gettysburg-monuments.json', ['associative' => true])
            : null;

        $response = new WP_REST_Response($data ?: ['attribution' => '', 'monuments' => []]);
        $response->header('Cache-Control', 'public, max-age=3600');

        return $response;
    }
}
