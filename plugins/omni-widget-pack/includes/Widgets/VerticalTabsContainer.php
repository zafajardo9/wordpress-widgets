<?php
/**
 * Vertical Tabs preset with two editable Elementor containers per panel.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

defined( 'ABSPATH' ) || exit;

final class VerticalTabsContainer extends VerticalTabs {
	protected const DEFAULT_APPEARANCE = 'hero';

	public function get_name() {
		return 'owp-vertical-tabs-container';
	}

	public function get_title() {
		return esc_html__( 'Omni Vertical Tabs Container', 'omni-widget-pack' );
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), [ 'omni', 'hero', 'banner', 'services' ] );
	}

	protected function get_default_children_elements() {
		$tabs = parent::get_default_children_elements();
		// Use native controls so each banner stays independently editable.
		$banner = [
			'min_height' => [ 'unit' => 'px', 'size' => 320 ],
			'flex_justify_content' => 'center',
			'padding' => [ 'unit' => '%', 'top' => '4', 'right' => '6', 'bottom' => '4', 'left' => '6', 'isLinked' => false ],
			'background_background' => 'classic',
			'background_position' => 'center right',
			'background_size' => 'cover',
			'background_repeat' => 'no-repeat',
			'background_overlay_background' => 'gradient',
			'background_overlay_color' => '#FFFFFF',
			'background_overlay_color_stop' => [ 'unit' => '%', 'size' => 46 ],
			'background_overlay_color_b' => '#FFFFFF00',
			'background_overlay_color_b_stop' => [ 'unit' => '%', 'size' => 80 ],
			'background_overlay_gradient_type' => 'linear',
			'background_overlay_gradient_angle' => [ 'unit' => 'deg', 'size' => 90 ],
			'background_overlay_opacity' => [ 'unit' => 'px', 'size' => 1 ],
		];
		foreach ( $tabs as $index => $tab ) {
			$tabs[ $index ]['settings']['content_width'] = 'full';
			foreach ( [ __( 'Hero / Banner', 'omni-widget-pack' ), __( 'Tab Content', 'omni-widget-pack' ) ] as $region => $title ) {
				$tabs[ $index ]['elements'][] = [
					'elType' => 'container',
					'settings' => [
						'_title' => $title,
						'content_width' => 'full',
						'flex_direction' => 'column',
					] + ( 0 === $region ? $banner : [] ),
					'elements' => [],
				];
			}
		}
		return $tabs;
	}
}
