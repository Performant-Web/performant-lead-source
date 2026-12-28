# Rolling back Performant Lead Source

Version 0.1.0 is the first release, so there is no earlier plugin zip to go back to. To roll back, remove the plugin. To go back to an older release later, install that release's zip the same way as any other plugin.

## What the plugin leaves in the database

Nothing. Checked against the code on `main`:

- **Options:** none. The plugin has no settings page and writes no `perflead_` option.
- **Tables:** none. It creates no custom table.
- **Post, user or term meta, transients:** none.
- **Scheduled events and rewrite rules:** none.
- **Activation and uninstall:** no activation hook creates anything. `uninstall.php` removes nothing, because there is nothing to remove.

Two things remain after removal, and both belong to other plugins:

- **Form entries** saved with the campaign fields. They stay in the form plugin (Contact Form 7 or Fluent Forms), under its own retention, export and erase tools.
- **Browser session data.** After statistics consent, the tags are kept in the browser under one `sessionStorage` key, `perflead`. The browser clears it when the tab closes. Nothing is stored in the browser before consent.

## What deactivating stops

- The script stops loading on front-end pages, so no tags are read or filled.
- The Contact Form 7 and Fluent Forms adapters stop running, so the server stops capping the campaign fields on submission.
- Nothing is deleted. Form entries, the hidden fields in the owner's forms and the suggested privacy text in Settings > Privacy are unchanged.

## Steps to roll back

1. **Deactivate** the plugin under Plugins. The forms keep working as before.
2. **Optional: remove the hidden fields** (`utm_source` to `utm_content`, `perflead_referrer`, `perflead_first_page`) from each form in Contact Form 7 or Fluent Forms. Once the plugin is off, these fields stay in the form and are sent empty.
3. **Delete** the plugin. There is no data to clean up on the server.
4. **Optional:** delete the form entries that hold the campaign fields, in the form plugin's entry list.
