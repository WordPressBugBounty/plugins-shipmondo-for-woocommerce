<?php

if (!defined('ABSPATH')) {
    exit();
}

?>

<p>
    <?php esc_html_e('Generate a Delivery Checkout key - click', 'shipmondo-for-woocommerce'); ?>

    <a
        target="_blank"
        href="<?php echo
            esc_url(__(
                'https://help.shipmondo.com/en/articles/1897540-create-a-shipping-module-key',
                'shipmondo-for-woocommerce'
            ))
        ; ?>"
    ><?php esc_html_e('here', 'shipmondo-for-woocommerce'); ?></a>
</p>

<p>
    <?php esc_html_e('Generate a personal Google Maps API key - click', 'shipmondo-for-woocommerce'); ?>

    <a
        target="_blank"
        href="<?php echo
            esc_url(__(
                'https://help.shipmondo.com/en/articles/1889291-create-a-free-google-maps-api-key',
                'shipmondo-for-woocommerce'
            ))
        ; ?>"
    ><?php esc_html_e('here', 'shipmondo-for-woocommerce'); ?></a>
</p>
