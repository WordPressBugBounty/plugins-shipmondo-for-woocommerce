<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

use Shipmondo\Services\ServicePointService;
use ShipmondoShipping\Plugin\Plugin;
use ShipmondoShipping\Plugin\ShippingMethods\Shipmondo;

class ServicePointsController
{
    public function __construct()
    {
        \add_action('wp_enqueue_scripts', [$this, 'enqueue_checkout_scripts']);
        \add_action('wp_ajax_shipmondo_set_selection_session', [$this, 'set_selection_session']);
        \add_action('wp_ajax_nopriv_shipmondo_set_selection_session', [$this, 'set_selection_session']);
        \add_action(
            'woocommerce_after_shipping_rate',
            [static::class, 'display_classic_checkout_service_point_finder'],
            10,
            2
        );
        \add_action('woocommerce_checkout_create_order_shipping_item', [static::class, 'update_order_meta'], 10, 4);
        \add_action('woocommerce_checkout_process', [static::class, 'validate_service_point_selection']);

        \add_filter(
            'woocommerce_order_get_formatted_shipping_address',
            [static::class, 'display_pickup_point_after_delivery_address'],
            10,
            3
        );
    }

    /**
     * @param string $address
     * @param array $raw_address
     * @param \WC_Order $order
     */
    public static function display_pickup_point_after_delivery_address($address, $raw_address, $order)
    {
        $info = $order->get_meta('shipmondo_pickup_point');

        if (!empty($info)) {
            if (!empty($address)) {
                $address .= '<br><br>';
            }

            $info['company'] = $info['name'];

            $address .= __('Service Point:', 'shipmondo-for-woocommerce') . '<br>';

            $address .= WC()->countries->get_formatted_address($info);
        }

        return $address;
    }

