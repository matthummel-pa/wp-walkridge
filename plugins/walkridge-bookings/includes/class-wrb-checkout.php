<?php

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;

defined('ABSPATH') || exit;

/**
 * Checkout & order integration.
 *
 * • Creates booking records when an order is placed.
 * • Syncs booking status with WooCommerce order status.
 * • Records deposit/balance information on the order.
 * • Adds ticket number to the Thank You page and My Account order view.
 */
final class WRB_Checkout
{
    private static ?WRB_Checkout $instance = null;

    /** Order that took seats in this request, and those bookings. */
    private int $reserved_order = 0;

    /** @var int[] */
    private array $reserved_bookings = [];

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
        // Create booking records once WC order is created.
        // The first is classic checkout, the second is the Checkout block. Both run before payment.
        add_action('woocommerce_checkout_order_created', [$this, 'create_bookings_for_order']);
        add_action('woocommerce_store_api_checkout_order_processed', [$this, 'create_bookings_for_order']);
        // Paying an existing order from the classic pay page skips both hooks above.
        add_action('woocommerce_before_pay_action', [$this, 'reserve_before_payment']);
        add_action('woocommerce_after_pay_action', [$this, 'release_unpaid_retry']);
        add_filter('rest_post_dispatch', [$this, 'release_after_rest_error']);
        add_action('wrb_booking_over_capacity', [$this, 'note_over_capacity']);
        // Mirror order status → booking status.
        add_action('woocommerce_order_status_changed', [$this, 'sync_order_status'], 10, 4);
        // Confirm pending bookings when payment completes.
        add_action('woocommerce_payment_complete', [$this, 'on_payment_complete']);
        // Add ticket info to thank-you page.
        add_action('woocommerce_thankyou', [$this, 'thankyou_booking_summary']);
        // Add ticket info to My Account order detail.
        add_action('woocommerce_order_details_after_order_table', [$this, 'order_detail_booking_summary']);
        // Expose ticket in order item meta display.
        add_filter('woocommerce_order_item_get_formatted_meta_data', [$this, 'format_order_item_meta'], 10, 2);
    }

    /* ── Booking creation ────────────────────────────────────────────────── */

    public function create_bookings_for_order(WC_Order $order): void
    {
        $engine = wrb_engine();
        $created = [];
        $balance_total = 0.0;

        // A retry may rebuild the order's items. Free the seats the replaced ones held.
        foreach ($engine->get_bookings(['order_id' => $order->get_id(), 'limit' => 500]) as $old) {
            $current = $order->get_item((int) $old->order_item_id);
            if (! $current || (int) $current->get_meta('_wrb_booking_id', true) !== (int) $old->id) {
                $engine->update_booking_status((int) $old->id, 'cancelled');
            }
        }

        foreach ($order->get_items() as $item_id => $item) {
            /** @var WC_Order_Item_Product $item */
            $product_id = (int) $item->get_product_id();
            if (! WRB_Product_Meta::is_bookable($product_id)) {
                continue;
            }

            $balance_total += (float) $item->get_meta('_wrb_balance_due', true);
            $existing = (int) $item->get_meta('_wrb_booking_id', true);
            if ($existing && ! in_array($engine->get_booking($existing)->status ?? 'cancelled', ['cancelled', 'failed'], true)) {
                continue; // an earlier pass over this order still holds these seats
            }

            $slot_id = (int) $item->get_meta('_wrb_slot_id', true);
            if (! $slot_id && (doing_action('woocommerce_before_pay_action') || $order->get_created_via() === 'admin')) {
                continue; // staff made this order by hand without a departure, so there are no seats to take
            }
            $slot = WRB_DB::instance()->get_slot($slot_id);
            if ($slot && ! WRB_DB::is_upcoming($slot)) {
                $this->undo_bookings($created);
                /* translators: %s: tour name */
                $this->stop_checkout(sprintf(__('That departure of %s has already left. You have not been charged. Please choose another departure.', 'wr-bookings'), $item->get_name()));
            }

            $adults = (int) $item->get_meta('_wrb_adults', true);
            $children = (int) $item->get_meta('_wrb_children', true);
            $seniors = (int) $item->get_meta('_wrb_seniors', true);
            $requests = (string) $item->get_meta('_wrb_special_requests', true);

            $booking_id = $engine->create_booking([
                'order_id' => $order->get_id(),
                'order_item_id' => $item_id,
                'product_id' => $product_id,
                'slot_id' => $slot_id,
                'customer_name' => $order->get_formatted_billing_full_name(),
                'customer_email' => $order->get_billing_email(),
                'adults' => $adults,
                'children' => $children,
                'seniors' => $seniors,
                'special_requests' => $requests,
            ]);

            if (! $booking_id) {
                $this->undo_bookings($created);
                /* translators: %s: tour name */
                $this->stop_checkout(sprintf(__('Sorry, those seats on %s were just taken. You have not been charged. Please choose another departure.', 'wr-bookings'), $item->get_name()));
            }
            $created[$item_id] = $booking_id;

            $booking = $engine->get_booking($booking_id);
            if ($booking) {
                $item->update_meta_data('_wrb_booking_id', $booking_id);
                $item->update_meta_data('_wrb_ticket_number', $booking->ticket_number);
                $item->save();
            }

            /**
             * Fires after a booking record is created for an order item.
             *
             * @param  int  $booking_id
             * @param  WC_Order  $order
             * @param  int  $item_id
             */
            do_action('wrb_booking_created', $booking_id, $order, $item_id);
        }

        if ($created) {
            $order->update_meta_data('_wrb_total_balance_due', $balance_total);
            $order->save_meta_data();

            // Retrying a failed order. Move it back to pending, so a second decline is a
            // status change and releases these seats again.
            if ($order->has_status('failed')) {
                $order->update_status('pending');
            }
            $this->reserved_order = $order->get_id();
            $this->reserved_bookings = $created;
        }
    }

    /**
     * Take back released seats before an existing order is paid, or stop the payment.
     *
     * WooCommerce fires this outside its own try block, and skips the gateway when there
     * is an error notice.
     */
    public function reserve_before_payment(WC_Order $order): void
    {
        // WooCommerce checked the nonce, and is about to stop for the unticked terms box.
        if (! empty($_POST['terms-field']) && empty($_POST['terms'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return;
        }

        try {
            $this->create_bookings_for_order($order);
        } catch (Exception $e) {
            wc_add_notice($e->getMessage(), 'error');
        }
    }

    /**
     * Give the seats back when a retry stopped before payment, such as no payment method
     * chosen. WooCommerce redirects after a successful payment, so it never gets here.
     * The order itself is left alone, so a payment landing right now isn't overwritten.
     */
    public function release_unpaid_retry(): void
    {
        $order = $this->reserved_order ? wc_get_order($this->reserved_order) : null; // the gateway may have changed the status
        if ($order && $order->has_status('pending')) {
            foreach ($this->reserved_bookings as $booking_id) {
                WRB_DB::instance()->release_unpaid($booking_id);
            }
        }
        $this->reserved_order = 0;
        $this->reserved_bookings = [];
    }

    /**
     * The same for the Checkout block, which answers a stopped payment with an error.
     *
     * @param  mixed  $response
     * @return mixed
     */
    public function release_after_rest_error($response)
    {
        if ($response instanceof WP_HTTP_Response && $response->get_status() >= 400) {
            $this->release_unpaid_retry();
        }

        return $response;
    }

    /**
     * Undo the bookings made in this pass. Items keep their booking id, so a retry can
     * replace it and a late payment can still confirm it.
     *
     * @param  int[]  $booking_ids
     */
    private function undo_bookings(array $booking_ids): void
    {
        foreach ($booking_ids as $booking_id) {
            wrb_engine()->update_booking_status($booking_id, 'cancelled');
        }
    }

    /**
     * Stop before payment. WooCommerce shows the message in both checkouts.
     *
     * @throws Exception Always.
     */
    private function stop_checkout(string $message): never
    {
        if (doing_action('woocommerce_store_api_checkout_order_processed')
            && class_exists(RouteException::class)) {
            throw new RouteException('wrb_seats_taken', esc_html($message), 409);
        }

        throw new Exception(esc_html($message));
    }

    /** Tell the shop when a late payment pushed a departure past capacity. */
    public function note_over_capacity(object $booking): void
    {
        $order = wc_get_order((int) $booking->order_id);
        if ($order) {
            $order->add_order_note(sprintf(
                /* translators: 1: ticket number, 2: date, 3: time */
                __('Over capacity: ticket %1$s was reinstated after its seats on %2$s at %3$s were sold. Move or refund this guest.', 'wr-bookings'),
                $booking->ticket_number, $booking->slot_date, substr((string) $booking->slot_time, 0, 5)
            ));
        }
    }

    /* ── Status sync ─────────────────────────────────────────────────────── */

    public function sync_order_status(int $order_id, string $from, string $to, WC_Order $order): void
    {
        $engine = wrb_engine();

        $status_map = [
            'completed' => 'confirmed',
            'processing' => 'confirmed',
            'on-hold' => 'pending',
            'cancelled' => 'cancelled',
            'refunded' => 'cancelled',
            'failed' => 'failed',
            'pending' => 'pending',
        ];
        $booking_status = $status_map[$to] ?? 'pending';

        foreach ($order->get_items() as $item) {
            $booking_id = (int) $item->get_meta('_wrb_booking_id', true);
            if ($booking_id) {
                $engine->update_booking_status($booking_id, $booking_status);
                // A booking whose seats were resold stays released, so only report a change that stuck.
                if (($engine->get_booking($booking_id)->status ?? '') === $booking_status) {
                    do_action('wrb_booking_status_changed', $booking_id, $booking_status, $order);
                }
            }
        }
    }

    public function on_payment_complete(int $order_id): void
    {
        $order = wc_get_order($order_id);
        $engine = wrb_engine();
        if (! $order) {
            return;
        }
        foreach ($order->get_items() as $item) {
            $booking_id = (int) $item->get_meta('_wrb_booking_id', true);
            if ($booking_id) {
                $engine->update_booking_status($booking_id, 'confirmed');
            }
        }
    }

    /* ── Thank You page ──────────────────────────────────────────────────── */

    public function thankyou_booking_summary(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (! $order) {
            return;
        }
        $tickets = $this->collect_tickets($order);
        if (empty($tickets)) {
            return;
        }
        echo '<section class="hgb-thankyou-tickets">';
        echo '<h2>'.esc_html__('Your booking tickets', 'wr-bookings').'</h2>';
        foreach ($tickets as $t) {
            $this->render_ticket_card($t);
        }
        echo '</section>';
    }

    public function order_detail_booking_summary(WC_Order $order): void
    {
        $tickets = $this->collect_tickets($order);
        if (empty($tickets)) {
            return;
        }
        echo '<h2>'.esc_html__('Tour booking details', 'wr-bookings').'</h2>';
        foreach ($tickets as $t) {
            $this->render_ticket_card($t);
        }
    }

    private function collect_tickets(WC_Order $order): array
    {
        $out = [];
        foreach ($order->get_items() as $item) {
            $ticket = (string) $item->get_meta('_wrb_ticket_number', true);
            if (! $ticket) {
                continue;
            }
            $out[] = [
                'ticket' => $ticket,
                'status' => wrb_engine()->get_booking((int) $item->get_meta('_wrb_booking_id', true))->status ?? 'pending',
                'tour' => $item->get_name(),
                'date' => (string) $item->get_meta('_wrb_slot_date', true),
                'time' => (string) $item->get_meta('_wrb_slot_time', true),
                'adults' => (int) $item->get_meta('_wrb_adults', true),
                'children' => (int) $item->get_meta('_wrb_children', true),
                'seniors' => (int) $item->get_meta('_wrb_seniors', true),
                'balance' => (float) $item->get_meta('_wrb_balance_due', true),
                'meeting' => (string) get_post_meta($item->get_product_id(), '_wrb_meeting_point', true),
            ];
        }

        return $out;
    }

    public static function status_label(string $status): string
    {
        return match ($status) {
            'confirmed' => __('Booking confirmed', 'wr-bookings'),
            'cancelled', 'failed' => __('Booking cancelled', 'wr-bookings'),
            default => __('Booking received, awaiting payment', 'wr-bookings'),
        };
    }

    private function render_ticket_card(array $t): void
    {
        $date_fmt = $t['date'] ? date_i18n(get_option('date_format'), strtotime($t['date'])) : '—';
        $time_fmt = $t['time'] ?: '';
        $guests = array_filter([
            $t['adults'] ? sprintf(_n('%d adult', '%d adults', $t['adults'], 'wr-bookings'), $t['adults']) : '',
            $t['children'] ? sprintf(_n('%d child', '%d children', $t['children'], 'wr-bookings'), $t['children']) : '',
            $t['seniors'] ? sprintf(_n('%d senior', '%d seniors', $t['seniors'], 'wr-bookings'), $t['seniors']) : '',
        ]);
        ?>
        <div class="hgb-ticket-card">
          <div class="hgb-ticket-kicker"><?php echo esc_html(self::status_label($t['status'])); ?></div>
          <h3 class="hgb-ticket-tour"><?php echo esc_html($t['tour']); ?></h3>
          <ul class="hgb-ticket-details">
            <?php if ($t['date']) { ?>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
              <?php echo esc_html($date_fmt.($time_fmt ? ' @ '.$time_fmt : '')); ?>
            </li>
            <?php } ?>
            <?php if ($guests) { ?>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
              <?php echo esc_html(implode(', ', $guests)); ?>
            </li>
            <?php } ?>
            <?php if ($t['meeting']) { ?>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a8 8 0 00-8 8c0 5.5 8 12 8 12s8-6.5 8-12a8 8 0 00-8-8z"/><circle cx="12" cy="10" r="3"/></svg>
              <?php echo esc_html($t['meeting']); ?>
            </li>
            <?php } ?>
            <?php if ($t['balance'] > 0) { ?>
            <li class="hgb-ticket-balance">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
              <?php printf(esc_html__('Balance due at tour: %s', 'wr-bookings'), wp_kses_post(wc_price($t['balance']))); ?>
            </li>
            <?php } ?>
          </ul>
          <div class="hgb-ticket-number"><?php echo esc_html($t['ticket']); ?></div>
          <p class="hgb-ticket-note">
            <?php esc_html_e('Please present this ticket number at the meeting point. Arrive 15 minutes early.', 'wr-bookings'); ?>
          </p>
        </div>
        <?php
    }

    /* ── Order item meta display ─────────────────────────────────────────── */

    public function format_order_item_meta(array $formatted, WC_Order_Item $item): array
    {
        // Remove internal wrb_ prefixed meta from the public display; the ticket card already shows it.
        return array_filter($formatted, function ($meta) {
            return strpos($meta->key, '_wrb_') !== 0;
        });
    }
}
