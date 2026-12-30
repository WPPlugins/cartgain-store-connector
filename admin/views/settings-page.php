<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap cartstco-wrap">
    <h1 class="cartstco-title">
        <?php esc_html_e('CartGain', 'cartgain-store-connector'); ?>
        <span class="cartstco-version"><?php echo esc_html('v' . CARTSTCO_VERSION); ?></span>
    </h1>
    <p class="cartstco-subtitle"><?php esc_html_e('Connect your WooCommerce store to CartGain cart recovery and the bargain widget.', 'cartgain-store-connector'); ?></p>

    <nav class="cartstco-tabs" aria-label="<?php esc_attr_e('CartGain settings sections', 'cartgain-store-connector'); ?>">
        <?php
        $tabs = array(
            'connection' => __('Connection', 'cartgain-store-connector'),
            'tracking' => __('Tracking &amp; consent', 'cartgain-store-connector'),
            'products' => __('Products &amp; bargain', 'cartgain-store-connector'),
            'troubleshooting' => __('Troubleshooting', 'cartgain-store-connector'),
        );
        foreach ($tabs as $key => $label) {
            $url = add_query_arg(array('page' => 'cartstco', 'tab' => $key), admin_url('admin.php'));
            echo '<a class="cartstco-tab ' . esc_attr($key === $tab ? 'is-active' : '') . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        }
        ?>
    </nav>

    <div class="cartstco-card">
        <?php
        if ($tab === 'connection') {
            include CARTSTCO_PLUGIN_DIR . 'admin/views/connection-form.php';
            include CARTSTCO_PLUGIN_DIR . 'admin/views/status-panel.php';
        } elseif ($tab === 'tracking') {
            include CARTSTCO_PLUGIN_DIR . 'admin/views/tracking.php';
        } elseif ($tab === 'products') {
            include CARTSTCO_PLUGIN_DIR . 'admin/views/products.php';
        } else {
            include CARTSTCO_PLUGIN_DIR . 'admin/views/troubleshooting.php';
        }
        ?>
    </div>
</div>




