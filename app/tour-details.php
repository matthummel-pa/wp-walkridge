<?php

/**
 * Tour details: the product editor tab, the tour page sections and the structured data.
 */

namespace App;

use App\Support\Identity;
use App\Support\TourDetails;
use App\Support\Tours;

defined('ABSPATH') || exit;

/*
|--------------------------------------------------------------------------
| Product editor
|--------------------------------------------------------------------------
*/

add_filter('woocommerce_product_data_tabs', static function (array $tabs): array {
    $tabs['wr_tour'] = [
        'label' => __('Tour details', 'walkridge'),
        'target' => 'wr_tour_data',
        'class' => [],
        'priority' => 15,
    ];

    return $tabs;
});

add_action('woocommerce_product_data_panels', static function (): void {
    global $product_object;
    if (! $product_object instanceof \WC_Product) {
        return;
    }

    // What the page shows now, so saving the product for another reason changes nothing.
    $field = static function (string $id, string $label, string $example, string $help = '') use ($product_object): void {
        woocommerce_wp_text_input([
            'id' => $id,
            'label' => $label,
            'placeholder' => $example,
            'description' => $help,
            'desc_tip' => $help !== '',
            'value' => TourDetails::editorValue($product_object, $id),
        ]);
    };
    $area = static function (string $id, string $label, string $example, string $help) use ($product_object): void {
        woocommerce_wp_textarea_input([
            'id' => $id,
            'label' => $label,
            'placeholder' => $example,
            'description' => $help,
            'rows' => 4,
            'style' => 'height:auto;',
            'value' => (string) $product_object->get_meta($id),
        ]);
    };

    echo '<div id="wr_tour_data" class="panel woocommerce_options_panel hidden">';

    echo '<div class="options_group">';
    echo '<p class="form-field">'.esc_html__('These show on tour cards and beside the booking button. Leave a field empty to hide it. An empty duration or meeting point uses the one from Walkridge Bookings, if you have set it there.', 'walkridge').'</p>';
    $field('_wr_duration', __('Duration', 'walkridge'), __('2 hours', 'walkridge'));
    $field('_wr_capacity', __('Group size', 'walkridge'), __('Up to 15 guests', 'walkridge'));
    $field('_wr_difficulty', __('Pace', 'walkridge'), __('Easy · 1 mile, level ground', 'walkridge'));
    $field('_wr_price_unit', __('Price is per', 'walkridge'), __('adult', 'walkridge'), __('Shown after the price on tour cards, such as adult, person or group.', 'walkridge'));
    $field('_wr_cancel', __('Cancellation', 'walkridge'), __('Free cancellation up to 24 hours before', 'walkridge'), __('Shown on the card and under the booking button. Write it only if your refund policy says the same.', 'walkridge'));
    echo '</div>';

    echo '<div class="options_group">';
    $field('_wr_category', __('Tour type', 'walkridge'), __('Ghost tours', 'walkridge'), __('Tours with the same type share a filter button on the Tour Grid block.', 'walkridge'));
    $field('_wr_kicker', __('Photo label', 'walkridge'), __('Most popular', 'walkridge'), __('The small label on the tour card photo. Uses the tour type when empty.', 'walkridge'));
    woocommerce_wp_checkbox([
        'id' => '_wr_evening',
        'label' => __('Evening tour', 'walkridge'),
        'description' => __('Use the lantern look on the tour card.', 'walkridge'),
        'value' => TourDetails::isEvening($product_object) ? 'yes' : 'no',
    ]);
    echo '</div>';

    echo '<div class="options_group">';
    $field('_wr_ages', __('Ages', 'walkridge'), __('All ages, children with an adult', 'walkridge'));
    $field('_wr_languages', __('Languages', 'walkridge'), __('English', 'walkridge'));
    $field('_wr_access', __('Accessibility', 'walkridge'), __('Wheelchair accessible route', 'walkridge'));
    $field('_wr_meeting', __('Meeting point', 'walkridge'), __('The fountain in Market Square', 'walkridge'));
    $field('_wr_meeting_url', __('Map link', 'walkridge'), 'https://maps.google.com/…', __('A Google or Apple Maps link to the meeting point.', 'walkridge'));
    echo '</div>';

    echo '<div class="options_group">';
    $area('_wr_included', __('Included', 'walkridge'), __("Licensed guide\nBottled water", 'walkridge'), __('One per line.', 'walkridge'));
    $area('_wr_excluded', __('Not included', 'walkridge'), __("Parking\nGratuity", 'walkridge'), __('One per line.', 'walkridge'));
    $area('_wr_bring', __('What to bring', 'walkridge'), __("Closed-toe shoes\nA light jacket", 'walkridge'), __('One per line.', 'walkridge'));
    $area('_wr_itinerary', __('Stops', 'walkridge'), __('Market Square | Where the story starts', 'walkridge'), __('One stop per line: name | what happens there.', 'walkridge'));
    $area('_wr_faq', __('Questions', 'walkridge'), __('Does it run in the rain? | Yes, bring a jacket.', 'walkridge'), __('One per line: question | answer.', 'walkridge'));
    echo '</div>';

    echo '</div>';
});

