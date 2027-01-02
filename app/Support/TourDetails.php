<?php

namespace App\Support;

/**
 * Facts about one tour: what the cards, the tour page and search engines show.
 *
 * Everything here is typed by the shop owner on the Tour details tab. An empty field shows
 * nothing, so the theme never makes a promise the owner did not.
 */
class TourDetails
{
    /** Meta keys that hold one line of text. */
    public const TEXT = [
        '_wr_duration',
        '_wr_capacity',
        '_wr_difficulty',
        '_wr_category',
        '_wr_kicker',
        '_wr_price_unit',
        '_wr_ages',
        '_wr_languages',
        '_wr_access',
        '_wr_cancel',
        '_wr_meeting',
    ];

    /** Demo tours made before 1.10.0 may lack these, and their cards have always shown them. */
    public const DEMO_FALLBACK = ['_wr_duration', '_wr_capacity', '_wr_difficulty', '_wr_category', '_wr_kicker'];

    /** Set when the owner saves the tab. */
    public const SAVED = '_wr_details_saved';

    /** Meta keys that hold one entry per line. */
    public const LINES = ['_wr_included', '_wr_excluded', '_wr_bring', '_wr_itinerary', '_wr_faq'];

    /** What the editor shows: the saved value, or the demo one a card shows today. Not the Bookings one. */
    public static function editorValue(\WC_Product $product, string $key): string
    {
        $value = (string) $product->get_meta($key);
        if ($value !== '' || self::bookingsValue($product, $key) !== '') {
            return $value;
        }

        // Cards say "/ adult" until the owner saves the tab, so put it in the field. A save for
        // another reason then keeps it.
        if ($key === '_wr_price_unit') {
            return self::priceUnit($product);
        }

        return in_array($key, self::DEMO_FALLBACK, true) ? self::text($product, $key) : '';
    }

    /** Walkridge Bookings asks for the duration and meeting point too. No need to type them twice. */
    private static function bookingsValue(\WC_Product $product, string $key): string
    {
        $bookings = ['_wr_duration' => '_wrb_duration', '_wr_meeting' => '_wrb_meeting_point'][$key] ?? '';

        return $bookings === '' ? '' : trim((string) $product->get_meta($bookings));
    }

    /**
     * One line of text.
     */
    public static function text(\WC_Product $product, string $key): string
    {
        $value = trim((string) $product->get_meta($key));
        if ($value !== '') {
            return $value;
        }

        $bookings = self::bookingsValue($product, $key);
        if ($bookings !== '') {
            return $bookings;
        }

        // Once the Tour details tab is saved, an empty field means "hide this".
        if (! in_array($key, self::DEMO_FALLBACK, true) || $product->get_meta(self::SAVED) === 'yes') {
            return '';
        }
        $demo = Tours::defaults()[$product->get_slug()] ?? [];

        return trim((string) ($demo[substr($key, 4)] ?? ''));
    }

    /**
     * @return list<string>
     */
    public static function lines(\WC_Product $product, string $key): array
    {
        $rows = preg_split('/\r\n|\r|\n/', (string) $product->get_meta($key)) ?: [];

        return array_values(array_filter(array_map('trim', $rows), static fn (string $row): bool => $row !== ''));
    }

    /**
     * Lines written as "Title | Text".
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function pairs(\WC_Product $product, string $key): array
    {
        $pairs = [];
        foreach (self::lines($product, $key) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if ($parts[0] !== '') {
                $pairs[] = [$parts[0], $parts[1] ?? ''];
            }
        }

        return $pairs;
    }

    /**
     * Questions with an answer. A question on its own is a draft, so it stays off the page.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function questions(\WC_Product $product): array
    {
        return array_values(array_filter(
            self::pairs($product, '_wr_faq'),
            static fn (array $row): bool => $row[1] !== ''
        ));
    }

    public static function mapUrl(\WC_Product $product): string
    {
        return esc_url_raw((string) $product->get_meta('_wr_meeting_url'), ['http', 'https']);
    }

    /**
     * Label => value for the facts list and for search engines.
     *
     * @return array<string, string>
     */
    public static function facts(\WC_Product $product): array
    {
        return array_filter([
            __('Duration', 'walkridge') => self::text($product, '_wr_duration'),
            __('Group size', 'walkridge') => self::text($product, '_wr_capacity'),
            __('Pace', 'walkridge') => self::text($product, '_wr_difficulty'),
            __('Ages', 'walkridge') => self::text($product, '_wr_ages'),
            __('Languages', 'walkridge') => self::text($product, '_wr_languages'),
            __('Accessibility', 'walkridge') => self::text($product, '_wr_access'),
            __('Meeting point', 'walkridge') => self::text($product, '_wr_meeting'),
        ], static fn (string $value): bool => $value !== '');
    }

    /** What one ticket covers, for "$38 / adult". Saved empty, the price stands alone. */
    public static function priceUnit(\WC_Product $product): string
    {
        $unit = self::text($product, '_wr_price_unit');

        return $unit !== '' || $product->get_meta(self::SAVED) === 'yes' ? $unit : __('adult', 'walkridge');
    }

    /** Shops sell mugs too. A tour has facts to compare, or a calendar. */
    public static function isTour(\WC_Product $product): bool
    {
        if (self::facts($product) !== [] || \App\wr_tour_has_calendar($product->get_id())) {
            return true;
        }
        foreach (['_wr_category', ...self::LINES] as $key) {
            if (trim((string) $product->get_meta($key)) !== '') {
                return true;
            }
        }

        return false;
    }

    /** Text without tags, and with "&" for the "&amp;" WordPress stores. */
    public static function plain(string $html): string
    {
        return trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** The name visitors see for a tour type. The first two are keys saved by older versions. */
    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'historical' => __('Historical', 'walkridge'),
            'after-dark' => __('After dark', 'walkridge'),
            default => $type,
        };
    }

    public static function isEvening(\WC_Product $product): bool
    {
        $choice = (string) $product->get_meta('_wr_evening');

        // The type decides only until the owner does.
        return $choice !== '' ? $choice === 'yes' : sanitize_title(self::text($product, '_wr_category')) === 'after-dark';
    }

    /**
     * Real WooCommerce reviews only. Empty until a tour has one.
     *
     * @return array{rating: string, count: int}|null
     */
    public static function rating(\WC_Product $product): ?array
    {
        $count = (int) $product->get_review_count();
        $average = (float) $product->get_average_rating();
        if ($count < 1 || $average <= 0 || ! wc_review_ratings_enabled()) {
            return null;
        }

        return ['rating' => number_format_i18n($average, 1), 'count' => $count];
    }
}
