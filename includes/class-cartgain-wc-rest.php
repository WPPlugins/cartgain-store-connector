<?php

if (!defined('ABSPATH')) {
    exit;
}

final class CartStco_REST
{
    private $credentials;
    private $queue;
    private $tracking;

    public function __construct($credentials, $queue, $tracking)
    {
        $this->credentials = $credentials;
        $this->queue = $queue;
        $this->tracking = $tracking;
        add_action('rest_api_init', array($this, 'register'));
    }

    public function register()
    {
        register_rest_route('cartgain/v1', '/health', array(
            'methods' => 'GET',
            'callback' => array($this, 'health'),
            'permission_callback' => array($this, 'health_permission'),
        ));
        register_rest_route('cartgain/v1', '/credentials', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'revoke_credentials'),
            'permission_callback' => array($this, 'credentials_permission'),
        ));
        register_rest_route('cartgain/v1', '/events', array(
            'methods' => 'POST',
            'callback' => array($this, 'events'),
            'permission_callback' => array($this, 'public_permission'),
        ));
        register_rest_route('cartgain/v1', '/consent', array(
            'methods' => 'POST',
            'callback' => array($this, 'consent'),
            'permission_callback' => array($this, 'public_permission'),
        ));
    }

    public function health_permission($request)
    {
        if (!cartstco_rate_limit('rest_health', 60, 5 * MINUTE_IN_SECONDS)) {
            return new WP_Error('cartstco_rate_limited', __('Too many health checks.', 'cartgain-store-connector'), array('status' => 429));
        }
        $secret = $this->credentials->signing_secret();
        if ($secret === '') {
            return false;
        }
        $stored = $this->credentials->get_all();
        return cartstco_signed_request_valid($request, $secret, isset($stored['store_id']) ? $stored['store_id'] : '');
    }

    public function health($request)
    {
        $hpos = false;
        if (class_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil') && method_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil', 'custom_orders_table_usage_is_enabled')) {
            $hpos = (bool) Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
        }
        return rest_ensure_response(array(
            'ok' => true,
            'status' => 'ok',
            'plugin' => 'cartgain-store-connector',
            'version' => CARTSTCO_VERSION,
            'php' => PHP_VERSION,
            'wordpress' => get_bloginfo('version'),
            'woocommerce' => defined('WC_VERSION') ? WC_VERSION : '',
            'woocommerceActive' => class_exists('WooCommerce'),
            'hpos' => $hpos,
            'connected' => $this->credentials->is_connected(),
            'webhook' => $this->credentials->is_connected() && $this->credentials->signing_secret() !== '',
            'queue' => $this->queue->stats(),
            'scheduler' => cartstco_wc()->scheduler && cartstco_wc()->scheduler->uses_action_scheduler() ? 'action_scheduler' : 'wp_cron',
            'timestamp' => current_time('timestamp'),
        ));
    }

    public function credentials_permission($request)
    {
        if (!cartstco_rate_limit('rest_credentials', 10, 5 * MINUTE_IN_SECONDS)) {
            return new WP_Error('cartstco_rate_limited', __('Too many revocation attempts.', 'cartgain-store-connector'), array('status' => 429));
        }
        $secret = $this->credentials->signing_secret();
        $stored = $this->credentials->get_all();
        $store_id = isset($stored['store_id']) ? $stored['store_id'] : '';
        if ($secret !== '' && cartstco_signed_request_valid($request, $secret, $store_id)) {
            return true;
        }
        $nonce = (string) $request->get_header('X-WP-Nonce');
        if ($nonce === '') {
            $nonce = (string) $request->get_param('nonce');
        }
        return current_user_can('manage_options') && wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'cartstco_revoke');
    }

    public function revoke_credentials($request)
    {
        $stored = $this->credentials->get_all();
        $was_connected = !empty($stored['connection_id']) || !empty($stored['consumer_key']);
        $this->credentials->remove_all();
        delete_transient('cartstco_recovery_status');
        return rest_ensure_response(array(
            'ok' => true,
            'status' => 'ok',
            'revoked' => $was_connected,
        ));
    }

    public function public_permission($request)
    {
        if (!cartstco_rate_limit('rest_public', 120, MINUTE_IN_SECONDS)) {
            return new WP_Error('cartstco_rate_limited', __('Too many requests.', 'cartgain-store-connector'), array('status' => 429));
        }
        $nonce = $request->get_header('X-WP-Nonce');
        if (!is_string($nonce) || $nonce === '') {
            $nonce = (string) $request->get_param('nonce');
        }
        if (!is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'cartstco_public')) {
            return false;
        }
        if (!$this->tracking) {
            return false;
        }
        $expected_session = $this->tracking->session_capability_token(false);
        $provided_session = $request->get_header('X-CartGain-Session');
        if ($expected_session === '' || !is_string($provided_session) || $provided_session === '' || !hash_equals($expected_session, $provided_session)) {
            return false;
        }
        $expected_cart_token = $this->tracking->session_cart_token();
        if ($expected_cart_token === '') {
            return false;
        }
        $params = $request->get_json_params();
        $cartToken = '';
        if (is_array($params)) {
            if (isset($params['cartToken']) && is_string($params['cartToken'])) {
                $cartToken = $params['cartToken'];
            } elseif (isset($params['payload']) && is_array($params['payload']) && isset($params['payload']['cartToken']) && is_string($params['payload']['cartToken'])) {
                $cartToken = $params['payload']['cartToken'];
            }
        }
        return $cartToken !== '' && hash_equals($expected_cart_token, $cartToken);
    }

    public function events($request)
    {
        if (!$this->tracking) {
            return new WP_Error('cartstco_woocommerce_missing', __('WooCommerce is not active.', 'cartgain-store-connector'), array('status' => 503));
        }
        if (!cartstco_to_bool(cartstco_setting('cart_tracking'))) {
            return rest_ensure_response(array('accepted' => false, 'reason' => 'tracking_disabled'));
        }
        $body = $request->get_json_params();
        if (!is_array($body)) {
            return new WP_Error('cartstco_bad_request', __('Invalid payload.', 'cartgain-store-connector'), array('status' => 400));
        }
        $type = isset($body['type']) ? sanitize_key($body['type']) : '';
        $payload = isset($body['payload']) && is_array($body['payload']) ? $body['payload'] : array();
        $server_token = $this->tracking->session_cart_token();
        if ($server_token === '') {
            return new WP_Error('cartstco_woocommerce_missing', __('WooCommerce is not active.', 'cartgain-store-connector'), array('status' => 503));
        }
        $payload['cartToken'] = $server_token;

        if ($type === 'store_api_cart') {
            $accepted = (bool) $this->tracking->enqueue_store_api_cart($payload);
        } elseif ($type === 'checkout_started') {
            $accepted = (bool) $this->tracking->enqueue_store_api_checkout($payload);
        } elseif ($type === 'customer_identified') {
            unset($payload['email'], $payload['phone']);
            $payload = array_merge($payload, $this->tracking->server_customer_fields());
            $accepted = (bool) $this->tracking->enqueue_store_api_customer($payload);
        } else {
            return new WP_Error('cartstco_bad_event', __('Unsupported event.', 'cartgain-store-connector'), array('status' => 400));
        }
        return rest_ensure_response(array('accepted' => $accepted));
    }

    public function consent($request)
    {
        if (!$this->tracking) {
            return new WP_Error('cartstco_woocommerce_missing', __('WooCommerce is not active.', 'cartgain-store-connector'), array('status' => 503));
        }
        $body = $request->get_json_params();
        if (!is_array($body)) {
            return new WP_Error('cartstco_bad_request', __('Invalid payload.', 'cartgain-store-connector'), array('status' => 400));
        }
        $source = isset($body['source']) ? sanitize_key($body['source']) : 'store_api';
        if (!in_array($source, array('checkout', 'store_api', 'shortcode', 'optout_link'), true)) {
            $source = 'unknown';
        }
        $input = array(
            'email' => !empty($body['email']),
            'whatsapp' => !empty($body['whatsapp']),
            'whatsappPhone' => isset($body['whatsappPhone']) ? (string) $body['whatsappPhone'] : '',
        );
        $accepted = $this->tracking->set_consent($input, $source);
        return rest_ensure_response(array('accepted' => $accepted));
    }
}




