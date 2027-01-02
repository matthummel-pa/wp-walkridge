<?php

defined('ABSPATH') || exit;

/**
 * WooCommerce cart integration.
 *
 * • Attaches booking metadata to cart items.
 * • Recalculates item price based on party size + tiered pricing.
 * • Applies deposit amount when configured.
 * • Validates slot availability before add-to-cart and before payment.
 * • Displays booking details in cart/checkout/order items.
 * • Handles AJAX add-to-cart for the booking widget.
 */
final class WRB_Cart
{
    private static ?WRB_Cart $instance = null;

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
        // Attach booking data when added to cart.
        add_filter('woocommerce_add_cart_item_data', [$this, 'add_cart_item_data'], 10, 3);
        // Validate the slot and party before anything is added, and again before payment.
        add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_add_to_cart'], 20, 2);
        add_action('woocommerce_check_cart_items', [$this, 'recheck_cart']);
        // One booking per cart line. The party size lives in the booking data.
        add_filter('woocommerce_is_sold_individually', [$this, 'sold_individually'], 10, 2);
        // Shop buttons can't pick a date, so send them to the product page.
        add_filter('woocommerce_product_supports', [$this, 'disable_ajax_button'], 10, 3);
        add_filter('woocommerce_product_add_to_cart_url', [$this, 'button_url'], 10, 2);
        add_filter('woocommerce_product_add_to_cart_text', [$this, 'button_text'], 10, 2);
        add_filter('woocommerce_product_add_to_cart_description', [$this, 'button_description'], 10, 2);
        // Re-price the cart item.
        add_action('woocommerce_before_calculate_totals', [$this, 'set_cart_item_price'], 20);
        // Display booking details in cart table.
        add_filter('woocommerce_get_item_data', [$this, 'display_cart_item_data'], 10, 2);
        // Persist booking data to order item meta.
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'add_order_item_meta'], 10, 4);
        // Restore cart data from session.
        add_filter('woocommerce_get_cart_item_from_session', [$this, 'restore_cart_item'], 10, 2);
        // AJAX handler for widget "Add to cart".
        add_action('wp_ajax_wrb_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_wrb_add_to_cart', [$this, 'ajax_add_to_cart']);
    }

    /* ── Cart data ───────────────────────────────────────────────────────── */

    /**
     * Capture booking parameters passed by the booking widget.
     * Expected POST keys: wrb_slot_id, wrb_adults, wrb_children, wrb_seniors.
     */
    public function add_cart_item_data(array $cart_item_data, int $product_id, int $variation_id): array
    {
        if (! WRB_Product_Meta::is_bookable($product_id)) {
            return $cart_item_data;
        }
        // WC_Cart::add_to_cart() catches this and shows the message, so no caller can
        // add a tour without a valid slot and party.
        $request = self::booking_request($product_id);
        if (is_wp_error($request)) {
            throw new Exception(esc_html($request->get_error_message()));
        }
        ['slot_id' => $slot_id, 'adults' => $adults, 'children' => $children, 'seniors' => $seniors] = $request;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce's add-to-cart request; the widget's own AJAX call checks its nonce
        $requests = sanitize_textarea_field(wp_unslash($_REQUEST['wrb_special_requests'] ?? ''));

        $slot = WRB_DB::instance()->get_slot($slot_id);

        $pricing = WRB_Product_Meta::get_pricing($product_id);
        $full_total = ($adults * $pricing['adult'])
                     + ($children * $pricing['child'])
                     + ($seniors * $pricing['senior']);
        $charge_now = WRB_Product_Meta::calc_deposit($product_id, $full_total);
        $deposit_cfg = WRB_Product_Meta::get_deposit($product_id);

        $cart_item_data['hgb'] = [
            'slot_id' => $slot_id,
            'slot_date' => $slot ? $slot->slot_date : '',
            'slot_time' => $slot ? substr($slot->slot_time, 0, 5) : '',
            'adults' => $adults,
            'children' => $children,
            'seniors' => $seniors,
            'pricing' => $pricing,
            'full_total' => $full_total,
            'charge_now' => $charge_now,
            'is_deposit' => $charge_now < $full_total,
            'deposit_type' => $deposit_cfg['type'],
            'balance_due' => round($full_total - $charge_now, wc_get_price_decimals()),
            'special_requests' => $requests,
            'unique_key' => md5($slot_id.'-'.time().'-'.wp_rand()),
        ];

        return $cart_item_data;
    }

    /** Make each booking a unique cart item (no quantity merging). */
    public function restore_cart_item(array $cart_item, array $values): array
    {
        if (isset($values['hgb'])) {
            $cart_item['hgb'] = $values['hgb'];
        }

        return $cart_item;
    }

    /* ── Price override ─────────────────────────────────────────────────── */

    public function set_cart_item_price(WC_Cart $cart): void
    {
        if (is_admin() && ! wp_doing_ajax()) {
            return;
        }
        foreach ($cart->get_cart() as $item) {
            if (empty($item['hgb'])) {
                continue;
            }
            $item['data']->set_price($item['hgb']['charge_now']);
            // Force quantity 1 — the party count is encoded in the booking data.
            $item['data']->set_sold_individually(true);
        }
    }

    /* ── Display ─────────────────────────────────────────────────────────── */

    public function display_cart_item_data(array $item_data, array $cart_item): array
    {
        if (empty($cart_item['hgb'])) {
            return $item_data;
        }
        $b = $cart_item['hgb'];
        $pricing = $b['pricing'];

        if ($b['slot_date']) {
            $item_data[] = [
                'key' => __('Tour date', 'wr-bookings'),
                'value' => esc_html(
                    date_i18n(get_option('date_format'), strtotime($b['slot_date']))
                    .($b['slot_time'] ? ' @ '.$b['slot_time'] : '')
                ),
            ];
        }

        $party = [];
        if ($b['adults'] > 0) {
            /* translators: %d: number of adults */
            $party[] = sprintf(_n('%d adult', '%d adults', $b['adults'], 'wr-bookings'), $b['adults']).' ('.wc_price($pricing['adult']).')';
        }
        if ($b['children'] > 0) {
            /* translators: %d: number of children */
            $party[] = sprintf(_n('%d child', '%d children', $b['children'], 'wr-bookings'), $b['children']).' ('.wc_price($pricing['child']).')';
        }
        if ($b['seniors'] > 0) {
            /* translators: %d: number of seniors */
            $party[] = sprintf(_n('%d senior', '%d seniors', $b['seniors'], 'wr-bookings'), $b['seniors']).' ('.wc_price($pricing['senior']).')';
        }

        $item_data[] = [
            'key' => __('Party', 'wr-bookings'),
            'value' => implode(', ', $party),
        ];

        if ($b['is_deposit']) {
            $item_data[] = [
                'key' => __('Payment', 'wr-bookings'),
                'value' => sprintf(
                    /* translators: 1: deposit amount, 2: full total */
                    __('Deposit now: %1$s — Balance due: %2$s', 'wr-bookings'),
                    wc_price($b['charge_now']),
                    wc_price($b['balance_due'])
                ),
            ];
        }

        if ($b['special_requests']) {
            $item_data[] = [
                'key' => __('Special requests', 'wr-bookings'),
                'value' => esc_html($b['special_requests']),
            ];
        }

        return $item_data;
    }

    /* ── Validation ──────────────────────────────────────────────────────── */

    /**
     * Read and check the booking in the current request.
     *
     * @return array{slot_id: int, adults: int, children: int, seniors: int}|WP_Error
     */
    private static function booking_request(int $product_id): array|WP_Error
    {
        $values = [];
        foreach (['slot_id', 'adults', 'children', 'seniors'] as $key) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- validated as an integer on the next line; WooCommerce add-to-cart URLs carry no nonce
            $raw = wp_unslash($_REQUEST['wrb_'.$key] ?? 0);
            $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($value === false) {
                return new WP_Error('wrb_invalid', __('That party size is not valid.', 'wr-bookings'));
            }
            $values[$key] = $value;
        }

        $check = self::check_booking($product_id, $values['slot_id'], $values['adults'] + $values['children'] + $values['seniors']);
        if (is_wp_error($check)) {
            return $check;
        }

        foreach (WC()->cart ? WC()->cart->get_cart() : [] as $item) {
            if ((int) ($item['hgb']['slot_id'] ?? 0) === $values['slot_id']) {
                return new WP_Error('wrb_duplicate', __('This departure slot is already in your cart.', 'wr-bookings'));
            }
        }

        return $values;
    }

    /** Whether this party can book this departure now. $held is seats the shopper already holds. */
    private static function check_booking(int $product_id, int $slot_id, int $guests, int $held = 0): true|WP_Error
    {
        if ($slot_id < 1) {
            return new WP_Error('wrb_no_slot', __('Please choose a date and time on the tour page first.', 'wr-bookings'));
        }
        if ($guests < 1) {
            return new WP_Error('wrb_no_guests', __('Add at least one guest.', 'wr-bookings'));
        }

        $max = (int) get_post_meta($product_id, '_wrb_max_group', true);
        if ($max > 0 && $guests > $max) {
            /* translators: %d: largest group size */
            return new WP_Error('wrb_max_group', sprintf(__('This tour takes groups of up to %d.', 'wr-bookings'), $max));
        }

        $slot = WRB_DB::instance()->get_slot($slot_id);
        if (! $slot || (int) $slot->product_id !== $product_id || $slot->status !== 'active' || ! WRB_DB::is_upcoming($slot)) {
            return new WP_Error('wrb_bad_slot', __('That departure is no longer available. Please choose another.', 'wr-bookings'));
        }

        return wrb_engine()->check_capacity($slot_id, max(0, $guests - $held));
    }

    /** Seats this shopper's own unfinished order already holds, so a retry isn't blocked by it. */
    private static function seats_held(int $slot_id): int
    {
        $held = 0;
        foreach (array_unique([(int) WC()->session?->get('order_awaiting_payment'), (int) WC()->session?->get('store_api_draft_order')]) as $order_id) {
            foreach ($order_id ? wrb_engine()->get_bookings(['order_id' => $order_id, 'slot_id' => $slot_id]) : [] as $b) {
                if (! in_array($b->status, ['cancelled', 'failed'], true)) {
                    $held += (int) $b->adults + (int) $b->children + (int) $b->seniors;
                }
            }
        }

        return $held;
    }

    public function validate_add_to_cart($passed, $product_id): bool
    {
        if (! $passed || ! WRB_Product_Meta::is_bookable((int) $product_id)) {
            return (bool) $passed;
        }

        $request = self::booking_request((int) $product_id);
        if (is_wp_error($request)) {
            wc_add_notice($request->get_error_message(), 'error');

            return false;
        }

        return true;
    }

    /** Runs on the cart page and before payment, in classic and block checkout. */
    public function recheck_cart(): void
    {
        foreach (WC()->cart->get_cart() as $item) {
            $product_id = (int) $item['product_id'];
            if (! WRB_Product_Meta::is_bookable($product_id)) {
                continue;
            }

            $b = $item['hgb'] ?? ['slot_id' => 0, 'adults' => 0, 'children' => 0, 'seniors' => 0];
            $check = min($b['adults'], $b['children'], $b['seniors']) < 0
                ? new WP_Error('wrb_invalid', __('That party size is not valid.', 'wr-bookings'))
                : self::check_booking($product_id, (int) $b['slot_id'], $b['adults'] + $b['children'] + $b['seniors'], self::seats_held((int) $b['slot_id']));

            if (is_wp_error($check)) {
                wc_add_notice(
                    /* translators: 1: tour name, 2: reason */
                    sprintf(__('%1$s: %2$s Remove it from your cart to continue.', 'wr-bookings'), get_the_title($product_id), $check->get_error_message()),
                    'error'
                );
            }
        }
    }

    public function sold_individually($individually, $product): bool
    {
        return $individually || WRB_Product_Meta::is_bookable($product->get_id());
    }

    public function disable_ajax_button($supports, $feature, $product): bool
    {
        return $supports && ! ($feature === 'ajax_add_to_cart' && WRB_Product_Meta::is_bookable($product->get_id()));
    }

    public function button_url($url, $product): string
    {
        return WRB_Product_Meta::is_bookable($product->get_id()) ? $product->get_permalink() : $url;
    }

    public function button_text($text, $product): string
    {
        return WRB_Product_Meta::is_bookable($product->get_id()) ? __('Choose a date', 'wr-bookings') : $text;
    }

    /** The button's accessible name has to contain the text people see (WCAG 2.5.3). */
    public function button_description($text, $product): string
    {
        /* translators: %s: tour name */
        return WRB_Product_Meta::is_bookable($product->get_id()) ? sprintf(__('Choose a date: %s', 'wr-bookings'), $product->get_name()) : $text;
    }

    /* ── Order item meta ─────────────────────────────────────────────────── */

    public function add_order_item_meta(WC_Order_Item_Product $item, string $cart_item_key, array $values, WC_Order $order): void
    {
        if (empty($values['hgb'])) {
            return;
        }
        $b = $values['hgb'];
        $item->add_meta_data('_wrb_slot_id', $b['slot_id'], true);
        $item->add_meta_data('_wrb_slot_date', $b['slot_date'], true);
        $item->add_meta_data('_wrb_slot_time', $b['slot_time'], true);
        $item->add_meta_data('_wrb_adults', $b['adults'], true);
        $item->add_meta_data('_wrb_children', $b['children'], true);
        $item->add_meta_data('_wrb_seniors', $b['seniors'], true);
        $item->add_meta_data('_wrb_full_total', $b['full_total'], true);
        $item->add_meta_data('_wrb_charge_now', $b['charge_now'], true);
        $item->add_meta_data('_wrb_balance_due', $b['balance_due'], true);
        $item->add_meta_data('_wrb_is_deposit', $b['is_deposit'], true);
        $item->add_meta_data('_wrb_special_requests', $b['special_requests'], true);
    }

    /* ── AJAX add-to-cart for booking widget ─────────────────────────────── */

    public function ajax_add_to_cart(): void
    {
        check_ajax_referer('wrb_ajax', 'nonce');

        $product_id = absint($_POST['product_id'] ?? 0);
        if (! WRB_Product_Meta::is_bookable($product_id) || get_post_status($product_id) !== 'publish') {
            wp_send_json_error(['message' => __('Invalid booking data.', 'wr-bookings')]);
        }

        // Hand the widget's fields to the same checks every other add-to-cart path uses.
        foreach (['slot_id', 'adults', 'children', 'seniors'] as $key) {
            $_REQUEST['wrb_'.$key] = empty($_POST[$key]) ? 0 : sanitize_text_field(wp_unslash($_POST[$key])); // booking_request() rejects anything but a whole number
        }
        $_REQUEST['wrb_special_requests'] = $_POST['special_requests'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- unslashed and sanitized in add_cart_item_data()

        $ok = WC()->cart->add_to_cart($product_id, 1);

        if (! $ok) {
            $notices = wc_get_notices('error');
            $msg = $notices ? wp_strip_all_tags($notices[0]['notice'])
                                : __('Could not add to cart. Please try again.', 'wr-bookings');
            wc_clear_notices();
            wp_send_json_error(['message' => $msg]);
        }

        wp_send_json_success([
            'message' => __('Booking added to cart.', 'wr-bookings'),
            'cart_url' => wc_get_cart_url(),
            'cart_count' => WC()->cart->get_cart_contents_count(),
        ]);
    }
}
