<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<h2><?php esc_html_e('Connection', 'cartgain-store-connector'); ?></h2>
<p class="description"><?php esc_html_e('Enter the connection code from your CartGain dashboard plus a WooCommerce REST API key with read/write access. Credentials are encrypted at rest and never displayed again.', 'cartgain-store-connector'); ?></p>

<?php if ($public['connected']) : ?>
    <div class="cartstco-connected">
        <span class="cartstco-pill cartstco-pill-ok"><?php esc_html_e('Connected', 'cartgain-store-connector'); ?></span>
        <code><?php echo esc_html($public['store_id']); ?></code>
    </div>
    <form method="post" class="cartstco-disconnect-form">
        <?php wp_nonce_field('cartstco_disconnect'); ?>
        <input type="hidden" name="cartstco_action" value="disconnect" />
        <button type="submit" class="button button-secondary" data-cartstco-confirm="1"><?php esc_html_e('Disconnect', 'cartgain-store-connector'); ?></button>
    </form>
<?php endif; ?>

<form method="post" class="cartstco-connect-form">
    <?php wp_nonce_field('cartstco_connect'); ?>
    <input type="hidden" name="cartstco_action" value="connect" />
    <table class="form-table" role="presentation">
        <tbody>
            <tr>
                <th scope="row"><label for="cartstco_connection_code"><?php esc_html_e('CartGain connection code', 'cartgain-store-connector'); ?></label></th>
                <td>
                    <input type="password" id="cartstco_connection_code" name="cartstco_connection_code" value="" class="regular-text" autocomplete="off" required />
                    <p class="description"><?php esc_html_e('One-time code generated in CartGain. It is used to prove this request and is not stored.', 'cartgain-store-connector'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="cartstco_store_url"><?php esc_html_e('Store URL', 'cartgain-store-connector'); ?></label></th>
                <td>
                    <input type="url" id="cartstco_store_url" name="cartstco_store_url" value="<?php echo esc_attr($public['connected'] ? $public['store_url'] : home_url('/')); ?>" class="regular-text" required />
                    <p class="description"><?php esc_html_e('Auto-filled from WordPress. Must be HTTPS.', 'cartgain-store-connector'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="cartstco_consumer_key"><?php esc_html_e('WooCommerce Consumer Key', 'cartgain-store-connector'); ?></label></th>
                <td><input type="password" id="cartstco_consumer_key" name="cartstco_consumer_key" value="" class="regular-text" autocomplete="off" required /></td>
            </tr>
            <tr>
                <th scope="row"><label for="cartstco_consumer_secret"><?php esc_html_e('WooCommerce Consumer Secret', 'cartgain-store-connector'); ?></label></th>
                <td><input type="password" id="cartstco_consumer_secret" name="cartstco_consumer_secret" value="" class="regular-text" autocomplete="off" required /></td>
            </tr>
        </tbody>
    </table>
    <?php submit_button($public['connected'] ? __('Replace connection', 'cartgain-store-connector') : __('Connect to CartGain', 'cartgain-store-connector')); ?>
</form>




