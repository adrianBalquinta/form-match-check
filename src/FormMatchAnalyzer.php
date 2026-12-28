<?php
/**
 * Exact form matching without a WordPress bootstrap.
 *
 * @package FormMatchCheck
 */

namespace AdrianBalquinta\FormMatchCheck;

/**
 * Counts how many distinct forms share each HTML ID or class token.
 *
 * @since 0.1.0
 */
final class FormMatchAnalyzer {

	/**
	 * Builds ordered rows and separate ID and class counts for one page.
	 *
	 * Each input row contains an ID (string or null) and a list of class tokens.
	 * Positions start at one. Missing IDs have no entry in the ID counts.
	 *
	 * @since 0.1.0
	 *
	 * @param array[] $forms Form attributes in document order.
	 * @return array {
	 *     Matching results for the supplied forms.
	 *
	 *     @type array[] $forms        Position, ID and distinct classes for each form.
	 *     @type int[]   $id_counts    Number of forms per exact ID.
	 *     @type int[]   $class_counts Number of forms per exact class token.
	 * }
	 */
	public static function analyze( array $forms ): array {
		$rows = array();
		$id_counts = array();
		$class_counts = array();

		foreach ( $forms as $form ) {
			// A string ID of "0" is present. Only an empty or absent ID is missing.
			$id = '' === $form['id'] ? null : $form['id'];
			if ( null !== $id ) {
				$id_counts[ $id ] = ( $id_counts[ $id ] ?? 0 ) + 1;
			}

			// Deduplicate within this form. The next form can count the same token again.
			$classes = array_values( array_unique( $form['classes'], SORT_STRING ) );
			foreach ( $classes as $token ) {
				$class_counts[ $token ] = ( $class_counts[ $token ] ?? 0 ) + 1;
			}

			$rows[] = array(
				'position' => count( $rows ) + 1,
				'id' => $id,
				'classes' => $classes,
			);
		}

		return array(
			'forms' => $rows,
			'id_counts' => $id_counts,
			'class_counts' => $class_counts,
		);
	}
}
