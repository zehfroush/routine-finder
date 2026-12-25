<?php
/**
 * Optional: shows the finder as an element in Flatsome's UX Builder.
 * Does nothing when Flatsome is not active.
 */

defined( 'ABSPATH' ) || exit;

class RTF_Flatsome {

	public static function init() {
		add_action( 'ux_builder_setup', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		if ( ! function_exists( 'add_ux_builder_shortcode' ) ) {
			return;
		}
		add_ux_builder_shortcode(
			'routine_finder',
			array(
				'name'     => 'Routine Finder',
				'category' => 'Content',
				'info'     => '{{ title }}',
				'wrap'     => false,
				'options'  => array(
					'title'       => array(
						'type'    => 'textfield',
						'heading' => 'Title (empty = use plugin settings)',
						'default' => '',
					),
					'description' => array(
						'type'    => 'textarea',
						'heading' => 'Description (empty = use plugin settings)',
						'default' => '',
					),
					'class'       => array(
						'type'    => 'textfield',
						'heading' => 'CSS class',
						'default' => '',
					),
				),
			)
		);
	}
}