    public function set_selection_session()
    {
        if (
            !isset($_POST['nonce'])
            || false === wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['nonce'])),
                'shipmondo_set_selection_session'
            )
        ) {
            wp_die(wp_json_encode([
                'message' => __("You don't have permission to do this", 'shipmondo-for-woocommerce')
            ]), 403);
            exit();
        }

        $agent = null;

        if (isset($_POST['agent'])) {
            $agent = sanitize_text_field(wp_unslash((string) $_POST['agent']));
        }

        $shipping_index = null;

        if (isset($_POST['shipping_index'])) {
            if (is_int($_POST['shipping_index'])) {
                $shipping_index = (int) $_POST['shipping_index'];
            } else {
                $shipping_index = sanitize_text_field(wp_unslash((string) $_POST['shipping_index']));
            }
        }

        $selection = null;

        if (isset($_POST['selection']) && is_array($_POST['selection'])) {
            $id = null;

            if (isset($_POST['selection']['id'])) {
                if (is_int($_POST['selection']['id'])) {
                    $id = (int) $_POST['selection']['id'];
                } else {
                    $id = sanitize_text_field(wp_unslash((string) $_POST['selection']['id']));
                }
            }

            $selection = [
                'id' => $id,
                'name' => isset($_POST['selection']['name'])
                    ? sanitize_text_field(wp_unslash((string) $_POST['selection']['name']))
                    : null,
                'address' => isset($_POST['selection']['address'])
                    ? sanitize_text_field(wp_unslash((string) $_POST['selection']['address']))
                    : null,
                'zipcode' => isset($_POST['selection']['zipcode'])
                    ? sanitize_text_field(wp_unslash((string) $_POST['selection']['zipcode']))
                    : null,
                'city' => isset($_POST['selection']['city'])
                    ? sanitize_text_field(wp_unslash((string) $_POST['selection']['city']))
                    : null
            ];
        }

        ServicePointService::setSelectedServicePointSession($agent, $shipping_index, $selection);

        exit();
    }

    public function enqueue_checkout_scripts(): void
    {
        if ($this->isCheckout()) {
            $scriptAssetsPath = SHIPMONDO_PLUGIN_DIR . 'public/build/js/shipmondo-service-point.asset.php';

            $scriptAssets = file_exists($scriptAssetsPath)
                ? require $scriptAssetsPath
                : ['dependencies' => [], 'version' => Plugin::getVersion()];

            $scriptHandle = 'shipmondo-service-point-script';

            wp_enqueue_script(
                $scriptHandle,
                plugins_url('public/build/js/shipmondo-service-point.js', SHIPMONDO_PLUGIN_FILE),
                $scriptAssets['dependencies'],
                $scriptAssets['version'],
                true
            );

            wp_localize_script($scriptHandle, 'shipmondo', [
                'getServicePointsUrl' => get_rest_url(null, 'shipmondo/v1/service-points'),
                'ajax_url' => admin_url('admin-ajax.php'),
                'icon_url' => plugins_url('images/picker_default.png', SHIPMONDO_PLUGIN_FILE),
                'icon_url_selected' => plugins_url('images/picker_green.png', SHIPMONDO_PLUGIN_FILE),
                'select_shop_text' => __('Choose service point', 'shipmondo-for-woocommerce'),
                'google_maps_api_key' => SettingsController::getGoogleMapsAPIKey()
            ]);

            $styleAssetsPath = SHIPMONDO_PLUGIN_DIR . 'public/build/css/shipmondo-service-point.asset.php';

            $styleAssets = file_exists($styleAssetsPath)
                ? require $styleAssetsPath
                : ['dependencies' => [], 'version' => Plugin::getVersion()];

            wp_enqueue_style(
                'shipmondo-service-point-style',
                plugins_url('public/build/css/shipmondo-service-point.css', SHIPMONDO_PLUGIN_FILE),
                $styleAssets['dependencies'],
                $styleAssets['version']
            );
        }
    }

    /*
     * Check if is checkout and not payment page and order received page
     */
    private function isCheckout(): bool
    {
        return is_checkout() && !is_wc_endpoint_url('order-received') && !is_wc_endpoint_url('order-pay');
    }

    public static function getCurrentSelection(?string $field_name, ?string $agent, $index = 0, $default = '')
    {
        $current_selection = WC()->session->get('shipmondo_current_selection', []);

        if (empty($current_selection[$index]) || !static::isCurrentSelection($agent, $index)) {
            return $default;
        }

        if (isset($current_selection[$index]['selection'][$field_name])) {
            return $current_selection[$index]['selection'][$field_name];
        }

        if ($field_name == 'zip_city') {
            $parts = [
                static::getCurrentSelection('zipcode', $agent, $index),
                static::getCurrentSelection('city', $agent, $index)
            ];

            return implode(', ', $parts);
        }

        if (empty($field_name)) {
            return $current_selection[$index]['selection'];
        }

        return $default;
    }

    public static function isCurrentSelection(?string $agent, $index = 0): bool
    {
        $current_selection = WC()->session->get('shipmondo_current_selection', []);

        if (
            !isset($current_selection[$index]['agent'])
            || $current_selection[$index]['agent'] !== $agent
            || !isset($current_selection[$index]['selection'])
        ) {
            return false;
        }

        $required_fields = [
            'id',
            'name',
            'address',
            'zipcode',
            'city'
        ];

        foreach ($required_fields as $field) {
            if (!isset($current_selection[$index]['selection'][$field])) {
                return false;
            }
        }

        return true;
    }

    public static function display_classic_checkout_service_point_finder($rate, $index)
    {
        $chosen_shipping_method = ShippingMethodsController::getChosenShippingMethodForPackage($index);

        if (
            static::is_shipping_method_service_point_delivery($chosen_shipping_method)
            && $chosen_shipping_method->get_rate_id() == $rate->get_id()
        ) {
            $chosen_shipping_method->display_classic_checkout_service_point_finder($index);
        }
    }

    public static function is_shipping_method_service_point_delivery($shipping_method): bool
    {
        if ($shipping_method === null) {
            return false;
        }

        if (!is_a($shipping_method, Shipmondo::class)) {
            return false;
        }

        return $shipping_method->isServicePointDelivery();
    }

    /**
     * Update order meta and shipping address with service point
     */
    public static function update_order_meta($item, $package_key, $package, $order): void
    {
        $shipping_method = ShippingMethodsController::getChosenShippingMethodForPackage($package_key);

        if (
            $shipping_method === null
            || !is_a($shipping_method, Shipmondo::class)
            || !$shipping_method->isServicePointDelivery()
        ) {
            return;
        }

        $shipping_info = [
            // NOTE: it is not possible to verify the nonce of the following fields since it breaks checkout for guest customers
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'name' => !empty($_POST['shop_name'][$package_key])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? sanitize_text_field(wp_unslash((string) $_POST['shop_name'][$package_key]))
                : self::getCurrentSelection('name', $shipping_method->getShippingAgent(), $package_key),
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'address_1' => !empty($_POST['shop_address'][$package_key])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? sanitize_text_field(wp_unslash((string) $_POST['shop_address'][$package_key]))
                : self::getCurrentSelection('address', $shipping_method->getShippingAgent(), $package_key),
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'city' => !empty($_POST['shop_city'][$package_key])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? sanitize_text_field(wp_unslash((string) $_POST['shop_city'][$package_key]))
                : self::getCurrentSelection('city', $shipping_method->getShippingAgent(), $package_key),
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'postcode' => !empty($_POST['shop_zip'][$package_key])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? sanitize_text_field(wp_unslash((string) $_POST['shop_zip'][$package_key]))
                : self::getCurrentSelection('zipcode', $shipping_method->getShippingAgent(), $package_key),
            'country' => $order->get_shipping_country()
                ? $order->get_shipping_country()
                : $order->get_billing_country(),
            'carrier_code' => $shipping_method->getShippingAgent(),
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'id' => !empty($_POST['shipmondo'][$package_key])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? sanitize_text_field(wp_unslash((string) $_POST['shipmondo'][$package_key]))
                : self::getCurrentSelection('id', $shipping_method->getShippingAgent(), $package_key)
        ];

        $order->update_meta_data('shipmondo_pickup_point', $shipping_info);
        $order->update_meta_data('shipmondo_pickup_points', [$shipping_info]);
    }

    public static function validate_service_point_selection(): void
    {
        if (!WC()->cart->needs_shipping()) {
            return;
        }

        // Fix problem with WooCommerce Subscriptions
        WC()->cart->calculate_totals();

        // Get WC Shipping Packages
        foreach (WC()->shipping()->get_packages() as $package_key => $package) {
            static::validate_service_point_selection_for_package($package_key);
        }

        // WooCommerce get WC Subscriptions cart packages
        if (isset(WC()->cart->recurring_carts)) {
            foreach (WC()->cart->recurring_carts as $cart_key => $cart) {
                foreach ($cart->get_shipping_packages() as $package_key => $package) {
                    $key = "{$cart_key}_{$package_key}";

                    static::validate_service_point_selection_for_package($key);
                }
            }
        }
    }

    public static function validate_service_point_selection_for_package($package_key): void
    {
        $chosen_shipping_method = ShippingMethodsController::getChosenShippingMethodForPackage($package_key);

        if (static::is_shipping_method_service_point_delivery($chosen_shipping_method)) {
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
                (empty($_POST['shipmondo']) || empty($_POST['shipmondo'][$package_key]))
                && !self::isCurrentSelection($chosen_shipping_method->getShippingAgent(), $package_key)
            ) {
                wc_add_notice(
                    __('Please select a service point before placing your order.', 'shipmondo-for-woocommerce'),
                    'error'
                );
            }
        }
    }
}
