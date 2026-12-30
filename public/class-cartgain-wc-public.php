<?php

if (!defined('ABSPATH')) {
    exit;
}

final class CartStco_Public
{
    public function hooks()
    {
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
        add_shortcode('cartstco_consent', array($this, 'render_consent'));
        add_action('template_redirect', array($this, 'maybe_optout'));
    }

    public function register_assets()
    {
        wp_register_script(
            'cartstco-store-api',
            CARTSTCO_PLUGIN_URL . 'assets/js/store-api.js',
            array(),
            CARTSTCO_VERSION,
            true
        );
        $plugin = cartstco_wc();
        $session_token = $plugin && $plugin->tracking ? $plugin->tracking->session_capability_token(true) : '';
        wp_localize_script('cartstco-store-api', 'cartstcoWC', array(
            'restUrl' => esc_url_raw(rest_url('cartgain/v1')),
            'nonce' => wp_create_nonce('cartstco_public'),
            'sessionToken' => $session_token,
            'isCheckout' => function_exists('is_checkout') && is_checkout() ? true : false,
            'cartEnabled' => cartstco_to_bool(cartstco_setting('cart_tracking')),
            'consentEmail' => cartstco_to_bool(cartstco_setting('consent_email_enabled')),
            'consentWhatsapp' => cartstco_to_bool(cartstco_setting('consent_whatsapp_enabled')),
        ));

        if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
            wp_enqueue_script('cartstco-store-api');
        }
    }

    public function render_consent($atts = array(), $content = '')
    {
        $atts = shortcode_atts(array('source' => 'shortcode'), (array) $atts, 'cartstco_consent');
        $source = in_array($atts['source'], array('shortcode', 'checkout', 'store_api'), true) ? $atts['source'] : 'shortcode';
        $email = cartstco_to_bool(cartstco_setting('consent_email_enabled'));
        $whatsapp = cartstco_to_bool(cartstco_setting('consent_whatsapp_enabled'));
        if (!$email && !$whatsapp) {
            return '';
        }
        wp_enqueue_script('cartstco-store-api');
        wp_enqueue_style('cartstco-consent', CARTSTCO_PLUGIN_URL . 'assets/css/bargain.css', array(), CARTSTCO_VERSION);

        $html = '<fieldset class="cartstco-consent" data-cartstco-consent-box="1" data-cartstco-source="' . esc_attr($source) . '">';
        $html .= '<legend>' . esc_html__('Reminder preferences', 'cartgain-store-connector') . '</legend>';
        if ($email) {
            $html .= '<label class="cartstco-consent__row"><input type="checkbox" data-cartstco-consent="email" /> ' . esc_html__('Email me a link to finish my cart later', 'cartgain-store-connector') . '</label>';
        }
        if ($whatsapp) {
            $html .= '<label class="cartstco-consent__row"><input type="checkbox" data-cartstco-consent="whatsapp" /> ' . esc_html__('Message me on WhatsApp about my cart', 'cartgain-store-connector') . '</label>';
            $html .= '<label class="cartstco-consent__row">' . esc_html__('WhatsApp number', 'cartgain-store-connector') . ' <input type="tel" data-cartstco-whatsapp-phone="1" maxlength="20" /></label>';
        }
        $html .= '<p class="cartstco-consent__help">' . esc_html__('Each channel is optional. You can opt out at any time.', 'cartgain-store-connector') . '</p>';
        $html .= '</fieldset>';
        return $html;
    }

    public function maybe_optout()
    {
        if (is_admin() || !isset($_GET['cartstco_optout'])) {
            return;
        }
        $nonce = isset($_GET['cartstco_nonce']) ? sanitize_text_field(wp_unslash($_GET['cartstco_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'cartstco_optout')) {
            return;
        }
        $channel = sanitize_key(wp_unslash($_GET['cartstco_optout']));
        if (!in_array($channel, array('email', 'whatsapp', 'all'), true)) {
            return;
        }
        $token = isset($_GET['cartstco_token']) ? (string) wp_unslash($_GET['cartstco_token']) : '';
        if (!hash_equals(cartstco_optout_token('optout', $channel), $token)) {
            return;
        }
        $plugin = cartstco_wc();
        if ($plugin->tracking) {
            $plugin->tracking->set_consent(array(
                'email' => $channel === 'whatsapp' ? null : false,
                'whatsapp' => $channel === 'email' ? null : false,
            ), 'optout_link');
        }
        if (function_exists('wc_add_notice')) {
            wc_add_notice(__('Your CartGain reminder preferences were updated.', 'cartgain-store-connector'), 'notice');
        }
        wp_safe_redirect(remove_query_arg(array('cartstco_optout', 'cartstco_token')));
        exit;
    }
}




