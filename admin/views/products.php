<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<h2><?php esc_html_e('Products &amp; bargain', 'cartgain-store-connector'); ?></h2>
<form method="post" action="options.php">
    <?php settings_fields('cartstco_settings'); ?>
    <?php do_settings_sections('cartgain-wc-products'); ?>
    <?php submit_button(); ?>
</form>

<form method="post" class="cartstco-inline-form">
    <?php wp_nonce_field('cartstco_sync'); ?>
    <input type="hidden" name="cartstco_action" value="sync" />
    <button type="submit" class="button button-secondary"><?php esc_html_e('Queue full product sync', 'cartgain-store-connector'); ?></button>
</form>

<div class="cartstco-note">
    <h3><?php esc_html_e('Bargain widget', 'cartgain-store-connector'); ?></h3>
    <p><code>[cartstco_bargain]</code></p>
    <p class="description"><?php esc_html_e('Only public title, price, image, currency, product ID, store ID and cart token are sent to the iframe. Pricing rules and floors stay on CartGain servers.', 'cartgain-store-connector'); ?></p>
</div>




