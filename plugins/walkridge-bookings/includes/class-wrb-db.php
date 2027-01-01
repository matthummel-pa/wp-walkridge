<?php

defined('ABSPATH') || exit;

/**
 * Database layer — two custom tables:
 *   {prefix}wrb_slots    — bookable time slots per product
 *   {prefix}wrb_bookings — booking records
 *
 * This class is used by WRB_Native_Engine; external engine bridges manage
 * their own persistence.
 */
final class WRB_DB
{
    private static ?WRB_DB $instance = null;

    private wpdb $db;

    public string $tbl_slots;

    public string $tbl_bookings;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    private function __construct()
    {
        global $wpdb;
        $this->db = $wpdb;
        $this->tbl_slots = $wpdb->prefix.'wrb_slots';
        $this->tbl_bookings = $wpdb->prefix.'wrb_bookings';
    }

    /* ── Schema ──────────────────────────────────────────────────────────── */

    public static function create_tables(): void
    {
        global $wpdb;
        $slots = $wpdb->prefix.'wrb_slots';
        $bookings = $wpdb->prefix.'wrb_bookings';
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH.'wp-admin/includes/upgrade.php';

        // Use standard MySQL syntax — the SQLite integration plugin translates it.
        // We keep types simple (no UNSIGNED, no ON UPDATE) to maximise compatibility.
        dbDelta("CREATE TABLE {$slots} (
          id          BIGINT NOT NULL AUTO_INCREMENT,
          product_id  BIGINT NOT NULL DEFAULT 0,
          slot_date   VARCHAR(12) NOT NULL DEFAULT '',
          slot_time   VARCHAR(10) NOT NULL DEFAULT '09:00',
          capacity    INT NOT NULL DEFAULT 15,
          booked      INT NOT NULL DEFAULT 0,
          status      VARCHAR(20) NOT NULL DEFAULT 'active',
          notes       TEXT NOT NULL,
          created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY  (id),
          KEY product_date (product_id, slot_date)
        ) {$charset};");

        dbDelta("CREATE TABLE {$bookings} (
          id               BIGINT NOT NULL AUTO_INCREMENT,
          order_id         BIGINT NOT NULL DEFAULT 0,
          order_item_id    BIGINT NOT NULL DEFAULT 0,
          product_id       BIGINT NOT NULL DEFAULT 0,
          slot_id          BIGINT NOT NULL DEFAULT 0,
          customer_name    VARCHAR(160) NOT NULL DEFAULT '',
          customer_email   VARCHAR(200) NOT NULL DEFAULT '',
          adults           INT NOT NULL DEFAULT 1,
          children         INT NOT NULL DEFAULT 0,
          seniors          INT NOT NULL DEFAULT 0,
          ticket_number    VARCHAR(32) NOT NULL DEFAULT '',
          status           VARCHAR(30) NOT NULL DEFAULT 'pending',
          special_requests TEXT,
          created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY order_id (order_id),
          KEY slot_product (product_id, status),
          UNIQUE KEY ticket_number (ticket_number)
        ) {$charset};");

        // New sites only. An older version stays, so maybe_upgrade() still sees it.
        add_option('wrb_db_version', WRB_VERSION);
    }

