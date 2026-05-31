<?php

namespace Shipmondo\Services;

use ShipmondoShipping\Plugin\Controllers\LegacyController;
use ShipmondoShipping\Plugin\Controllers\SettingsController;
use ShipmondoShipping\Plugin\Plugin;

class ShipmondoApiService
{
    /**
     * @var string
     */
    private static $shipmondo_api_v3_url = 'https://app.shipmondo.com/api/public/v3';

    private const CACHE_DURATION = 900;

    private const CACHE_GROUP = 'shipmondo-for-woocommerce';

    public static function fetch_carriers(?string $receiver_country_code)
    {
        $args = [
            'frontend_key' => SettingsController::getFrontendKey(),
            'own_agreement_only' => SettingsController::own_agreement_only()
        ];

        if (is_string($receiver_country_code) && strlen($receiver_country_code)) {
            $args['receiver_country_code'] = $receiver_country_code;
        }

        $base_url = self::$shipmondo_api_v3_url . '/shipping_modules/carriers';

        $url = add_query_arg(wp_parse_args($args, self::plugin_info_query_args()), $base_url);

        return self::send_cached_get_request($url);
    }

    public static function fetch_shipping_products(string $carrier_code)
    {
        $args = [
            'frontend_key' => SettingsController::getFrontendKey(),
            'carrier_code' => $carrier_code,
            'own_agreement_only' => SettingsController::own_agreement_only()
        ];

        $base_url = self::$shipmondo_api_v3_url . '/shipping_modules/products';

        $url = add_query_arg(wp_parse_args($args, self::plugin_info_query_args()), $base_url);

        return self::send_cached_get_request($url);
    }

    public static function fetch_service_point_types(string $product_code, string $country_code)
    {
        $args = [
            'frontend_key' => SettingsController::getFrontendKey(),
            'product_code' => $product_code,
            'country_code' => $country_code
        ];

        $base_url = self::$shipmondo_api_v3_url . '/service_point/service_point_types';

        $url = add_query_arg(wp_parse_args($args, self::plugin_info_query_args()), $base_url);

        return self::send_cached_get_request($url);
    }

    public static function fetch_service_points(
        string $product_code,
        array $service_point_types,
        string $country_code,
        string $zipcode,
        string $city,
        string $address
    ) {
        $args = [
            'frontend_key' => SettingsController::getFrontendKey(),
            'quantity' => SettingsController::service_point_quantity(),
            'product_code' => $product_code,
            'address' => rawurlencode(trim($address)),
            'city' => rawurlencode(trim($city)),
            'zipcode' => rawurlencode(trim($zipcode)),
            'country_code' => rawurlencode(trim($country_code))
        ];

        $valid_service_point_types = array_filter(array_unique($service_point_types));

        if (count($valid_service_point_types) > 0) {
            $args['service_point_types[]'] = implode('&service_point_types[]=', $valid_service_point_types);
        }

        $base_url = static::$shipmondo_api_v3_url . '/service_point/service_points';

        $url = add_query_arg(wp_parse_args($args, self::plugin_info_query_args()), $base_url);

        return wp_remote_get($url);
    }

    private static function get_cached_value(string $cache_key)
    {
        $value_in_object_cache = wp_cache_get($cache_key, self::CACHE_GROUP);

        if (is_array($value_in_object_cache) && !empty($value_in_object_cache)) {
            return $value_in_object_cache;
        }

        $value_in_transient_cache = get_transient($cache_key);

        if (is_array($value_in_transient_cache) && !empty($value_in_transient_cache)) {
            return $value_in_transient_cache;
        }

        return null;
    }

    private static function send_cached_get_request(string $url)
    {
        $cache_key = 'shipmondo_api_' . hash('sha256', $url, false);

        $cached = self::get_cached_value($cache_key);

        if (is_array($cached)) {
            return $cached;
        }

        $response = wp_remote_get($url);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            wp_cache_set($cache_key, $response, self::CACHE_GROUP, self::CACHE_DURATION);

            set_transient($cache_key, $response, self::CACHE_DURATION);
        }

        return $response;
    }

    private static function plugin_info_query_args(): array
    {
        return [
            'module_version' => Plugin::getVersion(),
            'request_url' => get_home_url(),
            'request_version' => LegacyController::getWooCommerceVersion(),
            'shipping_module_type' => 'woocommerce',
            'wp_version' => $GLOBALS['wp_version'],
            'php_version' => LegacyController::get_php_version()
        ];
    }

    public static function sort_carriers(array $carriers): array
    {
        usort($carriers, function ($a, $b) {
            if (isset($a->code) && $a->code === 'unspecified') {
                return 1;
            }

            if (isset($b->code) && $b->code === 'unspecified') {
                return -1;
            }

            $a_value = (string) ($a->name ?? $a->code ?? '');

            $b_value = (string) ($b->name ?? $b->code ?? '');

            return strnatcasecmp($a_value, $b_value);
        });

        return $carriers;
    }

    public static function sort_shipping_products(array $shipping_products): array
    {
        usort($shipping_products, function ($a, $b) {
            $a_value = (string) ($a->name ?? $a->product_code ?? '');

            $b_value = (string) ($b->name ?? $b->product_code ?? '');

            return strnatcasecmp($a_value, $b_value);
        });

        return $shipping_products;
    }

    public static function sort_service_point_types(array $service_point_types): array
    {
        usort($service_point_types, function ($a, $b) {
            $a_value = (string) ($a->name ?? $a->code ?? '');

            $b_value = (string) ($b->name ?? $b->code ?? '');

            return strnatcasecmp($a_value, $b_value);
        });

        return $service_point_types;
    }
}
