<?php

namespace Shipmondo\Hooks\ServicePointSelectorBlock;

if (!defined('ABSPATH')) {
    exit();
}

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use ShipmondoShipping\Plugin\Controllers\ShippingMethodsController;
use ShipmondoShipping\Plugin\ShippingMethods\Shipmondo;
use WC_Order;
use WP_REST_Request;

class SetServicePointOnCompletion implements \Shipmondo\Interfaces\HookLoaderInterface
{
    public static function register(): void
    {
        add_action(
            'woocommerce_store_api_checkout_update_order_from_request',
            [static::class, 'setServicePointOnOrder'],
            10,
            2
        );
    }

    public static function setServicePointOnOrder(WC_Order $order, WP_REST_Request $request): void
    {
        $extension_data = $request->get_param('extensions') ?? [];

        if (static::is_payment_method_change_request($request)) {
            return;
        }

        $servicePoints = $extension_data['shipmondo']['selected_service_points'] ?? [];

        static::validateServicePoints($servicePoints);

        if (empty($servicePoints)) {
            // No service point delivery
            return;
        }

        $shippingInfo = [];

        foreach ($servicePoints as $packageKey => $servicePoint) {
            $shippingInfo[$packageKey] = [
                'name' => $servicePoint['name'],
                'address_1' => $servicePoint['address'],
                'city' => $servicePoint['city'],
                'postcode' => $servicePoint['zipcode'],
                'country' => $servicePoint['country'],
                'carrier_code' => $servicePoint['carrier_code'],
                'id' => $servicePoint['id']
            ];
        }

        $order->update_meta_data('shipmondo_pickup_points', $shippingInfo);

        foreach (wc()->shipping()->get_packages() as $packageKey => $package) {
            if (empty($servicePoints[$packageKey])) {
                continue;
            }

            $chosenMethod = ShippingMethodsController::getChosenShippingMethodForPackage($packageKey);

            if (
                $chosenMethod === null
                || !is_a($chosenMethod, Shipmondo::class)
                || !$chosenMethod->isServicePointDelivery()
            ) {
                continue;
            }

            $shippingInfo = [
                'name' => $servicePoints[$packageKey]['name'],
                'address_1' => $servicePoints[$packageKey]['address'],
                'city' => $servicePoints[$packageKey]['city'],
                'postcode' => $servicePoints[$packageKey]['zipcode'],
                'country' => $servicePoints[$packageKey]['country'],
                'carrier_code' => $servicePoints[$packageKey]['carrier_code'],
                'id' => $servicePoints[$packageKey]['id']
            ];

            $order->update_meta_data('shipmondo_pickup_point', $shippingInfo);

            break;
        }
    }

    /**
     * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException
     */
    private static function validateServicePoints(array $servicePoints): void
    {
        foreach (wc()->shipping()->get_packages() as $packageKey => $package) {
            $chosenMethod = ShippingMethodsController::getChosenShippingMethodForPackage($packageKey);

            if ($chosenMethod === null) {
                continue;
            }

            if (!is_a($chosenMethod, Shipmondo::class)) {
                continue;
            }

            if ($chosenMethod->isServicePointDelivery() && empty($servicePoints[$packageKey])) {
                throw new RouteException(
                    'shipmondo_service_point_missing',
                    esc_html__('Service point is missing', 'shipmondo-for-woocommerce'),
                    400
                );
            }
        }
    }

    private static function is_payment_method_change_request(WP_REST_Request $request): bool
    {
        if ($request->is_method('PUT') && $request->is_json_content_type()) {
            try {
                $parsed_body = json_decode($request->get_body(), true);

                $key_count = count($parsed_body);

                if ($key_count === 0) {
                    return true;
                }

                if (array_key_exists('payment_method', $parsed_body) && $key_count === 1) {
                    return true;
                }
            } catch (\Exception $e) {
                // We do not wish to fail if the data is not as expected
            }
        }

        return false;
    }
}
