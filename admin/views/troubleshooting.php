<?php

if (!defined('ABSPATH')) {
    exit;
}
$stats = $this->queue->stats();
$scheduler = cartstco_wc()->scheduler;
$hpos = false;
if (class_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil') && method_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil', 'custom_orders_table_usage_is_enabled')) {
    $hpos = (bool) Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
}
?>
<h2><?php esc_html_e('Troubleshooting', 'cartgain-store-connector'); ?></h2>
<table class="widefat striped cartstco-diagnostics">
    <tbody>
        <tr>
            <th><?php esc_html_e('WooCommerce', 'cartgain-store-connector'); ?></th>
            <td><?php echo esc_html(class_exists('WooCommerce') && defined('WC_VERSION') ? 'WC ' . WC_VERSION : __('Inactive', 'cartgain-store-connector')); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('High-Performance Order Storage', 'cartgain-store-connector'); ?></th>
            <td><?php echo esc_html($hpos ? __('Enabled', 'cartgain-store-connector') : __('Disabled or not detected', 'cartgain-store-connector')); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('Encryption', 'cartgain-store-connector'); ?></th>
            <td><?php echo esc_html(cartstco_wc()->crypto->is_available() ? __('OpenSSL AES-256 available', 'cartgain-store-connector') : __('OpenSSL unavailable', 'cartgain-store-connector')); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('Scheduler', 'cartgain-store-connector'); ?></th>
            <td>
                <?php echo esc_html($scheduler->uses_action_scheduler() ? __('Action Scheduler', 'cartgain-store-connector') : __('WP Cron', 'cartgain-store-connector')); ?>
                <?php
                $next = $scheduler->next_run('cartstco_process_queue');
                if ($next > 0) {
                    /* translators: %s: next scheduled run time. */
                    echo ' - ' . esc_html(sprintf(__('Next queue run: %s', 'cartgain-store-connector'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next)));
                }
                ?>
            </td>
        </tr>
        <tr>
            <th><?php esc_html_e('Event queue', 'cartgain-store-connector'); ?></th>
            <td><?php
            echo esc_html(
                sprintf(
                    /* translators: 1: pending event count, 2: failed event count, 3: delivered event count. */
                    __('Pending %1$d - Failed %2$d - Delivered %3$d', 'cartgain-store-connector'),
                    (int) $stats['pending'],
                    (int) $stats['failed'],
                    (int) $stats['done']
                )
            );
            ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('Outbound endpoint', 'cartgain-store-connector'); ?></th>
            <td><code><?php echo esc_html(CARTSTCO_API_BASE . '/api/webhooks/woocommerce'); ?></code></td>
        </tr>
    </tbody>
</table>

<form method="post" class="cartstco-inline-form">
    <?php wp_nonce_field('cartstco_retry'); ?>
    <input type="hidden" name="cartstco_action" value="retry" />
    <button type="submit" class="button button-secondary"><?php esc_html_e('Retry failed events', 'cartgain-store-connector'); ?></button>
</form>

<p class="description"><?php esc_html_e('Event payloads never include encryption keys or webhook secrets. If delivery remains failed, confirm that outbound HTTPS to cart-gain.com is allowed and that the connection is still active.', 'cartgain-store-connector'); ?></p>