add_action('woocommerce_admin_process_product_object', static function (\WC_Product $product): void {
    // WooCommerce checks this nonce and the user's permission before it gets here. Check again anyway.
    $nonce = isset($_POST['woocommerce_meta_nonce']) ? sanitize_text_field(wp_unslash((string) $_POST['woocommerce_meta_nonce'])) : '';
    if (! wp_verify_nonce($nonce, 'woocommerce_save_data') || ! current_user_can('edit_post', $product->get_id())) {
        return;
    }
    // Another plugin can save a product without this tab on the page. Leave the details alone then.
    if (! isset($_POST['_wr_duration'])) {
        return;
    }

    $save = static function (string $key, string $value) use ($product): void {
        $value === '' ? $product->delete_meta_data($key) : $product->update_meta_data($key, $value);
    };

    foreach (TourDetails::TEXT as $key) {
        $save($key, isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '');
    }
    foreach (TourDetails::LINES as $key) {
        $save($key, isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : '');
    }
    $save('_wr_meeting_url', isset($_POST['_wr_meeting_url']) && is_string($_POST['_wr_meeting_url']) ? esc_url_raw(wp_unslash($_POST['_wr_meeting_url']), ['http', 'https']) : '');
    $save('_wr_evening', isset($_POST['_wr_evening']) ? 'yes' : 'no');
    $save(TourDetails::SAVED, 'yes');
});

/*
|--------------------------------------------------------------------------
| Tour page
|--------------------------------------------------------------------------
*/

/** Whether guests pick a date in the Walkridge Bookings calendar. */
function wr_tour_has_calendar(int $productId): bool
{
    return class_exists('WRB_Product_Meta') && \WRB_Product_Meta::is_bookable($productId);
}

/* A demo tour has no photo of its own. Show a bundled one in place of the grey placeholder. */
add_filter('woocommerce_single_product_image_thumbnail_html', static function (string $html, $attachmentId): string {
    global $product;
    if ($attachmentId || ! $product instanceof \WC_Product) {
        return $html;
    }
    $photo = Tours::photo($product);

    return $photo === '' ? $html : '<div class="woocommerce-product-gallery__image--placeholder"><img src="'.esc_url($photo).'" alt="" class="wp-post-image"></div>';
}, 10, 2);

/**
 * The phone booking bar for the tour on screen, or null for the general one.
 *
 * @return array{price: string, unit: string, label: string}|null
 */
function wr_tour_bar(): ?array
{
    if (! function_exists('is_product') || ! is_product()) {
        return null;
    }
    $product = wc_get_product(get_queried_object_id());
    if (
        ! $product instanceof \WC_Product
        || post_password_required($product->get_id())
        || ! TourDetails::isTour($product)
        || ! $product->is_purchasable()
        || ! $product->is_in_stock()
    ) {
        return null;
    }

    return [
        'price' => $product->get_price_html(),
        'unit' => TourDetails::priceUnit($product),
        'label' => wr_tour_has_calendar($product->get_id()) ? __('Check dates', 'walkridge') : __('Book this tour', 'walkridge'),
    ];
}

/* After the short description (20), before the booking button (30) and the calendar (35). */
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (! $product instanceof \WC_Product) {
        return;
    }

    $facts = TourDetails::facts($product);
    if ($facts !== []) {
        $map = TourDetails::mapUrl($product);
        $meeting = __('Meeting point', 'walkridge');
        echo '<dl class="wr-facts-list">';
        foreach ($facts as $label => $value) {
            echo '<div><dt>'.esc_html($label).'</dt><dd>'.esc_html($value);
            if ($label === $meeting && $map !== '') {
                echo ' <a href="'.esc_url($map).'" target="_blank" rel="noopener">'.esc_html__('Open map', 'walkridge').'<span class="visually-hidden"> '.esc_html__('(opens in a new tab)', 'walkridge').'</span></a>';
            }
            echo '</dd></div>';
        }
        echo '</dl>';
    }

    echo '<div id="book" class="wr-book-anchor"></div>';
}, 24);

/* Right under the booking button or the calendar: the last doubts before paying. */
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (! $product instanceof \WC_Product) {
        return;
    }

    $cancel = TourDetails::text($product, '_wr_cancel');
    $promises = array_values(array_filter([$cancel, ...Identity::promises()], static fn (string $line): bool => $line !== ''));
    if ($promises === []) {
        return;
    }
    echo '<ul class="wr-promises">';
    foreach (array_unique($promises) as $line) {
        echo '<li>'.esc_html($line).'</li>';
    }
    echo '</ul>';
}, 36);

