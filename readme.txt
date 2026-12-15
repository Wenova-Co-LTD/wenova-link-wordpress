=== Wenova Link ===
Contributors: TBD_WORDPRESS_ORG_USERNAME
Tags: sms, otp, wenova, laos, notifications
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress to Wenova Link and send real SMS from the admin settings screen.

== Description ==

Wenova Link lets a site administrator store a Wenova Link API token and Sender ID, then send a real SMS to one recipient from **Settings → Wenova Link**.

This plugin is a free WordPress connector. SMS delivery is provided by the Wenova Link service and uses your Wenova Link package. Sending SMS from this screen charges or consumes your Wenova Link package according to your Wenova Link account.

Features:

* Save an API Key / Token without exposing it again in HTML or JavaScript
* Configure the Sender ID approved for your account
* Send one SMS at a time with Lao, Thai, or English text
* Server-side HTTPS requests to Wenova Link with SSL verification
* Clear success, rejection, and unconfirmed-result messages

Important:

* Saving settings does **not** verify that your API Key works
* A successful gateway response does **not** by itself prove handset delivery
* Example Sender IDs such as `WNV-OTP` are samples and may not be authorized for every account

== Installation ==

1. Upload the `wenova-link` folder to `/wp-content/plugins/`, or upload the ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate **Wenova Link** through the **Plugins** screen.
3. Go to **Settings → Wenova Link**.
4. Enter your Wenova Link API Key / Token and the Sender ID approved for your account.
5. Click **Save Settings**.
6. Enter a recipient number and message, then click **Send SMS**.

== Frequently Asked Questions ==

= Does this plugin send a real SMS? =

Yes. The Send SMS screen sends a real message through Wenova Link and uses your Wenova Link package.

= Is the WordPress plugin free? =

The plugin itself is free to install. Wenova Link SMS service usage is billed or deducted by Wenova Link according to your account and package.

= Where do I get an API Key and Sender ID? =

From your Wenova Link dashboard / account. Use only a Sender ID that your account is allowed to send with.

= What phone number format is required? =

Enter the number as 10 digits starting with `20`, for example `2012345678`. Do not add `+856` or rewrite the number unless Wenova Link documentation for your account says otherwise.

= Why was my message rejected for containing a link? =

Wenova Link does not allow links in SMS messages. Remove URLs and domain-like text before sending.

= Does saving settings prove my API Key works? =

No. Saving only stores the values on your WordPress site. A working key is confirmed only when a send request is accepted by Wenova Link.


= Does this plugin support Multisite? =

Version 1.0.0 is intended for **single-site** WordPress installs. Network/Multisite activation and cross-site Token isolation have not been certified for this release. Use one site install per WordPress site.

= Will refreshing the page after Send SMS send another message? =

No. The plugin uses a one-time request id and a redirect after POST so a browser refresh does not resubmit the send.

== Screenshots ==

No screenshots are bundled in 1.0.0 yet.

== Changelog ==

= 1.0.0 =
* Initial release: connection settings, secure API key storage, and real SMS sending via Wenova Link.

== Upgrade Notice ==

= 1.0.0 =
Initial release.

== External Services ==

This plugin connects to the **Wenova Link** SMS service operated by WENOVA CO., LTD.

* The plugin is free to install. SMS sending requires a Wenova Link account, API token, and a usable SMS package. SMS usage may incur charges according to Wenova Link.
* When an administrator clicks **Send SMS**, the plugin sends an HTTPS POST request from the WordPress server to `https://apimicroservices.wenova.fun/sms/package`.
* The request body includes: Sender ID (`header`), recipient phone number (`phoneNumber`), message text (`message`), API token (`token`), and `usePackage` set to `true`.
* No SMS request is made on plugin activation or when merely opening the settings page.
* Terms of Service URL: **PENDING — owner must supply a public Wenova Link / WENOVA CO., LTD. Terms URL.** Paths such as https://wenovalink.com/terms currently serve the marketing SPA homepage, not a Terms document (verified 2026-12-15).
* Privacy Policy URL: **PENDING — owner must supply a public Wenova Link / WENOVA CO., LTD. Privacy Policy URL.** Paths such as https://wenovalink.com/privacy currently serve the marketing SPA homepage, not a Privacy document (verified 2026-12-15). Do not use unrelated domains (for example wenova.io or wenova.jp) unless WENOVA CO., LTD. confirms they govern this SMS service.

Service homepage: https://wenovalink.com
