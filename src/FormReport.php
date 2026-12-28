<?php
/**
 * Presentation for an authorized form check.
 *
 * @package FormMatchCheck
 */

namespace AdrianBalquinta\FormMatchCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the report without echoing or storing the inspected markup.
 *
 * @since 0.1.0
 *
 * @param string $html Rendered main content supplied by the content filter.
 * @return string Escaped report markup to prepend to the original content.
 */
function render_form_report( string $html ): string {
	$report  = '<aside id="fmc-report" aria-labelledby="fmc-report-title">';
	$report .= '<div class="fmc-heading"><h2 id="fmc-report-title">' . esc_html__( 'Form Match Check', 'form-match-check' ) . '</h2>';
	$report .= '<span>' . esc_html__( 'Local site · Read only', 'form-match-check' ) . '</span></div>';

	if ( ! shortcode_exists( 'contact-form-7' ) ) {
		$report .= '<p>' . esc_html__( 'Contact Form 7 shortcode unavailable. Check plugin activation.', 'form-match-check' ) . '</p>';
	} else {
		$forms = read_form_tags( $html );

		// An unavailable parser cannot tell us whether the page contains any forms.
		if ( null === $forms ) {
			$report .= '<p>' . esc_html__( 'WordPress HTML API unavailable. Check the WordPress version.', 'form-match-check' ) . '</p>';
		} elseif ( array() === $forms ) {
			$report .= '<p>' . esc_html__( 'No forms found in this content.', 'form-match-check' ) . '</p>';
		} else {
			$report .= render_match_table( FormMatchAnalyzer::analyze( $forms ) );
		}
	}

	$report .= '<p class="fmc-scope">' . esc_html__( 'This report checks forms in the main content that WordPress sends to the browser. It skips headers, footers, forms inside iframes and forms added by JavaScript. Visitors may see different forms.', 'form-match-check' ) . '</p>';
	$report .= '<p class="fmc-verify"><strong>' . esc_html__( 'This plugin does not track leads.', 'form-match-check' ) . '</strong> ';
	$report .= esc_html__( 'It cannot confirm whether another service received a form submission.', 'form-match-check' ) . '</p>';

	return $report . '</aside>';
}

/**
 * Shows counts for all forms while keeping the Contact Form 7 advice conditional.
 *
 * @since 0.1.0
 *
 * @param array $analysis Ordered rows and counts returned by FormMatchAnalyzer.
 * @return string Results table and the relevant next step.
 */
function render_match_table( array $analysis ): string {
	$shared= $analysis['class_counts']['wpcf7-form'] ?? 0;
	$needs_id = false;
	$has_duplicate= false;
	$cf7_issue = false;
	$result = '';

	if ( $shared > 1 ) {
		$result .= '<p>' . sprintf(
			/* translators: 1: Form class in code tags, 2: number of matching forms. */
			esc_html__( '%1$s matches %2$d forms. This class alone can’t distinguish them.', 'form-match-check' ),
			'<code>wpcf7-form</code>',
			(int) $shared
		) . '</p>';
	}

	$result .= '<table><caption>' . esc_html__( 'Form matches in this page’s main content', 'form-match-check' ) . '</caption>';
	$result .= '<thead><tr>';
	$result .= '<th scope="col">' . esc_html__( 'Form', 'form-match-check' ) . '</th>';
	$result .= '<th scope="col">' . esc_html__( 'HTML ID', 'form-match-check' ) . '</th>';
	$result .= '<th scope="col">' . esc_html__( 'ID matches', 'form-match-check' ) . '</th>';
	$result .= '<th scope="col">' . esc_html__( 'Class matches', 'form-match-check' ) . '</th>';
	$result .= '</tr></thead><tbody>';

	foreach ( $analysis['forms'] as $form ) {
		$id       = $form['id'];
		$count    = null === $id ? 0 : $analysis['id_counts'][ $id ];
		$position = (int) $form['position'];
		$result  .= '<tr><th scope="row">' . $position . '</th>';

		if ( 1 !== $count ) {
			$needs_id = true;

			// Use the class to tailor advice. It cannot identify the saved form or its title.
			if ( in_array( 'wpcf7-form', $form['classes'], true ) ) {
				$cf7_issue = true;
			}
		}

		// A missing ID has no value to count. Only a single match gets a copy control.
		if ( null === $id ) {
			$result .= '<td><strong class="fmc-warning">' . esc_html__( 'Missing ID', 'form-match-check' ) . '</strong></td><td>—</td>';
		} else {
			$result .= '<td>' . render_attribute_text( $id );
			if ( 1 === $count ) {
				$result .= render_copy_button( $position );
			}
			$result .= '</td><td>' . (int) $count;
			if ( $count > 1 ) {
				$has_duplicate = true;
				$result       .= ' <strong class="fmc-warning">' . esc_html__( 'Repeated ID', 'form-match-check' ) . '</strong>';
			}
			$result .= '</td>';
		}

		// Display attribute values as text. Never build a selector from them.
		$classes = array();
		foreach ( $form['classes'] as $token ) {
			$classes[] = render_attribute_text( $token ) . ' × ' . (int) $analysis['class_counts'][ $token ];
		}
		$result .= '<td>' . ( $classes ? implode( '<br>', $classes ) : '—' ) . '</td></tr>';
	}

	$result .= '</tbody></table>';

	if ( ! $needs_id ) {
		return $result . '<p class="fmc-success">' . esc_html__( 'Each HTML ID matches one form in this page’s main content.', 'form-match-check' ) . '</p>';
	}

	return $result . render_correction_steps( $cf7_issue, $has_duplicate, isset( $analysis['id_counts']['quote-request'] ) );
}

