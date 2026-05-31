<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var array $servicePoints
 * @var array $selectedServicePoint
 */

use ShipmondoShipping\Plugin\Plugin;

?>

<div
    class="shipmondo-modal shipmondo-hidden service_points_modal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="<?php esc_attr_e('service point window', 'shipmondo-for-woocommerce'); ?>"
>
    <div class="shipmondo-modal_wrapper">
        <?php Plugin::getTemplate('service-point-selection.modal.content', [
            'servicePoints' => $servicePoints,
            'selectedServicePoint' => $selectedServicePoint
        ]); ?>
    </div>
</div>
