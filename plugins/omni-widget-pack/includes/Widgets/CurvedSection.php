<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * A Site Container with a layered wave along its bottom edge.
 *
 * Content is whatever the editor drops into the slot. The wave is two SVG paths:
 * the curve (normally the next section's color) and an accent band peeking out above it.
 */
final class CurvedSection extends SiteContainer {
	public function get_name() {
		return 'owp-curved-section';
	}

	public function get_title() {
		return esc_html__( 'Curved Section', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-divider-shape';
	}

	public function get_keywords() {
		return array( 'curve', 'wave', 'divider', 'section', 'container', 'banner' );
	}

	protected function get_shell_classes() {
		return 'owp-container owp-curved-section';
	}

	protected function register_background_preset() {
		// Yellow is this widget's default; the Background control below overrides it.
	}

	protected function register_controls() {
		parent::register_controls();

		$shell = '{{WRAPPER}} > .owp-container, {{WRAPPER}} > .elementor-widget-container > .owp-container';
		$this->start_controls_section( 'curve', array(
			'label' => esc_html__( 'Bottom Curve', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'show_curve', array(
			'label' => esc_html__( 'Show Curve', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'default' => 'yes',
			'return_value' => 'yes',
			'prefix_class' => 'owp-curve-',
		) );
		$this->add_control( 'curve_color', array(
			'label' => esc_html__( 'Curve Color', 'omni-widget-pack' ),
			'description' => esc_html__( 'Usually the background color of the section below.', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'default' => '#ffffff',
			'condition' => array( 'show_curve' => 'yes' ),
			'selectors' => array( $shell => '--owp-curve-color: {{VALUE}};' ),
		) );
		$this->add_control( 'curve_accent_color', array(
			'label' => esc_html__( 'Accent Band Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'default' => '#fde8a4',
			'condition' => array( 'show_curve' => 'yes' ),
			'selectors' => array( $shell => '--owp-curve-accent: {{VALUE}};' ),
		) );
		$this->add_control( 'curve_accent_size', array(
			'label' => esc_html__( 'Accent Band Thickness', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( '%' ),
			'range' => array( '%' => array( 'min' => 0, 'max' => 200 ) ),
			'default' => array( 'unit' => '%', 'size' => 100 ),
			'condition' => array( 'show_curve' => 'yes' ),
			'selectors' => array( $shell => '--owp-curve-accent-scale: calc({{SIZE}} / 100);' ),
		) );
		$this->add_responsive_control( 'curve_height', array(
			'label' => esc_html__( 'Curve Height', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'vw' ),
			'range' => array(
				'px' => array( 'min' => 16, 'max' => 240 ),
				'vw' => array( 'min' => 1, 'max' => 20 ),
			),
			'condition' => array( 'show_curve' => 'yes' ),
			'selectors' => array( $shell => '--owp-curve-height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_control( 'curve_flip', array(
			'label' => esc_html__( 'Mirror Curve', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'condition' => array( 'show_curve' => 'yes' ),
			'prefix_class' => 'owp-curve-flip-',
		) );
		$this->end_controls_section();
	}

	protected function render_decoration() {
		?>
		<div class="owp-curved-section__curve" aria-hidden="true">
			<svg viewBox="0 0 1440 120" preserveAspectRatio="none" focusable="false">
				<path class="owp-curved-section__accent" d="M0,60 C150,40 250,24 380,24 C600,24 760,70 1000,62 C1200,55 1340,18 1440,0 L1440,120 L0,120 Z"/>
				<path class="owp-curved-section__fill" d="M0,72 C150,52 250,38 380,38 C600,40 760,92 1000,86 C1200,80 1340,46 1440,28 L1440,120 L0,120 Z"/>
			</svg>
		</div>
		<?php
	}
}
