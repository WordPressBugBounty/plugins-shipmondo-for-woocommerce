<?php

namespace Shipmondo\Hooks\ServicePointSelectorBlock;

if (!defined('ABSPATH')) {
    exit();
}

use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;
use Automattic\WooCommerce\StoreApi\StoreApi;

class ExtendStoreApiWithSelectedServicePoint implements \Shipmondo\Interfaces\HookLoaderInterface
{
    public static function register(): void
    {
        add_filter('woocommerce_blocks_loaded', [static::class, 'register_endpoint_data'], 10, 2);
    }

    public static function register_endpoint_data(): void
    {
        StoreApi::container()->get(ExtendSchema::class)->register_endpoint_data([
            'endpoint' => CheckoutSchema::IDENTIFIER,
            'namespace' => 'shipmondo',
            'schema_callback' => [static::class, 'get_schema'],
            'schema_type' => ARRAY_A
        ]);
    }

    public static function get_schema(): array
    {
        return [
            'selected_service_points' => [
                'description' => __('Selected service points to send the package to', 'shipmondo-for-woocommerce'),
                'type' => 'object',
                'additionalProperties' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'description' => __('The ID of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'name' => [
                            'description' => __('The name of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'address' => [
                            'description' => __('The address of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'zipcode' => [
                            'description' => __('The zipcode of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'city' => [
                            'description' => __('The city of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'country' => [
                            'description' => __('The country of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'distance' => [
                            'type' => 'integer',
                            'example' => 250,
                            'description' => __(
                                'Distance in meters between the service point and the requested location.',
                                'shipmondo-for-woocommerce'
                            ),
                            'readonly' => true
                        ],
                        'longitude' => [
                            'type' => 'number',
                            'example' => 10.4159,
                            'description' => __(
                                'Longitude of the service point. Together with latitude it defines the coordinates of the service point.',
                                'shipmondo-for-woocommerce'
                            ),
                            'readonly' => true
                        ],
                        'latitude' => [
                            'type' => 'number',
                            'example' => 55.4086,
                            'description' => __(
                                'Latitude of the service point. Together with longitude it defines the coordinates of the service point.',
                                'shipmondo-for-woocommerce'
                            ),
                            'readonly' => true
                        ],
                        'carrier_code' => [
                            'description' => __('The carrier code of the service point', 'shipmondo-for-woocommerce'),
                            'type' => 'string',
                            'readonly' => true
                        ],
                        'type' => [
                            'type' => ['string', 'null'],
                            'example' => 'SP',
                            'description' => __(
                                'The type of the service point. Types may vary from carrier to carrier.',
                                'shipmondo-for-woocommerce'
                            ),
                            'readonly' => true,
                            'nullable' => true
                        ]
                    ]
                ]
            ]
        ];
    }
}
