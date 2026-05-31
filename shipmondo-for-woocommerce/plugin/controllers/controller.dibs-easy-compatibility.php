<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

class DibsEasyCompatibilityController
{
    public function __construct()
    {
        \add_action('wp_ajax_woocommerce_ajax_on_checkout_error', [$this, 'cart_calculate_shipping'], 1);
        \add_action('wp_ajax_nopriv_woocommerce_ajax_on_checkout_error', [$this, 'cart_calculate_shipping'], 1);
        \add_action('wc_ajax_ajax_on_checkout_error', [$this, 'cart_calculate_shipping'], 1);
    }

    public function cart_calculate_shipping(): void
    {
        \WC()->cart->calculate_shipping();
    }
}
