<?php
/**
 * Content Panel widget: a tinted header bar above a rich-text body.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * A titled panel, such as an "Overview" box, with a WYSIWYG body.
 */
class ContentPanel extends BaseWidget {

	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Plugin::FILEPINO_FONT_HANDLE ) );
	}

	public function get_name() {
		return 'owp-content-panel';
	}

	public function get_title() {
		return esc_html__( 'Content Panel', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-text-area';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'content', 'panel', 'overview', 'box', 'text', 'heading', 'summary' ) );
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_panel_style_controls();
		$this->register_header_style_controls();
		$this->register_body_style_controls();
	}

	private function register_content_controls() {
		$this->start_controls_section( 'section_content', array(
			'label' => esc_html__( 'Content', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_CONTENT,
		) );

		$this->field( 'title', esc_html__( 'Heading', 'omni-widget-pack' ), Controls_Manager::TEXT, esc_html__( 'Overview', 'omni-widget-pack' ), array(
			'dynamic' => array( 'active' => true ),
		) );
		$this->heading_tag_control( 'heading_tag', 'h2' );

		$this->field( 'content', esc_html__( 'Content', 'omni-widget-pack' ), Controls_Manager::WYSIWYG, '<p>' . esc_html__( 'Introduce the topic in a sentence or two. This guide explains:', 'omni-widget-pack' ) . '</p><ul><li>' . esc_html__( 'First point – a short explanation.', 'omni-widget-pack' ) . '</li><li>' . esc_html__( 'Second point – a short explanation.', 'omni-widget-pack' ) . '</li><li>' . esc_html__( 'Third point – a short explanation.', 'omni-widget-pack' ) . '</li></ul>', array(
			'dynamic' => array( 'active' => true ),
		) );

		$this->end_controls_section();
	}

	private function register_panel_style_controls() {
		$this->start_controls_section( 'section_panel_style', array(
			'label' => esc_html__( 'Panel', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'panel_background',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .owp-content-panel',
		) );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'panel_border',
			'selector' => '{{WRAPPER}} .owp-content-panel',
		) );
		$this->radius_control( 'panel_radius', '.owp-content-panel' );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name' => 'panel_shadow',
			'selector' => '{{WRAPPER}} .owp-content-panel',
		) );

		$this->end_controls_section();
	}

	private function register_header_style_controls() {
		$this->start_controls_section( 'section_header_style', array(
			'label' => esc_html__( 'Header', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'title_typography',
			'selector' => '{{WRAPPER}} .owp-content-panel__title',
		) );
		$this->color_control( 'title_color', esc_html__( 'Text Color', 'omni-widget-pack' ), '.owp-content-panel__title', '--owp-content-panel-title-color' );
		$this->align_control( 'title_align', '.owp-content-panel__header', false );
		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'header_background',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .owp-content-panel__header',
		) );
		$this->padding_control( 'header_padding', '.owp-content-panel__header' );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'header_border',
			'selector' => '{{WRAPPER}} .owp-content-panel__header',
		) );
		$this->radius_control( 'header_radius', '.owp-content-panel__header' );

		$this->end_controls_section();
	}

	private function register_body_style_controls() {
		$this->start_controls_section( 'section_body_style', array(
			'label' => esc_html__( 'Content', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'body_typography',
			'selector' => '{{WRAPPER}} .owp-content-panel__body',
		) );
		$this->color_control( 'body_color', esc_html__( 'Text Color', 'omni-widget-pack' ), '.owp-content-panel__body', '--owp-content-panel-text-color' );
		$this->color_control( 'link_color', esc_html__( 'Link Color', 'omni-widget-pack' ), '.owp-content-panel__body a', '--owp-content-panel-link-color' );
		$this->color_control( 'bullet_color', esc_html__( 'Bullet Color', 'omni-widget-pack' ), '.owp-content-panel__body li::marker', '--owp-content-panel-bullet-color' );
		$this->align_control( 'body_align', '.owp-content-panel__body', true );
		$this->add_group_control( Group_Control_Background::get_type(), array(
			'name' => 'body_background',
			'types' => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .owp-content-panel__body',
		) );
		$this->padding_control( 'body_padding', '.owp-content-panel__body' );
		$this->slider_control( 'paragraph_spacing', esc_html__( 'Paragraph Spacing', 'omni-widget-pack' ), '--owp-content-panel-gap', 0, 48 );
		$this->slider_control( 'list_indent', esc_html__( 'List Indent', 'omni-widget-pack' ), '--owp-content-panel-list-indent', 0, 80 );
		$this->slider_control( 'list_item_spacing', esc_html__( 'List Item Spacing', 'omni-widget-pack' ), '--owp-content-panel-item-gap', 0, 32 );

		$this->end_controls_section();
	}

	private function color_control( $id, $label, $selector, $variable ) {
		$this->add_control( $id, array(
			'label' => $label,
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .owp-content-panel' => $variable . ': {{VALUE}};' ),
		) );
	}

	private function slider_control( $id, $label, $variable, $min, $max ) {
		$this->add_responsive_control( $id, array(
			'label' => $label,
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em', 'rem' ),
			'range' => array( 'px' => array( 'min' => $min, 'max' => $max ) ),
			'selectors' => array( '{{WRAPPER}} .owp-content-panel' => $variable . ': {{SIZE}}{{UNIT}};' ),
		) );
	}

	private function padding_control( $id, $selector ) {
		$this->add_responsive_control( $id, array(
			'label' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', 'rem', '%' ),
			'selectors' => array(
				'{{WRAPPER}} ' . $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );
	}

	private function radius_control( $id, $selector ) {
		$this->add_responsive_control( $id, array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%', 'em' ),
			'selectors' => array(
				'{{WRAPPER}} ' . $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );
	}

	private function align_control( $id, $selector, $justify ) {
		$options = array(
			'left' => array( 'title' => esc_html__( 'Left', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-left' ),
			'center' => array( 'title' => esc_html__( 'Center', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-center' ),
			'right' => array( 'title' => esc_html__( 'Right', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-right' ),
		);
		if ( $justify ) {
			$options['justify'] = array( 'title' => esc_html__( 'Justified', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-justify' );
		}
		$this->add_responsive_control( $id, array(
			'label' => esc_html__( 'Alignment', 'omni-widget-pack' ),
			'type' => Controls_Manager::CHOOSE,
			'options' => $options,
			'selectors' => array( '{{WRAPPER}} ' . $selector => 'text-align: {{VALUE}};' ),
		) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$title = trim( (string) ( $settings['title'] ?? '' ) );
		$content = (string) ( $settings['content'] ?? '' );
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h2' );
		if ( '' === $title && '' === trim( $content ) ) {
			return;
		}
		?>
		<section class="owp-content-panel owp-widget">
			<?php if ( '' !== $title ) : ?>
				<div class="owp-content-panel__header">
					<<?php echo esc_html( $tag ); ?> class="owp-content-panel__title owp-widget-title"><?php echo wp_kses_post( $title ); ?></<?php echo esc_html( $tag ); ?>>
				</div>
			<?php endif; ?>
			<?php if ( '' !== trim( $content ) ) : ?>
				<div class="owp-content-panel__body"><?php echo $this->parse_text_editor( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor sanitizes WYSIWYG output. ?></div>
			<?php endif; ?>
		</section>
		<?php
	}
}
