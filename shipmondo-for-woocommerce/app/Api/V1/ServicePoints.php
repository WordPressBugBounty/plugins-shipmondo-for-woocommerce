<?php

namespace Shipmondo\Api\V1;

use Shipmondo\Services\ShipmondoApiService;
use WP_REST_Request;
use WP_REST_Response;

class ServicePoints
{
    /**
     * @var string
     */
    public static $namespace = 'shipmondo';

    /**
     * @var string
     */
    public static $version = 'v1';

    /**
     * @var string
     */
    public static $resourceName = 'service-points';

    public static function registerRestRoutes(): void
    {
        register_rest_route(static::$namespace . '/' . static::$version, static::$resourceName, [
            'methods' => 'GET',
            'callback' => [static::class, 'get_service_points'],
            'permission_callback' => '__return_true'
        ]);
    }

    public static function get_service_points(WP_REST_Request $request): WP_REST_Response
    {
        $query_params = $request->get_query_params();

        $product_code = array_key_exists('product_code', $query_params) ? (string) $query_params['product_code'] : null;

        if (!is_string($product_code) || strlen($product_code) === 0) {
            return new WP_REST_Response(
                [
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'product_code'
                    )
                ],
                400,
                ['Content-Type' => 'application/json']
            );
        }

        $service_point_types = array_key_exists('service_point_types', $query_params)
            ? $query_params['service_point_types']
            : [];

        if (!is_array($service_point_types)) {
            if (!is_string($service_point_types)) {
                return new WP_REST_Response(
                    [
                        'message' => sprintf(
                            /* translators: %s: query parameter key */
                            __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                            'service_point_types'
                        )
                    ],
                    400,
                    ['Content-Type' => 'application/json']
                );
            }

            $service_point_types = [$service_point_types];
        }

        $country_code = array_key_exists('country_code', $query_params) ? (string) $query_params['country_code'] : null;

        if (!is_string($country_code) && strlen($country_code) === 0) {
            return new WP_REST_Response(
                [
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'country_code'
                    )
                ],
                400,
                ['Content-Type' => 'application/json']
            );
        }

        $zipcode = array_key_exists('zipcode', $query_params) ? (string) $query_params['zipcode'] : null;

        if (!is_string($zipcode) || strlen($zipcode) === 0) {
            return new WP_REST_Response(
                [
                    'message' => sprintf(
                        /* translators: %s: query parameter key */
                        __("Invalid '%s' query parameter", 'shipmondo-for-woocommerce'),
                        'zipcode'
                    )
                ],
                400,
                ['Content-Type' => 'application/json']
            );
        }

        $city = array_key_exists('city', $query_params) ? (string) $query_params['city'] : '';

        $address = array_key_exists('address', $query_params) ? (string) $query_params['address'] : '';

        $api_response = ShipmondoApiService::fetch_service_points(
            $product_code,
            $service_point_types,
            $country_code,
            $zipcode,
            $city,
            $address
        );

        if (is_wp_error($api_response)) {
            return new WP_REST_Response(
                [
                    'message' => __('A Wordpress error occurred', 'shipmondo-for-woocommerce'),
                    'error' => $api_response->get_error_messages()
                ],
                400,
                ['Content-Type' => 'application/json']
            );
        }

        $api_response_body = json_decode(wp_remote_retrieve_body($api_response));
        $api_response_code = wp_remote_retrieve_response_code($api_response);

        if ($api_response_code >= 400) {
            return new WP_REST_Response(
                [
                    'message' => __('Shipmondo API returned a non-success response', 'shipmondo-for-woocommerce'),
                    'shipmondo_status_code' => $api_response_code,
                    'error' => $api_response_body
                ],
                is_int($api_response_code) ? $api_response_code : 400,
                ['Content-Type' => 'application/json']
            );
        }

        return new WP_REST_Response($api_response_body, 200, ['Content-Type' => 'application/json']);
    }
}
