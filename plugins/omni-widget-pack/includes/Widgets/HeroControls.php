<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

trait HeroControls {
	protected function hero_shell_selector() {
		return '{{WRAPPER}} > .owp-filepino-hero-shell, {{WRAPPER}} > .elementor-widget-container > .owp-filepino-hero-shell';
	}

	/**
	 * CSS backgrounds are found late, so tell the browser about the hero image early.
	 * A separate mobile image is picked by container width, which preload cannot match.
	 */
	protected function preload_hero_image( $settings ) {
		static $done = false;
		if ( $done || ! empty( $settings['hero_mobile_background']['url'] ) || \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return;
		}
		$done = true;
		$image = $settings['hero_background'] ?? array();
		$url = empty( $image['id'] ) ? ( $image['url'] ?? '' ) : wp_get_attachment_image_url( absint( $image['id'] ), 'full' );
		printf(
			'<link rel="preload" as="image" href="%s" fetchpriority="high">',
			esc_url( $url ?: OWP_URL . 'assets/images/hero/skyline.webp' )
		);
	}

	protected function register_hero_image_controls() {
		$shell = $this->hero_shell_selector();
		$this->add_control( 'hero_background', array(
			'label' => esc_html__( 'Desktop Background Image', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
			'selectors' => array( $shell => '--owp-hero-background: url("{{URL}}");' ),
		) );
		$this->add_control( 'hero_mobile_background', array(
			'label' => esc_html__( 'Mobile Background Image', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
			'description' => esc_html__( 'Leave empty to use the desktop background on mobile.', 'omni-widget-pack' ),
			'selectors' => array( $shell => '--owp-hero-mobile-background: url("{{URL}}");' ),
		) );
		$this->add_control( 'hero_hide_framed_photo', array(
			'label' => esc_html__( 'Hide Framed Photo', 'omni-widget-pack' ),
			'description' => esc_html__( 'The framed photo appears below the hero content on tablet and mobile.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'prefix_class' => 'owp-hero-hide-framed-photo-',
		) );
		$this->add_control( 'hero_framed_photo', array(
			'label' => esc_html__( 'Framed Photo Image', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
			'condition' => array( 'hero_hide_framed_photo!' => 'yes' ),
			'selectors' => array( $shell => '--owp-hero-custom-photo: url("{{URL}}"); --owp-hero-custom-photo-size: cover; --owp-hero-custom-photo-clip: polygon(7% 0, 100% 0, 93% 100%, 0 100%);' ),
		) );
	}

	protected function register_hero_overlay_controls( $condition = array() ) {
		$shell = $this->hero_shell_selector();
		$this->start_controls_section( 'hero_overlay', array(
			'label' => esc_html__( 'Background Overlay', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
			'condition' => $condition,
		) );
		$this->add_control( 'hero_overlay_enabled', array(
			'label' => esc_html__( 'Use Custom Overlay', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'prefix_class' => 'owp-hero-overlay-',
		) );
		$enabled = array( 'hero_overlay_enabled' => 'yes' );
		$this->add_control( 'hero_overlay_direction', array(
			'label' => esc_html__( 'Overlay Direction', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => '',
			'options' => array(
				'' => esc_html__( 'Solid', 'omni-widget-pack' ),
				'90deg' => esc_html__( 'Fade from Left', 'omni-widget-pack' ),
				'270deg' => esc_html__( 'Fade from Right', 'omni-widget-pack' ),
				'180deg' => esc_html__( 'Fade from Top', 'omni-widget-pack' ),
				'0deg' => esc_html__( 'Fade from Bottom', 'omni-widget-pack' ),
			),
			'condition' => $enabled,
			'selectors' => array( $shell => '--owp-hero-overlay-angle: {{VALUE}};' ),
		) );
		$this->add_control( 'hero_overlay_color', array(
			'label' => esc_html__( 'Overlay Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'default' => '#000000',
			'alpha' => false,
			'condition' => $enabled,
			'selectors' => array( $shell => '--owp-hero-overlay-color: {{VALUE}};' ),
		) );
		$this->add_control( 'hero_overlay_opacity', array(
			'label' => esc_html__( 'Overlay Opacity', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( '%' ),
			'range' => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 1 ) ),
			'default' => array( 'unit' => '%', 'size' => 35 ),
			'condition' => $enabled,
			'selectors' => array( $shell => '--owp-hero-overlay-opacity: {{SIZE}}%;' ),
		) );
		$this->end_controls_section();
	}
}
