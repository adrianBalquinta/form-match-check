# Form Match Check for Contact Form 7

**Can you select the quote form without also selecting the support form?** The two forms can look different and share the same HTML class. A tracking rule that uses only that class selects both.

Form Match Check adds **Check forms** to the WordPress Pages list. It counts how many forms share each ID or class and shows how to fix missing or repeated IDs. You make the edit and run the check again.

| Before · Quote has no HTML ID | After · Each ID matches one form |
|---|---|
| [![The second form has no HTML ID. The report shows how to add one.](docs/screenshots/before.png)](docs/screenshots/before.png) | [![Each ID matches once. The class still matches both forms.](docs/screenshots/after.png)](docs/screenshots/after.png) |

## Try it on a local site

Use WordPress 7.1+, PHP 8.3+ and Contact Form 7 on a test site on your computer. WordPress must identify the site as `local`. On staging or production, the plugin can appear active while **Check forms** stays unavailable.

1. Upload `form-match-check-v0.1.0.zip` from the GitHub release through **Plugins → Add Plugin → Upload Plugin** and activate it.
2. In **Contact → Contact Forms**, save two sample forms named **Support** and **Request a Quote**. Keep the default fields and leave them blank.
3. On one page, paste each form’s shortcode into its own **Shortcode** block, Support first. In Support, add a space and `html_id="support-request"` before the closing `]`. Publish.
4. As an administrator who can edit the page, choose **Pages → All Pages → Check forms**. Row 2 should say **Missing ID**.
5. Add a space and `html_id="quote-request"` before `]` in the Quote block. Save and check again.

Keep each shortcode’s original `id`. It selects the saved form. The [`html_id` setting](https://contactform7.com/faq/can-i-add-id-and-class-attributes-to-a-form-element/) gives the form an ID on the page.

You should see **one match per ID**. The shared class `wpcf7-form` still matches two forms. No customer information or submission is needed.

## What the report covers

The report checks forms in the main content WordPress sends to the browser. It skips headers, footers, forms inside iframes and forms added by JavaScript. Visitors may see different forms.

The check leaves your page unchanged and saves no reports. **This plugin does not track leads.** It cannot confirm whether another service received a form submission.

Contact Form 7 is the only form builder tested so far. When its shortcode is available on the site, the report can also count plain HTML forms in the same content. Without it, the check stops. I plan to test other WordPress form builders and add support as I verify each one.

## For developers

The demo ran on Linux with WordPress 7.2, Contact Form 7 6.2.6 and the Ipsum 1.0 theme. The correction passed on PHP 8.3.38 and 8.5.14.

See the [matching logic](src/FormMatchAnalyzer.php), [before-and-after test](tests/FormMatchAnalyzerTest.php) and [optional developer notes](docs/verification.md) for test results, commands and packaging.

Version 0.1.0 · Adrian Balquinta

## License

Copyright © 2026 Adrian Balquinta. The plugin code and tests, including the code at tag `v0.1.0` and in its installer, are licensed under the [GNU General Public License](LICENSE), version 2 or any later version (`GPL-2.0-or-later`).

The [license notice](NOTICE.txt) also ships with the installer. The separate walkthrough video is outside this software license.
