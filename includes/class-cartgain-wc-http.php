<?php

if (!defined('ABSPATH')) {
    exit;
}

final class CartStco_HTTP
{
    public function url($path)
    {
        return CARTSTCO_API_BASE . '/' . ltrim((string) $path, '/');
    }

    public function request($method, $path, $payload, $secret, $extra_headers = array(), $event_id = '')
    {
        $url = $this->url($path);
        if (!cartstco_is_https_url($url)) {
            return new WP_Error('cartstco_http_insecure', __('CartGain endpoints must use HTTPS.', 'cartgain-store-connector'));
        }

        $method = strtoupper((string) $method);
        $body = (null === $payload) ? '' : cartstco_json_encode($payload);
        $timestamp = time();
        $store_id = isset($extra_headers['X-CartGain-Store-Id']) ? trim((string) $extra_headers['X-CartGain-Store-Id']) : '';
        $canonical = $timestamp . '.' . $body;

        $headers = array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'cartgain-store-connector/' . CARTSTCO_VERSION,
            'X-CartGain-Timestamp' => (string) $timestamp,
            'X-CartGain-Signature' => cartstco_signature_header(cartstco_hmac_hex($canonical, (string) $secret)),
            'X-CartGain-Platform' => 'woocommerce',
        );
        if ($event_id !== '') {
            $headers['X-CartGain-Event-Id'] = $event_id;
        }
        foreach ($extra_headers as $key => $value) {
            $headers[$key] = (string) $value;
        }

        $args = array(
            'method' => $method,
            'headers' => $headers,
            'body' => $body,
            'timeout' => 15,
            'redirection' => 0,
            'sslverify' => true,
        );

        $response = wp_safe_remote_request($url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('cartstco_http_transport', __('Could not reach CartGain.', 'cartgain-store-connector'));
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw = wp_remote_retrieve_body($response);
        $decoded = json_decode($raw, true);
        if ($code < 200 || $code >= 300) {
            $detail = '';
            if (is_array($decoded)) {
                if (!empty($decoded['error'])) {
                    $detail .= ' ' . sanitize_text_field((string) $decoded['error']);
                }
                if (!empty($decoded['message'])) {
                    $detail .= ' ' . sanitize_text_field((string) $decoded['message']);
                }
            }
            /* translators: %d: HTTP status code. */
            $status_message = sprintf(__('CartGain returned HTTP %d.', 'cartgain-store-connector'), $code);
            return new WP_Error(
                'cartstco_http_status',
                $status_message . $detail,
                array('status' => $code)
            );
        }

        return array(
            'code' => $code,
            'body' => is_array($decoded) ? $decoded : array(),
        );
    }
}




