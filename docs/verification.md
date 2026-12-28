# Developer notes

[Back to the example](../README.md#try-it-on-a-local-site)

The dashboard example needs only the installable plugin ZIP and Contact Form 7. These checks are for developers reviewing or changing the source.

## What was tested

The Windows and Linux test sites used **WordPress 7.2**, **Contact Form 7 6.2.6** and the **Ipsum 1.0** theme. The screenshots show the Linux site.

| Package | Environment | Results |
|---|---|---|
| 0.1.0 RC2 · December 28, 2026 | Windows, Local, nginx 1.26.1, PHP 8.5.13 | Updated the earlier installation. All six installed files matched the ZIP. The report explained that the plugin does not track leads. An ordinary visit showed no report. |
| 0.1.0 RC2 · December 28, 2026 | Linux, PHP 8.5.14, SQLite Database Integration 3.2.1, Chromium 158.0.8127.0 | Clean installation from the ZIP. All six files matched. Access checks, copying and report layout at 320 and 390 pixels passed. |
| Same package on the Linux site | PHP 8.3.38 | The correction, reset and both WP-CLI checks passed. |
| Earlier 0.1.0 candidate · December 27, 2026 | Windows, Local, nginx 1.26.1, PHP 8.5.13 | Clean installation from the ZIP. All six files matched. The correction, reset and access checks passed. Both IDs copied manually on HTTP. The copy buttons were hidden. |

The RC2 filename identifies the revised package. WordPress shows version `0.1.0` for both packages.

### Form results on Windows and Linux

| Page state | Support ID | Quote ID | Shared classes |
|---|---|---|---|
| Before editing | `support-request` matched once | Missing | `wpcf7-form` and `init` each matched twice |
| After editing | `support-request` matched once | `quote-request` matched once | Both still matched twice |
| After removing the Quote HTML ID | `support-request` matched once | Missing | Both still matched twice |

The check covered form IDs and classes. It did not test delivery to a lead service. Contact Form 7 is the only form builder tested so far.

## How to check a change

1. On a clean local site, install the runtime ZIP and follow the [example](../README.md#try-it-on-a-local-site). Each ID should match once after the edit. The shared class should still match twice. Remove the Quote `html_id` and retest to restore the missing ID.
2. An authorized request should show one report and load its CSS and JavaScript. The response should include `no-store` and `private` in `Cache-Control`. An ordinary visit, a subscriber, a signed-out visitor or a link with an invalid or wrong-page nonce should show normal content without the report or either asset.
3. If **Check forms** is missing, confirm that the page is published and the user has `manage_options` and permission to edit it. From the site root, run `wp eval "echo wp_get_environment_type(), PHP_EOL;"`. Only `local` enables the feature. The Linux test checked all four WordPress environment settings on an isolated site.

## Automated tests

Run these commands from the source directory in PowerShell or Bash. The project uses PHPUnit 13.5.4. The locked test dependencies require PHP 8.4.1 or later. Make sure PHP and Composer are on your path.

```sh
composer install
composer check-platform-reqs
php vendor/bin/phpunit tests
```

PHPUnit passed **6 tests with 33 assertions** on Windows with PHP 8.5.13 and Linux with PHP 8.5.14. The Windows development site also passed the Composer platform check and PHP syntax checks for `src/FormReport.php` and `tests/report-check.php`.

The [analyzer](../src/FormMatchAnalyzer.php) counts exact IDs and counts a class once per form, even if the class appears twice on that form.

For the WordPress checks, use a local site with the full source in `wp-content/plugins/form-match-check`. Run these commands from the WordPress root with Contact Form 7 active.

```sh
wp eval-file wp-content/plugins/form-match-check/tests/report-check.php
wp --skip-plugins=contact-form-7 eval-file wp-content/plugins/form-match-check/tests/report-check.php inactive
```

The [report checks](../tests/report-check.php) cover missing and repeated IDs, text escaping, a plain HTML form alongside Contact Form 7 and the report’s scope. The second command skips Contact Form 7 for that process only. Both commands passed on Windows and Linux.

## Packaging a release

The `v0.1.0` installer includes the six tested runtime files plus [LICENSE](../LICENSE) and [NOTICE.txt](../NOTICE.txt). The two text files were added after tagging. The original six files match the tested installer byte for byte. The license fields in the plugin header on `main` were added after the tag.

For a new local test build, check the PHP syntax of any file you changed, for example `php -l form-match-check.php`. Commit the reviewed changes first. From the repository root, choose an unused output filename and package the committed files at `HEAD`.

```sh
git archive --format=zip --prefix=form-match-check/ -o "$HOME/form-match-check-local.zip" HEAD -- form-match-check.php src/FormMatchAnalyzer.php src/FormTagReader.php src/FormReport.php assets/report.css assets/report.js LICENSE NOTICE.txt
```

Check for six runtime files and both license files under one `form-match-check/` directory. Install the ZIP on a separate local site to check the exact package you intend to distribute.
