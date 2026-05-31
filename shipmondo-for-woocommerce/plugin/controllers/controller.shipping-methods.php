<?php

namespace ShipmondoShipping\Plugin\Controllers;

if (!defined('ABSPATH')) {
    exit();
}

use Shipmondo\Services\ShipmondoApiService;
use ShipmondoShipping\Plugin\Plugin;
use ShipmondoShipping\Plugin\ShippingMethods\Shipmondo;

class ShippingMethodsController
{
    public function __construct()
    {
        \add_action('woocommerce_shipping_methods', [static::class, 'register_shipping_methods']);
        \add_action('woocommerce_sections_shipping', [static::class, 'register_admin_scripts']);

        \add_action('wp_ajax_shipmondo_get_price_ranges', [static::class, 'get_price_ranges']);
        \add_action('wp_ajax_shipmondo_get_shipping_products', [static::class, 'action_get_shipping_products']);
        \add_action('wp_ajax_shipmondo_get_service_point_types', [static::class, 'action_get_service_point_types']);

        \add_action('woocommerce_update_options', [static::class, 'update_price_ranges']);
    }

    public static function register_shipping_methods($methods)
    {
        if (SettingsController::isFrontendKeyValid()) {
            $methods['shipmondo'] = Shipmondo::class;
        }

        return $methods;
    }

    public static function register_admin_scripts(): void
    {
        $aAdminParams = [
            'ajax_url' => admin_url('admin-ajax.php'),
            'sWeightTranslation' => __('Weight', 'shipmondo-for-woocommerce'),
            'sPriceTranslation' => __('Price', 'shipmondo-for-woocommerce'),
            'sQuantityTranslation' => __('Quantity', 'shipmondo-for-woocommerce'),
            'sTitleTranslation' => __('Title for Shipmondo', 'shipmondo-for-woocommerce'),
            'sMinimumTranslation' => __('Minimum cart total', 'shipmondo-for-woocommerce'),
            'sMaximumTranslation' => __('Maximum cart total', 'shipmondo-for-woocommerce'),
            'sShippingPriceTranslation' => __('Shipping Price', 'shipmondo-for-woocommerce'),
            'sBtnAddNewPriceRangeRowTranslation' => __('Add row', 'shipmondo-for-woocommerce'),
            'sCartTotalTranslation' => __('Cart Total', 'shipmondo-for-woocommerce'),
            'sCurrencySymbol' => get_woocommerce_currency_symbol(),
            'sWeightUnit' => get_option('woocommerce_weight_unit'),
            'sShippingRangeHelperTextTranslation' => __(
                'In the price table below, you can choose to set up different shipping prices that will be based on the cart’s total of your chosen type.<br/>If the cart total falls outside of any of the chosen ranges, the shipping price will default to the highest shipping price.<br/>Please make sure to follow the WooCommerce standard, and use a period (.) as a decimal separator.',
                'shipmondo-for-woocommerce'
            )
        ];

        wp_enqueue_style(
            'shipmondo-admin-shipping-settings.css',
            plugins_url('css/shipmondo-admin-shipping-settings.css', SHIPMONDO_PLUGIN_FILE),
            [],
            filemtime(SHIPMONDO_PLUGIN_DIR . 'css/shipmondo-admin-shipping-settings.css') ?: time()
        );
        wp_enqueue_script(
            'shipmondo-admin-shipping-settings.js',
            plugins_url('js/shipmondo-admin-shipping-settings.js', SHIPMONDO_PLUGIN_FILE),
            ['jquery'],
            filemtime(SHIPMONDO_PLUGIN_DIR . 'js/shipmondo-admin-shipping-settings.js') ?: time(),
            ['in_footer' => false]
        );
        wp_localize_script('shipmondo-admin-shipping-settings.js', 'ShipmondoAdminParams', $aAdminParams);
    }

