<?php
/**
 * Unit tests for the matching rules, independent of WordPress.
 *
 * @package FormMatchCheck
 */

namespace AdrianBalquinta\FormMatchCheck\Tests;

use AdrianBalquinta\FormMatchCheck\FormMatchAnalyzer;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/src/FormMatchAnalyzer.php';

/**
 * Checks form counts and the correction used in the local demo.
 */
final class FormMatchAnalyzerTest extends TestCase {

	/**
	 * Adding an ID to Quote changes only the ID matches.
	 */
	public function test_shared_class_stays_ambiguous_after_unique_ids_are_added(): void {
		$forms = array(
			array(
				'id' => 'support-request',
				'classes' => array( 'wpcf7-form', 'init' ),
			),
			array(
				'id' => null,
				'classes' => array( 'wpcf7-form', 'init' ),
			),
		);

		$before = FormMatchAnalyzer::analyze($forms);
		self::assertCount( 2, $before['forms'] );
		self::assertSame( array( 1, 2 ), array_column( $before['forms'], 'position' ) );
		self::assertSame( 'support-request', $before['forms'][0]['id'] );
		self::assertNull( $before['forms'][1]['id'] );
		self::assertSame( 1, $before['id_counts']['support-request'] );
		self::assertArrayNotHasKey( 'quote-request', $before['id_counts'] );
		self::assertSame( 2, $before['class_counts']['wpcf7-form'] );

		// Simulate the one change to the rendered attributes after the shortcode edit.
		$forms[1]['id'] = 'quote-request';
		$after = FormMatchAnalyzer::analyze( $forms );

		self::assertCount( 2, $after['forms'] );
		self::assertSame( array( 1, 2 ), array_column( $after['forms'], 'position' ) );
		self::assertSame( 'support-request', $after['forms'][0]['id'] );
		self::assertSame( 'quote-request', $after['forms'][1]['id'] );
		self::assertSame( 1, $after['id_counts']['support-request'] );
		self::assertSame( 1, $after['id_counts']['quote-request'] );
		self::assertSame( 2, $after['class_counts']['wpcf7-form'] );
		self::assertSame( $before['class_counts'], $after['class_counts'] );
	}

	/**
	 * Repeated IDs count both forms, while missing IDs never form a group.
	 */
	public function test_duplicate_ids_exclude_missing_ids(): void {
		$result = FormMatchAnalyzer::analyze(
			array(
				array(
					'id' => 'shared',
					'classes' => array(),
				),
				array(
					'id'  => 'shared',
					'classes' => array(),
				),
				array(
					'id' => null,
					'classes' => array(),
				),
				array(
					'id' => '',
					'classes' => array(),
				),
			)
		);

		self::assertSame( array( 'shared' => 2 ), $result['id_counts'] );
		self::assertNull( $result['forms'][3]['id'] );
		self::assertCount( 4, $result['forms'] );
	}

	/**
	 * Only one occurrence of a token per form contributes to the total.
	 */
	public function test_repeated_tokens_count_once_per_form(): void {
		$result = FormMatchAnalyzer::analyze(
			array(
				array(
					'id'      => null,
					'classes' => array( 'x', 'x', 'y' ),
				),
				array(
					'id'      => null,
					'classes' => array( 'x', 'x' ),
				),
			)
		);

		self::assertSame(
			array(
				'x' => 2,
				'y' => 1,
			),
			$result['class_counts']
		);
		self::assertSame( array( 'x', 'y' ), $result['forms'][0]['classes'] );
	}

	/**
	 * Similar strings and matches in a different attribute stay separate.
	 */
	public function test_partial_and_case_variant_values_do_not_merge(): void {
		$result = FormMatchAnalyzer::analyze(
			array(
				array(
					'id'      => 'quote',
					'classes' => array( 'wpcf7-form' ),
				),
				array(
					'id'      => 'quote-more',
					'classes' => array( 'wpcf7-form-extra', 'quote' ),
				),
				array(
					'id'      => 'Quote',
					'classes' => array( 'WPCF7-FORM', 'quote' ),
				),
			)
		);

		self::assertSame(
			array(
				'quote'      => 1,
				'quote-more' => 1,
				'Quote'      => 1,
			),
			$result['id_counts']
		);
		self::assertSame( 1, $result['class_counts']['wpcf7-form'] );
		self::assertSame( 1, $result['class_counts']['wpcf7-form-extra'] );
		self::assertSame( 1, $result['class_counts']['WPCF7-FORM'] );
		self::assertSame( 2, $result['class_counts']['quote'] );
	}

	/**
	 * Preserve numeric-looking attribute text for exact lookup and display.
	 */
	public function test_zero_is_a_real_id_and_token(): void {
		$result = FormMatchAnalyzer::analyze(
			array(
				array(
					'id'      => '0',
					'classes' => array( '0', '00' ),
				),
				array(
					'id'      => '00',
					'classes' => array( '0' ),
				),
			)
		);

		self::assertSame( '0', $result['forms'][0]['id'] );
		self::assertSame( 1, $result['id_counts']['0'] );
		self::assertSame( 1, $result['id_counts']['00'] );
		self::assertSame( 2, $result['class_counts']['0'] );
		self::assertSame( 1, $result['class_counts']['00'] );
	}

	/**
	 * Zero forms produce empty lists and counts.
	 */
	public function test_empty_input_returns_no_matches(): void {
		$result = FormMatchAnalyzer::analyze( array() );

		self::assertSame( array(), $result['forms'] );
		self::assertSame( array(), $result['id_counts'] );
		self::assertSame( array(), $result['class_counts'] );
	}
}
