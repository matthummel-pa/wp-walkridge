<?php

namespace App\Support;

/**
 * WooCommerce tour catalog for homepage / Tours page grids.
 */
class Tours
{
    /**
     * Concept defaults keyed by product slug (used when WC meta is empty).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'battlefield-highlights-walking-tour' => [
                'title' => __('Battlefield Highlights Walking Tour', 'walkridge'),
                'sku' => 'WR-WALK-HIGHLIGHTS',
                'price' => '38',
                'category' => 'historical',
                'banner' => 'tb-1',
                'kicker' => __('Historical', 'walkridge'),
                'duration' => __('2 hours', 'walkridge'),
                'capacity' => __('Up to 15 guests', 'walkridge'),
                'difficulty' => __('Moderate · 2 mi walking', 'walkridge'),
                'lantern' => false,
                'image' => 'cannon',
                'price_unit' => __('adult', 'walkridge'),
                'ages' => __('Ages 8 and up', 'walkridge'),
                'languages' => __('English', 'walkridge'),
                'access' => __('Uneven ground, not wheelchair accessible', 'walkridge'),
                'meeting' => __('Sample ticket office, 100 Sample Street', 'walkridge'),
                'cancel' => __('Free cancellation up to 24 hours before', 'walkridge'),
                'included' => __("Licensed guide\nRoute map to keep", 'walkridge'),
                'excluded' => __("Parking\nGuide gratuity", 'walkridge'),
                'bring' => __("Closed-toe shoes\nWater\nA layer for the weather", 'walkridge'),
                'itinerary' => __("McPherson Ridge | The opening fight west of town.\nSeminary Ridge | The long view across the fields.\nCemetery Ridge | The high ground at the centre of the line.\nHigh Water Mark | Where the final assault stopped.", 'walkridge'),
                'faq' => __("Do we walk the whole way? | Yes, about two miles with regular stops.\nDoes it run in the rain? | Yes, in light rain. Guests hear from the desk if severe weather moves the date.", 'walkridge'),
                'excerpt' => __('A guided walk across the main ridges covering the turning points of all three days of the battle.', 'walkridge'),
                'description' => __('<p>A guided walk across Cemetery Ridge and McPherson Ridge covering the turning points of all three days of July 1863. Led by a licensed battlefield guide. Sample desk only — tours@walkridge.test or (717) 555-0100.</p>', 'walkridge'),
            ],
            'picketts-charge-deluxe-bus-tour' => [
                'title' => __('Deluxe Battlefield Bus Tour', 'walkridge'),
                'sku' => 'WR-BUS-DELUXE',
                'price' => '65',
                'category' => 'historical',
                'banner' => 'tb-2',
                'kicker' => __('Historical · ADA', 'walkridge'),
                'duration' => __('3.5 hours', 'walkridge'),
                'capacity' => __('Up to 24 guests', 'walkridge'),
                'difficulty' => __('Easy · Seated, ADA accessible', 'walkridge'),
                'lantern' => false,
                'image' => 'wentz',
                'price_unit' => __('adult', 'walkridge'),
                'ages' => __('All ages', 'walkridge'),
                'languages' => __('English', 'walkridge'),
                'access' => __('Wheelchair accessible coach', 'walkridge'),
                'meeting' => __('Sample ticket office, 100 Sample Street', 'walkridge'),
                'cancel' => __('Free cancellation up to 24 hours before', 'walkridge'),
                'included' => __("Licensed guide\nRoute map to keep", 'walkridge'),
                'excluded' => __("Parking\nGuide gratuity", 'walkridge'),
                'bring' => __("Closed-toe shoes\nWater\nA layer for the weather", 'walkridge'),
                'itinerary' => __("Seminary Ridge | Seated narration along the ridge road.\nLittle Round Top | First guided stop, a short paved walk.\nHigh Water Mark | Second guided stop at the site of the final assault.", 'walkridge'),
                'faq' => __("Is there much walking? | No. Both stops are short and you can stay on the coach.\nCan we bring a wheelchair? | Yes. Add a note when you book so the desk saves the space.", 'walkridge'),
                'excerpt' => __('A narrated motorcoach loop of the full battlefield with two guided stops, including the site of the final assault.', 'walkridge'),
                'description' => __('<p>A narrated motorcoach loop of the full battlefield with two guided stops, including the High Water Mark. Seated and ADA accessible. Sample desk only — tours@walkridge.test or (717) 555-0100.</p>', 'walkridge'),
            ],
            'little-round-top-devils-den-hike' => [
                'title' => __('Ridge & Ravine Battlefield Hike', 'walkridge'),
                'sku' => 'WR-HIKE-RIDGE',
                'price' => '44',
                'category' => 'historical',
                'banner' => 'tb-3',
                'kicker' => __('Historical', 'walkridge'),
                'duration' => __('2.5 hours', 'walkridge'),
                'capacity' => __('Up to 12 guests', 'walkridge'),
                'difficulty' => __('Strenuous · Rocky, hills', 'walkridge'),
                'lantern' => false,
                'image' => 'cannon',
                'price_unit' => __('adult', 'walkridge'),
                'ages' => __('Ages 10 and up', 'walkridge'),
                'languages' => __('English', 'walkridge'),
                'access' => __('Steep and rocky, not wheelchair accessible', 'walkridge'),
                'meeting' => __('Sample ticket office, 100 Sample Street', 'walkridge'),
                'cancel' => __('Free cancellation up to 24 hours before', 'walkridge'),
                'included' => __("Licensed guide\nRoute map to keep", 'walkridge'),
                'excluded' => __("Parking\nGuide gratuity", 'walkridge'),
                'bring' => __("Closed-toe shoes\nWater\nA layer for the weather", 'walkridge'),
                'itinerary' => __("Devil’s Den | Time among the boulders.\nValley of Death | The low ground between the rocks and the hill.\nLittle Round Top | The climb and the view.", 'walkridge'),
                'faq' => __("How hard is the climb? | Short but steep, over loose rock.\nWhat shoes do we need? | Closed-toe shoes with grip.", 'walkridge'),
                'excerpt' => __('A rugged hike to the most fought-over high ground of the second day, with time among the boulders below the ridge.', 'walkridge'),
                'description' => __('<p>A rugged hike to Little Round Top and the boulders of Devil’s Den — the most fought-over high ground of the second day. Sample desk only — tours@walkridge.test or (717) 555-0100.</p>', 'walkridge'),
            ],
            'ghosts-of-gettysburg-lantern-walk' => [
                'title' => __('After-Dark Lantern Walk', 'walkridge'),
                'sku' => 'WR-LANTERN-WALK',
                'price' => '28',
                'category' => 'after-dark',
                'banner' => 'tb-4',
                'kicker' => __('After dark', 'walkridge'),
                'duration' => __('90 minutes', 'walkridge'),
                'capacity' => __('Up to 20 guests', 'walkridge'),
                'difficulty' => __('Easy · Evening, level ground', 'walkridge'),
                'lantern' => true,
                'image' => 'downtown',
                'price_unit' => __('adult', 'walkridge'),
                'ages' => __('Ages 8 and up, children with an adult', 'walkridge'),
                'languages' => __('English', 'walkridge'),
                'access' => __('Level sidewalks', 'walkridge'),
                'meeting' => __('Lincoln Square flagpole, sample downtown meet', 'walkridge'),
                'cancel' => __('Free cancellation up to 24 hours before', 'walkridge'),
                'included' => __("Licensed guide\nRoute map to keep", 'walkridge'),
                'excluded' => __("Parking\nGuide gratuity", 'walkridge'),
                'bring' => __("Closed-toe shoes\nWater\nA layer for the weather", 'walkridge'),
                'itinerary' => __("Lincoln Square | Meet under the flagpole.\nDavid Wills House | Letters from the week after the battle.\nBaltimore Street | The homes where families waited it out.", 'walkridge'),
                'faq' => __("Is it scary? | No jump scares. The stories come from letters and diaries.\nIs it lit? | Your guide carries a lantern and the route follows lit streets.", 'walkridge'),
                'excerpt' => __('An after-dark walking tour through the historic downtown, pairing real wartime accounts with candlelit storytelling.', 'walkridge'),
                'description' => __('<p>An after-dark walking tour through historic downtown Gettysburg, pairing wartime letters with candlelit storytelling. Not a haunted house. Sample desk only — tours@walkridge.test or (717) 555-0100.</p>', 'walkridge'),
            ],
            'sunrise-private-battlefield-experience' => [
                'title' => __('Sunrise Private Battlefield Experience', 'walkridge'),
                'sku' => 'WR-PRIVATE-SUNRISE',
                'price' => '89',
                'category' => 'historical',
                'banner' => 'tb-5',
                'kicker' => __('Historical · Private', 'walkridge'),
                'duration' => __('3 hours', 'walkridge'),
                'capacity' => __('Up to 6 guests', 'walkridge'),
                'difficulty' => __('Moderate · Customized route', 'walkridge'),
                'lantern' => false,
                'image' => 'wentz',
                'price_unit' => __('adult', 'walkridge'),
                'ages' => __('All ages', 'walkridge'),
                'languages' => __('English', 'walkridge'),
                'access' => __('Route planned around your group', 'walkridge'),
                'meeting' => __('Chosen with your guide', 'walkridge'),
                'cancel' => __('Free cancellation up to 24 hours before', 'walkridge'),
                'included' => __("Licensed guide\nRoute map to keep", 'walkridge'),
                'excluded' => __("Parking\nGuide gratuity", 'walkridge'),
                'bring' => __("Closed-toe shoes\nWater\nA layer for the weather", 'walkridge'),
                'itinerary' => __("First light | Start on the ridge before the crowds.\nYour choice | Day One, Day Two or a family story.\nLast stop | A quiet place for questions.", 'walkridge'),
                'faq' => __("Is the price for the whole group? | This sample tour is priced per adult.\nCan you follow one regiment? | Yes, with a few days’ notice.", 'walkridge'),
                'excerpt' => __('A private dawn tour with a senior guide, customized to your interests — for up to six guests.', 'walkridge'),
                'description' => __('<p>A private dawn tour with a senior guide, customized to your interests, for up to six guests. Sample desk only — tours@walkridge.test or (717) 555-0100.</p>', 'walkridge'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(?int $limit = null): array
    {
        $tours = [];

        if (function_exists('wc_get_products')) {
            $products = wc_get_products([
                'status' => 'publish',
                'limit' => -1,
                'orderby' => 'menu_order',
                'order' => 'ASC',
                'return' => 'objects',
            ]);

            foreach ($products as $product) {
                if (! $product instanceof \WC_Product) {
                    continue;
                }
                $tours[] = self::fromProduct($product);
            }
        }

        if ($tours === []) {
            foreach (self::defaults() as $slug => $meta) {
                $tours[] = [
                    'id' => 0,
                    'slug' => $slug,
                    'title' => (string) ($meta['title'] ?? ucwords(str_replace('-', ' ', $slug))),
                    'url' => Identity::productUrl($slug),
                    'price_html' => '',
                    'price' => (float) ($meta['price'] ?? 0),
                    'excerpt' => $meta['excerpt'],
                    'category' => $meta['category'],
                    'category_label' => TourDetails::typeLabel($meta['category']),
                    'image' => Identity::image($meta['image']),
                    'price_unit' => __('adult', 'walkridge'),
                    'cancel' => $meta['cancel'],
                    'rating' => null,
                    'banner' => $meta['banner'],
                    'kicker' => $meta['kicker'],
                    'duration' => $meta['duration'],
                    'capacity' => $meta['capacity'],
                    'difficulty' => $meta['difficulty'],
                    'lantern' => $meta['lantern'],
                ];
            }
        }

        if ($limit !== null) {
            return array_slice($tours, 0, $limit);
        }

        return $tours;
    }

    /**
     * @return array<string, mixed>
     */
    public static function fromProduct(\WC_Product $product): array
    {
        $demo = self::defaults()[$product->get_slug()] ?? [];
        $type = TourDetails::text($product, '_wr_category');
        $label = TourDetails::typeLabel($type);
        $kicker = TourDetails::text($product, '_wr_kicker');
        $difficulty = TourDetails::text($product, '_wr_difficulty');

        return [
            'id' => $product->get_id(),
            'slug' => $product->get_slug(),
            // WordPress stores "&" as "&amp;", and Blade would escape it again.
            'title' => TourDetails::plain($product->get_name()),
            'url' => $product->get_permalink(),
            'price_html' => $product->get_price_html(),
            'price' => (float) $product->get_price(),
            'price_unit' => TourDetails::priceUnit($product),
            'excerpt' => $product->get_short_description() !== ''
                ? TourDetails::plain($product->get_short_description())
                : (string) ($demo['excerpt'] ?? ''),
            'category' => sanitize_title($type),
            'category_label' => $label,
            'image' => self::photo($product),
            'banner' => (string) ($demo['banner'] ?? 'tb-1'),
            'kicker' => $kicker !== '' ? $kicker : ($label !== '' ? $label : __('Tour', 'walkridge')),
            'duration' => TourDetails::text($product, '_wr_duration'),
            'capacity' => TourDetails::text($product, '_wr_capacity'),
            'difficulty' => $difficulty,
            'cancel' => TourDetails::text($product, '_wr_cancel'),
            'rating' => TourDetails::rating($product),
            'lantern' => TourDetails::isEvening($product),
        ];
    }

