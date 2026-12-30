<?php
/**
 * Plugin Name: CartGain Store Connector
 * Plugin URI: https://cart-gain.com
 * Description: Cart tracking, product sync, order recovery events, and the bargain widget for WooCommerce.
 * Version: 1.1.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: yashwant102007
 * Text Domain: cartgain-store-connector
 * WC requires at least: 7.0
 * WC tested up to: 11.3.1
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CARTSTCO_VERSION', '1.1.2');
define('CARTSTCO_PLUGIN_FILE', __FILE__);
define('CARTSTCO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CARTSTCO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CARTSTCO_TEXT_DOMAIN', 'cartgain-store-connector');
define('CARTSTCO_API_BASE', 'https://cart-gain.com');

require_once CARTSTCO_PLUGIN_DIR . 'includes/cartgain-wc-helpers.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-crypto.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-credentials.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-database.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-http.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-scheduler.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-queue.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-settings.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-tracking.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-products.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-orders.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-bargain.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-checkout-links.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-rest.php';
require_once CARTSTCO_PLUGIN_DIR . 'includes/class-cartgain-wc-cli.php';
require_once CARTSTCO_PLUGIN_DIR . 'admin/class-cartgain-wc-admin.php';
require_once CARTSTCO_PLUGIN_DIR . 'public/class-cartgain-wc-public.php';

add_action('plugins_loaded', function () {
    load_plugin_textdomain('cartgain-store-connector', false, basename(CARTSTCO_PLUGIN_DIR) . '/languages/');
});

function cartstco_declare_hpos()
{
    if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', CARTSTCO_PLUGIN_FILE, true);
    }
}

function cartstco_create_tables()
{
    CartStco_Database::create_tables();
}

function cartstco_activate()
{
    cartstco_create_tables();
    CartStco_Settings::seed_defaults();
    (new CartStco_Scheduler())->schedule_recurring();
    flush_rewrite_rules();
}

function cartstco_deactivate()
{
    (new CartStco_Scheduler())->unschedule_all();
    flush_rewrite_rules();
}

function cartstco_uninstall()
{
    CartStco_Settings::remove_all();
    CartStco_Credentials::remove_all();
    CartStco_Database::drop_tables();
    (new CartStco_Scheduler())->unschedule_all();
}

function cartstco_missing_woocommerce_notice()
{
    if (class_exists('WooCommerce') || !current_user_can('activate_plugins')) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__('CartGain for WooCommerce requires WooCommerce to be installed and active.', 'cartgain-store-connector') . '</p></div>';
}

final class CartStco_Plugin
{
    private static $instance = null;

    public $crypto;
    public $credentials;
    public $http;
    public $database;
    public $scheduler;
    public $queue;
    public $settings;
    public $tracking;
    public $products;
    public $orders;
    public $bargain;
    public $checkout_links;
    public $rest;
    public $cli;
    public $admin;
    public $public_front;
    private $started = false;

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        if ($this->started) {
            return;
        }
        $this->started = true;

        $this->crypto = new CartStco_Crypto();
        $this->http = new CartStco_HTTP();
        $this->credentials = new CartStco_Credentials($this->crypto, $this->http);
        $this->database = new CartStco_Database();
        $this->scheduler = new CartStco_Scheduler();
        $this->queue = new CartStco_Queue($this->credentials, $this->http, $this->scheduler);
        $this->settings = new CartStco_Settings($this->credentials, $this->queue, $this->scheduler);
        $this->admin = new CartStco_Admin($this->credentials, $this->queue, $this->settings);
        $this->public_front = new CartStco_Public();

        if (class_exists('WooCommerce')) {
            $this->tracking = new CartStco_Tracking($this->credentials, $this->queue, $this->scheduler);
            $this->products = new CartStco_Products($this->credentials, $this->queue, $this->scheduler);
            $this->orders = new CartStco_Orders($this->credentials, $this->queue, $this->tracking);
            $this->bargain = new CartStco_Bargain($this->credentials);
            $this->checkout_links = new CartStco_Checkout_Links();
            $this->cli = new CartStco_CLI($this->credentials, $this->queue, $this->products);
        }

        $this->rest = new CartStco_REST($this->credentials, $this->queue, $this->tracking);

        add_action('cartstco_process_queue', array($this->queue, 'process_batch'));
        add_action('cartstco_cleanup', array($this->queue, 'cleanup'));
        $this->scheduler->schedule_recurring();

        if (is_admin()) {
            $this->admin->hooks();
        } else {
            $this->public_front->hooks();
        }
    }
}

function cartstco_wc()
{
    return CartStco_Plugin::instance();
}

function cartstco_cron_schedules($schedules)
{
    $schedules['cartstco_every_minute'] = array(
        'interval' => 60,
        'display' => __('Every minute (CartGain)', 'cartgain-store-connector'),
    );
    $schedules['cartstco_every_five_minutes'] = array(
        'interval' => 300,
        'display' => __('Every five minutes (CartGain)', 'cartgain-store-connector'),
    );
    return $schedules;
}

add_filter('cron_schedules', 'cartstco_cron_schedules');
add_action('before_woocommerce_init', 'cartstco_declare_hpos');
add_action('plugins_loaded', array(cartstco_wc(), 'init'));
add_action('admin_notices', 'cartstco_missing_woocommerce_notice');

register_activation_hook(__FILE__, 'cartstco_activate');
register_deactivation_hook(__FILE__, 'cartstco_deactivate');
register_uninstall_hook(__FILE__, 'cartstco_uninstall');