/* Above the description and reviews tabs (10). */
add_action('woocommerce_after_single_product_summary', static function (): void {
    global $product;
    if (! $product instanceof \WC_Product) {
        return;
    }

    $lists = array_filter([
        'yes' => [__('What’s included', 'walkridge'), TourDetails::lines($product, '_wr_included')],
        'no' => [__('Not included', 'walkridge'), TourDetails::lines($product, '_wr_excluded')],
        'bring' => [__('What to bring', 'walkridge'), TourDetails::lines($product, '_wr_bring')],
    ], static fn (array $list): bool => $list[1] !== []);
    $stops = TourDetails::pairs($product, '_wr_itinerary');
    $questions = TourDetails::questions($product);

    if ($lists === [] && $stops === [] && $questions === []) {
        return;
    }

    echo '<div class="wr-tour-details">';

    if ($lists !== []) {
        echo '<div class="wr-tour-lists">';
        foreach ($lists as $kind => [$heading, $items]) {
            echo '<section class="wr-tour-list wr-tour-list--'.esc_attr($kind).'"><h2>'.esc_html($heading).'</h2><ul>';
            foreach ($items as $item) {
                echo '<li>'.esc_html($item).'</li>';
            }
            echo '</ul></section>';
        }
        echo '</div>';
    }

    if ($stops !== []) {
        echo '<section class="wr-tour-stops"><h2>'.esc_html__('Where you’ll go', 'walkridge').'</h2><ol>';
        foreach ($stops as [$name, $text]) {
            echo '<li><h3>'.esc_html($name).'</h3>';
            if ($text !== '') {
                echo '<p>'.esc_html($text).'</p>';
            }
            echo '</li>';
        }
        echo '</ol></section>';
    }

    if ($questions !== []) {
        echo '<section class="wr-tour-questions"><h2>'.esc_html__('Good to know', 'walkridge').'</h2>';
        foreach ($questions as [$question, $answer]) {
            echo '<details><summary>'.esc_html($question).'</summary><p>'.esc_html($answer).'</p></details>';
        }
        echo '</section>';
        wr_collect_questions($questions);
    }

    echo '</div>';
}, 5);

/*
|--------------------------------------------------------------------------
| Structured data
|--------------------------------------------------------------------------
|
| It only repeats what the page already shows. Google dropped its FAQ rich result for most
| sites, so this is for assistants and other search engines, not for stars in Google.
|
*/

/** WooCommerce prints the Product data. Add the facts a traveller compares. */
add_filter('woocommerce_structured_data_product', static function ($markup, $product) {
    if (! is_array($markup) || ! $product instanceof \WC_Product) {
        return $markup;
    }
    foreach (TourDetails::facts($product) as $name => $value) {
        $markup['additionalProperty'][] = ['@type' => 'PropertyValue', 'name' => $name, 'value' => $value];
    }

    return $markup;
}, 10, 2);

/**
 * Questions shown on this page, collected while it renders and printed once in the footer.
 *
 * @param  list<array{0: string, 1: string}>  $questions
 * @return list<array{0: string, 1: string}>
 */
function wr_collect_questions(array $questions = []): array
{
    static $all = [];
    foreach ($questions as $row) {
        $all[$row[0]] ??= $row;
    }

    return array_values($all);
}

add_action('wp_footer', static function (): void {
    $graph = [];

    if (function_exists('is_product') && is_product() && ! post_password_required(get_queried_object_id())) {
        $product = wc_get_product(get_queried_object_id());
        $stops = $product instanceof \WC_Product ? TourDetails::pairs($product, '_wr_itinerary') : [];
        // Shops sell mugs too. Stops are what make a product a trip.
        if ($stops !== []) {
            $trip = [
                '@type' => 'TouristTrip',
                '@id' => $product->get_permalink().'#trip',
                'name' => TourDetails::plain($product->get_name()),
                'description' => TourDetails::plain($product->get_short_description() ?: $product->get_description()),
                'url' => $product->get_permalink(),
                'provider' => ['@type' => 'TravelAgency', 'name' => trim(Identity::brandName().' '.Identity::brandSub()), 'url' => home_url('/')],
                'itinerary' => [
                    '@type' => 'ItemList',
                    'itemListElement' => array_map(static fn (array $stop, int $i): array => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'item' => array_filter(['@type' => 'TouristAttraction', 'name' => $stop[0], 'description' => $stop[1]]),
                    ], $stops, array_keys($stops)),
                ],
            ];
            $graph[] = array_filter($trip);
        }
    }

    $questions = is_singular() ? wr_collect_questions() : [];
    if ($questions !== []) {
        $graph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $row): array => [
                '@type' => 'Question',
                'name' => $row[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $row[1]],
            ], $questions),
        ];
    }

    /** Return an empty array to print nothing, for a site whose SEO plugin already covers it. */
    $graph = (array) apply_filters('walkridge/structured_data', $graph);
    if ($graph === []) {
        return;
    }
    echo '<script type="application/ld+json">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON in a script tag; JSON_HEX_TAG stops a value closing it.
    echo wp_json_encode(['@context' => 'https://schema.org', '@graph' => array_values($graph)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo '</script>'."\n";
}, 20);
