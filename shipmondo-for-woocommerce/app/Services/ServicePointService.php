<?php

namespace Shipmondo\Services;

class ServicePointService
{
    public static function getServicePoints(
        string $product_code,
        array $service_point_types,
        string $country_code,
        string $zipcode,
        string $city,
        string $address
    ) {
        $api_response = ShipmondoApiService::fetch_service_points(
            $product_code,
            $service_point_types,
            $country_code,
            $zipcode,
            $city,
            $address
        );

        if (is_wp_error($api_response)) {
            return $api_response;
        }

        $body = json_decode(wp_remote_retrieve_body($api_response), true);
        $response_code = wp_remote_retrieve_response_code($api_response);

        if ($response_code !== 200) {
            $error_message = 'Unknown error';

            if (isset($body)) {
                if (isset($body->message)) {
                    $error_message = (string) $body->message;
                } elseif (isset($body['message'])) {
                    $error_message = (string) $body['message'];
                }
            }

            return new \WP_Error('service_points_api_error', $error_message, ['status' => $response_code]);
        }

        return $body;
    }

    /**
     * @param int|string|null $index
     */
    public static function setSelectedServicePointSession(?string $shipping_agent, $index, ?array $service_point): void
    {
        $session = WC()->session->get('shipmondo_current_selection', []);

        $session[$index] = [
            'agent' => $shipping_agent,
            'selection' => $service_point
        ];

        WC()->session->set('shipmondo_current_selection', $session);
    }
}
