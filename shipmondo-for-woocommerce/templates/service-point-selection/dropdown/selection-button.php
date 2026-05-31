<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var \ShipmondoShipping\Plugin\ShippingMethods\Shipmondo $shippingMethod
 * @var string $index
 * @var array $selectedServicePoint
 * @var array $servicePoints
 */

use ShipmondoShipping\Plugin\Plugin;

?>

<div class="shipmondo-original">
    <div
        class="shipmondo_service_point_selection selector_type-dropdown"
        data-shipping_agent="<?php echo esc_attr($shippingMethod->getShippingAgent()); ?>"
        data-shipping_index="<?php echo esc_attr($index); ?>"
        data-selected_service_point="<?php echo esc_attr(wp_json_encode($selectedServicePoint)); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('shipmondo_set_selection_session')); ?>"
    >
        <div class="selected_service_point service_point selector_type-dropdown">
            <div class="header">
                <span class="name">
                    <?php echo esc_html($selectedServicePoint['name']); ?>
                </span>
            </div>

            <div class="location">
                <div class="address_info">
                    <?php echo
                        esc_html(sprintf(
                            /* translators: %1$s: Address, %2$s: Zip Code, %3$s: City */
                            __('%1$s, %2$s %3$s', 'shipmondo-for-woocommerce'),
                            $selectedServicePoint['address'],
                            $selectedServicePoint['zipcode'],
                            $selectedServicePoint['city']
                        ))
                    ; ?>
                </div>

                <div class="distance">
                    <?php echo esc_html(number_format($selectedServicePoint['distance'] / 1000, 2, '.', '')); ?>

                    <?php esc_html_e('km', 'shipmondo-for-woocommerce'); ?>
                </div>
            </div>
        </div>

        <div class="shipmondo-dropdown_wrapper">
            <?php Plugin::getTemplate('service-point-selection.dropdown.content', [
                'servicePoints' => $servicePoints,
                'selectedServicePoint' => $selectedServicePoint
            ]); ?>
        </div>

        <div class="powered_by_shipmondo">
            <p><?php esc_html_e('Powered by Shipmondo', 'shipmondo-for-woocommerce'); ?></p>
        </div>

        <div class="hidden_chosen_shop">
            <input
                type="hidden"
                name="shipmondo[<?php echo esc_attr($index); ?>]"
                value="<?php echo esc_attr($selectedServicePoint['id']); ?>"
            />

            <input
                type="hidden"
                name="shop_name[<?php echo esc_attr($index); ?>]"
                value="<?php echo esc_attr($selectedServicePoint['name']); ?>"
            />

            <input
                type="hidden"
                name="shop_address[<?php echo esc_attr($index); ?>]"
                value="<?php echo esc_attr($selectedServicePoint['address']); ?>"
            />

            <input
                type="hidden"
                name="shop_zip[<?php echo esc_attr($index); ?>]"
                value="<?php echo esc_attr($selectedServicePoint['zipcode']); ?>"
            />

            <input
                type="hidden"
                name="shop_city[<?php echo esc_attr($index); ?>]"
                value="<?php echo esc_attr($selectedServicePoint['city']); ?>"
            />
        </div>
    </div>
</div>
