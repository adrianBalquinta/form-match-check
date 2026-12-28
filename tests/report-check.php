<?php
/**
 * Exercise the real WordPress HTML reader and report with sample HTML.
 *
 * From the local site root, run both commands.
 * wp eval-file wp-content/plugins/form-match-check/tests/report-check.php
 * wp --skip-plugins=contact-form-7 eval-file wp-content/plugins/form-match-check/tests/report-check.php inactive
 *
 * @package FormMatchCheck
 */

use function AdrianBalquinta\FormMatchCheck\render_form_report;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Run this check in the local lab.' );
}

// The front-end loader runs only on authorized page views. Load the same files for this CLI process.
$source = WP_PLUGIN_DIR . '/form-match-check/src/';
require_once $source . 'FormTagReader.php';
require_once $source . 'FormMatchAnalyzer.php';
require_once $source . 'FormReport.php';

$check = static function ( bool $passed, string $failure ): void {
	if ( ! $passed ) {
		WP_CLI::error( $failure );
	}
};

// Skip CF7 in this process only. Never deactivate a site plugin from a test.
if ( 'inactive' === ( $args[0] ?? '' ) ) {
	$check( ! shortcode_exists( 'contact-form-7' ), 'Use --skip-plugins=contact-form-7 for this check.' );
	$unavailable = render_form_report( '<form></form>' );
	$message     = esc_html__( 'Contact Form 7 shortcode unavailable. Check plugin activation.', 'form-match-check' );
	$check( str_contains( $unavailable, $message ), 'Missing the CF7 availability message.' );
	$check( ! str_contains( $unavailable, '<table>' ), 'An unavailable shortcode produced results.' );
	WP_CLI::success( 'Inactive CF7 check passed.' );
	return;
}

$check( shortcode_exists( 'contact-form-7' ), 'Activate Contact Form 7 in the lab first.' );

// The wrapper and input deliberately reuse IDs that must count only on form tags.
$support = '<div id="support-request"><form id="support-request" class="wpcf7-form wpcf7-form">'
	. '<input id="quote-request" type="hidden" value="private-marker"></form></div>';
$quote   = '<form class="wpcf7-form"></form>';
$before  = render_form_report( $support . $quote );
$after   = render_form_report( $support . '<form class="wpcf7-form" id="quote-request"></form>' );

$check( str_contains( $before, 'class="fmc-warning"' ), 'Expected a missing ID warning.' );
$check( str_contains( $before, 'html_id="quote-request"' ), 'Missing the Quote example.' );
$check( ! str_contains( $before, 'private-marker' ), 'The report included input data.' );
$check( 1 === substr_count( $before, 'class="fmc-copy"' ), 'Only Support should be copyable before the edit.' );
$check( 2 === substr_count( $after, 'class="fmc-copy"' ), 'Expected two copyable IDs after the edit.' );
$check( ! str_contains( $after, 'class="fmc-warning"' ), 'A warning remained after the correction.' );
$check( str_contains( $after, 'class="fmc-success"' ), 'Expected the one-match result.' );
$check( ! str_contains( $after, 'class="fmc-steps"' ), 'Correction steps remained after the edit.' );

// Both outcomes must explain the limit of a local match, including after a successful edit.
$notice = esc_html__( 'This plugin does not track leads.', 'form-match-check' );
foreach ( array( $before, $after ) as $report ) {
	$check( 1 === substr_count( $report, $notice ), 'Expected one explanation of the lead tracking limit.' );
	$check( 2 === substr_count( $report, '<code>wpcf7-form</code> × 2' ), 'Both rows should show two shared class matches.' );
}

$duplicate = render_form_report( $support . $support );
$check( 2 === substr_count( $duplicate, 'class="fmc-warning"' ), 'Both repeated IDs need warnings.' );
$check( ! str_contains( $duplicate, 'class="fmc-copy"' ), 'A repeated ID was copyable.' );

$occupied = render_form_report( '<form id="quote-request"></form>' . $quote );
$check( ! str_contains( $occupied, 'html_id="quote-request"' ), 'The example would create a duplicate.' );

$other = render_form_report( '<form class="wpcf7-form-extra"></form>' );
$check( ! str_contains( $other, 'html_id' ), 'A partial class match triggered CF7 advice.' );

// Plain HTML forms in the same content also count when the CF7 shortcode is available.
$mixed = render_form_report( $support . '<form id="support-request" class="other-form"></form>' );
$check( 2 === substr_count( $mixed, 'class="fmc-warning"' ), 'The plain HTML form did not count toward the repeated ID.' );
$check( str_contains( $mixed, '<code>other-form</code> × 1' ), 'Missing the class on the plain HTML form.' );
$check( str_contains( $mixed, '<code>wpcf7-form</code> × 1' ), 'The plain HTML form affected the CF7 class count.' );

$escaped = render_form_report( '<form id="&lt;b&gt;" class="&lt;i&gt;"></form>' );
$check( str_contains( $escaped, '<code>&lt;b&gt;</code>' ), 'The ID was not escaped as text.' );
$check( str_contains( $escaped, '<code>&lt;i&gt;</code>' ), 'The class token was not escaped as text.' );

$literal = render_form_report( '<form id="a&amp;lt;b"></form>' );
$check( str_contains( $literal, '<code>a&amp;lt;b</code>' ), 'The ID would be decoded a second time when copied.' );

$empty = render_form_report( '<p>No form here.</p>' );
$check( ! str_contains( $empty, '<table>' ) && ! str_contains( $empty, 'class="fmc-success"' ), 'Empty content showed results.' );

WP_CLI::success( 'Form report checks passed.' );
