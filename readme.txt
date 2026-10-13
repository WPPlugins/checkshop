=== CheckShop ===
Contributors: checkshop
Tags: trust badge, trust mark, reviews, review invitations, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the free CheckShop trust mark on your WooCommerce store and invite customers to review your shop after completed orders.

== Description ==

[CheckShop](https://checkshop.eu) checks online shops so buyers can see whether a shop is safe to buy from. Every shop gets a public profile with a score. CheckShop runs 25 checks in four groups: who is behind the shop, safety, buying and returns, and technical details. It looks up the VAT number in the EU VIES register and asks Google Web Risk about malware and phishing. Every shop is checked again each week.

This plugin brings that profile to your WooCommerce store.

= Trust mark, free for every shop =

* Shows your CheckShop trust mark with your score and reviews. It links to your profile on checkshop.eu.
* Works with only your shop's domain. You do not need an account or an API key for it.
* Floating in a corner of the page, below the checkout form, or wherever you place it with the "CheckShop trust mark" block, the widget or the `[checkshop_badge]` shortcode.
* Works with the classic checkout and the block checkout.
* Uses the official CheckShop badge script, so the mark always shows your current score.

On the Free plan CheckShop shows the default card. With a paid plan (Starter and up) the style, size and dark theme you choose in the settings are applied too.

= Review invitations =

* After an order is completed, CheckShop e-mails the customer a link to review your shop.
* Choose how many days to wait, from 0 to 30.
* Each order shows whether the invitation is scheduled, sent or refused, with the reason CheckShop gave.
* A "Send invitation now" button on the order screen.

Review invitations are included from the Starter plan (25 a month) and are unlimited from Pro. This plugin sends them with your shop's API key, and API access comes with the Pro plan and up. CheckShop's server decides what your plan allows; if it refuses an invitation, the plugin shows its answer on the order.

= Plans =

All prices are per month, excluding VAT.

* Free: public profile, score, basic trust mark, latest-reviews widget, dashboard and the weekly check.
* Starter, €4.99: badge designer (styles, sizes, dark theme), 25 review invitations a month.
* Pro, €9.99: everything in Starter, unlimited review invitations, WooCommerce and Shopify integration (invitations from your orders), API.
* Business, €24.99: up to 5 domains, review import, white-label badge, priority support.
* Enterprise, €49.99.

See [checkshop.eu/pricing](https://checkshop.eu/pricing) for the current plans.

= Privacy =

* Adds suggested text to your privacy policy (Settings > Privacy).
* Registers a personal data exporter and eraser for the invitation details stored on orders.
* See "External services" below for exactly what is sent to CheckShop.

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "CheckShop" and click Install, then Activate. WooCommerce must be active.
2. Go to WooCommerce > Settings > CheckShop.
3. Check the shop domain. By default the plugin uses your site's own domain; change it if your shop is listed on CheckShop under a different domain.
4. Choose where the trust mark shows. Save.
5. For review invitations: paste your API key from your [CheckShop dashboard](https://checkshop.eu/dashboard/badge), turn on "Send invitations", choose the number of days to wait and save. Click "Check connection" to test the key.

To place the trust mark yourself, add the "CheckShop trust mark" block, the "CheckShop trust mark" widget, or the `[checkshop_badge]` shortcode.

== Frequently Asked Questions ==

= Do I need a CheckShop account or API key for the trust mark? =

No. The trust mark only needs your shop's domain. You can claim your free profile on [checkshop.eu](https://checkshop.eu/claim) to manage it, reply to reviews and see your checks.

= What is the API key for? =

Only for review invitations. The plugin sends it with each invitation and with "Check connection". API access is part of the Pro plan and up.

= Why does the trust mark not show? =

The mark only shows for a domain that CheckShop knows. Check that the shop domain in the settings is the one on your CheckShop profile. On a local or staging site, enter your live shop's domain.

= Why does my trust mark look like the default card? =

On the Free plan CheckShop always shows the default card. Styles, sizes and the dark theme are part of the badge designer on the Starter plan and up.

= Can I show different styles in different places? =

No. One style, size and theme applies to every placement on the page.

= An order says "Invitation not sent". What now? =

The box on the order shows the reason CheckShop gave, for example that your plan does not include API access or that the monthly limit is reached. Fix the cause and click "Send invitation now".

= Does the plugin send the same customer more than one invitation? =

The plugin sends one invitation per order. CheckShop also skips customers or orders it already invited.

= What happens when I delete the plugin? =

Its settings are removed and pending invitations are cancelled. Order notes and the invitation status on existing orders stay, as part of the order history.

== External services ==

This plugin connects to CheckShop (checkshop.eu), run by the makers of this plugin, in two ways.

1. Trust mark. On pages that show the trust mark, the visitor's browser loads the script https://checkshop.eu/badge/v1/loader.js and then fetches the public badge data (name, score, review count and rating) for your shop's domain from https://checkshop.eu/api/v1/badge/{your-domain}. This happens on every page view where the mark is shown, so the score is always current. What is sent: your shop's domain, plus what any browser sends when it loads a file from another website (the visitor's IP address, browser user agent and the page address as referrer). No order or customer data is sent. Turn off the floating mark and the checkout mark, and do not use the block, widget or shortcode, to stop these requests.

2. Review invitations. Only when "Send invitations" is on and an API key is entered: for each completed order, after the delay you choose (or when you click "Send invitation now"), your WordPress site sends the customer's name, e-mail address and order number, with your API key, to https://checkshop.eu/api/v1/invitations. CheckShop uses them to e-mail the customer a link to review your shop. When you click "Check connection", your site sends your API key to https://checkshop.eu/api/v1/verify to see which shop and plan it belongs to.

CheckShop terms of service: https://checkshop.eu/terms
CheckShop privacy policy: https://checkshop.eu/privacy

== Screenshots ==

1. The settings page under WooCommerce > Settings > CheckShop.
2. The CheckShop trust mark on a storefront.
3. The CheckShop trust mark on the checkout page.
4. The review invitation status on an order.

== Changelog ==

= 1.1.1 =
* Admin notices now only appear on the screen where you can act on them.

= 1.1.0 =
* Renamed to "CheckShop" for the WordPress.org plugin directory.
* Every placement now uses the official CheckShop badge script. The old floating mark loaded a page that no longer exists, and the inline marks used an outdated design.
* The trust mark works with only your shop's domain, without an API key. The domain defaults to your site's own domain.
* New settings for style, size, theme and corner of the trust mark.
* New "CheckShop trust mark" block in the block inserter.
* The checkout mark now also shows on the block checkout and stays in place when the classic checkout refreshes.
* Review invitations use the CheckShop invitations API and are scheduled with Action Scheduler. The plugin shows CheckShop's own answer when an invitation is refused.
* On new installs, review invitations are off until you turn them on.
* "Check connection" shows the shop and plan the API key belongs to.
* Deleting the plugin removes its settings.
* Removed the "Write a review" box on the customer's order page; CheckShop e-mails the review link.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Fixes the trust mark, which did not show in 1.0.0. Check WooCommerce > Settings > CheckShop after updating.
