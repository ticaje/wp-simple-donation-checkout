=== Simple Donation Checkout ===
Contributors: hblateral
Tags: donations, woocommerce, nonprofit, stripe, fundraising
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A complete donation checkout page for WordPress with WooCommerce integration. Accept one-time donations via Stripe and Bank Transfer.

== Description ==

Simple Donation Checkout provides a streamlined, user-friendly donation experience for your WordPress website. Built on top of WooCommerce, it creates a dedicated donation page with its own registry, completely independent from WooCommerce orders.

Perfect for NGOs, nonprofits, churches, foundations, and any organization that needs to accept donations online.

= Free Features =

* **One-time donations** - Accept single donations of any amount
* **Stripe payments** - Credit and debit card payments via Stripe
* **Bank Transfer (BACS)** - Manual bank transfers with automated instructions
* **Custom amounts** - Donors can enter any donation amount
* **Dedicated donation registry** - Track donations separately from WooCommerce orders
* **Professional emails** - Automatic confirmation emails to donors
* **Modern donation form** - Clean, responsive design that works on all devices
* **Automatic page creation** - Donation page created automatically at `/donation/`
* **WooCommerce HPOS compatible** - Works with High-Performance Order Storage

= Pro Features =

Unlock the full potential of your donation system with [Simple Donation Checkout Pro](https://hblateral.com/simple-donation-checkout-pro/):

* **Recurring donations** - Monthly, quarterly, biannual, and annual subscriptions
* **SEPA Direct Debit** - Accept European bank mandate payments
* **Redsys integration** - Spanish payment gateway for cards
* **Bizum payments** - Popular Spanish mobile payment method
* **Tax deduction certificates** - Generate tax certificates for donors
* **Subscription management** - Full dashboard to manage recurring donations
* **Spanish document validation** - Validate DNI, NIE, and NIF documents
* **Priority support** - Direct email support

= How It Works =

**For Donors:**

1. Visit your donation page (`/donation/`)
2. Select or enter a donation amount
3. Fill in their details (name, email)
4. Choose payment method (Stripe or Bank Transfer)
5. Complete the donation
6. Receive confirmation email

**For Administrators:**

1. View all donations in Donations → All Donations
2. Each donation is recorded independently from WooCommerce orders
3. Export donation data for reporting
4. (Pro) Manage recurring subscriptions

= Requirements =

* WordPress 6.0 or higher
* WooCommerce 4.0 or higher
* PHP 7.4 or higher
* [WooCommerce Stripe Gateway](https://wordpress.org/plugins/woocommerce-gateway-stripe/) (for Stripe payments)

== Installation ==

= Automatic Installation =

1. Go to Plugins → Add New in your WordPress admin
2. Search for "Simple Donation Checkout"
3. Click "Install Now" and then "Activate"
4. Done! Your donation page is ready at `/donation/`

= Manual Installation =

1. Download the plugin ZIP file
2. Go to Plugins → Add New → Upload Plugin
3. Choose the ZIP file and click "Install Now"
4. Activate the plugin

= Quick Start =

1. **Activate the plugin** - A donation page is automatically created at `/donation/`
2. **Configure Stripe** (recommended):
   * Install [WooCommerce Stripe Gateway](https://wordpress.org/plugins/woocommerce-gateway-stripe/)
   * Go to WooCommerce → Settings → Payments → Stripe
   * Enter your API keys and save
3. **Configure Bank Transfer** (optional):
   * Go to WooCommerce → Settings → Payments → Direct bank transfer
   * Add your bank account details (IBAN, BIC, etc.)
4. **Start accepting donations!**

== Frequently Asked Questions ==

= Do I need WooCommerce? =

Yes, WooCommerce is required for payment processing. The plugin uses WooCommerce's payment gateway infrastructure while maintaining a separate donation registry.

= Can I customize the donation amounts? =

Yes, donors can enter any custom amount. The form also shows suggested amounts for quick selection.

= Where are donations stored? =

Donations are stored in a dedicated database table, separate from WooCommerce orders. This provides cleaner reporting and easier donation management.

= Can I accept recurring donations? =

Recurring donations (monthly, quarterly, biannual, annual) are available in the [Pro version](https://hblateral.com/simple-donation-checkout-pro/). The free version supports one-time donations only.

= Which payment methods are supported? =

**Free version:** Stripe (credit/debit cards), Bank Transfer (BACS)

**Pro version:** Stripe, Bank Transfer, SEPA Direct Debit, Redsys, Bizum

= What happens when someone donates via Bank Transfer? =

The donor receives an email with your bank account details and instructions. When you receive the transfer, mark the WooCommerce order as "Completed" and a confirmation email is sent automatically.

= Is the plugin translation-ready? =

Yes! The plugin is fully translatable and includes Spanish translations.

= Is it GDPR compliant? =

The plugin stores only necessary donor information. You're responsible for adding appropriate privacy policies and consent mechanisms for your jurisdiction.

= Can I use this for my nonprofit? =

Absolutely! Simple Donation Checkout is perfect for NGOs, nonprofits, churches, foundations, charities, and any organization accepting donations.

== Screenshots ==

1. Donation form - Clean, modern interface for donors
2. Payment method selection - Easy choice between Stripe and Bank Transfer
3. Admin donations list - View and manage all donations
4. Donation details - Complete information for each donation
5. (Pro) Subscription management - Manage recurring donations

== Changelog ==

= 1.0.0 =
* Initial release
* One-time donations with Stripe and Bank Transfer (BACS)
* Dedicated donation registry independent from WooCommerce orders
* Professional email notifications for donors
* Automatic donation page creation
* Modern, responsive donation form
* WooCommerce HPOS compatibility
* Spanish translations included

== Upgrade Notice ==

= 1.0.0 =
Initial release of Simple Donation Checkout. Start accepting donations today!

== Privacy Policy ==

Simple Donation Checkout stores donor information (name, email, donation amount, payment method) in your WordPress database. This data is used solely for donation processing and record-keeping.

The plugin does not send any donor data to external services except for payment processing through your configured payment gateways (Stripe, etc.).

For more information, see our [Privacy Policy](https://hblateral.com/privacy-policy/).

== Support ==

* **Documentation:** [https://hblateral.com/docs/simple-donation-checkout](https://hblateral.com/docs/simple-donation-checkout)
* **Support Forum:** Use the [WordPress.org support forum](https://wordpress.org/support/plugin/simple-donation-checkout/)
* **Pro Support:** [support@hblateral.com](mailto:support@hblateral.com)

== Upgrade to Pro ==

Need recurring donations, more payment methods, or tax deduction support?

[Get Simple Donation Checkout Pro](https://hblateral.com/simple-donation-checkout-pro/)

* Recurring donations (monthly, quarterly, biannual, annual)
* SEPA Direct Debit payments
* Redsys payment gateway
* Bizum mobile payments
* Tax deduction certificates
* Subscription management dashboard
* Spanish document validation (DNI/NIE/NIF)
* Priority email support

== Credits ==

Developed with care by [Hb Lateral](https://hblateral.com)
