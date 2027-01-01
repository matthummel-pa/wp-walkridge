<?php
defined('ABSPATH') || exit;

/**
 * Plugin settings page — WooCommerce → Tour Bookings → Settings.
 */
final class WRB_Admin_Settings
{
    private static ?WRB_Admin_Settings $instance = null;

    private const PAGE_SLUG = 'wr-bookings';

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
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        // The page is open to shop managers, so let them save it too.
        add_filter('option_page_capability_wrb_settings', fn () => 'manage_woocommerce');
    }

    public function register_menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Tour Bookings', 'wr-bookings'),
            __('Tour Bookings', 'wr-bookings'),
            'manage_woocommerce',
            self::PAGE_SLUG,
            [$this, 'render_settings_page']
        );
    }

    public function register_settings(): void
    {
        register_setting('wrb_settings', 'wrb_cancellation_policy', [
            'sanitize_callback' => 'sanitize_textarea_field',
            'default' => '',
        ]);
        register_setting('wrb_settings', 'wrb_confirmation_note', [
            'sanitize_callback' => 'sanitize_textarea_field',
            'default' => 'Please arrive 15 minutes early at the meeting point with your ticket number.',
        ]);
    }

    public function render_settings_page(): void
    {
        $tab = sanitize_key($_GET['tab'] ?? 'settings');
        $tabs = [
            'settings' => __('Settings', 'wr-bookings'),
            'bookings' => __('All Bookings', 'wr-bookings'),
            'about' => __('Payments', 'wr-bookings'),
        ];
        ?>
        <div class="wrap">
          <h1><?php esc_html_e('Walkridge — Tour Bookings', 'wr-bookings'); ?></h1>

          <nav class="nav-tab-wrapper">
            <?php foreach ($tabs as $slug => $label) { ?>
              <a href="<?php echo esc_url(admin_url('admin.php?page='.self::PAGE_SLUG.'&tab='.$slug)); ?>"
                 class="nav-tab<?php echo $tab === $slug ? ' nav-tab-active' : ''; ?>">
                <?php echo esc_html($label); ?>
              </a>
            <?php } ?>
          </nav>
          <div class="tab-content" style="margin-top:20px;">
          <?php
          match ($tab) {
              'bookings' => $this->render_bookings_tab(),
              'about' => $this->render_compat_tab(),
              default => $this->render_settings_tab(),
          };
        ?>
          </div>
        </div>
        <?php
    }

    private function render_settings_tab(): void
    {
        ?>
        <form method="post" action="options.php">
          <?php settings_fields('wrb_settings'); ?>
          <table class="form-table" role="presentation">
            <tr>
              <th scope="row"><label for="wrb_cancellation_policy"><?php esc_html_e('Cancellation policy', 'wr-bookings'); ?></label></th>
              <td>
                <textarea id="wrb_cancellation_policy" name="wrb_cancellation_policy" rows="3" class="large-text"><?php echo esc_textarea(get_option('wrb_cancellation_policy')); ?></textarea>
                <p class="description"><?php esc_html_e('Shown in the booking widget and confirmation emails.', 'wr-bookings'); ?></p>
              </td>
            </tr>
            <tr>
              <th scope="row"><label for="wrb_confirmation_note"><?php esc_html_e('Confirmation note', 'wr-bookings'); ?></label></th>
              <td>
                <textarea id="wrb_confirmation_note" name="wrb_confirmation_note" rows="3" class="large-text"><?php echo esc_textarea(get_option('wrb_confirmation_note')); ?></textarea>
                <p class="description"><?php esc_html_e('Shown on the Thank You page and in booking confirmation emails.', 'wr-bookings'); ?></p>
              </td>
            </tr>
          </table>
          <?php submit_button(); ?>
        </form>
        <?php
    }

    private function render_bookings_tab(): void
    {
        WRB_Admin_Bookings::instance()->render_page();
    }

    private function render_compat_tab(): void
    {
        ?>
        <h2><?php esc_html_e('Payment gateway compatibility', 'wr-bookings'); ?></h2>
        <p><?php esc_html_e('The booking widget routes all payments through WooCommerce checkout, so every active payment gateway works automatically.', 'wr-bookings'); ?></p>
        <?php
        $gateways = WC()->payment_gateways ? WC()->payment_gateways->get_available_payment_gateways() : [];
        if ($gateways) { ?>
        <table class="widefat striped" style="max-width:640px;">
          <thead><tr>
            <th><?php esc_html_e('Gateway', 'wr-bookings'); ?></th>
            <th><?php esc_html_e('ID', 'wr-bookings'); ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($gateways as $gw) { ?>
          <tr>
            <td><strong><?php echo esc_html($gw->get_title()); ?></strong></td>
            <td><code><?php echo esc_html($gw->id); ?></code></td>
          </tr>
          <?php } ?>
          </tbody>
        </table>
        <?php } else { ?>
        <p><?php esc_html_e('No payment gateways are currently enabled. Enable at least one in WooCommerce → Settings → Payments.', 'wr-bookings'); ?></p>
        <?php } ?>
        <?php
    }
}
