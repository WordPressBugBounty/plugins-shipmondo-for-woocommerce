<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * @var array $servicePoints
 * @var array $selectedServicePoint
 */

?>

<div class="shipmondo-modal_content">
    <button class="shipmondo-modal_close">
        <span aria-hidden="true">&times;</span>
    </button>

    <div class="shipmondo-modal_header">
        <h4>
            <?php esc_html_e('Select service point', 'shipmondo-for-woocommerce'); ?>
        </h4>
    </div>

    <div
        class="service_points_map"
        data-service_points="<?php echo esc_attr(wp_json_encode($servicePoints)); ?>"
    >
    </div>

    <div class="service_points_list">
        <?php
            foreach ($servicePoints as $shipmondo_service_point) {
                $shipmondo_sp_address = sprintf(
                    /* translators: %1$s: Address, %2$s: Zip Code, %3$s: City */
                    __('%1$s, %2$s %3$s', 'shipmondo-for-woocommerce'),
                    $shipmondo_service_point['address'],
                    $shipmondo_service_point['zipcode'],
                    $shipmondo_service_point['city']
                );

                $shipmondo_sp_distance =
                    number_format($shipmondo_service_point['distance'] / 1000, 2, '.', '')
                    . ' '
                    . __('km', 'shipmondo-for-woocommerce');

                ?>

                <div
                    class="service_point<?php echo $shipmondo_service_point['id'] === $selectedServicePoint['id'] ? ' selected' : ''; ?>"
                    data-id="<?php echo esc_attr($shipmondo_service_point['id']); ?>"
                    data-service_point="<?php echo esc_attr(wp_json_encode($shipmondo_service_point)); ?>"
                    data-address="<?php echo esc_attr($shipmondo_sp_address); ?>"
                    data-distance="<?php echo esc_attr($shipmondo_sp_distance); ?>"
                >
                    <div class="header">
                        <span class="name">
                            <?php echo esc_html($shipmondo_service_point['name']); ?>
                        </span>
                    </div>

                    <div class="location">
                        <div class="address_info">
                            <?php echo esc_html($shipmondo_sp_address); ?>
                        </div>

                        <div class="distance">
                            <?php echo esc_html($shipmondo_sp_distance); ?>
                        </div>
                    </div>
                </div>

                <?php
            }
        ?>
    </div>

    <div class="shipmondo-modal_footer">
        <div class="powered_by_shipmondo">
            <p><?php esc_html_e('Powered by Shipmondo', 'shipmondo-for-woocommerce'); ?></p>
        </div>
    </div>
</div>

<div class="shipmondo-modal-checkmark">
    <svg class="shipmondo-checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52"><circle class="shipmondo-checkmark_circle" cx="26" cy="26" r="25" fill="none"/><path class="shipmondo-checkmark_check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/></svg>
</div>
