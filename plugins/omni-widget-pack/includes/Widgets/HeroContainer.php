<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class HeroContainer extends Widget_Nested_Base {
	use HeroControls;

	public function get_name() {
		return 'owp-hero-container';
	}

	public function get_title() {
		return esc_html__( 'Hero Container', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-banner';
	}

	public function get_categories() {
		return array( Plugin::CATEGORY );
	}

	public function get_style_depends() {
		return array( Plugin::FILEPINO_HERO_STYLE_HANDLE );
	}

	protected function get_default_children_elements() {
		$container = static function ( $title, $class, $settings, $children ) {
			return array(
				'elType' => 'container',
				'settings' => $settings + array(
					'_title' => $title,
					'css_classes' => $class,
					'content_width' => 'full',
					'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ),
				),
				'elements' => $children,
			);
		};
		$widget = static function ( $widget_type, $settings ) {
			return array(
				'elType' => 'widget',
				'widgetType' => $widget_type,
				'settings' => $settings,
				'elements' => array(),
			);
		};

		$actions = $container(
			__( 'Hero Actions', 'omni-widget-pack' ),
			'owp-hero-container__actions',
			array(
				'flex_direction' => 'row',
				'flex_align_items' => 'center',
				'flex_wrap' => 'wrap',
				'flex_gap' => array( 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '24', 'isLinked' => true ),
			),
			array(
				$widget( 'owp-button', array( 'label' => __( 'Talk to Us', 'omni-widget-pack' ), 'url' => array( 'url' => '#contact' ) ) ),
				$widget( 'owp-button', array( 'label' => __( 'Explore our services', 'omni-widget-pack' ), 'url' => array( 'url' => '#services' ), 'variant' => 'text' ) ),
			)
		);
		$copy = $container(
			__( 'Hero Copy', 'omni-widget-pack' ),
			'owp-hero-container__copy',
			array(
				'flex_direction' => 'column',
				'flex_gap' => array( 'unit' => 'px', 'size' => 22, 'column' => '22', 'row' => '22', 'isLinked' => true ),
			),
			array(
				$widget( 'heading', array(
					'title' => __( 'Your Integrated Business Services Platform', 'omni-widget-pack' ),
					'header_size' => 'h1',
					'title_color' => '#333333',
					'typography_typography' => 'custom',
					'typography_font_family' => 'Poppins',
					'typography_font_weight' => '600',
					'_css_classes' => 'owp-hero-container__heading',
				) ),
				$widget( 'text-editor', array(
					'editor' => '<p>' . esc_html__( 'Establish your company with confidence. Get connected support for registration, operations, and compliance—so you can focus on growing your Philippine business.', 'omni-widget-pack' ) . '</p>',
					'text_color' => '#333333',
					'typography_typography' => 'custom',
					'typography_font_family' => 'Poppins',
					'typography_font_weight' => '400',
					'_css_classes' => 'owp-hero-container__description',
				) ),
				$actions,
			)
		);

		$milestones = array();
		foreach ( ServiceMilestones::filepino_labels() as $icon => $label ) {
			$milestones[] = array( '_id' => $icon, 'label' => $label, 'filepino_icon' => $icon );
		}

		return array( $container(
			__( 'Hero Content', 'omni-widget-pack' ),
			'owp-hero-container__layout',
			array( 'flex_direction' => 'column' ),
			array(
				$copy,
				$widget( 'owp-service-milestones', array(
					'_css_classes' => 'owp-hero-container__milestones',
					'milestones' => $milestones,
				) ),
			)
		) );
	}

	protected function get_default_repeater_title_setting_key() {
		return '';
	}

	protected function get_default_children_placeholder_selector() {
		return '.owp-hero-container__slot';
	}

	protected function register_controls() {
		$shell = $this->hero_shell_selector();
		$this->start_controls_section( 'hero_layout', array( 'label' => esc_html__( 'Hero Layout', 'omni-widget-pack' ) ) );
		$this->register_hero_image_controls();
		$desktop_height = array( 'selectors' => array( $shell => '--owp-hero-min-height: {{SIZE}}{{UNIT}};' ) );
		$this->add_responsive_control( 'hero_min_height', array(
			'label' => esc_html__( 'Minimum Height', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'vh' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 1200 ), 'vh' => array( 'min' => 0, 'max' => 100 ) ),
			'description' => esc_html__( 'On narrow layouts the hero fits its content by default. Set a minimum height for tablet or mobile only when you need extra space.', 'omni-widget-pack' ),
			'selectors' => array( $shell => '--owp-hero-compact-min-height: {{SIZE}}{{UNIT}};' ),
			'device_args' => array(
				'desktop' => $desktop_height,
				'widescreen' => $desktop_height,
				'laptop' => $desktop_height,
			),
		) );
		$this->add_responsive_control( 'hero_copy_top', array(
			'label' => esc_html__( 'Content Top Spacing', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 450 ) ),
			'selectors' => array( $shell => '--owp-hero-copy-top: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
		$this->register_hero_overlay_controls();
		$this->register_hero_border_controls( $shell );
		$this->register_hero_typography_controls();
	}

	private function register_hero_border_controls( $shell ) {
		$this->start_controls_section( 'hero_border_section', array(
			'label' => esc_html__( 'Hero Border', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		// Elementor's border width is per side, so each edge can be set or left at zero.
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'hero_border',
			'selector' => $shell,
		) );
		$this->add_responsive_control( 'hero_border_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'rem', '%' ),
			// The background lives on an inner element, so the shell clips it to the rounded corners.
			'selectors' => array( $shell => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ),
		) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name' => 'hero_box_shadow',
			'selector' => $shell,
		) );
		$this->end_controls_section();
	}

	private function register_hero_typography_controls() {
		$this->start_controls_section( 'hero_typography', array(
			'label' => esc_html__( 'Hero Typography', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$copy = '{{WRAPPER}} .owp-hero-container__slot .owp-hero-container__copy';
		$heading = $copy . ' .owp-hero-container__heading .elementor-heading-title';
		$body = $copy . ' .owp-hero-container__description';

		$this->add_responsive_control( 'hero_heading_color', array(
			'label' => esc_html__( 'Heading Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( $heading => 'color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'hero_heading_typography',
			'label' => esc_html__( 'Heading Typography', 'omni-widget-pack' ),
			'selector' => $heading,
		) );
		$this->add_responsive_control( 'hero_body_color', array(
			'label' => esc_html__( 'Body Text Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'separator' => 'before',
			'selectors' => array( $body => 'color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'hero_body_typography',
			'label' => esc_html__( 'Body Typography', 'omni-widget-pack' ),
			'selector' => $body,
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$this->render_shell( true );
	}

	protected function content_template() {
		$this->render_shell( false );
	}

	private function render_shell( $print_children ) {
		$style = $print_children ? $this->hero_background_style( $this->get_settings_for_display() ) : '';
		?>
		<div class="owp-filepino-hero-shell"<?php if ( $style ) : ?> style="<?php echo esc_attr( $style ); ?>"<?php endif; ?>>
			<section class="owp-filepino-hero owp-hero-container owp-widget">
				<div class="owp-hero-container__slot">
					<?php if ( $print_children ) {
						foreach ( $this->get_children() as $child ) {
							$child->print_element();
						}
					} ?>
				</div>
				<div class="owp-filepino-hero__art" aria-hidden="true"></div>
			</section>
		</div>
		<?php
	}
}
