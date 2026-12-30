<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<h2><?php esc_html_e('Service status', 'cartgain-store-connector'); ?></h2>
<form method="post" action="options.php">
    <?php settings_fields('cartstco_settings'); ?>
    <?php do_settings_sections('cartstco-connection'); ?>
</form>




