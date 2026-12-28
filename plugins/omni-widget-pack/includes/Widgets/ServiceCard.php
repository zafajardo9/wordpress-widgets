<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Omni\WidgetPack\ButtonStyles;

defined( 'ABSPATH' ) || exit;

final class ServiceCard extends BaseWidget {
	const NAME_TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p' );

	public function get_name() {
		return 'owp-service-card';
	}

	public function get_title() {
		return esc_html__( 'Service Card', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_card_style();
		$this->register_category_style();
		$this->register_name_style();
		$this->register_editor_style();
		$this->register_button_style();
	}

	private function register_content_controls() {
		$this->content_section();
		// Control IDs predate the redesign; keeping them carries saved cards' text over.
		$this->field( 'subtitle', esc_html__( 'Text Category', 'omni-widget-pack' ), Controls_Manager::TEXT, esc_html__( 'Business Operations & Outsourcing', 'omni-widget-pack' ) );
		$this->field( 'heading', esc_html__( 'Service Name', 'omni-widget-pack' ), Controls_Manager::TEXT, esc_html__( 'Accounting, Bookkeeping & Tax Compliance', 'omni-widget-pack' ) );
		$this->field(
			'description',
			esc_html__( 'Text Editor', 'omni-widget-pack' ),
			Controls_Manager::WYSIWYG,
			'<p>' . esc_html__( 'We keep your books and taxes compliant.', 'omni-widget-pack' ) . '</p>'
				. '<p>' . esc_html__( 'Whether you need accounting, bookkeeping, or tax compliance, we handle your financial records and tax obligations to keep your business compliant.', 'omni-widget-pack' ) . '</p>'
		);
		$this->end_controls_section();

		$this->start_controls_section( 'button_content', array( 'label' => esc_html__( 'Button', 'omni-widget-pack' ) ) );
		$this->field( 'action_text', esc_html__( 'Label', 'omni-widget-pack' ), Controls_Manager::TEXT, esc_html__( 'Learn More', 'omni-widget-pack' ) );
		$this->field( 'action_url', esc_html__( 'Link', 'omni-widget-pack' ), Controls_Manager::URL, array( 'url' => '#' ) );
		$this->field( 'action_variant', esc_html__( 'Style', 'omni-widget-pack' ), Controls_Manager::SELECT, 'primary', array(
			'options' => ButtonStyles::variants(),
			'description' => esc_html__( 'Choose a site-wide preset. Use the Style tab to customize this button.', 'omni-widget-pack' ),
		) );
		$this->button_content_control();
		$this->field( 'action_icon', esc_html__( 'Icon After Text', 'omni-widget-pack' ), Controls_Manager::ICONS, null, array(
			'description' => esc_html__( 'Text + Icon uses a double chevron when no icon is selected.', 'omni-widget-pack' ),
			'condition' => array( 'button_content_mode!' => 'text' ),
		) );
		$this->end_controls_section();
	}

	private function register_card_style() {
		$this->style_section( 'card_style', esc_html__( 'Card', 'omni-widget-pack' ) );
		$this->add_control( 'card_background', array(
			'label' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'default' => '#eaf0f5',
			'selectors' => array( '{{WRAPPER}} .owp-service-card' => '--owp-service-card-bg: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'card_border',
			'selector' => '{{WRAPPER}} .owp-service-card',
		) );
		$this->add_responsive_control( 'card_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card' => '--owp-service-card-radius: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'card_padding', array(
			'label' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card__copy' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'card_gap', array(
			'label' => esc_html__( 'Space Between Items', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card__copy' => 'gap: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_category_style() {
		$this->style_section( 'category_style', esc_html__( 'Text Category', 'omni-widget-pack' ) );
		$this->start_controls_tabs( 'category_colors' );
		$this->start_controls_tab( 'category_colors_normal', array( 'label' => esc_html__( 'Normal', 'omni-widget-pack' ) ) );
		$this->color( 'category_color', esc_html__( 'Text Color', 'omni-widget-pack' ), '.owp-service-card__badge', 'color' );
		$this->color( 'category_background', esc_html__( 'Background Color', 'omni-widget-pack' ), '.owp-service-card__badge', 'background-color' );
		$this->end_controls_tab();

		$this->start_controls_tab( 'category_colors_hover', array( 'label' => esc_html__( 'Hover', 'omni-widget-pack' ) ) );
		$hover_selector = '.owp-service-card:is(:hover, :focus-within) .owp-service-card__badge';
		$this->color( 'category_hover_color', esc_html__( 'Text Color', 'omni-widget-pack' ), $hover_selector, 'color' );
		$this->color( 'category_hover_background', esc_html__( 'Background Color', 'omni-widget-pack' ), $hover_selector, 'background-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->typography( 'subtitle_typography', '.owp-service-card__badge' );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'category_border',
			'selector' => '{{WRAPPER}} .owp-service-card__badge',
		) );
		$this->add_responsive_control( 'category_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card__badge' => 'border-radius: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'category_padding', array(
			'label' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', 'rem' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_name_style() {
		$this->style_section( 'name_style', esc_html__( 'Service Name', 'omni-widget-pack' ) );
		$this->color( 'name_color', esc_html__( 'Text Color', 'omni-widget-pack' ), '.owp-service-card__name', 'color' );
		$this->typography( 'heading_typography', '.owp-service-card__name' );
		$this->add_control( 'name_tag', array(
			'label' => esc_html__( 'HTML Tag', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => array_combine( self::NAME_TAGS, array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'p' ) ),
		) );
		$this->end_controls_section();
	}

	private function register_editor_style() {
		$this->style_section( 'editor_style', esc_html__( 'Text Editor', 'omni-widget-pack' ) );
		$this->color( 'editor_color', esc_html__( 'Text Color', 'omni-widget-pack' ), '.owp-service-card__content, {{WRAPPER}} .owp-service-card__content :is(p, li)', 'color' );
		$this->color( 'editor_link_color', esc_html__( 'Link Color', 'omni-widget-pack' ), '.owp-service-card__content a', 'color' );
		$this->typography( 'body_typography', '.owp-service-card__content, {{WRAPPER}} .owp-service-card__content :is(p, li)' );
		$this->add_responsive_control( 'editor_paragraph_spacing', array(
			'label' => esc_html__( 'Paragraph Spacing', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'em', 'rem' ),
			'selectors' => array( '{{WRAPPER}} .owp-service-card__content > * + *' => 'margin-block-start: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_button_style() {
		$this->style_section( 'button_style', esc_html__( 'Button', 'omni-widget-pack' ) );
		$button = '.owp-service-card__copy > a.owp-action';
		$hover = $button . ':is(:hover, :focus-visible)';

		$this->start_controls_tabs( 'action_colors' );
		$this->start_controls_tab( 'action_colors_normal', array( 'label' => esc_html__( 'Normal', 'omni-widget-pack' ) ) );
		$this->color( 'action_color', esc_html__( 'Text Color', 'omni-widget-pack' ), $button, '--owp-action-fg' );
		$this->color( 'action_background', esc_html__( 'Background Color', 'omni-widget-pack' ), $button, '--owp-action-bg' );
		$this->end_controls_tab();

		$this->start_controls_tab( 'action_colors_hover', array( 'label' => esc_html__( 'Hover', 'omni-widget-pack' ) ) );
		$this->color( 'action_hover_color', esc_html__( 'Text Color', 'omni-widget-pack' ), $hover, '--owp-action-fg' );
		$this->color( 'action_hover_background', esc_html__( 'Background Color', 'omni-widget-pack' ), $hover, 'background-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->typography( 'action_typography', '.owp-service-card .owp-action' );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name' => 'action_border',
			'selector' => '{{WRAPPER}} ' . $button,
		) );
		$this->add_responsive_control( 'action_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} ' . $button => 'border-radius: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'action_padding', array(
			'label' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} ' . $button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'action_alignment', array(
			'label' => esc_html__( 'Alignment', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'options' => array(
				'' => esc_html__( 'Default', 'omni-widget-pack' ),
				'flex-start' => esc_html__( 'Start', 'omni-widget-pack' ),
				'center' => esc_html__( 'Center', 'omni-widget-pack' ),
				'flex-end' => esc_html__( 'End', 'omni-widget-pack' ),
				'stretch' => esc_html__( 'Full Width', 'omni-widget-pack' ),
			),
			'selectors' => array( '{{WRAPPER}} ' . $button => 'align-self: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	private function style_section( $id, $label ) {
		$this->start_controls_section( $id, array(
			'label' => $label,
			'tab' => Controls_Manager::TAB_STYLE,
		) );
	}

	private function color( $id, $label, $selector, $property ) {
		$this->add_control( $id, array(
			'label' => $label,
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} ' . $selector => $property . ': {{VALUE}};' ),
		) );
	}

	private function typography( $name, $selector ) {
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => $name,
			'selector' => '{{WRAPPER}} ' . $selector,
		) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$has_badge = '' !== trim( (string) $settings['subtitle'] );
		$tag = in_array( $settings['name_tag'] ?? '', self::NAME_TAGS, true ) ? $settings['name_tag'] : 'h3';
		$variant = $settings['action_variant'] ?? 'primary';
		if ( ! isset( ButtonStyles::variants()[ $variant ] ) ) {
			$variant = 'primary';
		}
		$icon = $settings['action_icon'] ?? array();
		$content_mode = $settings['button_content_mode'] ?? 'auto';
		?>
		<article class="owp-service-card owp-widget<?php echo $has_badge ? ' owp-service-card--has-badge' : ''; ?>">
			<?php if ( $has_badge ) : ?>
				<p class="owp-service-card__badge"><?php echo esc_html( $settings['subtitle'] ); ?></p>
			<?php endif; ?>
			<div class="owp-service-card__copy">
				<?php if ( $settings['heading'] ) : ?>
					<<?php echo $tag; ?> class="owp-service-card__name"><?php echo esc_html( $settings['heading'] ); ?></<?php echo $tag; ?>>
				<?php endif; ?>
				<?php if ( $settings['description'] ) : ?>
					<div class="owp-service-card__content"><?php echo $this->parse_text_editor( $settings['description'] ); ?></div>
				<?php endif; ?>
				<?php $this->link( $settings['action_text'], $settings['action_url'], 'owp-button owp-action owp-action--' . $variant, 'text' === $variant && empty( $icon['value'] ), $icon, false, true, $content_mode ); ?>
			</div>
		</article>
		<?php
	}
}
