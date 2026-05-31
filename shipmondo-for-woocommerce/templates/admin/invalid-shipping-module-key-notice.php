<?php

if (!defined('ABSPATH')) {
    exit();
}

?>

<div class="notice notice-error is-dismissible">
    <p>
        <strong>
            <?php esc_html_e('Shipmondo: ', 'shipmondo-for-woocommerce'); ?>
        </strong>

        <?php esc_html_e('Please go to the WooCommerce ->', 'shipmondo-for-woocommerce'); ?>

        <a href="<?php echo esc_url(admin_url('admin.php?page=shipmondo')); ?>"><?php esc_html_e(
            'Shipmondo Settings',
            'shipmondo-for-woocommerce'
        ); ?></a><?php esc_html_e(', and set a valid Delivery Checkout key', 'shipmondo-for-woocommerce'); ?>
    </p>
</div>
