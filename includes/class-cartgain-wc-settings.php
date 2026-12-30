<?php

if (!defined('ABSPATH')) {
    exit;
}

final class CartStco_Settings
{
    private $credentials;
    private $queue;
    private $scheduler;

    public function __construct($credentials, $queue, $scheduler)
    {
        $this->credentials = $credentials;
        $this->queue = $queue;
        $this->scheduler = $scheduler;
        add_action('admin_init', array($this, 'register'));
    }

    public static function seed_defaults()
    {
        if (false === get_option('cartstco_settings')) {
            add_option('cartstco_settings', cartstco_default_settings(), '', false);
        }
    }

    public static function remove_all()
    {
        delete_option('cartstco_settings');
        delete_option('cartstco_db_version');
    }

    public function register()
    {
        register_setting('cartstco_settings', 'cartstco_settings', array($this, 'sanitize'));

        add_settings_section(
            'cartstco_status',
            __('Connection &amp; service status', 'cartgain-store-connector'),
            array($this, 'status_section_text'),
            'cartstco-connection'
        );
        $this->add_status_field('cartstco_status_connection', 'render_status_connection', __('Connection', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_store', 'render_status_store', __('Store identifier', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_sync', 'render_status_sync', __('Product sync / last sync', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_cart', 'render_status_cart', __('Cart tracking', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_bargain', 'render_status_bargain', __('Bargain widget', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_recovery', 'render_status_recovery', __('Recovery status', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_consent', 'render_status_consent', __('Consent configuration', 'cartgain-store-connector'));
        $this->add_status_field('cartstco_status_queue', 'render_status_queue', __('Event queue', 'cartgain-store-connector'));

        add_settings_section(
            'cartstco_tracking_section',
            __('Tracking, consent &amp; recovery', 'cartgain-store-connector'),
            array($this, 'tracking_section_text'),
            'cartstco-tracking'
        );
        $this->add_config_field('cart_tracking', __('Enable cart tracking', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');
        $this->add_config_field('abandonment_enabled', __('Local inactivity check (advanced)', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');
        $this->add_config_field('inactivity_minutes', __('Inactivity threshold (minutes)', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section', 'render_number');
        $this->add_config_field('consent_email_enabled', __('Show email reminder opt-in', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');
        $this->add_config_field('consent_whatsapp_enabled', __('Show WhatsApp reminder opt-in', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');
        $this->add_config_field('recovery_status', __('Show recovery status summary', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');
        $this->add_config_field('order_tracking', __('Enable order events', 'cartgain-store-connector'), 'cartstco-tracking', 'cartstco_tracking_section');

        add_settings_section(
            'cartstco_products_section',
            __('Products &amp; bargain', 'cartgain-store-connector'),
            array($this, 'products_section_text'),
            'cartstco-products'
        );
        $this->add_config_field('product_sync', __('Sync products and variations', 'cartgain-store-connector'), 'cartstco-products', 'cartstco_products_section');
        $this->add_config_field('bargain_enabled', __('Enable bargain widget shortcode', 'cartgain-store-connector'), 'cartstco-products', 'cartstco_products_section');
        $this->add_config_field('bargain_auto_product', __('Automatically add widget to product pages', 'cartgain-store-connector'), 'cartstco-products', 'cartstco_products_section');
    }

    public function sanitize($input)
    {
        $defaults = cartstco_default_settings();
        $output = cartstco_get_settings();
        foreach ($defaults as $key => $default) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            if ($key === 'inactivity_minutes') {
                $output[$key] = max(15, min(10080, (int) $input[$key]));
                continue;
            }
            $output[$key] = cartstco_to_bool($input[$key]) ? 'yes' : 'no';
        }
        return $output;
    }

    private function add_status_field($id, $callback, $title)
    {
        add_settings_field($id, $title, array($this, $callback), 'cartstco-connection', 'cartstco_status');
    }

    private function add_config_field($key, $title, $page, $section, $renderer = 'render_checkbox')
    {
        add_settings_field(
            'cartstco_field_' . $key,
            $title,
            array($this, $renderer),
            $page,
            $section,
            array('key' => $key, 'label' => $title)
        );
    }

    public function status_section_text()
    {
        echo '<p class="description">' . esc_html__('Read-only status from this plugin and your CartGain connection. No credentials are shown.', 'cartgain-store-connector') . '</p>';
    }

    public function tracking_section_text()
    {
        echo '<p class="description">' . esc_html__('CartGain decides inactivity and recovery timing. The local inactivity check is an advanced opt-in that only sends an event for carts with explicit consent.', 'cartgain-store-connector') . '</p>';
    }

    public function products_section_text()
    {
        echo '<p class="description">' . esc_html__('Product data is sent to CartGain when saved. No product mirror table is kept locally.', 'cartgain-store-connector') . '</p>';
    }

    public function render_checkbox($args)
    {
        $key = isset($args['key']) ? $args['key'] : '';
        $label = isset($args['label']) ? $args['label'] : '';
        $settings = cartstco_get_settings();
        $is_checked = cartstco_to_bool(isset($settings[$key]) ? $settings[$key] : 'no');
        echo '<label><input type="hidden" name="cartstco_settings[' . esc_attr($key) . ']" value="0" />';
        echo '<input type="checkbox" name="cartstco_settings[' . esc_attr($key) . ']" value="yes" ' . checked($is_checked, true, false) . ' /> ';
        echo esc_html($label) . '</label>';
    }

    public function render_number($args)
    {
        $key = isset($args['key']) ? $args['key'] : '';
        $settings = cartstco_get_settings();
        $value = isset($settings[$key]) ? (int) $settings[$key] : 60;
        echo '<input type="number" min="15" max="10080" step="1" name="cartstco_settings[' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '" class="small-text" />';
    }

    private function pill($label, $good)
    {
        $class = $good ? 'cartstco-pill cartstco-pill-ok' : 'cartstco-pill cartstco-pill-off';
        echo '<span class="' . esc_attr($class) . '">' . esc_html($label) . '</span>';
    }

    public function render_status_connection()
    {
        $public = $this->credentials->get_public();
        $this->pill($public['connected'] ? __('Connected', 'cartgain-store-connector') : __('Not connected', 'cartgain-store-connector'), $public['connected']);
        if ($public['connected']) {
            /* translators: %s: connection date. */
            echo '<p class="description">' . esc_html(sprintf(__('Connected %s', 'cartgain-store-connector'), date_i18n(get_option('date_format'), $public['connected_at']))) . '</p>';
        }
    }

    public function render_status_store()
    {
        $public = $this->credentials->get_public();
        if ($public['store_id'] === '') {
            echo '<span class="description">' . esc_html__('Not available', 'cartgain-store-connector') . '</span>';
            return;
        }
        echo '<code>' . esc_html($public['store_id']) . '</code>';
        echo '<p class="description">' . esc_html($public['store_url']) . '</p>';
    }

    public function render_status_sync()
    {
        $public = $this->credentials->get_public();
        $enabled = cartstco_to_bool(cartstco_setting('product_sync'));
        $this->pill($enabled ? __('Enabled', 'cartgain-store-connector') : __('Paused', 'cartgain-store-connector'), $enabled);
        if ($public['last_sync'] > 0) {
            /* translators: %s: last product sync date and time. */
            echo '<p class="description">' . esc_html(sprintf(__('Last delivery: %s', 'cartgain-store-connector'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $public['last_sync']))) . '</p>';
        }
    }

    public function render_status_cart()
    {
        $enabled = cartstco_to_bool(cartstco_setting('cart_tracking'));
        $this->pill($enabled ? __('Enabled', 'cartgain-store-connector') : __('Paused', 'cartgain-store-connector'), $enabled);
        echo '<p class="description">' . esc_html__('Events: created, item added/updated/removed, checkout started, customer identified.', 'cartgain-store-connector') . '</p>';
    }

    public function render_status_bargain()
    {
        $enabled = cartstco_to_bool(cartstco_setting('bargain_enabled'));
        $this->pill($enabled ? __('Enabled', 'cartgain-store-connector') : __('Disabled', 'cartgain-store-connector'), $enabled);
        echo '<p class="description">' . esc_html__('Shortcode: [cartstco_bargain]', 'cartgain-store-connector') . '</p>';
    }

    public function render_status_recovery()
    {
        if (!cartstco_to_bool(cartstco_setting('recovery_status'))) {
            echo '<span class="description">' . esc_html__('Summary hidden by settings.', 'cartgain-store-connector') . '</span>';
            return;
        }
        $status = $this->credentials->recovery_status();
        if (is_wp_error($status)) {
            echo '<span class="description">' . esc_html__('Status unavailable.', 'cartgain-store-connector') . '</span>';
            return;
        }
        $labels = array(
            'status' => __('Status', 'cartgain-store-connector'),
            'activeCarts' => __('Active carts', 'cartgain-store-connector'),
            'pendingReminders' => __('Pending reminders', 'cartgain-store-connector'),
            'consentedCarts' => __('Consented carts', 'cartgain-store-connector'),
        );
        $shown = false;
        foreach ($labels as $key => $label) {
            if (isset($status[$key]) && is_scalar($status[$key])) {
                echo '<p class="description">' . esc_html($label . ': ' . (string) $status[$key]) . '</p>';
                $shown = true;
            }
        }
        if (!$shown) {
            echo '<span class="description">' . esc_html__('Connected; no status fields returned.', 'cartgain-store-connector') . '</span>';
        }
    }

    public function render_status_consent()
    {
        $email = cartstco_to_bool(cartstco_setting('consent_email_enabled'));
        $whatsapp = cartstco_to_bool(cartstco_setting('consent_whatsapp_enabled'));
        $this->pill($email ? __('Email opt-in on', 'cartgain-store-connector') : __('Email opt-in off', 'cartgain-store-connector'), $email);
        echo ' ';
        $this->pill($whatsapp ? __('WhatsApp opt-in on', 'cartgain-store-connector') : __('WhatsApp opt-in off', 'cartgain-store-connector'), $whatsapp);
        echo '<p class="description">' . esc_html__('Channels are independent. Billing phone never enables WhatsApp consent.', 'cartgain-store-connector') . '</p>';
    }

    public function render_status_queue()
    {
        $stats = $this->queue->stats();
        echo '<p class="description">' . esc_html(
            sprintf(
                /* translators: 1: pending event count, 2: failed event count, 3: delivered event count. */
                __('Pending: %1$d - Failed: %2$d - Delivered: %3$d', 'cartgain-store-connector'),
                (int) $stats['pending'],
                (int) $stats['failed'],
                (int) $stats['done']
            )
        ) . '</p>';
        $next = $this->scheduler->next_run('cartstco_process_queue');
        echo '<p class="description">' . esc_html(
            sprintf(
                /* translators: 1: scheduler name, 2: next run time. */
                __('Scheduler: %1$s - next run: %2$s', 'cartgain-store-connector'),
                $this->scheduler->uses_action_scheduler() ? 'Action Scheduler' : 'WP Cron',
                $next > 0 ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next) : __('not scheduled', 'cartgain-store-connector')
            )
        ) . '</p>';
    }
}




