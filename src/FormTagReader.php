<?php
/**
 * WordPress HTML adapter for rendered page content.
 *
 * @package FormMatchCheck
 */

namespace AdrianBalquinta\FormMatchCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Reads only the ID and class tokens from each opening form tag.
 *
 * @since 0.1.0
 *
 * @param string $html Rendered main content from the selected page.
 * @return array[]|null Ordered ID and class records, an empty list if no forms
 *                      were found, or null if the required HTML API is missing.
 */
function read_form_tags( string $html ): ?array {
	if ( ! class_exists( \WP_HTML_Tag_Processor::class )
		|| ! method_exists( \WP_HTML_Tag_Processor::class, 'class_list' ) ) {
		return null;
	}

	$tags  = new \WP_HTML_Tag_Processor( $html );
	$forms = array();

	// Target form elements only. Wrapper IDs and input values never enter the results.
	while ( $tags->next_tag( 'FORM' ) ) {
		$id = $tags->get_attribute( 'id' );

		// A missing attribute returns null and a bare id returns true.
		// Materialize the class iterator before the processor moves to another tag.
		$forms[] = array(
			'id'      => is_string( $id ) ? $id : null,
			'classes' => iterator_to_array( $tags->class_list(), false ),
		);
	}

	return $forms;
}
