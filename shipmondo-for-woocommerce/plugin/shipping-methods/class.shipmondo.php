<?php

namespace ShipmondoShipping\Plugin\ShippingMethods;

if (!defined('ABSPATH')) {
    exit();
}

use Shipmondo\Services\ServicePointService;
use Shipmondo\Services\ShipmondoApiService;
use ShipmondoShipping\Plugin\Controllers\LegacyController;
use ShipmondoShipping\Plugin\Controllers\ServicePointsController;
use ShipmondoShipping\Plugin\Controllers\SettingsController;
use ShipmondoShipping\Plugin\Controllers\ShippingMethodsController;
use ShipmondoShipping\Plugin\Plugin;

class Shipmondo extends \WC_Shipping_Method
{
    protected $cart_total = null;

    protected $free_shipping_total = null;

    protected $shipping_price = null;

    protected $enable_free_shipping = null;

    protected $enable_free_shipping_with_coupon = null;

    /**
     * @var ?string
     */
    protected $type = null;

    protected $fee_cost = null;

    /**
     * @var string|null
     */
    protected $country_code = null;

    /**
     * Shipmondo constructor.
     *
     * @param int $instance_id
     */
    public function __construct($instance_id = 0)
    {
        parent::__construct($instance_id);

        $this->id = 'shipmondo';
        $this->method_title = __('Shipmondo', 'shipmondo-for-woocommerce');
        $this->title = $this->method_title;
        $this->method_description = __('Shipmondo shipping method', 'shipmondo-for-woocommerce');
        $this->supports = ['shipping-zones', 'instance-settings'];

        $zone = $this->get_shipping_zone();

        $this->country_code = ShippingMethodsController::get_country_code_from_zone($zone);

        $this->init();
    }

