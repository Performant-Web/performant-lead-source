# SPEC: Performant Lead Source

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-lead-source` (free on WordPress.org: yes, checked 2026-12-25) |
| Status | draft |
| Category | business-sites |
| Last updated | 2026-12-26 |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-lead-source.md` |
| Taste and defaults | factory [`design-guidance.md`](https://github.com/Performant-Web/factory/blob/main/design-guidance.md) |
| Prefix | `perflead_` (hooks, script handle, field names); namespace `Performant\LeadSource` |

## 1. One-liner

Adds the campaign, referrer and first page to the form entry a visitor sends. Kept in the browser only: no cookie, nothing stored on the server.

(139 characters.)

## 2. The problem and who has it

A business gets an enquiry through its website form and cannot tell which campaign or link brought the person. The tags are in the address the visitor arrived on (`utm_source` and the like), but they are gone by the time the form is sent, unless something carries them to it.

| User | Job they hire it for | How they'll judge it |
| --- | --- | --- |
| Marketing person at a small business | See which campaign sent each lead, in the entry and in the notification email | They add hidden fields to the form once, and every entry then carries the source |
| Agency or developer | Do this for a client without a cookie banner problem and without a tracking suite | No cookie, no outside service, no script on pages without a form |
| Owner who uses a CRM | Have the source travel with the lead | The values are ordinary form fields, so any plugin that sends entries sends them |

## 3. Evidence: the pains we fix

Sources read on 2026-12-25; review titles only, not review texts.

| # | Pain (their words) | Source links | Our answer |
| --- | --- | --- | --- |
| P1 | The free version of the largest plugin is called empty: "Free version doesn't provide anything really", "Doesn't work out of the box" | [reviews, 1 star](https://wordpress.org/support/plugin/handl-utm-grabber/reviews/?filter=1) | The free plugin does the whole job for the listed forms: capture, carry, fill the fields (F1 to F3) |
| P2 | Tracking cookies: the largest plugin's page says its "tracking cookies persist for 30 days" | [plugin page](https://wordpress.org/plugins/handl-utm-grabber/) | No cookie, ever. Browser storage only after a consent signal; otherwise memory for one page view (F1, F4; Must never 1, 2) |
| P3 | Changes the site's links or breaks form lists: a 2026 review criticises appending UTM tags to all links; another says an update broke the Contact Form 7 form list | [reviews](https://wordpress.org/support/plugin/handl-utm-grabber/reviews/?filter=1) | Never rewrites a link; only fills fields the owner named; never edits a form plugin's forms or settings (Must never 4, 5) |
| P4 | A separate plugin per form builder (Contact Form 7, Gravity Forms) shows the need recurs but fragments the fix | [UTM Tracker for Contact Form 7](https://wordpress.org/plugins/utm-tracker-for-contact-form-7/), [UTM Tracker for Gravity Forms](https://wordpress.org/plugins/utm-tracker-for-gravity-forms/) | One plugin, a short named list of form plugins, one rule for naming the fields (F2) |

Demand is thin: the largest plugin has 10,000+ active installs and the others under 500 (§4).

## 4. Competitors and our angle

Read 2026-12-25 from each plugin's own page and the WordPress.org API.

| Plugin | Active installs | Last updated | Rating | Does well | Falls short |
| --- | --- | --- | --- | --- | --- |
| [HandL UTM Grabber / Tracker](https://wordpress.org/plugins/handl-utm-grabber/) | 10,000+ (its text also says "over 250,000 WordPress sites") | 2026-12-16 | 96% (146) | Captures `utm_*`, `gclid`, referrer and landing page; fills many form plugins; waits for marketing consent through the WP Consent API | Uses first-party cookies kept 30 days; the 1-star titles say the free version offers little; first and last touch, custom parameters and more are on its paid plan |
| [UTM Tracker for Contact Form 7](https://wordpress.org/plugins/utm-tracker-for-contact-form-7/) | 400+ | 2026-06-10 | 100% (2) | One form plugin, simple | One form plugin only |
| [Source & Medium Tracker for Contact Form 7](https://wordpress.org/plugins/source-medium-tracker-for-contact-form-7/) | 200+ | 2026-07-31 | 100% (2) | One form plugin, simple | One form plugin only |
| [UTM Tracker for Gravity Forms](https://wordpress.org/plugins/utm-tracker-for-gravity-forms/) | 100+ | 2026-12-22 | 100% (1) | One form plugin, simple | One form plugin only; Gravity Forms is paid |

**Our angle in one sentence:** the same lead source in the entry, with no cookie and no server storage, and a script only on pages that have the form.

**Parity with the closest competitor's free version** (HandL, page read 2026-12-25):

| Their free version | Ours (v0.1 / later / not doing) | Where |
| --- | --- | --- |
| Captures `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` | v0.1 | F1 |
| Captures `gclid` | **v0.2**, opt-in: a hidden field named `gclid` under the same rules as the `utm_*` tags (an advertising click id, not a campaign tag; §6 item 8) | F1, §7 |
| Records the referrer and the landing page | v0.1: the referrer's host and the first page's path | F1 |
| Fills Contact Form 7, WPForms, Fluent Forms and more | v0.1: Contact Form 7 and Fluent Forms; WPForms later (§15 item 1); the rest later | F2 |
| Shortcodes that put values in forms and content | not doing in v0.1 (values go in the form's hidden fields; a shortcode would run on pages without a form) | §7 |
| Pushes data to WooCommerce and CRM automations | not doing in v0.1; any plugin that sends entries sends our fields as ordinary fields | §7 |
| Waits for marketing consent through the WP Consent API | v0.1, category `statistics` | F4 |
| Append UTM tags to all links | not doing: it rewrites the site's links (P3) | §6 |
| Cookies for 30 days | not doing: never a cookie (Must never 1) | §6 |
| Fills WPForms (v0.1 says later) | **v0.2**: WPForms Lite, through a text field whose container has a `perflead-<name>` class; capture and fill F6, clean-up F7 | F6, F7 |

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head keyword phrase (in the name) | Lead Source |
| Tags (up to 5) | utm, lead source, form, attribution, campaign |
| Other phrases for the readme | utm to form hidden field, track lead source, which campaign sent the lead |

How these were chosen: the research's seed searches ("utm to form hidden field wordpress", "track lead source wordpress"); volumes not measured.

## 6. Must never

On top of STANDARDS §1. Each has a test in §12.

1. **Set a cookie.** Not on any page, for any reason.
2. **Keep anything about a visitor in browser storage before a consent signal.** Without a consent signal the tags live in memory for one page view and in the form's hidden fields only. With the signal withdrawn, the stored copy is removed.
3. **Send anything off the site.** No HTTP request of ours, from the server or the browser, to any host. No telemetry.
4. **Store anything about a visitor on the server** apart from the form entry the visitor chose to send. No option, table, log, transient, user meta or file holds a visitor's tags, referrer, page or address.
5. **Load its script on a page without a supported form that has one of our fields.** Pages without such a form get no script, style or markup of ours.
6. **Change what a form plugin or the site does.** It never edits a form, a form plugin's setting or a stored entry, and never rewrites a link or the address bar.
7. **Trust a value.** Tags, referrer and page come from the visitor and can be forged. They are cut to 200 characters, stripped of markup and control characters in the browser, and again on the server before the form plugin saves them. They are always printed escaped.
8. **Fingerprint or track across sites.** No identifiers, no device signals, no tags passed to other domains. A click id an ad platform already put in the arrival address (`gclid`), carried only into the entry the visitor sends, is not an identifier of ours.
9. **Fill a field the owner did not name.** Only fields named as in F2 are touched.

## 7. Scope

All free. No settings page: the plugin works through the names the owner gives hidden form fields (STANDARDS design 13).

| Capability | In v0.1 |
| --- | --- |
| Read `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` from the arrival address; the referrer's host (only when from another site); the first page's path (no query string) | yes |
| Fill hidden fields named `utm_source` … `utm_content`, `perflead_referrer`, `perflead_first_page` (or in an element with the class `perflead-<name>`) | yes |
| Contact Form 7 and Fluent Forms | yes |
| WPForms | later (§15 item 1: its Hidden Field is Pro-only in Lite) |
| Keep the tags for the browser tab's session after a consent signal (WP Consent API, category `statistics`) | yes |
| Without a consent tool or signal: memory only, for the page view | yes |
| Server-side cap and clean-up of our fields on submission (Contact Form 7, Fluent Forms) | yes |
| Suggested privacy-policy text (`wp_add_privacy_policy_content`) | yes |
| Admin screen, settings | none |

**Not doing (v1), and why:**

- Tags on pages with no form. The script loads only where a form with our fields renders (Must never 5), so a visitor who lands on a page without a form, and reaches the form on another page, is not captured. The tags reach the form only when the arrival page has the form, or after consent a form page earlier in the same tab visit. This is the cost of Must never 5; §15 item 3.
- Cookies, first and last touch, `gclid` and other click ids, shortcodes, link rewriting, reports, order source, forms added by script after the page loads (pop-ups loaded later).

### Scope of v0.2

Written 2026-12-26 from every line above that says **later**. Still free, still no settings page. v0.1 text above is unchanged.

| Capability | In v0.2 |
| --- | --- |
| WPForms (Lite and above): fill a field whose container has the class `perflead-<name>` (§15 item 1) | **v0.2**, F6 |
| Server-side cap and clean-up of our fields on submission for WPForms | **v0.2**, F7 |
| `gclid`, an opt-in field name under the rules of §6 items 1–4, 7, 8 and 9 (Mike's answer, issue #70, 2026-12-28) | **v0.2**, F1 |
| Other click ids (`fbclid`, `msclkid`) | not in v0.2: no decision yet (§15 item 6) |
| Form plugins beyond the three named | not in v0.2: no source facts yet (§15 item 6) |

Still not doing, as above: cookies, shortcodes, link rewriting, reports, order source, forms added after load.

## 8. User flows and acceptance criteria

1. **F1, capture on arrival:** visitor opens `/offer/?utm_source=news&utm_medium=email&utm_campaign=spring`, a page with a form → script reads the tags → hidden fields fill.
   - [ ] Given a page with a Contact Form 7 form containing `[hidden utm_source]`, when it is opened with `?utm_source=news`, then the field's value is `news`.
   - [ ] Given the arrival address has no tags and an outside referrer `https://example.org/post?x=1`, when the page loads, then `perflead_referrer` is `example.org` (host only) and `perflead_first_page` is the page's path without its query string.
   - [ ] Given the referrer is the site itself or empty, then `perflead_referrer` stays empty.
   - [ ] Given a tag value of 500 characters or `<b>x</b>`, then the field holds at most 200 characters and no markup.
   - [ ] Given a name that is not in our list (`?foo=1`), then nothing is read or filled.
   - [ ] (v0.2) Given a Contact Form 7 form containing `[hidden gclid]`, when it is opened with `?gclid=abc`, then the field's value is `abc`; the cap, markup stripping and consent rules of F1 and F4 apply unchanged.
2. **F2, the owner names the fields:** owner adds hidden fields with the documented names → entries carry them.
   - [ ] Given a Fluent Forms hidden field named `utm_campaign`, when the form is sent after F1, then the saved entry and its notification email hold the campaign.
   - [ ] Given a form with none of our fields, then no script is enqueued for it (Must never 5) and the form is untouched.
   - [ ] Given a WPForms form whose hidden field's container has the class `perflead-utm_source` (WPForms is later: §15 item 1), then it is filled.
3. **F3, server clean-up:** the visitor sends the form → our fields are capped before the form plugin saves them.
   - [ ] Given a forged post with `utm_source` of 5,000 characters and markup, when it is submitted to a Contact Form 7 or Fluent Forms form, then the saved value is at most 200 characters with no markup.
   - [ ] Given a post with a field that is not ours, then it is unchanged.
4. **F4, consent:**
   - [ ] Given the WP Consent API is not active, when F1 runs, then nothing is written to `sessionStorage`, `localStorage` or cookies, and the fields fill for that page view only.
   - [ ] Given it is active and the visitor has not granted `statistics`, then the same holds.
   - [ ] Given it is active and `statistics` is granted, when F1 runs, then the tags are saved in `sessionStorage` under one key, and on a second form page in the same tab with no tags in its address, the fields fill from storage. First-seen tags are kept: later arrivals in the same tab do not overwrite them.
   - [ ] Given consent is granted after the page loaded (`wp_listen_for_consent_change`), then the held tags are saved from that moment.
   - [ ] Given consent is withdrawn, then the stored key is removed.
5. **F5, nothing else:**
   - [ ] Given any page, then no cookie is set and no request to another host is made.
   - [ ] Given a page without a form with our fields, then the page's HTML and requests are identical with the plugin active or inactive.
   - [ ] Given a full-page cache, then the cached page contains the script tag, and the page is the same for every visitor.
6. **F6, WPForms capture and fill (v0.2):** the owner adds a Single Line Text field to a WPForms form and puts `perflead-utm_source` (any name in F2's list) in its "CSS Classes" option → the field fills.
   - [ ] Given a WPForms form with a text field whose container has the class `perflead-utm_source`, when the page is opened with `?utm_source=news`, then that text input's value is `news` and `perflead:filled` fires.
   - [ ] Given a WPForms form with none of our classes, then no script is enqueued and the form is untouched (Must never 5, 6).
   - [ ] Given a class that names something not in our list (`perflead-foo`), then nothing is filled (Must never 9).
   - [ ] Given a container with the class but holding no text input (a checkbox or a dropdown), then it is left alone.
   - [ ] Given WPForms is not active, then the adapter does nothing and the plugin makes no error or notice (empty state).
   - [ ] Given a visitor who is logged out, then it works the same (permission state: no role is needed; nothing is stored).
   - [ ] Given a field the visitor edits by hand after the fill, then their text is sent, not ours.
7. **F7, WPForms server clean-up (v0.2):**
   - [ ] Given a forged post where the field with our class holds 5,000 characters and markup, when WPForms processes it, then the saved value and the notification email hold at most 200 characters and no markup.
   - [ ] Given a field without our class, then it is unchanged.
   - [ ] Given the cleaner fails on a malformed field list (error state), then the post goes on unchanged and nothing is logged.

## 9. Design

- **Components** (each one job):
  1. `Plugin` (bootstrap): loads the rest, no work on other requests. Depends on none.
  2. `Field_Names`: the list of names and the 200-character rule, shared by PHP and tested against the script. Depends on none.
  3. `Form_Detector`: decides whether a rendered form has one of our fields. Depends on 2.
  4. `Contact_Form_7_Adapter`: hooks CF7's render and posted-data filters. Depends on 3, 6.
  5. `Fluent_Forms_Adapter`: the same for Fluent Forms. Depends on 3, 6.
  6. `Submission_Cleaner`: caps and strips our fields in posted data. Depends on 2.
  7. `Script_Loader`: enqueues the script once per page, in the footer, only when 3 says yes; adds the consent dependency only when the WP Consent API is active. Depends on 3.
  8. `Capture.js · Tag_Reader`: reads the address and referrer, applies the cap. Depends on none.
  9. `Capture.js · Consent_Gate`: answers "may we store?" from `wp_has_consent('statistics')` and the change event. Depends on none.
  10. `Capture.js · Session_Store`: one `sessionStorage` key, first-seen wins, removed on withdrawal. Depends on 9.
  11. `Capture.js · Field_Filler`: fills matching hidden fields on the page, and an empty text input inside a `perflead-<name>` container (§7). Depends on 8, 10.
  12. `Privacy_Text`: the suggested privacy-policy wording. Depends on none.
  (A WPForms adapter is later, not v0.1: §15 item 1. No component 13 in v0.1.)
  13. **(v0.2)** `WPForms_Adapter`: hooks `wpforms_frontend_form_data` to tell `Form_Detector` that a form has one of our classes, and `wpforms_process_filter` to pass its fields to `Submission_Cleaner` (§15 item 1). Depends on 3, 6. Component 11 already fills a text input inside a `perflead-<name>` container in v0.1 (§7).
- **Data:** none on the server. No option, table, transient or file. In the browser: at most one `sessionStorage` key, `perflead`, holding the tags, after consent.

| Setting / stored data | Where stored | Default | Removed on uninstall? |
| --- | --- | --- | --- |
| Tags, referrer host, first page path | the form entry (the form plugin's own storage), chosen by the visitor sending it; and `sessionStorage` key `perflead` after consent | not stored | Entry: with the form plugin's data; the browser key ends with the tab session |

- **Hooks and REST:** no REST routes, no AJAX. Filters: `perflead_field_names` (add names), `perflead_max_length` (lower it only). The script fires the browser event `perflead:filled`.
- **Admin UI:** none. Setup help is the readme.
- **Component → flows map:**

| Component (path) | Flows (§8) | Roles |
| --- | --- | --- |
| `src/Field_Names.php`, `src/Form_Detector.php` | F2, F5 | visitor (logged out), administrator (builds the form) |
| `src/Adapters/*` | F2, F3 | visitor, administrator |
| `src/Submission_Cleaner.php` | F3 | visitor |
| `src/Script_Loader.php` | F2, F5 | visitor |
| `assets/js/capture.js` (components 8 to 11) | F1, F4, F5 | visitor |
| `src/Privacy_Text.php` | F5 | administrator |
| `src/Adapters/WPForms_Adapter.php` (v0.2) | F6, F7 | visitor, administrator |

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page without a form with our fields (active vs inactive) | +0 queries, 0 bytes of our code (PR gate) | QUALITY.md §5 |
| Front-end page with such a form | one script file, no style, no request to another host; script at most 3 KB minified (our target; the developer confirms it is reachable) | build size check in CI |
| The form submission request | +0 queries; cleaning adds under 1 ms | a test on that request |
| Admin | no screen | none |
| Background work | none | none |
| v0.2: front-end page with a WPForms form with our class | same as any form with our fields: one script, no style, no other host, still at most 3 KB minified including the text-input fill | build size check in CI |
| v0.2: a page load with WPForms active and no form with our class | +0 queries, 0 bytes (the adapter's hook only reads the form data WPForms already holds) | QUALITY.md §5 |

## 11. Compatibility

- Versions: `research/PRODUCTION_PROFILE.md` floors and matrix.
- Runs alongside: the conflict set; page caches (the script is in the cached page and works in the browser); WP Consent API and the consent tools that use it; Contact Form 7, Fluent Forms (WPForms later); and Forms to CRM, which sends our fields as ordinary mapped fields without needing us (and we do not need it).
- Multisite: works per site; nothing is network-wide.
- Block editor, classic editor, shortcodes: forms are placed by their own plugin's block or shortcode; nothing of ours to place. Widgets: same.
- WooCommerce: no interaction in v0.1.
- v0.2: WPForms works through its container class only (its Hidden Field is Pro-only in Lite); the free Lite plugin is the one tested.
- Pop-ups or tabs that add a form after load: not supported in v0.1.

## 12. Tests that prove it

| Pain # / flow # | Test (type, file) | Passes when |
| --- | --- | --- |
| F1 | JS unit, `tests/js/tag-reader.test.js`; Playwright `capture.spec.ts` | the F1 lines hold, including 500 characters, markup and unknown names |
| F2, P3 | PHPUnit `Form_Detector_Test`; Playwright | script enqueued only for forms with our fields; forms and links unchanged |
| F3 | PHPUnit `Submission_Cleaner_Test` on both adapters | forged posts are capped and clean |
| F4, P2 | Playwright with the WP Consent API on and off; JS unit for the gate | storage written only after consent, removed on withdrawal, first-seen wins |
| F5, Must never 1, 3, 4, 5 | Playwright: cookies empty, request log has only our own host, perf job active vs inactive; uninstall leftover scan finds nothing | zero cookies, zero other hosts, +0 queries and 0 bytes on other pages |
| Must never 7 | PHPUnit and JS unit | output escaped; length cap |
| F6 (v0.2) | PHPUnit `WPForms_Adapter_Test` and `Form_Detector_Test` with WPForms form data; JS unit for the text-input fill; Playwright `wpforms.spec.ts` with WPForms Lite | the F6 lines hold; no script on other forms; unknown class ignored; checkbox left alone |
| F7 (v0.2) | PHPUnit `Submission_Cleaner_Test` through the WPForms adapter | forged posts are capped and clean; other fields unchanged; a malformed list passes through |

Edge cases to test: empty values; a tag with `%00` or a newline; a very long referrer; a referrer from the same site; the address with the same tag twice; consent tool that never sets a signal; a form builder that strips hidden fields; a cached page with a query string; a form on a page opened with no JavaScript (nothing happens, the form still works); multisite.

## 13. Privacy, security and outside connections

- **External requests:** none, ever. No telemetry.
- **Personal data:** the plugin stores none on the server. The tags, referrer host and first page path are put in the form entry, which the visitor chooses to send; what happens to it then is the form plugin's (§15 item 8: Contact Form 7 and WPForms Lite keep no entries, Fluent Forms keeps them, and none of the three adds them to WordPress's export and erase tools). The suggested privacy text says this per active form plugin. After consent, the tags are also kept in the visitor's browser for the tab session.
- **Consent:** the plugin uses the WP Consent API (category `statistics`) when it is active. Whether storing campaign tags in the browser, or adding them to a form entry, needs consent in a given country has not been settled by a lawyer. The readme makes no compliance claim and says the site owner is responsible for their notice and consent tool. The suggested privacy-policy text says what is captured and where it goes.
- **Security:** the values are visitor input: capped, stripped, escaped (Must never 7). No nonce or capability is needed because the plugin has no state-changing route.

## 14. Install, upgrade, deactivate, uninstall

Activate: nothing is created. Upgrade: nothing stored, nothing to migrate. Deactivate: the script stops loading; hidden fields stay as empty fields in the owner's forms. Uninstall: nothing to remove on the server; entries remain with the form plugin; a browser key ends with its tab session.

## 15. Open questions

1. **WPForms.** Settled 2026-12-26 from WPForms Lite 2.0.6 (the wordpress.org package; paths are inside it). Answer: WPForms is later, not v0.1. Reason: the free plugin has no usable hidden field.
   - Hidden field: no. Lite registers the Hidden Field type (`src/Forms/Fields/Hidden/Field.php`), but it is Pro-only. `ProField::is_disabled_field()` (`src/Forms/Fields/Traits/ProField.php`) is true in Lite, and `ProField::filter_frontend_field_data()` returns an empty array, so the field is never rendered. The builder lists it as an upgrade item (`src/Admin/Education/Fields.php`).
   - Name or container class: the input name is always `wpforms[fields][<id>]` (`src/Frontend/Frontend.php`, `Frontend::get_field_properties()`), so the owner cannot name it. A CSS class on the container is possible: the field's "CSS Classes" option (`css`, `includes/fields/class-base.php`) is added to the `wpforms-field` container in `Frontend::get_field_attributes()` (`src/Frontend/Frontend.php`). On a Lite form that is a visible field (for example Single Line Text), not a hidden one.
   - Detection hook: the filter `wpforms_frontend_form_data` (`Frontend::output()`, `src/Frontend/Frontend.php`) gives the form data, with `fields` and their `css`, while the form renders. The action `wpforms_frontend_output` gives the same data. Checked 2026-12-27 in Lite 2.0.6: `Frontend::shortcode()` calls `output()`, which applies the filter before any markup, so it runs inside the shortcode or block render, before `wp_footer` (where `Script_Loader::maybe_enqueue()` runs). WPForms casts the filter's result to an array.
   - Posted data: the filter `wpforms_process_filter` (`WPForms_Process::process()`, `includes/class-process.php`) gives the validated fields, keyed by field id with `value`, before the entry is saved and before the notification emails are sent. Checked 2026-12-27 in Lite 2.0.6: `process()` assigns the filter's result to `$this->fields` and passes that same array to `entry_save()` (`wpforms_process_entry_save`) and `entry_email()` (`wpforms_entry_email_data`), so the notification is built from the cleaned fields and no later filter is needed. Lite stores no entries; it fires the save action only.
2. **Fluent Forms and Contact Form 7 hooks.** Settled 2026-12-25 from Contact Form 7 6.2.6 and Fluent Forms 7.0.1 (wordpress.org packages); every line below matches the source.
   - Contact Form 7, render: the filter `wpcf7_form_elements`, applied in `WPCF7_ContactForm::form_elements()` (`includes/contact-form.php`) while the form renders; `WPCF7_ContactForm::get_current()` gives the form and `scan_form_tags( array( 'type' => 'hidden' ) )` lists its hidden fields.
   - Contact Form 7, posted data: the filter `wpcf7_posted_data` (array of name => value), applied in `WPCF7_Submission::setup_posted_data()` (`includes/submission.php`), which `proceed()` calls before `validate()`, mail and any storage.
   - Contact Form 7, the name: `[hidden <name>]` sets the input's `name` (`modules/hidden.php`).
   - Fluent Forms, render: the action `fluentform/before_form_render` (`$form`, `$atts`), in `app/Services/FormBuilder/FormBuilder.php`.
   - Fluent Forms, posted data: the filter `fluentform/insert_response_data` (`$formData`, `$formId`, `$inputConfigs`), applied before the entry is inserted in `app/Services/Form/SubmissionHandlerService.php` (and in the older `app/Modules/Form/FormHandler.php`). The name: the Hidden field's name attribute in its settings. Confirmed in the installed 7.0.1 for the adapter: the entry and the notification are built from `$this->formData` after this filter in `SubmissionHandlerService::prepareInsertData()` / `handleSubmission()`, so one filter covers both and no earlier one is needed. The render callback reads the form's `form_fields` JSON for `input_hidden` elements (containers included).
3. **Tags on a landing page with no form** (see §7). Left as designed; nothing to decide by the developer.
4. **WP Consent API.** Settled 2026-12-25 from WP Consent API 2.1.0's source (`assets/js/wp-consent-api.js`, `inc/api-functions.php`), confirmed 2026-12-27 in the installed 2.1.0 by `tests/e2e/consent.spec.ts`. `wp_has_consent( category )` exists in the browser. `wp_set_consent()` writes the API's own `wp_consent_<category>` cookie and dispatches `wp_listen_for_consent_change` on `document`, with `detail` keyed by category (an array used as a map; `detail.statistics` is `'allow'` or `'deny'`); it dispatches nothing when the value is unchanged. The script `wp-consent-api` is enqueued in the footer on every front-end page, and the consent type comes from the `wp_get_consent_type` filter. With no consent tool, `consent_api.consent_type` is `''` and `wp_has_consent()` returns **true** ("there's no consent management"). So the script treats consent as given only when `wp_has_consent` exists, a consent type is set (`wp_consent_type` or `wp_fallback_consent_type`) and `wp_has_consent( 'statistics' )` is true; a site with the API but no banner stores nothing, as when the API is absent (Must never 2; no compliance claim, §13).
5. **Script size.** Settled 2026-12-26: `assets/js/capture.js` minifies to 2490 bytes with terser (`tests/size/capture-size.js`), under the 3,000-byte reading of 3 KB. `bin/check`'s `Script-size` step keeps it there.
6. **(v0.2) Other form plugins and other click ids.** Open. No facts about other form plugins' hooks are in this file, and none are written from memory. Before any is added, read its source as item 2 did. `gclid` was settled by Mike on 2026-12-28 (issue #70): an opt-in field name, §6 item 8, §7 and §8 F1. Other click ids (`fbclid`, `msclkid`) are still held for Mike.
7. **(v0.2) WPForms Pro.** Its Hidden Field is not rendered in Lite; whether Pro's hidden field takes the same class route is not read yet. The class route is the only one specified.

8. **Export and erase.** Settled 2026-12-28 from Contact Form 7 6.2.7, Fluent Forms 7.0.1 and WPForms Lite 2.0.6, the versions in the dev stack (wordpress.org packages; paths are inside each). None of the three registers `wp_privacy_personal_data_exporters` or `wp_privacy_personal_data_erasers`: neither filter appears anywhere in their source. So WordPress's Export Personal Data and Erase Personal Data tools never include or remove our values, and the earlier privacy sentence "They are kept, exported and erased with the rest of the entry, by the form plugin" was false for all three. `Privacy_Text` now says one sentence for each active plugin (provisional, issue #85; Mike reviews it at the release gate).
   - Contact Form 7: keeps no entries. `WPCF7_Submission::proceed()` (`includes/submission.php`) validates, sends the mail and removes uploaded files; nothing in `includes/` or `modules/` writes the posted data to a post, meta or table (the `wp_insert_post()` calls in `includes/contact-form.php` and `includes/upgrade.php` save the form, not a submission). Messages are stored only when the separate Flamingo plugin is active (`modules/flamingo.php`, `wpcf7_flamingo_submit()` on `wpcf7_submit`). Flamingo 2.7.0 registers erasers but no exporter (`admin/includes/privacy.php`: `flamingo-contact`, `flamingo-inbound`, matched on the sender's address); Flamingo is not a supported plugin and is not in the dev stack. Test: `Contact_Form_7_Adapter_Test::test_no_entry_is_kept_and_the_privacy_tools_do_not_reach_our_values` submits the lab form and finds our value in no post, post meta, option or export.
   - Fluent Forms: keeps every entry by default, in `{prefix}fluentform_submissions` (`database/Migrations/Submissions.php`, model `app/Models/Submission.php`), as the JSON `response` built from the filtered form data (`SubmissionHandlerService::prepareInsertData()`, `app/Services/Form/SubmissionHandlerService.php`). A new form's `delete_entry_on_submission` setting is `no` (`app/Modules/Form/Form.php`). It registers no exporter or eraser; its "Data & Privacy" admin strings (`app/Modules/Registerer/ModernAdminStrings.php`) are its own settings, not WordPress's tools. Test: `Fluent_Forms_Adapter_Test::test_the_entry_keeps_our_values_and_the_privacy_tools_do_not_reach_them` submits the lab form, runs every registered exporter and eraser for the sender's address, and finds our value not exported and still in the entry.
   - WPForms Lite: keeps no entries. `WPForms_Process::entry_save()` (`includes/class-process.php`) only fires `wpforms_process_entry_save`; Lite's `entry_submit()` (`lite/wpforms-lite.php`) sends the entry to WPForms' Lite Connect service only when the owner has turned Lite Connect on (`LiteConnect::is_allowed()` and `is_enabled()`, `src/Integrations/LiteConnect/LiteConnect.php`, `src/Lite/Integrations/LiteConnect/LiteConnect.php`); that is WPForms' own feature, not ours. Its only privacy hook is `wp_add_privacy_policy_content()` for its AI features (`src/Integrations/AI/Admin/PrivacyPolicy.php`). WPForms Pro's storage is not read, so the text says nothing for Pro. Test: `WPForms_Adapter_Test::test_wpforms_registers_no_privacy_exporter_or_eraser`.

## 16. Sources

- HandL UTM Grabber / Tracker: https://wordpress.org/plugins/handl-utm-grabber/ (version 2.9.21, installs, rating, free features, cookies for 30 days, paid features; page read 2026-12-25). Reviews: https://wordpress.org/support/plugin/handl-utm-grabber/reviews/?filter=1 (titles, 2026-12-25).
- UTM Tracker for Contact Form 7: https://wordpress.org/plugins/utm-tracker-for-contact-form-7/; Source & Medium Tracker for Contact Form 7: https://wordpress.org/plugins/source-medium-tracker-for-contact-form-7/; UTM Tracker for Gravity Forms: https://wordpress.org/plugins/utm-tracker-for-gravity-forms/ (installs, dates, ratings, WordPress.org API, 2026-12-25).
- WP Consent API: https://wordpress.org/plugins/wp-consent-api/ (version 2.1.0, 300,000+ installs, five categories, `wp_has_consent`, `wp_listen_for_consent_change`; read 2026-12-25).