/**
 * Preserves the exact decoded attribute, including literal entity-like text.
 *
 * @since 0.1.0
 *
 * @param string $value ID or class token read by the HTML API.
 * @return string Selectable code element.
 */
function render_attribute_text( string $value ): string {
	// esc_html() preserves existing entities. Protect literal ampersands from a second browser decode.
	return '<code>' . esc_html( str_replace( '&', '&amp;', $value ) ) . '</code>';
}

/**
 * Keeps the ID selectable even if the browser cannot write to the clipboard.
 *
 * @since 0.1.0
 *
 * @param int $position One-based form position for the accessible button label.
 * @return string Hidden button and status region for one unique ID.
 */
function render_copy_button( int $position ): string {
	return sprintf(
		'<button type="button" class="fmc-copy" hidden aria-label="%1$s" data-copied="%2$s" data-failed="%3$s">%4$s</button><span role="status"></span>',
		/* translators: %d: Form position in the main content. */
		esc_attr( sprintf( __( 'Copy ID for form %d', 'form-match-check' ), $position ) ),
		esc_attr__( 'ID copied.', 'form-match-check' ),
		esc_attr__( 'Select the ID and copy it manually.', 'form-match-check' ),
		esc_html__( 'Copy ID', 'form-match-check' )
	);
}

/**
 * Gives an example without inferring a title from a form’s position.
 *
 * @since 0.1.0
 *
 * @param bool $cf7_issue     Whether an affected form has the standard CF7 class.
 * @param bool $has_duplicate Whether two or more forms share an ID.
 * @param bool $example_used  Whether a scanned form already uses the example ID.
 * @return string Instructions for the page editor.
 */
function render_correction_steps( bool $cf7_issue, bool $has_duplicate, bool $example_used ): string {
	$steps  = '<div class="fmc-steps"><h3>' . esc_html__( 'Give each form a unique HTML ID', 'form-match-check' ) . '</h3><ol>';
	$steps .= '<li>' . esc_html__( 'Edit the page. The rows follow the order of the forms on the page.', 'form-match-check' );
	if ( $has_duplicate ) {
		$steps .= ' ' . esc_html__( 'Keep one occurrence of each repeated ID and change the others.', 'form-match-check' );
	}
	$steps .= '</li>';

	if ( $cf7_issue ) {
		$steps .= '<li>' . sprintf(
			/* translators: %s: The generated ID attribute in a Contact Form 7 shortcode. */
			esc_html__( 'In the Contact Form 7 Shortcode block, keep the existing %s and the shared class.', 'form-match-check' ),
			'<code>id</code>'
		);

		// An example must never suggest reusing an ID from another row.
		if ( $example_used ) {
			$steps .= ' ' . sprintf(
				/* translators: %s: Shortcode attribute for an HTML ID. */
				esc_html__( 'Add or update %s with an unused value. A form already uses “quote-request”.', 'form-match-check' ),
				'<code>html_id</code>'
			);
		} else {
			$steps .= ' ' . sprintf(
				/* translators: 1: Example shortcode attribute, 2: closing bracket, 3: attribute name. */
				esc_html__( 'For a quote form, add a space and %1$s before the closing %2$s. If %3$s is already there, change its value.', 'form-match-check' ),
				'<code>html_id="quote-request"</code>',
				'<code>]</code>',
				'<code>html_id</code>'
			);
		}
		$steps .= '</li>';
	} else {
		$steps .= '<li>' . esc_html__( 'Set an unused HTML ID in the tool that created the form.', 'form-match-check' ) . '</li>';
	}

	$steps .= '<li>' . esc_html__( 'Save the page. From Pages → All Pages, run Check forms again. Expect one match per ID.', 'form-match-check' ) . '</li>';
	return $steps . '</ol></div>';
}
