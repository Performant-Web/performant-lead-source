=== Performant Lead Source ===
Contributors: performantweb
Tags: utm, lead source, form, attribution, campaign
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the campaign, referrer and first page to the form entry a visitor sends. Sets no cookie, and the plugin stores nothing on the server of its own.

== Description ==

Performant Lead Source puts the campaign that brought a visitor into their form entry. Use it to see which campaign sent each lead, in the entry and in the notification email.

It adds five campaign tags from the address the visitor arrived on (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term` and `utm_content`), the referrer's host when the visitor came from another site, and the first page's path without its query string.

It works with Contact Form 7 and Fluent Forms. You add hidden fields with the names listed under Installation; the plugin fills them.

The plugin keeps its promises:

* It sets no cookie.
* It stores nothing about a visitor on the server, apart from the form entry the visitor chooses to send.
* It makes no request to any other site, and sends no telemetry.
* Its script loads only on pages that have a supported form with one of its fields.

Not in version 0.1: tags on a page with no form, pop-ups added to the page after it loads, and first or last touch attribution.

== Installation ==

1. Upload the plugin zip under Plugins > Add New > Upload Plugin, and activate it.
2. Add hidden fields to each form, with these exact names:
   * `utm_source`
   * `utm_medium`
   * `utm_campaign`
   * `utm_term`
   * `utm_content`
   * `perflead_referrer`
   * `perflead_first_page`
3. Send a test entry from a link with campaign tags, and check the entry.

Optional: add a hidden field named `gclid` to keep the Google Ads click id from the address in the entry.

Contact Form 7: add the hidden fields in the form editor, for example `[hidden utm_source]`. To show the value in the email, put the mail tag `[utm_source]` in the message body.

Fluent Forms: add a Hidden field for each name, with that name as the field name. To show the value in the notification, copy the field's smartcode from the notification editor into the message.

== Frequently Asked Questions ==

= Does it set a cookie? =

No, never.

= Do I need consent? =

The plugin never sets a cookie. Without a consent tool, the tags live in memory for one page view and in the form's hidden fields only. When the WP Consent API is active with a consent type set, the plugin keeps the tags in the visitor's browser for the browser tab's session, and only after the visitor gives statistics consent. A site with the WP Consent API but no consent banner keeps nothing in the browser.

You are responsible for your privacy notice and your consent tool. This plugin makes no compliance claim.

= Why is the campaign empty? =

Usually one of these:

* The visitor arrived on a page without the form. The script loads only on pages with a supported form that has one of the plugin's fields.
* Consent was not given, when a consent tool is active.
* The field name is not exact. Check the names under Installation.

= Can it capture the Google Ads click id (gclid)? =

Yes, but only when the form has a field named `gclid`: a hidden field in Contact Form 7 or Fluent Forms, or, in WPForms, a Single Line Text field with `perflead-gclid` in its CSS Classes. It follows the same rules as the campaign tags: no cookie, and nothing is sent anywhere.

= Does it work with page caching? =

Yes. The values are filled in the browser, so a cached page works the same way.

= Does it work with forms in pop-ups? =

Not when the form is added after the page loads. Version 0.1 handles forms that are on the page when it loads.

= Can I add my own field names or change the length limit? =

Yes. Use the `perflead_field_names` filter to add field names, and the `perflead_max_length` filter to change the length limit. Each takes one line of code in your theme or a small plugin.

== Privacy ==

Performant Lead Source stores no personal data on the server. It captures the campaign tags, the Google Ads click id (`gclid`) when the form has a field for it, the referrer's host and the first page's path. These go into the form entry that the visitor sends, and from there the form plugin decides what is kept. Contact Form 7 and WPForms Lite keep no entries, so the values are only in the notification email. Fluent Forms keeps its entries on the site, and WordPress's Export Personal Data and Erase Personal Data tools do not include them.

After statistics consent, when the WP Consent API is active, the tags are also kept in the visitor's browser for the tab session.

This plugin makes no requests to other sites. It sets no cookie.

Suggested privacy policy text is added to the Privacy Policy page under Settings > Privacy.

== Changelog ==

= 0.1.0 =
* First release.
* Adds the campaign tags (utm_source, utm_medium, utm_campaign, utm_term and utm_content), the referrer's host and the first page's path to Contact Form 7 and Fluent Forms entries, and to their notification emails where the form shows them.
* Sets no cookie and sends nothing to other sites. Stores nothing on the server beyond the form entry the visitor sends.
* With the WP Consent API, keeps the tags in the browser tab only after statistics consent.
* Adds suggested privacy policy text under Settings > Privacy. It says, for each active form plugin, whether that plugin keeps entries.
