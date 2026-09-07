=== Shipmondo for WooCommerce ===

Plugin URI: https://shipmondo.com
Tags: shipmondo, shipping, pakkeshop, fragt, pakkelabels
Requires at least: 6.4
Requires PHP: 7.3
Tested up to: 7.1
Stable tag: 1.0.8
License: GPLv2
Contributors: shipmondo

Shipmondo for WooCommerce - Provide pick-up points in checkout and manage shipping easily


== Description ==

https://www.youtube.com/watch?v=jLjlPbCr-WI

**Important**: If you are migrating from our legacy plugin you should follow the migration guide found at [https://help.shipmondo.com/en/articles/13514947-woocommerce-migration-guide-to-the-new-delivery-checkout](https://help.shipmondo.com/en/articles/13514947-woocommerce-migration-guide-to-the-new-delivery-checkout).

Offer different delivery options in your checkout and handle your freight booking efficiently.

Take your shipping to the next level. Let your customers choose a specific pick-up point from a list of the closest ones based on postcode. Set up shipping rules and delivery methods based on order amount, order weight, zip codes or number of items.

Let your customers decide where, when, and how they want their parcel to be delivered. With Shipmondo Delivery Checkout you can, among other things, fix the shipping price according to different variables, offer free delivery, and let your customers choose between several carriers. You can also offer Click and Collect, and let your customers collect their orders at your doorstep.

Create a free integration with Shipmondo, and get a complete and automated flow to handle shipping and orders. Manage your orders, shipping, and customs frictionlessly in a setup, where you can mass-create shipments and print shipping labels efficiently.

= Functions =

* Access to multiple carriers in one plugin
* A list of nearest pick-up points
* Google Maps map of nearest delivery locations
* Delivery locations in several countries including: Denmark, Norway, Sweden, Finland, the Netherlands, Germany, Belgium and Luxembourg
* Shipping information stored on the order
* Complete order, customs, and freight solutions. Minimize time per order
* Supports multi-site stores
* Supports free shipping when using coupons
* Option to offer a "free shipping for orders over x-order amount." function
* Option to set the shipping price based on the total weight/price/number of items in the shopping cart
* Offer local pick-up, Click and Collect

= Supported Carriers for Parcel-shop Collection =

* Bring
* dao
* GLS
* PostNord
* DHL
* DB Schenker
* UPS
* bpost
* Posti
* PostNL
* Packeta
* DSV
* helthjem
* Link Logistics
* Budbee
* Blue Water Shipping
* Danske Fragtmænd
* Other

= All Supported Carriers =

Airmee, Best Transport, Bring, Brink Transport, bPost, Budbee, Burd, DASCHER, Danske Fragtmænd, dao, Deutsche Post, DHL, Doorhub, DPD, DSV, Early Bird, FedEx, FREJA, GLS, helthjem, PostNord, Posti, PostNL, Swipbox, TNT, UPS, Xpressen, B2C Europe, Blue Water Shipping, Interfjord, GEODIS, United Broker, NTG and many more…
See all: [https://shipmondo.com/carriers/](https://shipmondo.com/carriers/)


== Frequently Asked Questions ==

= What does Shipmondo cost? =

Shipmondo Delivery Checkout is a free plugin that you can utilize, when you book freight through Shipmondo. You only pay for your actual consumption. Create a free account and follow the instructions under Installation.

Read more about our prices here: [https://shipmondo.com/pricing/](https://shipmondo.com/pricing/)

= Can I buy freight through Shipmondo? =

Yes, with a Shipmondo account, you get access to freight booking across our cooperating carriers at attractive prices. Create a free account and book your first shipment.

Have you negotiated your own shipping agreements? Then, you can easily have them activated on your free account and gather all of your freight booking together on one platform.
See all of our supported carriers: [https://shipmondo.com/carriers/](https://shipmondo.com/carriers/)

= What is Shipmondo? =

Shipmondo is a complete shipping solution and e-commerce tool. You can manage your orders, freight, customs, and returns efficiently from one solution. Provide good customer experiences at the checkout of your webshop and keep your customers informed with personalized messages, including tracking information.
Pick and pack your orders efficiently, withdraw payments, and complete orders in one frictionless workflow. Setup a Return Portal and manage return orders and refunds efficiently.

Read more about Shipmondo: [https://shipmondo.com/](https://shipmondo.com/)

== Installation ==

Getting started with Shipmondo and setting up the delivery checkout.

You just need to create a free account at [https://shipmondo.com](https://shipmondo.com), in order to be able to use Shipmondo’s services.

(Danish installation guide: [https://help.shipmondo.com/en/articles/2032087-woocommerce-shipping-module-setup](https://help.shipmondo.com/en/articles/2032087-woocommerce-shipping-module-setup))

*   Install and activate this plugin.
*   To set up your Shipmondo-account, go to settings and then API, where you can generate your Delivery Checkout key.
*   Go to [https://developers.google.com/maps/documentation/javascript/get-api-key](https://developers.google.com/maps/documentation/javascript/get-api-key) and get a free Google Maps API key.
*   Go back to your WordPress-admin, then WooCommerce and then finally to Shipmondo settings and then insert your Delivery Checkout key and Google Maps API key from the step 2) and 3).
*   To set up shipping zones and methods, go to WooCommerce Settings.
        a. For WooCommerce 2.5.x > go to Settings and set up your Shipping Methods there.
        b. For WooCommerce 2.6.x > go to Settings, then Shipping and set up Shipping Zones and Shipping Methods according to your needs there.
*   Your customer's choice of shipping method and service point will be saved on the order under Shipping Details.

Remember to set up the integration with Shipmondo, so you can create shipping labels with all the information from each order.

Follow this step by step guide to set up your integration here [https://help.shipmondo.com/en/articles/2027780-woocommerce-webshop-integration-setup](https://help.shipmondo.com/en/articles/2027780-woocommerce-webshop-integration-setup)


== Screenshots ==

1. Ship with multiple carriers in one app: PostNord, Bring, DB Schenker, DHL, UPS, etc.
2. Gather all your shipping agreements or use ours. No subscription.
3. Manage orders and customs efficiently: Pick, pack, print and send
4. Determine shipping price based on order amount, order weight or number of items
5. Let your customers choose service point and parcelshop in checkout
6. Make returns and refunds easy with Shipmondo Return Portal
7. Design and send personal SMS and emails during order management


== Third-Party / External Services ==

This plugin relies on the following third-party services to function correctly. By using this plugin, data may be transmitted to these services as described below.

=== Shipmondo Public API ===

==== What the service is and what it is used for ====

Shipmondo provides a public API that is used to retrieve nearby carrier service points (e.g. pickup points) based on the customer’s address during checkout.

==== What data is sent and when ====

When a customer enters their address at checkout, the address information (such as street, postal code, city, and country) is sent to Shipmondo’s public API. This request is made in real time to determine the nearest available carrier service points.

==== Why the data is sent ====

The data is required to calculate and display relevant carrier service points for the customer, allowing them to select a suitable pickup location.

==== Service terms and privacy policy ====

* Terms of Service: [https://shipmondo.com/security/terms/](https://shipmondo.com/security/terms/)
* Privacy Policy: [https://shipmondo.com/security/privacy-policy/](https://shipmondo.com/security/privacy-policy/)

=== Google Maps API ===

==== What the service is and what it is used for ====

Google Maps API is used to display the carrier service points returned from Shipmondo on an interactive map.

==== What data is sent and when ====

When the service points are displayed on the map, location data (such as geographic coordinates of service points) is sent to Google Maps API. Depending on the browser and configuration, Google may also collect technical data such as IP address.

==== Why the data is sent ====

The data is necessary to visually present service point locations on a map, improving usability and helping customers choose a pickup point.

==== Service terms and privacy policy ====

* Google Maps Platform Terms of Service: [https://developers.google.com/maps/terms](https://developers.google.com/maps/terms)
* Google Privacy Policy: [https://policies.google.com/privacy](https://policies.google.com/privacy)


== Changelog ==

= 1.0.8 =
* Various minor bug fixes.

= 1.0.7 =
* Test plugin with WooCommerce version 11.0.
* Test plugin with Wordpress version 7.1.

= 1.0.6 =
* Test plugin with Wordpress version 7.0.
* Test plugin with WooCommerce version 10.9.
* Change minimum Wordpress version to 6.4.
* Fixed an issue where service point validation wasn't cleared correctly when using local pickup.

= 1.0.5 =
* Cache external API calls using Wordpress Object Cache.

= 1.0.4 =
* Carrier options are now sorted in settings.

= 1.0.3 =
* Various minor bug fixes.

= 1.0.2 =
* Support postcode and state in shipping zones.

= 1.0.1 =
* Fixed a bug that occurred when no service point types were found.

= 1.0.0 =
* Implement support for service point types.
