<?php
/**
 * Plugin Name: Form Match Check for Contact Form 7
 * Description: Inspect form IDs and the shared CF7 class in a local page's rendered content.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: form-match-check
 *
 * @package FormMatchCheck
 */

namespace AdrianBalquinta\FormMatchCheck;

defined( 'ABSPATH' ) || exit;

// Register the admin link and the front-end check only on local sites.
if ( 'local' !== wp_get_environment_type() ) {
	return;
}

// Use the default priority (10) and accept the post along with its row actions.
add_filter( 'page_row_actions', __NAMESPACE__ . '\add_check_link', 10, 2 );
// template_redirect runs after the main query and before template selection.
add_action( 'template_redirect', __NAMESPACE__ . '\maybe_check_page' );

/**
 * Determines whether the current user may run a form check.
 *
 * @since 0.1.0
 *
 * @param \WP_Post $page Post from the list table or the main query.
 * @return bool True if the post is a published page and the user can manage options and edit the page.
 */
function can_check( \WP_Post $page ): bool {
	return 'page' === $page->post_type
		&& 'publish' === $page->post_status
		&& current_user_can( 'manage_options' )
		&& current_user_can( 'edit_post', $page->ID );
}

/**
 * Adds a "Check forms" link to eligible rows in the Pages list.
 *
 * @since 0.1.0
 *
 * @param string[] $actions Row action links keyed by action name.
 * @param \WP_Post $page Post represented by the current row.
 * @return string[] Row actions with the check link added when permitted.
 */
function add_check_link( array $actions, \WP_Post $page ): array {
	if ( ! can_check( $page ) ) {
		return $actions;
	}

	// Include the page ID in the action so the nonce is specific to this page.
	$url = wp_nonce_url( get_permalink( $page ), 'fmc_check_' . $page->ID, '_fmc_check' );
	// Restore the query separators escaped by wp_nonce_url() before calling esc_url().
	$actions['fmc_check'] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( wp_specialchars_decode( $url, ENT_QUOTES ) ),
		esc_html__( 'Check forms', 'form-match-check' )
	);
	return $actions;
}

/**
 * Registers the content filter for an authorized form check.
 *
 * @since 0.1.0
 */
function maybe_check_page(): void {
	// Only inspect regular GET page views while cache headers can still be sent.
	if ( ! isset( $_GET['_fmc_check'], $_SERVER['REQUEST_METHOD'] )
		|| ! is_string( $_GET['_fmc_check'] ) || 'GET' !== $_SERVER['REQUEST_METHOD']
		|| ! is_page() || is_preview() || is_feed() || is_embed() || headers_sent() ) {
		return;
	}

	$page    = get_queried_object();
	$page_id = get_queried_object_id();

	// Recheck permissions on this request independently of the page-specific nonce.
	if ( ! ( $page instanceof \WP_Post ) || $page->ID !== $page_id || ! can_check( $page ) ) {
		return;
	}

	// Reject altered input instead of accepting a token recovered by stripping markup.
	$nonce = sanitize_text_field( wp_unslash( $_GET['_fmc_check'] ) );
	if ( $nonce !== $_GET['_fmc_check'] || ! wp_verify_nonce( $nonce, 'fmc_check_' . $page_id ) ) {
		return;
	}

	// Ask browsers not to cache this user-specific report.
	nocache_headers();

	// Load the reader, matching rules and report only for verified requests.
	require_once __DIR__ . '/src/FormTagReader.php';
	require_once __DIR__ . '/src/FormMatchAnalyzer.php';
	require_once __DIR__ . '/src/FormReport.php';

	// Load the report assets only after this request passes all access checks.
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_report_assets' );

	// At priority 99, the default block and shortcode filters have already run.
	add_filter(
		'the_content',
		/**
		 * Prepends the report once to the requested page in the main loop.
		 *
		 * @since 0.1.0
		 *
		 * @param string $html Content passed along by earlier filters.
		 * @return string Content with the report prepended, or unchanged if skipped.
		 */
		static function ( string $html ) use ( $page_id ): string {
			// Keep the flag across filter calls, but set it only for the requested page.
			static $shown = false;
			if ( $shown || ! is_main_query() || ! in_the_loop() || get_the_ID() !== $page_id ) {
				return $html;
			}
			$shown = true;
			return render_form_report( $html ) . $html;
		},
		99
	);
}

/**
 * Loads the scoped report styles and optional clipboard control.
 *
 * @since 0.1.0
 */
function enqueue_report_assets(): void {
	wp_enqueue_style( 'form-match-check', plugins_url( 'assets/report.css', __FILE__ ), array(), '0.1.0' );
	wp_enqueue_script( 'form-match-check', plugins_url( 'assets/report.js', __FILE__ ), array(), '0.1.0', true );
}