    /** The tour's own photo, or a bundled one for a demo tour that has none yet. */
    public static function photo(\WC_Product $product): string
    {
        if ((int) $product->get_image_id() > 0) {
            return (string) wp_get_attachment_image_url((int) $product->get_image_id(), 'medium_large');
        }
        $demo = self::defaults()[$product->get_slug()]['image'] ?? '';

        return $demo !== '' ? Identity::image($demo) : '';
    }

    /**
     * Tour types in use, for the filter buttons: key => label.
     *
     * @param  list<array<string, mixed>>  $tours
     * @return array<string, string>
     */
    public static function types(array $tours): array
    {
        $types = [];
        foreach ($tours as $tour) {
            if ($tour['category'] !== '') {
                $types[$tour['category']] ??= (string) $tour['category_label'];
            }
        }

        return $types;
    }

    /**
     * Pretty price for compare tables when price_html is empty.
     */
    public static function formatPrice(array $tour): string
    {
        if (! empty($tour['price_html'])) {
            return wp_strip_all_tags((string) $tour['price_html']);
        }
        if (! empty($tour['price'])) {
            return '$'.number_format((float) $tour['price'], 0);
        }

        return '';
    }

    /**
     * Add a simple product for each concept tour when WooCommerce is active.
     * Skips any tour whose slug or SKU is already in use.
     *
     * @param  string  $status  'draft', or 'publish' for a throwaway dev site.
     * @return int Products created.
     */
    public static function createDemoProducts(string $status = 'draft'): int
    {
        if (! class_exists('WC_Product_Simple') || ! function_exists('wc_get_product_id_by_sku')) {
            return 0;
        }

        $cat = term_exists('tours', 'product_cat');
        if (! $cat) {
            $cat = wp_insert_term(
                __('Tours', 'walkridge'),
                'product_cat',
                [
                    'slug' => 'tours',
                    'description' => __('Licensed-guide battlefield tour experiences.', 'walkridge'),
                ]
            );
        }
        $catId = is_array($cat) ? (int) ($cat['term_id'] ?? 0) : 0;

        $order = 1;
        $created = 0;
        foreach (self::defaults() as $slug => $spec) {
            // WooCommerce throws an exception on a duplicate SKU, so check it first.
            $sku = (string) ($spec['sku'] ?? '');
            if (
                get_page_by_path($slug, OBJECT, 'product') instanceof \WP_Post
                || ($sku !== '' && wc_get_product_id_by_sku($sku) > 0)
            ) {
                $order++;

                continue;
            }

            try {
                $product = new \WC_Product_Simple;
                $product->set_name((string) ($spec['title'] ?? $slug));
                $product->set_slug($slug);
                $product->set_status($status === 'publish' ? 'publish' : 'draft');
                $product->set_catalog_visibility('visible');
                $product->set_virtual(true);
                $product->set_sold_individually(false);
                $product->set_regular_price((string) ($spec['price'] ?? ''));
                $product->set_short_description((string) ($spec['excerpt'] ?? ''));
                $product->set_description((string) ($spec['description'] ?? ''));
                $product->set_sku($sku);
                $product->set_menu_order($order);
                $product->set_stock_status('instock');
                foreach ([...TourDetails::TEXT, ...TourDetails::LINES] as $key) {
                    $value = (string) ($spec[substr($key, 4)] ?? '');
                    if ($value !== '') {
                        $product->update_meta_data($key, $value);
                    }
                }

                $id = (int) $product->save();
            } catch (\WC_Data_Exception $e) {
                // WooCommerce refused this one. Carry on with the rest.
                $id = 0;
            }

            if ($id > 0) {
                $created++;
                if ($catId > 0) {
                    wp_set_object_terms($id, [$catId], 'product_cat');
                }
            }

            $order++;
        }

        return $created;
    }
}
