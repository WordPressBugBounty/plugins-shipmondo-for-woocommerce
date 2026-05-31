<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var string $error
 */

use ShipmondoShipping\Plugin\Plugin;

?>

<div class="shipmondo-modal-content error">
    <?php Plugin::getTemplate('service-point-selection.modal.partials.close-button'); ?>

    <p><?php echo esc_html($error); ?></p>

    <button class="shipmondo-modal-close-button button alt"><?php esc_html_e('Close', 'shipmondo-for-woocommerce'); ?></button>
</div>