    /**
     * Bring data from older versions up to date. Runs once per version.
     *
     * 1.0.0 left seats counted for failed bookings, so recount every slot.
     */
    public function maybe_upgrade(): void
    {
        if (version_compare((string) get_option('wrb_db_version', '0'), '1.1.0', '>=')) {
            return;
        }

        // Every request passes here before it can take a seat. Others wait for the first
        // one to finish, so no booking is half made while the seats are counted.
        $lock = $this->db->prefix.'wrb_upgrade';
        if (in_array($this->db->get_var($this->db->prepare('SELECT GET_LOCK(%s, 10)', $lock)), [null, '0', 0], true)) {
            return; // busy or unavailable, so the next request tries again
        }

        // Read past the cache. The request we waited for may have done the work.
        $saved = (string) $this->db->get_var("SELECT option_value FROM {$this->db->options} WHERE option_name = 'wrb_db_version'");
        if (version_compare($saved ?: '0', '1.1.0', '>=')) {
            $this->db->get_var($this->db->prepare('SELECT RELEASE_LOCK(%s)', $lock));

            return;
        }

        $done = $this->db->query(
            "UPDATE {$this->tbl_slots}
             SET booked = (
                 SELECT COALESCE(SUM(b.adults + b.children + b.seniors), 0)
                 FROM {$this->tbl_bookings} b
                 WHERE b.slot_id = {$this->tbl_slots}.id
                   AND b.status NOT IN ('cancelled', 'failed')
                   AND b.adults + b.children + b.seniors > 0
             )"
        );
        if ($done !== false) {
            update_option('wrb_db_version', WRB_VERSION);
        }
        $this->db->get_var($this->db->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }

    /* ── Slot CRUD ───────────────────────────────────────────────────────── */

    public function get_slot(int $id): ?object
    {
        return $this->db->get_row(
            $this->db->prepare("SELECT * FROM {$this->tbl_slots} WHERE id = %d", $id)
        ) ?: null;
    }

    public function get_slots_for_product(
        int $product_id,
        string $from,
        string $to,
        bool $future_only = true
    ): array {
        $today = current_time('Y-m-d');
        $future = $future_only ? $this->db->prepare('AND slot_date >= %s', $today) : '';

        return (array) $this->db->get_results(
            $this->db->prepare(
                "SELECT * FROM {$this->tbl_slots}
                 WHERE product_id = %d
                   AND status = 'active'
                   AND slot_date BETWEEN %s AND %s
                   {$future}
                 ORDER BY slot_date ASC, slot_time ASC",
                $product_id, $from, $to
            )
        );
    }

    public function get_slots_by_month(int $product_id, string $year_month): array
    {
        [$y, $m] = explode('-', $year_month.'-01');
        $from = sprintf('%04d-%02d-01', $y, $m);
        $to = gmdate('Y-m-t', strtotime($from));
        $rows = $this->get_slots_for_product($product_id, $from, $to);
        $out = [];
        foreach ($rows as $r) {
            $out[$r->slot_date][] = $r;
        }

        return $out;
    }

    public function create_slot(array $data): int|false
    {
        $ok = $this->db->insert(
            $this->tbl_slots,
            [
                'product_id' => (int) $data['product_id'],
                'slot_date' => sanitize_text_field($data['slot_date']),
                'slot_time' => sanitize_text_field($data['slot_time'] ?? '09:00:00'),
                'capacity' => (int) ($data['capacity'] ?? 15),
                'booked' => 0,
                'status' => 'active',
                'notes' => sanitize_text_field($data['notes'] ?? ''),
            ],
            ['%d', '%s', '%s', '%d', '%d', '%s', '%s']
        );

        return $ok ? $this->db->insert_id : false;
    }

    public function update_slot(int $id, array $data): bool
    {
        $allowed = ['slot_date', 'slot_time', 'capacity', 'status', 'notes'];
        $update = array_intersect_key($data, array_flip($allowed));
        if (empty($update)) {
            return false;
        }

        return (bool) $this->db->update($this->tbl_slots, $update, ['id' => $id]);
    }

    public function delete_slot(int $id): true|WP_Error
    {
        $live = (int) $this->db->get_var(
            $this->db->prepare(
                "SELECT COUNT(*) FROM {$this->tbl_bookings}
                 WHERE slot_id = %d AND status NOT IN ('cancelled','failed')",
                $id
            )
        );
        if ($live > 0) {
            return new WP_Error(
                'slot_has_bookings',
                __('Slot has active bookings — cancel them before deleting.', 'wr-bookings')
            );
        }
        $this->db->delete($this->tbl_slots, ['id' => $id], ['%d']);

        return true;
    }

    public function adjust_booked(int $slot_id, int $delta): void
    {
        $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->tbl_slots}
                 SET booked = GREATEST(0, CAST(booked AS SIGNED) + %d)
                 WHERE id = %d",
                $delta, $slot_id
            )
        );
    }

    /**
     * Take seats only if they are still free. One UPDATE, so two guests can't both
     * get the last seat.
     */
    public function reserve_seats(int $slot_id, int $guests): bool
    {
        if ($slot_id < 1 || $guests < 1) {
            return false;
        }

        return (int) $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->tbl_slots}
                 SET booked = booked + %d
                 WHERE id = %d AND status = 'active' AND booked + %d <= capacity",
                $guests, $slot_id, $guests
            )
        ) === 1;
    }

    /** Whether a slot's departure is still ahead, in the site's timezone. */
    public static function is_upcoming(object $slot): bool
    {
        return $slot->slot_date.' '.substr($slot->slot_time, 0, 5) > current_time('Y-m-d H:i');
    }

    public function get_availability(int $slot_id): int
    {
        $slot = $this->get_slot($slot_id);
        if (! $slot || $slot->status !== 'active') {
            return 0;
        }

        return max(0, (int) $slot->capacity - (int) $slot->booked);
    }

    /* ── Booking CRUD ────────────────────────────────────────────────────── */

    public function create_booking(array $data): int|false
    {
        $slot_id = (int) ($data['slot_id'] ?? 0);
        $guests = (int) ($data['adults'] ?? 0) + (int) ($data['children'] ?? 0) + (int) ($data['seniors'] ?? 0);
        if (! $this->reserve_seats($slot_id, $guests)) {
            return false;
        }

        $ticket = $this->generate_ticket($slot_id);
        $ok = $this->db->insert(
            $this->tbl_bookings,
            [
                'order_id' => (int) ($data['order_id'] ?? 0),
                'order_item_id' => (int) ($data['order_item_id'] ?? 0),
                'product_id' => (int) $data['product_id'],
                'slot_id' => (int) ($data['slot_id'] ?? 0),
                'customer_name' => sanitize_text_field($data['customer_name'] ?? ''),
                'customer_email' => sanitize_email($data['customer_email'] ?? ''),
                'adults' => (int) ($data['adults'] ?? 0),
                'children' => (int) ($data['children'] ?? 0),
                'seniors' => (int) ($data['seniors'] ?? 0),
                'ticket_number' => $ticket,
                'status' => 'pending',
                'special_requests' => sanitize_textarea_field($data['special_requests'] ?? ''),
            ],
            ['%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s']
        );
        if (! $ok) {
            $this->adjust_booked($slot_id, -$guests);

            return false;
        }

        return $this->db->insert_id;
    }

    public function get_booking(int $id): ?object
    {
        return $this->db->get_row(
            $this->db->prepare(
                "SELECT b.*, s.slot_date, s.slot_time, s.capacity,
                        p.post_title AS tour_name
                 FROM {$this->tbl_bookings} b
                 LEFT JOIN {$this->tbl_slots} s ON s.id = b.slot_id
                 LEFT JOIN {$this->db->posts} p ON p.ID = b.product_id
                 WHERE b.id = %d",
                $id
            )
        ) ?: null;
    }

    public function get_bookings(array $args = []): array
    {
        [$where, $values] = $this->build_booking_where($args);
        $limit = (int) ($args['limit'] ?? 50);
        $offset = (int) ($args['offset'] ?? 0);
        $values[] = $limit;
        $values[] = $offset;

        return (array) $this->db->get_results(
            $this->db->prepare(
                "SELECT b.*, s.slot_date, s.slot_time, p.post_title AS tour_name
                 FROM {$this->tbl_bookings} b
                 LEFT JOIN {$this->tbl_slots} s ON s.id = b.slot_id
                 LEFT JOIN {$this->db->posts} p ON p.ID = b.product_id
                 {$where}
                 ORDER BY s.slot_date DESC, b.created_at DESC
                 LIMIT %d OFFSET %d",
                $values
            )
        );
    }

    public function count_bookings(array $args = []): int
    {
        [$where, $values] = $this->build_booking_where($args);
        $sql = "SELECT COUNT(*) FROM {$this->tbl_bookings} b {$where}";

        return (int) ($values
            ? $this->db->get_var($this->db->prepare($sql, $values))
            : $this->db->get_var($sql)
        );
    }

    public function update_booking(int $id, array $data): void
    {
        if (isset($data['status'])) {
            $this->change_status($id, (string) $data['status']);
        }

        $allowed = ['order_id', 'order_item_id', 'ticket_number', 'special_requests'];
        $update = array_intersect_key($data, array_flip($allowed));
        if ($update) {
            $this->db->update($this->tbl_bookings, $update, ['id' => $id]);
        }
    }

    /** Give back an unpaid booking's seats. Does nothing if a payment confirmed it meanwhile. */
    public function release_unpaid(int $id): void
    {
        $this->change_status($id, 'failed', 'pending');
    }

    /**
     * Change a booking's status and move its seats. Cancelled and failed bookings hold
     * no seats. Everything else does.
     *
     * The write names the old status, so when two requests change the same booking at
     * once only one of them moves the seats.
     */
    private function change_status(int $id, string $new, ?string $only_from = null): void
    {
        $released = ['cancelled', 'failed'];
        $is = in_array($new, $released, true);

        for ($try = 0; $try < 5; $try++) {
            $booking = $this->get_booking($id);
            if (! $booking || $booking->status === $new || ($only_from !== null && $booking->status !== $only_from)) {
                return;
            }

            $slot_id = (int) $booking->slot_id;
            $guests = (int) $booking->adults + (int) $booking->children + (int) $booking->seniors;
            $retake = $slot_id > 0 && ! $is && in_array($booking->status, $released, true);
            $over = false;

            if ($retake && ! $this->reserve_seats($slot_id, $guests)) {
                if ($new !== 'confirmed') {
                    return; // no seats left and nothing paid, so it stays released
                }
                // Paid after the seats were sold. Count it so no more are sold, and say so.
                $this->adjust_booked($slot_id, $guests);
                $over = true;
            }

            if ((int) $this->db->update($this->tbl_bookings, ['status' => $new], ['id' => $id, 'status' => $booking->status]) === 1) {
                if ($slot_id > 0 && $is && ! in_array($booking->status, $released, true)) {
                    $this->adjust_booked($slot_id, -$guests);
                }
                if ($over) {
                    do_action('wrb_booking_over_capacity', $booking);
                }

                return;
            }

            // Another request changed it first. Undo our seats and look again.
            if ($retake) {
                $this->adjust_booked($slot_id, -$guests);
            }
        }
    }

    /* ── Internals ───────────────────────────────────────────────────────── */

    private function build_booking_where(array $args): array
    {
        $clauses = [];
        $values = [];
        if (! empty($args['product_id'])) {
            $clauses[] = 'b.product_id = %d';
            $values[] = (int) $args['product_id'];
        }
        if (! empty($args['status'])) {
            $clauses[] = 'b.status = %s';
            $values[] = $args['status'];
        }
        if (! empty($args['slot_id'])) {
            $clauses[] = 'b.slot_id = %d';
            $values[] = (int) $args['slot_id'];
        }
        if (! empty($args['order_id'])) {
            $clauses[] = 'b.order_id = %d';
            $values[] = (int) $args['order_id'];
        }
        if (isset($args['search'])) {
            $clauses[] = '(b.customer_name LIKE %s OR b.customer_email LIKE %s OR b.ticket_number LIKE %s)';
            $v = '%'.$this->db->esc_like($args['search']).'%';
            $values[] = $v;
            $values[] = $v;
            $values[] = $v;
        }
        $where = $clauses ? 'WHERE '.implode(' AND ', $clauses) : '';

        return [$where, $values];
    }

    private function generate_ticket(int $slot_id): string
    {
        return sprintf('HG-%05d-%s', $slot_id, strtoupper(bin2hex(random_bytes(3))));
    }
}
