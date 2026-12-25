<?php
/**
 * Settings: defaults, reading and sanitizing. Everything is stored in one option.
 */

defined( 'ABSPATH' ) || exit;

class RTF_Settings {

	const OPTION = 'rtf_settings';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		$who  = array( 'adult', 'braces', 'child' );
		$gum_note = 'Use a medicated mouthwash only for a short course (1 to 2 weeks) and on the advice of your dentist.';
		return array(
			'texts'     => array(
				'title'        => 'Find your routine in two steps',
				'description'  => 'Answer two questions and we will suggest a matching toothbrush, toothpaste and mouthwash.',
				'subtitle'     => 'Our suggestion based on your answers',
				'badge'        => '{percent}% off when bought together',
				'button'       => 'Add {count} items to cart',
				'button_one'   => 'Add to cart',
				'added'        => 'Added to cart',
				'view_cart'    => 'View cart',
				'unavailable'  => 'One of the products in this routine is currently unavailable.',
				'prompt'       => 'Answer the questions to see your routine.',
				'no_match'     => 'There is no routine for this combination yet.',
				'fee_label'    => '{routine} discount',
				'cart_meta'    => 'Part of',
				'error'        => 'Could not add to cart. Please try again.',
			),
			'colors'    => array(
				'primary'   => '#183282',
				'accent'    => '#0f9fc0',
				'highlight' => '#e0245e',
				'warn'      => '#ffb400',
				'text'      => '#14213d',
				'muted'     => '#5b6478',
				'surface'   => '#ffffff',
				'border'    => '#e3e8f2',
				'tint1'     => '#183282',
				'tint2'     => '#ffb400',
				'tint3'     => '#0f9fc0',
				'tint4'     => '#e0245e',
			),
			'layout'    => array(
				'radius'         => 16,
				'show_intro'     => 1,
				'show_steps'     => 1,
				'show_old_price' => 1,
				'mobile_scroll'  => 1,
				'after_add'      => 'stay', // stay | cart
				'show_in_cart'   => 1,
				'persian_digits' => 0,
			),
			'discount'  => 10,
			'questions' => array(
				array(
					'id'      => 'who',
					'label'   => 'Who is it for?',
					'default' => 'adult',
					'options' => array(
						array( 'id' => 'adult', 'label' => 'Adult' ),
						array( 'id' => 'braces', 'label' => 'Wears braces' ),
						array( 'id' => 'child', 'label' => 'Child' ),
					),
				),
				array(
					'id'      => 'need',
					'label'   => 'What matters most?',
					'default' => 'sens',
					'options' => array(
						array( 'id' => 'daily', 'label' => 'Daily care' ),
						array( 'id' => 'sens', 'label' => 'Sensitivity' ),
						array( 'id' => 'white', 'label' => 'Whitening' ),
						array( 'id' => 'gum', 'label' => 'Gum care' ),
						array( 'id' => 'nofl', 'label' => 'Fluoride-free' ),
					),
				),
			),
			'routines'  => array(
				self::routine( 'kids', 'Kids routine', array( 'who' => array( 'child' ) ), 'For children under 6, use a pea-sized amount of toothpaste with adult supervision.' ),
				self::routine( 'braces-gum', 'Braces and gum care routine', array( 'who' => array( 'braces' ), 'need' => array( 'gum' ) ), $gum_note ),
				self::routine( 'braces', 'Braces routine', array( 'who' => array( 'braces' ) ) ),
				self::routine( 'daily', 'Daily care routine', array( 'who' => array( 'adult' ), 'need' => array( 'daily' ) ) ),
				self::routine( 'sensitive', 'Sensitive teeth routine', array( 'who' => array( 'adult' ), 'need' => array( 'sens' ) ) ),
				self::routine( 'white', 'Whitening routine', array( 'who' => array( 'adult' ), 'need' => array( 'white' ) ) ),
				self::routine( 'gum', 'Gum health routine', array( 'who' => array( 'adult' ), 'need' => array( 'gum' ) ), $gum_note ),
				self::routine( 'nofl', 'Fluoride-free routine', array( 'who' => array( 'adult' ), 'need' => array( 'nofl' ) ) ),
			),
		);
	}

	private static function routine( $id, $title, $conditions, $note = '' ) {
		return array(
			'id'         => $id,
			'title'      => $title,
			'subtitle'   => '',
			'conditions' => $conditions,
			'items'      => array(),
			'note'       => $note,
			'discount'   => '',
			'button'     => '',
			'enabled'    => 1,
		);
	}

	/**
	 * Saved settings merged over defaults (so new keys added in later versions always exist).
	 */
	public static function get() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved    = get_option( self::OPTION, null );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) ) {
			self::$cache = $defaults;
			return self::$cache;
		}
		$out = $defaults;
		foreach ( array( 'texts', 'colors', 'layout' ) as $group ) {
			if ( isset( $saved[ $group ] ) && is_array( $saved[ $group ] ) ) {
				$out[ $group ] = array_merge( $defaults[ $group ], $saved[ $group ] );
			}
		}
		foreach ( array( 'discount', 'questions', 'routines' ) as $key ) {
			if ( isset( $saved[ $key ] ) ) {
				$out[ $key ] = $saved[ $key ];
			}
		}
		self::$cache = $out;
		return self::$cache;
	}

	public static function save( $data ) {
		$clean = self::sanitize( $data );
		update_option( self::OPTION, $clean, true );
		self::$cache = null;
		return $clean;
	}

	public static function reset() {
		delete_option( self::OPTION );
		self::$cache = null;
	}

	public static function find_routine( $id ) {
		foreach ( self::get()['routines'] as $routine ) {
			if ( $routine['id'] === $id ) {
				return $routine;
			}
		}
		return null;
	}

	/** Discount percent that applies to a routine (its own value, or the global one). */
	public static function routine_discount( $routine ) {
		$value = isset( $routine['discount'] ) ? $routine['discount'] : '';
		if ( '' === $value || null === $value ) {
			$value = self::get()['discount'];
		}
		return max( 0, min( 100, (float) $value ) );
	}

	/* ---------------------------------------------------------------- sanitizing */

	private static function slug( $value, $fallback ) {
		$value = strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ) );
		return '' === $value ? $fallback : substr( $value, 0, 40 );
	}

	private static function text( $value ) {
		return sanitize_text_field( (string) $value );
	}

	private static function color( $value, $fallback ) {
		$value = sanitize_hex_color( (string) $value );
		return $value ? $value : $fallback;
	}

	public static function sanitize( $data ) {
		$defaults = self::defaults();
		$data     = is_array( $data ) ? $data : array();
		$out      = array();

		$out['texts'] = array();
		foreach ( $defaults['texts'] as $key => $default ) {
			$out['texts'][ $key ] = isset( $data['texts'][ $key ] ) ? self::text( $data['texts'][ $key ] ) : $default;
		}

		$out['colors'] = array();
		foreach ( $defaults['colors'] as $key => $default ) {
			$out['colors'][ $key ] = isset( $data['colors'][ $key ] ) ? self::color( $data['colors'][ $key ], $default ) : $default;
		}

		$layout        = isset( $data['layout'] ) && is_array( $data['layout'] ) ? $data['layout'] : array();
		$out['layout'] = array(
			'radius'    => isset( $layout['radius'] ) ? max( 0, min( 40, absint( $layout['radius'] ) ) ) : $defaults['layout']['radius'],
			'after_add' => ( isset( $layout['after_add'] ) && 'cart' === $layout['after_add'] ) ? 'cart' : 'stay',
		);
		foreach ( array( 'show_intro', 'show_steps', 'show_old_price', 'mobile_scroll', 'show_in_cart', 'persian_digits' ) as $flag ) {
			$out['layout'][ $flag ] = isset( $layout[ $flag ] ) ? ( empty( $layout[ $flag ] ) ? 0 : 1 ) : $defaults['layout'][ $flag ];
		}

		$out['discount'] = isset( $data['discount'] ) ? max( 0, min( 100, (float) $data['discount'] ) ) : $defaults['discount'];

		// Questions.
		$out['questions'] = array();
		$seen_q           = array();
		$questions        = isset( $data['questions'] ) && is_array( $data['questions'] ) ? array_values( $data['questions'] ) : array();
		foreach ( $questions as $qi => $q ) {
			if ( ! is_array( $q ) ) {
				continue;
			}
			$qid = self::slug( isset( $q['id'] ) ? $q['id'] : '', 'q' . ( $qi + 1 ) );
			while ( isset( $seen_q[ $qid ] ) ) {
				$qid .= '-2';
			}
			$seen_q[ $qid ] = true;
			$options        = array();
			$seen_o         = array();
			$raw_options    = isset( $q['options'] ) && is_array( $q['options'] ) ? array_values( $q['options'] ) : array();
			foreach ( $raw_options as $oi => $o ) {
				if ( ! is_array( $o ) ) {
					continue;
				}
				$oid = self::slug( isset( $o['id'] ) ? $o['id'] : '', 'o' . ( $oi + 1 ) );
				while ( isset( $seen_o[ $oid ] ) ) {
					$oid .= '-2';
				}
				$seen_o[ $oid ] = true;
				$options[]      = array(
					'id'    => $oid,
					'label' => self::text( isset( $o['label'] ) ? $o['label'] : '' ),
				);
			}
			$default            = isset( $q['default'] ) ? self::slug( $q['default'], '' ) : '';
			$out['questions'][] = array(
				'id'      => $qid,
				'label'   => self::text( isset( $q['label'] ) ? $q['label'] : '' ),
				'default' => isset( $seen_o[ $default ] ) ? $default : '',
				'options' => $options,
			);
		}

		// Routines.
		$out['routines'] = array();
		$seen_r          = array();
		$routines        = isset( $data['routines'] ) && is_array( $data['routines'] ) ? array_values( $data['routines'] ) : array();
		foreach ( $routines as $ri => $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$rid = self::slug( isset( $r['id'] ) ? $r['id'] : '', 'r' . ( $ri + 1 ) );
			while ( isset( $seen_r[ $rid ] ) ) {
				$rid .= '-2';
			}
			$seen_r[ $rid ] = true;

			$conditions = array();
			if ( isset( $r['conditions'] ) && is_array( $r['conditions'] ) ) {
				foreach ( $out['questions'] as $q ) {
					if ( empty( $r['conditions'][ $q['id'] ] ) || ! is_array( $r['conditions'][ $q['id'] ] ) ) {
						continue;
					}
					$valid = wp_list_pluck( $q['options'], 'id' );
					$picked = array_values( array_intersect( $valid, array_map( 'strval', $r['conditions'][ $q['id'] ] ) ) );
					if ( $picked ) {
						$conditions[ $q['id'] ] = $picked;
					}
				}
			}

			$items = array();
			if ( isset( $r['items'] ) && is_array( $r['items'] ) ) {
				foreach ( $r['items'] as $item ) {
					$pid = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
					if ( ! $pid ) {
						continue;
					}
					$items[] = array(
						'product_id' => $pid,
						'label'      => self::text( isset( $item['label'] ) ? $item['label'] : '' ),
					);
					if ( count( $items ) >= 6 ) {
						break;
					}
				}
			}

			$discount = isset( $r['discount'] ) ? trim( (string) $r['discount'] ) : '';
			$out['routines'][] = array(
				'id'         => $rid,
				'title'      => self::text( isset( $r['title'] ) ? $r['title'] : '' ),
				'subtitle'   => self::text( isset( $r['subtitle'] ) ? $r['subtitle'] : '' ),
				'conditions' => $conditions,
				'items'      => $items,
				'note'       => sanitize_textarea_field( isset( $r['note'] ) ? (string) $r['note'] : '' ),
				'discount'   => '' === $discount ? '' : max( 0, min( 100, (float) $discount ) ),
				'button'     => self::text( isset( $r['button'] ) ? $r['button'] : '' ),
				'enabled'    => empty( $r['enabled'] ) ? 0 : 1,
			);
		}

		return $out;
	}

	/* ---------------------------------------------------------------- helpers */

	public static function digits( $value ) {
		$value = (string) $value;
		if ( empty( self::get()['layout']['persian_digits'] ) ) {
			return $value;
		}
		return strtr( $value, array( '0' => "\u{06F0}", '1' => "\u{06F1}", '2' => "\u{06F2}", '3' => "\u{06F3}", '4' => "\u{06F4}", '5' => "\u{06F5}", '6' => "\u{06F6}", '7' => "\u{06F7}", '8' => "\u{06F8}", '9' => "\u{06F9}", '.' => "\u{066B}" ) );
	}

	public static function count_word( $n ) {
		$words = array( 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six' );
		return isset( $words[ $n ] ) ? $words[ $n ] : self::digits( $n );
	}
}