    public static function update_price_ranges(): void
    {
        if (
            !isset($_POST['_wpnonce'])
            || false === wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['_wpnonce'])),
                'woocommerce-settings'
            )
        ) {
            return;
        }

        $hidden_post_field = null;
        if (isset($_POST['woocommerce_shipmondo_hidden_post_field'])) {
            // NOTE: ignored since we sanitize the data in a way plugin-check does not detect
            // phpcs:ignore: WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $hidden_post_field = wp_unslash((string) $_POST['woocommerce_shipmondo_hidden_post_field']);
        }

        if (!is_string($hidden_post_field)) {
            return;
        }

        $oShippingData = json_decode($hidden_post_field);

        if (isset($oShippingData->iInstance_id)) {
            $iInstance_id = $oShippingData->iInstance_id;
            $sRangeType = $oShippingData->sRangeType;

            $optionName = static::getPriceRangesOptionName($sRangeType, $iInstance_id);

            if (is_wp_error($optionName)) {
                return;
            }

            $oShippingRangeRow = json_decode($oShippingData->oShippingRows)->oRows;
            update_option($optionName, $oShippingRangeRow);
        }
    }

    public static function get_price_ranges()
    {
        if (
            !isset($_POST['nonce'])
            || false === wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['nonce'])),
                'shipmondo_get_price_ranges'
            )
            || !current_user_can('manage_options')
        ) {
            wp_die(wp_json_encode([
                'status' => 'error',
                'message' => __("You don't have permission to do this", 'shipmondo-for-woocommerce')
            ]), 400);
            return;
        }

        $iInstance_id = '';
        if (isset($_POST['iInstance_id']) && !empty($_POST['iInstance_id'])) {
            if (is_int($_POST['iInstance_id'])) {
                $iInstance_id = (int) $_POST['iInstance_id'];
            } else {
                $iInstance_id = sanitize_text_field(wp_unslash((string) $_POST['iInstance_id']));
            }
        }

        $sRangeType = isset($_POST['sRangeType']) && !empty($_POST['sRangeType'])
            ? sanitize_text_field(wp_unslash((string) $_POST['sRangeType']))
            : '';

        $optionName = static::getPriceRangesOptionName($sRangeType, $iInstance_id);

        if (is_wp_error($optionName)) {
            wp_die(wp_json_encode(['status' => 'error', 'message' => $optionName->get_error_message()]), 400);
            return;
        }

        $data = get_option($optionName);

        if ($data === false) {
            wp_die(wp_json_encode([
                'status' => 'error',
                'message' => __('No data found', 'shipmondo-for-woocommerce')
            ]), 400);
            return;
        }

        wp_die(wp_json_encode(['oData' => $data, 'status' => 'success']), 200);
        return;
    }

    protected static function getPriceRangesOptionName(string $sRangeType, $iInstance_id)
    {
        if (!in_array($sRangeType, ['Weight', 'Price', 'Quantity'])) {
            return new \WP_Error('invalid_range_type', sprintf(
                /* translators: %s: input value */
                __("'%s' is not a valid price range type", 'shipmondo-for-woocommerce'),
                $sRangeType
            ));
        }

        if (!is_numeric($iInstance_id)) {
            return new \WP_Error('invalid_instance_id', sprintf(
                /* translators: %s: input value */
                __("'%s' is not a valid instance ID", 'shipmondo-for-woocommerce'),
                (string) $iInstance_id
            ));
        }

        return $sRangeType . '_' . $iInstance_id;
    }

    /**
     * Get chosen Shipping method instance for package
     */
    public static function getChosenShippingMethodForPackage($package_index)
    {
        $chosen_methods = WC()->session->get('chosen_shipping_methods');

        if (isset($chosen_methods[$package_index])) {
            $package = static::getShippingPackage($package_index);

            if ($package !== null) {
                $shipping_zone = \WC_Shipping_Zones::get_zone_matching_package($package);
                $shipping_methods = $shipping_zone->get_shipping_methods(true);

                list($method_id, $instance_id) = explode(':', $chosen_methods[$package_index]);

                if (isset($shipping_methods[$instance_id]) && $shipping_methods[$instance_id]->id == $method_id) {
                    return $shipping_methods[$instance_id];
                }
            }
        }

        return null;
    }

    public static function getShippingPackage($package_index)
    {
        foreach (WC()->cart->get_shipping_packages() as $package_key => $package) {
            if ($package_key == $package_index) {
                return $package;
            }
        }

        // WooCommerce Subscriptions carts
        if (isset(WC()->cart->recurring_carts)) {
            foreach (WC()->cart->recurring_carts as $cart_key => $cart) {
                foreach ($cart->get_shipping_packages() as $package_key => $package) {
                    $key = "{$cart_key}_{$package_key}";
                    if ($key == $package_index) {
                        return $package;
                    }
                }
            }
        }

        return null;
    }

    public static function action_get_shipping_products(): void
    {
        if (
            !isset($_POST['nonce'])
            || false === wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['nonce'])),
                'shipmondo_get_shipping_products'
            )
            || !current_user_can('manage_options')
        ) {
            wp_die(wp_json_encode([
                'message' => __("You don't have permission to do this", 'shipmondo-for-woocommerce')
            ]), 400);
            return;
        }

        if (!SettingsController::isFrontendKeyValid(false)) {
            wp_die(wp_json_encode([
                'message' => __('Invalid Delivery Checkout key', 'shipmondo-for-woocommerce')
            ]), 400);
            return;
        }

        $carrier_code = isset($_POST['shipping_agent'])
            ? sanitize_text_field(wp_unslash((string) $_POST['shipping_agent']))
            : null;

        if (!is_string($carrier_code) || strlen($carrier_code) === 0) {
            wp_die(
                wp_json_encode([
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'shipping_agent'
                    )
                ]),
                400
            );
            return;
        }

        $instance_id = isset($_POST['instance_id'])
            ? sanitize_text_field(wp_unslash((string) $_POST['instance_id']))
            : null;

        if (!is_string($instance_id) || strlen($instance_id) === 0 || !is_numeric($instance_id)) {
            wp_die(
                wp_json_encode([
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'instance_id'
                    )
                ]),
                400
            );
            return;
        }

        $zone = \WC_Shipping_Zones::get_zone_by('instance_id', intval($instance_id, 10));

        if ($zone === null || is_bool($zone)) {
            wp_die(wp_json_encode(['message' => __('Zone not found', 'shipmondo-for-woocommerce')]), 404);
            return;
        }

        $receiver_country_code = self::get_country_code_from_zone($zone);

        if ($receiver_country_code === null) {
            wp_die(wp_json_encode([]), 200);
            return;
        }

        $request = ShipmondoApiService::fetch_shipping_products($carrier_code);

        if (is_wp_error($request)) {
            wp_die(wp_json_encode([
                'message' => __('A Wordpress error occurred', 'shipmondo-for-woocommerce'),
                'error' => $request->get_error_messages()
            ]), 400);
            return;
        }

        $response_status_code = wp_remote_retrieve_response_code($request);
        if ($response_status_code >= 400) {
            wp_die(wp_json_encode([
                'message' => __('Shipmondo API returned a non-success response', 'shipmondo-for-woocommerce'),
                'shipmondo_status_code' => $response_status_code
            ]), 400);
            return;
        }

        $all_shipping_products = json_decode(wp_remote_retrieve_body($request));

        $filtered_products = [];

        foreach ($all_shipping_products as $shipping_product) {
            if (
                $receiver_country_code
                && (
                    !is_array($shipping_product->receiver_countries)
                    || !in_array($receiver_country_code, $shipping_product->receiver_countries)
                )
            ) {
                continue;
            }

            array_push($filtered_products, $shipping_product);
        }

        $filtered_products = ShipmondoApiService::sort_shipping_products($filtered_products);

        wp_die(wp_json_encode($filtered_products), 200);
        return;
    }

    public static function action_get_service_point_types(): void
    {
        if (
            !isset($_POST['nonce'])
            || false === wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['nonce'])),
                'shipmondo_get_service_point_types'
            )
            || !current_user_can('manage_options')
        ) {
            wp_die(wp_json_encode([
                'message' => __("You don't have permission to do this", 'shipmondo-for-woocommerce')
            ]), 403);
            return;
        }

        if (!SettingsController::isFrontendKeyValid(false)) {
            wp_die(wp_json_encode([
                'message' => __('Invalid Delivery Checkout key', 'shipmondo-for-woocommerce')
            ]), 400);
            return;
        }

        $product_code = isset($_POST['product_code'])
            ? sanitize_text_field(wp_unslash((string) $_POST['product_code']))
            : null;

        if (!is_string($product_code) || strlen($product_code) === 0) {
            wp_die(
                wp_json_encode([
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'product_code'
                    )
                ]),
                400
            );
            return;
        }

        $instance_id = isset($_POST['instance_id'])
            ? sanitize_text_field(wp_unslash((string) $_POST['instance_id']))
            : null;

        if (!is_string($instance_id) || strlen($instance_id) === 0 || !is_numeric($instance_id)) {
            wp_die(
                wp_json_encode([
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'instance_id'
                    )
                ]),
                400
            );
            return;
        }

        $zone = \WC_Shipping_Zones::get_zone_by('instance_id', intval($instance_id, 10));

        if ($zone === null || is_bool($zone)) {
            wp_die(wp_json_encode(['message' => __('Zone not found', 'shipmondo-for-woocommerce')]), 404);
            return;
        }

        $receiver_country_code = self::get_country_code_from_zone($zone);

        if ($receiver_country_code === null) {
            wp_die(wp_json_encode([]), 200);
            return;
        }

        $r = ShipmondoApiService::fetch_service_point_types($product_code, $receiver_country_code);

        if (is_wp_error($r)) {
            wp_die(wp_json_encode([
                'message' => __('A Wordpress error occurred', 'shipmondo-for-woocommerce'),
                'error' => $r->get_error_messages()
            ]), 400);
            return;
        }

        $response_status_code = wp_remote_retrieve_response_code($r);
        if ($response_status_code >= 400) {
            wp_die(wp_json_encode([
                'message' => __('Shipmondo API returned a non-success response', 'shipmondo-for-woocommerce'),
                'shipmondo_status_code' => $response_status_code
            ]), 400);
            return;
        }

        $b = wp_remote_retrieve_body($r);

        $service_point_types = json_decode($b);

        if (!is_array($service_point_types)) {
            wp_die(wp_json_encode([]), 200);
            return;
        }

        $service_point_types = ShipmondoApiService::sort_service_point_types($service_point_types);

        wp_die(wp_json_encode($service_point_types), 200);
        return;
    }

    public static function get_country_code_from_zone(?\WC_Shipping_Zone $zone): ?string
    {
        if (!$zone || $zone === null) {
            return null;
        }

        $locations = $zone->get_zone_locations();

        if (!$locations || !is_array($locations) || count($locations) === 0) {
            return null;
        }

        $country_codes = [];

        foreach ($locations as $location) {
            $location_type = $location->type ?? null;
            $code = $location->code ?? null;

            if (!is_string($code)) {
                continue;
            }

            switch ($location_type) {
                case 'continent':
                    return null;

                case 'country':
                    array_push($country_codes, strtoupper($code));
                    break;

                // Country code should be extracted from state
                case 'state':
                    $parts = explode(':', $code);

                    if ($parts) {
                        $country_code = $parts[0] ?? null;

                        if (is_string($country_code) && strlen($country_code) > 0) {
                            array_push($country_codes, strtoupper($country_code));
                        }
                    }

                    break;

                // Post code should be ignored since the country code is processed separately
                case 'postcode':
                    break;

                default:
                    break;
            }
        }

        $country_codes = array_unique($country_codes);

        $country_count = count($country_codes);

        if ($country_count === 0 || $country_count > 1) {
            return null;
        }

        $first_country_code = $country_codes[0] ?? null;

        if (!$first_country_code || !is_string($first_country_code) || strlen($first_country_code) === 0) {
            return null;
        }

        return $first_country_code;
    }
}
