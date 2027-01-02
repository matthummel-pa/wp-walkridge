<?php

defined('ABSPATH') || exit;

/**
 * Reads, cleans and saves the map: pins, starting view and settings.
 */
final class WRFM_Store
{
    public const MAX_PLACES = 300;

    /** 1.x stored fixed category slugs. */
    private const OLD_CATEGORIES = [
        'ridge' => 'Ridge',
        'hill' => 'Hill',
        'hike' => 'Hike ground',
        'downtown' => 'Downtown',
        'meet' => 'Meeting point',
        'monument' => 'Monument',
        'area' => 'Area',
    ];

    /** @param  bool  $network_wide  Activated for every site in a network at once. */
    public static function activate($network_wide = false): void
    {
        if (! $network_wide || ! is_multisite()) {
            self::mark_new_install();

            return;
        }

        foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site_id) {
            switch_to_blog($site_id);
            self::mark_new_install();
            restore_current_blog();
        }
    }

    /** A site added to the network later is a new install too. */
    public static function activate_new_site(WP_Site $site): void
    {
        switch_to_blog((int) $site->blog_id);
        self::mark_new_install();
        restore_current_blog();
    }

    private static function mark_new_install(): void
    {
        if (get_option('wrfm_version') === false && get_option('wrfm_places_custom') === false) {
            update_option('wrfm_version', WRFM_VERSION);
        }
    }

    /**
     * 1.x always showed the built-in Gettysburg pins. Save them as real pins once, so
     * an updated site looks the same and the owner can finally edit them.
     */
    public static function maybe_upgrade(): void
    {
        if (get_option('wrfm_version') !== false) {
            return;
        }

        $old = get_option('wrfm_places_custom');
        if ($old) {
            // 2.0 has a pin limit and needs a name and valid coordinates. Keep the original in case a pin doesn't fit.
            add_option('wrfm_places_1x_backup', $old, '', false);
        } else {
            update_option('wrfm_places_custom', self::sample_places(), false);
        }
        add_option('wrfm_settings', ['monuments' => true, 'satellite' => true] + self::default_settings(), '', false);
        update_option('wrfm_version', WRFM_VERSION);
    }

    /* ── Read ────────────────────────────────────────────────────────────── */

    /** @return list<array{id: string, title: string, blurb: string, category: string, link: string, linkLabel: string, lat: float, lng: float, visible: bool}> */
    public static function places(bool $only_visible = false): array
    {
        $places = self::clean_places((array) get_option('wrfm_places_custom', []));

        return $only_visible ? array_values(array_filter($places, fn ($p) => $p['visible'])) : $places;
    }

    /** @return array{lat: float, lng: float, zoom: float}|null Null means "fit all pins". */
    public static function view(): ?array
    {
        $saved = (array) get_option('wrfm_maps_config', []);

        // 1.x nested the coordinates under "center".
        return self::clean_view(isset($saved['center']) ? (array) $saved['center'] + $saved : $saved);
    }

    /** @return array{heading: string, intro: string, contact: string, stops: bool, satellite: bool, monuments: bool} */
    public static function settings(): array
    {
        return self::clean_settings((array) get_option('wrfm_settings', []));
    }

    /** @return list<array<string, mixed>> */
    public static function sample_places(): array
    {
        $data = wp_json_file_decode(WRFM_DIR.'data/gettysburg-sample.json', ['associative' => true]);

        return self::clean_places((array) ($data['places'] ?? []));
    }

    /** @return array{heading: string, intro: string, contact: string, stops: bool, satellite: bool, monuments: bool} */
    private static function default_settings(): array
    {
        return ['heading' => '', 'intro' => '', 'contact' => '', 'stops' => true, 'satellite' => false, 'monuments' => false];
    }

    /* ── Write ───────────────────────────────────────────────────────────── */

    public static function save(array $places, array $view, array $settings): void
    {
        update_option('wrfm_places_custom', self::clean_places($places), false);
        update_option('wrfm_maps_config', self::clean_view($view) ?? [], false);
        update_option('wrfm_settings', self::clean_settings($settings), false);
    }

    /* ── Clean ───────────────────────────────────────────────────────────── */

    /** @param  mixed  $place */
    public static function is_valid_place($place): bool
    {
        return is_array($place) && count(self::clean_places([$place])) === 1;
    }

    private static function clean_places(array $places): array
    {
        $clean = [];

        foreach (array_slice(array_values($places), 0, self::MAX_PLACES) as $p) {
            if (! is_array($p)) {
                continue;
            }

            // Anything that isn't plain text or a number counts as missing.
            $p = array_filter($p, 'is_scalar');

            $title = sanitize_text_field((string) ($p['title'] ?? ''));
            $point = self::clean_point($p);
            if ($title === '' || $point === null) {
                continue;
            }

            $id = sanitize_key((string) ($p['id'] ?? '')) ?: sanitize_key(sanitize_title($title)) ?: 'pin';
            for ($base = $id, $n = 2; isset($clean[$id]); $n++) {
                $id = $base.'-'.$n;
            }

            $category = sanitize_text_field((string) ($p['category'] ?? ''));

            $clean[$id] = [
                'id' => $id,
                'title' => $title,
                'blurb' => sanitize_textarea_field((string) ($p['blurb'] ?? '')),
                'category' => mb_substr(self::OLD_CATEGORIES[$category] ?? $category, 0, 40),
                'link' => esc_url_raw((string) ($p['link'] ?? $p['tourHref'] ?? '')),
                'linkLabel' => sanitize_text_field((string) ($p['linkLabel'] ?? $p['tourLabel'] ?? '')),
                'visible' => rest_sanitize_boolean($p['visible'] ?? true),
            ] + $point;
        }

        return array_values($clean);
    }

    /** @return array{lat: float, lng: float}|null */
    public static function clean_point(array $p): ?array
    {
        $lat = $p['lat'] ?? null;
        $lng = $p['lng'] ?? null;
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return null;
        }

        return ['lat' => round((float) $lat, 6), 'lng' => round((float) $lng, 6)];
    }

    private static function clean_view(array $view): ?array
    {
        $point = self::clean_point($view);
        if ($point === null) {
            return null;
        }
        $zoom = is_numeric($view['zoom'] ?? null) ? (float) $view['zoom'] : 13;

        return $point + ['zoom' => max(2, min(19, round($zoom, 1)))];
    }

    private static function clean_settings(array $s): array
    {
        $s += self::default_settings();

        return [
            'heading' => sanitize_text_field((string) $s['heading']),
            'intro' => sanitize_textarea_field((string) $s['intro']),
            'contact' => sanitize_text_field((string) $s['contact']),
            'stops' => rest_sanitize_boolean($s['stops']),
            'satellite' => rest_sanitize_boolean($s['satellite']),
            'monuments' => rest_sanitize_boolean($s['monuments']),
        ];
    }
}