    public function init(): void
    {
        $this->init_form_fields();
        $this->init_instance_settings();

        $this->title = $this->get_instance_option('title');
        $this->tax_status = $this->get_instance_option('tax_status');
        $this->shipping_price = $this->get_instance_option('shipping_price');
        $this->enable_free_shipping = $this->get_instance_option('enable_free_shipping');
        $this->free_shipping_total = $this->get_instance_option('free_shipping_total');
        $this->enable_free_shipping_with_coupon = $this->get_instance_option('enable_free_shipping_with_coupon');
        $this->type = !empty(WC()->shipping()->get_shipping_classes())
            ? $this->get_instance_option('type', 'class')
            : 'class';

        add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $carriers = $this->fetch_carriers();
        $carrier_code_map = [];

        foreach ($carriers as $carrier) {
            $carrier_code_map[$carrier->code] = $carrier->name;
        }

        $this->instance_form_fields = [
            'hidden_post_field' => [
                'title' => '',
                'type' => 'hidden',
                'class' => 'hidden_post_field'
            ],
            'shipping_agent' => [
                'title' => __('Carrier', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'options' => $carrier_code_map,
                'description' => __('Which carrier do you want to configure?', 'shipmondo-for-woocommerce'),
                'desc_tip' => true
            ],
            'shipping_product' => [
                'title' => __('Shipping Type', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'options' => [
                    'private' => __('Home delivery', 'shipmondo-for-woocommerce'),
                    'business' => __('Business parcel', 'shipmondo-for-woocommerce'),
                    'service_point' => __('Service point', 'shipmondo-for-woocommerce')
                ],
                'description' => __('Which shipping type do you want to configure?', 'shipmondo-for-woocommerce'),
                'desc_tip' => true
            ],
            'product_code' => [
                'title' => __('Shipping Product', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'options' => [],
                'class' => 'product_code',
                'description' => __('Which shipping product do you want to configure?', 'shipmondo-for-woocommerce'),
                'desc_tip' => true,
                'default' => null,
                'custom_attributes' => [
                    'data-nonce' => wp_create_nonce('shipmondo_get_shipping_products')
                ]
            ],
            'service_point_types' => [
                'title' => __('Filter Service Point Types', 'shipmondo-for-woocommerce'),
                'type' => 'multiselect',
                'class' => 'service_point_types wc-enhanced-select',
                'options' => [],
                'description' => __('Choose specific service point types to enable', 'shipmondo-for-woocommerce'),
                'desc_tip' => false,
                'default' => [],
                'custom_attributes' => [
                    'data-nonce' => wp_create_nonce('shipmondo_get_service_point_types')
                ]
            ],
            '_shipping_settings' => [
                'type' => 'title',
                'title' => __('Shipping Method Settings', 'shipmondo-for-woocommerce')
            ],
            'title' => [
                'title' => __('Method name', 'shipmondo-for-woocommerce'),
                'type' => 'text',
                'description' => __(
                    'This controls the title which customer will be presented for during checkout.',
                    'shipmondo-for-woocommerce'
                ),
                'default' => $this->title,
                'desc_tip' => true
            ],
            'tax_status' => [
                'title' => __('Tax Status', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'class' => 'wc-enhanced-select',
                'default' => 'taxable',
                'options' => [
                    'taxable' => __('Taxable', 'shipmondo-for-woocommerce'),
                    'none' => _x('None', 'Tax status', 'shipmondo-for-woocommerce')
                ]
            ],
            'differentiated_price_type' => [
                'title' => __('Differentiated Price Type', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'description' => __('Choose what the shipping price is based on', 'shipmondo-for-woocommerce'),
                'default' => 'Normal',
                'class' => 'differentiated_price_type',
                'options' => [
                    'Quantity' => __('Normal', 'shipmondo-for-woocommerce'),
                    'Weight' => __('Weight', 'shipmondo-for-woocommerce'),
                    'Price' => __('Price', 'shipmondo-for-woocommerce')
                ],
                'custom_attributes' => [
                    'data-nonce' => wp_create_nonce('shipmondo_get_price_ranges')
                ]
            ],
            'shipping_price' => [
                'title' => __('Shipping Price', 'shipmondo-for-woocommerce'),
                'type' => 'text',
                'description' =>
                    __('Enter a cost (excl. tax) or sum, e.g. <code>10.00 * [qty]</code>.', 'shipmondo-for-woocommerce')
                    . '<br/><br/>'
                    . __(
                        'Use <code>[qty]</code> for the number of items, <br/><code>[cost]</code> for the total cost of items, and <code>[fee percent="10" min_fee="20" max_fee=""]</code> for percentage based fees.',
                        'shipmondo-for-woocommerce'
                    ),
                'class' => 'shipping_price',
                'default' => 0,
                'desc_tip' => true
            ],
            'hide_shipping_method_if_outside_parameters' => [
                'title' => __('Hide if outside conditions', 'shipmondo-for-woocommerce'),
                'type' => 'checkbox',
                'class' => 'hide_shipping_method_if_outside_parameters',
                'description' => __(
                    'Mark this, to hide this shipping method, if the conditions under Differentiated Price Type not is fulfilled.',
                    'shipmondo-for-woocommerce'
                ),
                'label' => ' ',
                'default' => 0,
                'desc_tip' => true
            ],
            'enable_free_shipping' => [
                'title' => __('Enable Free Shipping', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'class' => 'enable_free_shipping',
                'default' => 'taxable',
                'options' => [
                    'No' => __('No', 'shipmondo-for-woocommerce'),
                    'Yes' => __('Yes', 'shipmondo-for-woocommerce')
                ]
            ],
            'free_shipping_total' => [
                'title' => __('Minimum Purchase For Free Shipping', 'shipmondo-for-woocommerce'),
                'type' => 'text',
                'class' => 'free_shipping_total',
                'description' => __(
                    'This control the minimum amount the customer will have to purchase (subtotal) for to get free shipping. <br/><br/><strong>This rule will overrule any differentiated price ranges if the condition is met.</strong>',
                    'shipmondo-for-woocommerce'
                ),
                'default' => 0,
                'desc_tip' => true
            ],
            'enable_free_shipping_with_coupon' => [
                'title' => __('Free shipping when a shipping coupon is used', 'shipmondo-for-woocommerce'),
                'type' => 'checkbox',
                'class' => 'enable_free_shipping_with_coupon',
                'description' => __(
                    'Check this to enable customers to enabled free shipping for this shipping method, when a shipping coupon is used.',
                    'shipmondo-for-woocommerce'
                ),
                'label' => ' ',
                'default' => 0,
                'desc_tip' => true
            ]
        ];

        if ($this->country_code) {
            $this->instance_form_fields['product_code']['options'] = $this->product_code_options($this->getShippingAgent());

            $this->instance_form_fields['service_point_types']['options'] = $this->service_point_type_options($this->get_product_code());
        }

        $shipping_classes = WC()->shipping()->get_shipping_classes();

        if (!empty($shipping_classes)) {
            $cost_desc =
                __('Enter a cost (excl. tax) or sum, e.g. <code>10.00 * [qty]</code>.', 'shipmondo-for-woocommerce')
                . '<br/><br/>'
                . __(
                    'Use <code>[qty]</code> for the number of items, <br/><code>[cost]</code> for the total cost of items, and <code>[fee percent="10" min_fee="20" max_fee=""]</code> for percentage based fees.',
                    'shipmondo-for-woocommerce'
                );

            $this->instance_form_fields['class_costs'] = [
                'title' => __('Shipping class costs', 'shipmondo-for-woocommerce'),
                'type' => 'title',
                'description' => sprintf(
                    /* translators: %s: link to shipping settings */
                    __(
                        'These costs can optionally be added based on the <a href="%s">product shipping class</a>.',
                        'shipmondo-for-woocommerce'
                    ),
                    admin_url('admin.php?page=wc-settings&tab=shipping&section=classes')
                )
            ];

            foreach ($shipping_classes as $shipping_class) {
                if (!isset($shipping_class->term_id)) {
                    continue;
                }

                $this->instance_form_fields['class_cost_' . $shipping_class->term_id] = [
                    'title' => sprintf(
                        /* translators: %s: shipping class name */
                        __('"%s" shipping class cost', 'shipmondo-for-woocommerce'),
                        esc_html($shipping_class->name)
                    ),
                    'type' => 'text',
                    'placeholder' => __('N/A', 'shipmondo-for-woocommerce'),
                    'description' => $cost_desc,
                    'default' => '',
                    'desc_tip' => true,
                    'sanitize_callback' => [$this, 'sanitize_cost']
                ];
            }

            $this->instance_form_fields['no_class_cost'] = [
                'title' => __('No shipping class cost', 'shipmondo-for-woocommerce'),
                'type' => 'text',
                'placeholder' => __('N/A', 'shipmondo-for-woocommerce'),
                'description' => $cost_desc,
                'default' => '',
                'desc_tip' => true,
                'sanitize_callback' => [$this, 'sanitize_cost']
            ];

            $this->instance_form_fields['type'] = [
                'title' => __('Calculation type', 'shipmondo-for-woocommerce'),
                'type' => 'select',
                'class' => 'wc-enhanced-select',
                'default' => 'class',
                'options' => [
                    'class' => __(
                        'Per class: Charge shipping for each shipping class individually',
                        'shipmondo-for-woocommerce'
                    ),
                    'order' => __(
                        'Per order: Charge shipping for the most expensive shipping class',
                        'shipmondo-for-woocommerce'
                    )
                ]
            ];
        }
    }

    protected function evaluate_cost($sum, ?array $args = [])
    {
        include_once WC()->plugin_path() . '/includes/libraries/class-wc-eval-math.php';

        // Allow 3rd parties to process shipping cost arguments
        // NOTE: ignored since it is a false positive
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $args = apply_filters('woocommerce_evaluate_shipping_cost_args', $args, $sum, $this);
        $locale = localeconv();
        $decimals = [wc_get_price_decimal_separator(), $locale['decimal_point'], $locale['mon_decimal_point'], ','];
        $this->fee_cost = $args['cost'];

        // Expand shortcodes
        // https://wp-kama.com/plugin/woocommerce/function/WC_Shipping_Flat_Rate::fee
        add_shortcode('fee', [$this, 'fee']);

        $sum = do_shortcode(str_replace(['[qty]', '[cost]'], [$args['qty'], $args['cost']], $sum));

        remove_shortcode('fee');

        // Remove whitespace from string
        $sum = preg_replace('/\s+/', '', $sum);

        // Remove locale from string
        $sum = str_replace($decimals, '.', $sum);

        // Trim invalid start/end characters
        $sum = rtrim(ltrim($sum, "\t\n\r\0\x0B+*/"), "\t\n\r\0\x0B+-*/");

        // Do the math
        return $sum ? \WC_Eval_Math::evaluate($sum) : 0;
    }

    /**
     * Work out fee (shortcode).
     *
     * @param array $atts
     */
    public function fee($atts)
    {
        $atts = shortcode_atts(
            [
                'percent' => '',
                'min_fee' => '',
                'max_fee' => ''
            ],
            $atts,
            'fee'
        );

        $calculated_fee = 0;

        if ($atts['percent']) {
            $calculated_fee = $this->fee_cost * (floatval($atts['percent']) / 100);
        }

        if ($atts['min_fee'] && $calculated_fee < $atts['min_fee']) {
            $calculated_fee = $atts['min_fee'];
        }

        if ($atts['max_fee'] && $calculated_fee > $atts['max_fee']) {
            $calculated_fee = $atts['max_fee'];
        }

        return $calculated_fee;
    }

    /**
     * Set shipping rates
     *
     * @param array $package
     */
    public function calculate_shipping($package = []): void
    {
        // Register the rate
        if ($this->should_show_shipping_method()) {
            if ($this->eligibleFreeShipping($package)) {
                $rateData = [
                    'label' =>
                        $this->title
                        . ' '
                        . apply_filters('shipmondo_free_label', __('(free)', 'shipmondo-for-woocommerce')),
                    'cost' => 0,
                    'id' => $this->get_rate_id(),
                    'package' => $package
                ];
            } else {
                $rateData = [
                    'label' => $this->title,
                    'cost' => $this->getShippingPrice($package),
                    'id' => $this->get_rate_id(),
                    'package' => $package
                ];
                $rateData = $this->add_class_costs($package, $rateData);
            }

            $rateData['meta_data'] = [
                'shipping_agent' => $this->getShippingAgent(),
                'product_code' => $this->get_product_code(),
                'service_point_types' => $this->get_service_point_types(),
                'is_service_point_delivery' => $this->isServicePointDelivery(),
                'is_business_delivery' => $this->is_business()
            ];

            $this->add_rate($rateData);
        }
    }

    /**
     * Add shipping class cost
     *
     * @param array $package
     */
    private function add_class_costs($package, array $rate): array
    {
        // Add shipping class costs.
        $shipping_classes = WC()->shipping->get_shipping_classes();

        if (!empty($shipping_classes)) {
            $found_shipping_classes = $this->find_shipping_classes($package);
            $highest_class_cost = 0;

            foreach ($found_shipping_classes as $shipping_class => $products) {
                // Also handles BW compatibility when slugs were used instead of ids.
                $shipping_class_term = get_term_by('slug', $shipping_class, 'product_shipping_class');
                $class_cost_string = $shipping_class_term && $shipping_class_term->term_id
                    ? $this->get_instance_option('class_cost_' . $shipping_class_term->term_id, '')
                    : $this->get_instance_option('no_class_cost', '');

                if ('' === $class_cost_string) {
                    continue;
                }

                $class_cost = $this->evaluate_cost($class_cost_string, [
                    'qty' => array_sum(wp_list_pluck($products, 'quantity')),
                    'cost' => array_sum(wp_list_pluck($products, 'line_total'))
                ]);

                if ('class' === $this->type) {
                    $rate['cost'] += $class_cost;
                } else {
                    $highest_class_cost = $class_cost > $highest_class_cost ? $class_cost : $highest_class_cost;
                }
            }

            if ('order' === $this->type && $highest_class_cost) {
                $rate['cost'] += $highest_class_cost;
            }
        }
        return $rate;
    }

    /**
     * Finds and returns shipping classes and the products with said class.
     *
     * @param mixed $package Package of items from cart.
     */
    public function find_shipping_classes($package)
    {
        $found_shipping_classes = [];

        foreach ($package['contents'] as $item_id => $values) {
            if ($values['data']->needs_shipping()) {
                $found_class = $values['data']->get_shipping_class();

                if (!isset($found_shipping_classes[$found_class])) {
                    $found_shipping_classes[$found_class] = [];
                }

                $found_shipping_classes[$found_class][$item_id] = $values;
            }
        }

        return $found_shipping_classes;
    }

    public function getShippingPrice($package = [])
    {
        $price = $this->get_instance_option('shipping_price', 0);

        if ($this->get_instance_option('differentiated_price_type') == 'Price') {
            $price_classes = get_option('Price_' . $this->instance_id);

            foreach ($price_classes as $price_class) {
                if ($price_class->minimum < $this->getCartTotal() && $this->getCartTotal() <= $price_class->maximum) {
                    $price = $price_class->shipping_price;
                    break;
                }
                if ($price_class->shipping_price > $price) {
                    $price = $price_class->shipping_price;
                }
            }
        } elseif ($this->get_instance_option('differentiated_price_type') == 'Weight') {
            $weight_total = $GLOBALS['woocommerce']->cart->cart_contents_weight;
            $weight_classes = get_option('Weight_' . $this->instance_id);
            $price = 0;

            foreach ($weight_classes as $weight_class) {
                if ($weight_class->minimum < $weight_total && $weight_total <= $weight_class->maximum) {
                    $price = $weight_class->shipping_price;
                    break;
                }
                if ($weight_class->shipping_price > $price) {
                    $price = $weight_class->shipping_price;
                }
            }
        }

        return $this->evaluate_cost($price, [
            'qty' => $this->get_package_item_qty($package),
            'cost' => $package['contents_cost']
        ]);
    }

    /**
     * Get item qty of package
     *
     * @param $package
     */
    public function get_package_item_qty($package)
    {
        $total_quantity = 0;

        foreach ($package['contents'] as $item_id => $values) {
            if ($values['quantity'] > 0 && $values['data']->needs_shipping()) {
                $total_quantity += $values['quantity'];
            }
        }

        return $total_quantity;
    }

    public function should_show_shipping_method(): bool
    {
        if (empty($this->getShippingAgent()) || empty($this->getShippingProduct())) {
            return false;
        }

        if ($this->get_instance_option('hide_shipping_method_if_outside_parameters', 'no') !== 'yes') {
            return true;
        }

        if ($this->get_instance_option('differentiated_price_type') == 'Price') {
            $price_classes = get_option('Price_' . $this->instance_id);

            foreach ($price_classes as $price_class) {
                if ($price_class->minimum < $this->getCartTotal() && $this->getCartTotal() <= $price_class->maximum) {
                    return true;
                }
            }
        } elseif ($this->get_instance_option('differentiated_price_type') == 'Weight') {
            $weight_total = $GLOBALS['woocommerce']->cart->cart_contents_weight;
            $weight_classes = get_option('Weight_' . $this->instance_id);

            foreach ($weight_classes as $weight_class) {
                if ($weight_class->minimum < $weight_total && $weight_total <= $weight_class->maximum) {
                    return true;
                }
            }
        } else {
            return true;
        }

        return false;
    }

    public function getFreeShippingTotal()
    {
        if (is_null($this->free_shipping_total)) {
            $this->free_shipping_total = $this->get_instance_option('free_shipping_total');
        }

        return $this->free_shipping_total;
    }

    public function eligibleFreeShipping($package = [])
    {
        if (
            $this->get_instance_option('enable_free_shipping') === 'Yes'
            && $this->getCartTotal() >= $this->getFreeShippingTotal()
        ) {
            return true;
        }

        if (
            $this->get_instance_option('enable_free_shipping_with_coupon') === 'yes'
            && !empty($package['applied_coupons'])
        ) {
            $woo_version = LegacyController::getWooCommerceVersion();

            foreach ((array) $package['applied_coupons'] as $coupon) {
                $obj = new \WC_Coupon($coupon);

                if ($woo_version < '3.0.0') {
                    return $obj->enable_free_shipping();
                } else {
                    return $obj->get_free_shipping();
                }
            }
        }

        return false;
    }

    public function getCartTotal()
    {
        if (is_null($this->cart_total)) {
            $cart = $GLOBALS['woocommerce']->cart;

            $taxes = LegacyController::checkWooCommerceVersion('3.2.0')
                ? $cart->get_cart_contents_taxes()
                : $cart->taxes;

            if (wc_tax_enabled()) {
                $this->cart_total = $cart->cart_contents_total + array_sum($taxes);
            } elseif (LegacyController::checkWooCommerceVersion('3.2.0')) {
                $this->cart_total = WC()->cart->get_cart_contents_total();
            } else {
                $cart = $GLOBALS['woocommerce']->cart;
                $this->cart_total = $cart->cart_contents_total;
            }

            // WPML Multicurrency support
            if (
                isset($GLOBALS['woocommerce_wpml'])
                && isset($GLOBALS['woocommerce_wpml']->multi_currency)
                && isset($GLOBALS['woocommerce_wpml']->multi_currency->prices)
            ) {
                $this->cart_total = $GLOBALS['woocommerce_wpml']
                    ->multi_currency
                    ->prices
                    ->unconvert_price_amount($this->cart_total);
            }
        }

        return $this->cart_total;
    }

    /**
     * Check if current method is chosen in shipping index
     *
     * @param int $index
     */
    public function isChosenShippingMethod($index = 0): bool
    {
        $chosen_methods = WC()->session->get('chosen_shipping_methods');

        return isset($chosen_methods[$index]) && $chosen_methods[$index] === $this->get_rate_id();
    }

    public function isServicePointDelivery(): bool
    {
        $shipping_product_type = $this->getShippingProduct();

        if (!is_string($shipping_product_type)) {
            return false;
        }

        return in_array($shipping_product_type, ['service_point', 'pickup_point']);
    }

    public function is_business(): bool
    {
        return $this->getShippingProduct() === 'business';
    }

    public function getShippingProduct(): ?string
    {
        $shipping_product = $this->get_instance_option('shipping_product', '');

        if (!is_string($shipping_product)) {
            return null;
        }

        if (strlen($shipping_product) === 0) {
            return null;
        }

        return $shipping_product;
    }

    public function getShippingAgent(): ?string
    {
        $shipping_agent = $this->get_instance_option('shipping_agent', '');

        if ($shipping_agent === null) {
            return null;
        }

        if (!is_string($shipping_agent)) {
            return null;
        }

        if (strlen($shipping_agent) === 0) {
            return null;
        }

        return $shipping_agent;
    }

    public function get_product_code(): ?string
    {
        $value = $this->get_instance_option('product_code', '');

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            return null;
        }

        if (strlen($value) === 0) {
            return null;
        }

        return $value;
    }

    public function get_service_point_types(): array
    {
        $value = $this->get_instance_option('service_point_types', []);

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && strlen($value) > 0) {
            return [$value];
        }

        return [];
    }

    /**
     * @param int $index
     */
    public function display_classic_checkout_service_point_finder($index = 0): void
    {
        if (!is_checkout()) {
            echo
                '<br/><div class="shipping_pickup_cart">'
                . esc_html__('Service point is selected during checkout', 'shipmondo-for-woocommerce')
                    . '</div>'
            ;
            return;
        }

        $customer = WC()->customer;

        $country_code = $customer->get_shipping_country();

        if (is_string($country_code)) {
            $country_code = trim($country_code);
        }

        if (!is_string($country_code) || strlen($country_code) === 0) {
            echo
                '<div class="service-point-selector-error">'
                . esc_html__(
                        'Please enter the shipping address to see available service points',
                        'shipmondo-for-woocommerce'
                    )
                    . '</div>'
            ;
            return;
        }

        $zipcode = $customer->get_shipping_postcode();

        if (is_string($zipcode)) {
            $zipcode = trim($zipcode);
        }

        if (!is_string($zipcode) || strlen($zipcode) === 0) {
            echo
                '<div class="service-point-selector-error">'
                . esc_html__(
                        'Please enter the shipping address to see available service points',
                        'shipmondo-for-woocommerce'
                    )
                    . '</div>'
            ;
            return;
        }

        $city = $customer->get_shipping_city();
        if (is_string($city)) {
            $city = trim($city);
        } else {
            $city = '';
        }

        $address = $customer->get_shipping_address();
        if (is_string($address)) {
            $address = trim($address);
        } else {
            $address = '';
        }

        $product_code = $this->get_product_code();

        if ($product_code === null || !$product_code) {
            echo
                '<div class="service-point-selector-error" data-error="missing_product_code">'
                . esc_html__('No service point available', 'shipmondo-for-woocommerce')
                    . '</div>'
            ;
            return;
        }

        $service_point_types = $this->get_service_point_types();

        $servicePoints = ServicePointService::getServicePoints(
            $product_code,
            $service_point_types,
            $country_code,
            $zipcode,
            $city,
            $address
        );

        if (is_wp_error($servicePoints)) {
            echo
                '<div class="service-point-selector-error" data-error="wp_error">'
                . esc_html__('No service point available', 'shipmondo-for-woocommerce')
                    . '</div>'
            ;
            return;
        }

        if (empty($servicePoints)) {
            echo
                '<div class="service-point-selector-error">'
                . esc_html__('No service point available', 'shipmondo-for-woocommerce')
                    . '</div>'
            ;
            return;
        }

        // Get selection type
        $option = SettingsController::getSelectionType();

        // current selected service point
        $selectedServicePoint = ServicePointsController::getCurrentSelection(null, $this->getShippingAgent(), $index);

        if (
            !empty($selectedServicePoint)
            && in_array($selectedServicePoint['id'], array_column($servicePoints, 'id'))
        ) {
            $selectedServicePoint = $servicePoints[array_search($selectedServicePoint['id'], array_column(
                $servicePoints,
                'id'
            ))];
        } else {
            $selectedServicePoint = $servicePoints[0];

            ServicePointService::setSelectedServicePointSession(
                $this->getShippingAgent(),
                $index,
                $selectedServicePoint
            );
        }

        Plugin::getTemplate('service-point-selection.' . $option . '.selection-button', [
            'shippingMethod' => $this,
            'index' => $index,
            'selectedServicePoint' => $selectedServicePoint,
            'servicePoints' => $servicePoints
        ]);
    }

    private function product_code_options(?string $carrier_code): array
    {
        if (!is_string($carrier_code) || strlen($carrier_code) === 0) {
            return [];
        }

        if (!SettingsController::isFrontendKeyValid(false)) {
            return [];
        }

        $shipping_product_request = ShipmondoApiService::fetch_shipping_products($carrier_code);

        if (is_wp_error($shipping_product_request)) {
            return [];
        }

        if (wp_remote_retrieve_response_code($shipping_product_request) !== 200) {
            return [];
        }

        $response_body = wp_remote_retrieve_body($shipping_product_request);

        $products = json_decode($response_body);

        if ($products === null) {
            return [];
        }

        if (!is_array($products)) {
            return [];
        }

        $output = [];

        $products = ShipmondoApiService::sort_shipping_products($products);

        foreach ($products as $product) {
            $output[$product->product_code] = $product->name;
        }

        return $output;
    }

    private function service_point_type_options(?string $product_code): array
    {
        if (!is_string($product_code) || strlen($product_code) === 0) {
            return [];
        }

        $receiver_country_code = $this->country_code;

        if ($receiver_country_code === null) {
            return [];
        }

        $service_point_type_request = ShipmondoApiService::fetch_service_point_types(
            $product_code,
            $receiver_country_code
        );

        if (is_wp_error($service_point_type_request)) {
            return [];
        }

        $response_body = wp_remote_retrieve_body($service_point_type_request);

        if (wp_remote_retrieve_response_code($service_point_type_request) !== 200) {
            return [];
        }

        $service_point_types = json_decode($response_body);

        if ($service_point_types === null) {
            return [];
        }

        if (!is_array($service_point_types)) {
            return [];
        }

        $output = [];

        $service_point_types = ShipmondoApiService::sort_service_point_types($service_point_types);

        foreach ($service_point_types as $sp_type) {
            $output[$sp_type->code] = $sp_type->name;
        }

        return $output;
    }

    private function get_shipping_zone(): ?\WC_Shipping_Zone
    {
        $zone = \WC_Shipping_Zones::get_zone_by('instance_id', $this->instance_id);

        if (is_bool($zone)) {
            return null;
        }

        return $zone;
    }

    public function process_admin_options()
    {
        $post_data = $this->get_post_data();

        $selected_shipping_agent = isset($post_data['woocommerce_shipmondo_shipping_agent'])
            ? (string) $post_data['woocommerce_shipmondo_shipping_agent']
            : null;

        $this->instance_form_fields['product_code']['options'] = $selected_shipping_agent
            ? $this->product_code_options($selected_shipping_agent)
            : [];

        $selected_shipping_product = isset($post_data['woocommerce_shipmondo_product_code'])
            ? (string) $post_data['woocommerce_shipmondo_product_code']
            : null;

        $this->instance_form_fields['service_point_types']['options'] = $selected_shipping_product
            ? $this->service_point_type_options($selected_shipping_product)
            : [];

        return parent::process_admin_options();
    }

    private function fetch_carriers(): array
    {
        $api_response = ShipmondoApiService::fetch_carriers($this->country_code);

        if (is_wp_error($api_response)) {
            return [];
        }

        if (wp_remote_retrieve_response_code($api_response) >= 400) {
            return [];
        }

        $body = wp_remote_retrieve_body($api_response);

        $parsed_body = json_decode($body);

        if (!is_array($parsed_body)) {
            return [];
        }

        return ShipmondoApiService::sort_carriers($parsed_body);
    }
}
