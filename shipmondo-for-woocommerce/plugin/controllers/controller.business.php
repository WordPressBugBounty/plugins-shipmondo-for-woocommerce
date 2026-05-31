<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

use ShipmondoShipping\Plugin\ShippingMethods\Shipmondo;

class BusinessController
{
    public function __construct()
    {
        \add_action('woocommerce_after_shipping_rate', [static::class, 'display_business_message'], 10, 2);

        \add_action('woocommerce_checkout_process', [static::class, 'validate_business_method']);
    }

    /**
     * Display message below shipping method if chosen.
     */
    public static function display_business_message($rate, $index): void
    {
        $chosen_shipping_method = ShippingMethodsController::getChosenShippingMethodForPackage($index);

        if (
            static::is_shipping_method_business($chosen_shipping_method)
            && $chosen_shipping_method->get_rate_id() == $rate->get_id()
        ) {
            echo
                '<div class="shipping_company_required">'
                . esc_html__('The company name is required.', 'shipmondo-for-woocommerce')
                    . '</div>'
            ;
        }
    }

    /**
     * Check if shipping method is shipmondo and is Business
     */
    public static function is_shipping_method_business($shipping_method): bool
    {
        if ($shipping_method === null) {
            return false;
        }

        if (!is_a($shipping_method, Shipmondo::class)) {
            return false;
        }

        return $shipping_method->is_business();
    }

    /**
     * Validate required business name for business shipping methods
     */
    public static function validate_business_method(): void
    {
        if (!WC()->cart->needs_shipping()) {
            return;
        }

        // Fiks problem with WooCommerce Subscriptions
        WC()->cart->calculate_totals();

        foreach (WC()->cart->get_shipping_packages() as $package_key => $package) {
            static::validate_business_name_for_package($package_key);
        }

        // WooCommerce Subscriptions carts
        if (isset(WC()->cart->recurring_carts)) {
            foreach (WC()->cart->recurring_carts as $cart_key => $cart) {
                foreach ($cart->get_shipping_packages() as $package_key => $package) {
                    $key = "{$cart_key}_{$package_key}";

                    static::validate_business_name_for_package($key);
                }
            }
        }
    }

    public static function validate_business_name_for_package($package_key): void
    {
        $chosen_shipping_method = ShippingMethodsController::getChosenShippingMethodForPackage($package_key);

        if (static::is_shipping_method_business($chosen_shipping_method)) {
            if (
                !isset($_POST['woocommerce-process-checkout-nonce'])
                || false === wp_verify_nonce(
                    sanitize_text_field(wp_unslash((string) $_POST['woocommerce-process-checkout-nonce'])),
                    'woocommerce-process_checkout'
                )
            ) {
                return;
            }

            if (
                isset($_POST['ship_to_different_address'])
                && (!isset($_POST['shipping_company']) || $_POST['shipping_company'] == '')
            ) {
                wc_add_notice(__('Please fill out the shipping company', 'shipmondo-for-woocommerce'), 'error');
            } elseif (
                !isset($_POST['ship_to_different_address'])
                && (!isset($_POST['billing_company']) || $_POST['billing_company'] == '')
            ) {
                wc_add_notice(__('Please fill out the billing company', 'shipmondo-for-woocommerce'), 'error');
            }
        }
    }
}
