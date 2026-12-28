<?php
/**
 * Rich text with animated inline highlights.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class HighlightText extends BaseWidget {
	public function get_name() {
		return 'owp-highlight-text';
	}

	public function get_title() {
		return esc_html__( 'Animated Highlight Text', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-text';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'text', 'heading', 'highlight', 'mark' ) );
	}

	private const TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' );

	private function effects() {
		return array(
			'left'   => esc_html__( 'Sweep left to right', 'omni-widget-pack' ),
			'right'  => esc_html__( 'Sweep right to left', 'omni-widget-pack' ),
			'center' => esc_html__( 'Sweep from center', 'omni-widget-pack' ),
			'circle' => esc_html__( 'Draw circle', 'omni-widget-pack' ),
			'none'   => esc_html__( 'Static highlight', 'omni-widget-pack' ),
		);
	}

	protected function register_controls() {
		$this->content_section();
		$this->field( 'copy', esc_html__( 'Text', 'omni-widget-pack' ), Controls_Manager::WYSIWYG,
			__( 'Build your business with <mark>confidence</mark>.', 'omni-widget-pack' ),
			array( 'description' => esc_html__( 'In the Text tab, wrap any word or phrase in <mark> and </mark>. You can highlight multiple phrases.', 'omni-widget-pack' ) )
		);
		$this->field( 'html_tag', esc_html__( 'HTML element', 'omni-widget-pack' ), Controls_Manager::SELECT, 'h2',
			array( 'options' => array_combine( self::TAGS, self::TAGS ) )
		);
		$this->end_controls_section();

		$this->typography_section( array( 'copy' => array( esc_html__( 'Text', 'omni-widget-pack' ), '.owp-highlight-text' ) ) );
		$this->start_controls_section( 'highlight', array(
			'label' => esc_html__( 'Highlight', 'omni-widget-pack' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'highlight_color', array(
			'label'     => esc_html__( 'Highlight color', 'omni-widget-pack' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffe47a',
			'selectors' => array( '{{WRAPPER}} .owp-highlight-text' => '--owp-highlight-color: {{VALUE}};' ),
		) );
		$this->add_control( 'highlight_effect', array(
			'label'   => esc_html__( 'Animation', 'omni-widget-pack' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'left',
			'options' => $this->effects(),
		) );
		foreach ( array(
			'duration' => array( esc_html__( 'Duration (ms)', 'omni-widget-pack' ), 700, 100 ),
			'delay'    => array( esc_html__( 'Delay (ms)', 'omni-widget-pack' ), 100, 0 ),
		) as $key => list( $label, $default, $min ) ) {
			$this->add_control( 'highlight_' . $key, array(
				'label'     => $label,
				'type'      => Controls_Manager::NUMBER,
				'default'   => $default,
				'min'       => $min,
				'max'       => 5000,
				'step'      => 50,
				'condition' => array( 'highlight_effect!' => 'none' ),
				'selectors' => array( '{{WRAPPER}} .owp-highlight-text' => '--owp-highlight-' . $key . ': {{VALUE}}ms;' ),
			) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$tag      = $settings['html_tag'] ?? 'h2';
		$effect   = $settings['highlight_effect'] ?? 'left';
		$tag      = in_array( $tag, self::TAGS, true ) ? $tag : 'h2';
		$effect   = isset( $this->effects()[ $effect ] ) ? $effect : 'left';

		$allowed = wp_kses_allowed_html( 'post' );
		$allowed = array_intersect_key( $allowed, array_flip( array( 'a', 'b', 'br', 'code', 'em', 'i', 's', 'span', 'strong', 'sub', 'sup', 'u' ) ) );
		$allowed['mark'] = array( 'style' => true );
		// WYSIWYG paragraphs become line breaks inside phrasing-only elements.
		$copy = trim( $settings['copy'] ?? '' );
		$heading_style = '';
		if ( preg_match( '~^<(h[1-6])\b([^>]*)>((?:(?!</?h[1-6]\b).)*)</\1\s*>$~is', $copy, $heading ) ) {
			$copy = $heading[3];
			$opening = wp_kses( '<' . $heading[1] . $heading[2] . '>', array( strtolower( $heading[1] ) => array( 'style' => true ) ) );
			if ( preg_match( '~\sstyle=(["\'])(.*?)\1~is', $opening, $style ) ) {
				$heading_style = $style[2];
			}
		}
		if ( 'div' === $tag ) {
			$allowed['p'] = array();
		} else {
			$copy = preg_replace( '~</p>\s*<p\b[^>]*>~i', '<br><br>', $copy );
		}

		$copy = wp_kses( $copy, $allowed );
		if ( 'circle' === $effect ) {
			$circle = '<svg class="owp-highlight-text__circle" width="0" height="0" fill="none" viewBox="0 0 100 50" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
				. '<path pathLength="1" vector-effect="non-scaling-stroke" d="M 52,3 C 76,1 97,12 98,25 C 99,39 78,48 51,48 C 23,48 3,40 2,28 C 1,15 19,6 44,6 C 56,5 67,6 75,9"/>'
				. '</svg>';
			$copy = preg_replace( '~</mark\s*>~i', $circle . '</mark>', $copy );
		}

		printf(
			'<%1$s class="owp-highlight-text" data-highlight-effect="%2$s"%3$s>%4$s</%1$s>',
			esc_html( $tag ),
			esc_attr( $effect ),
			'' !== $heading_style ? ' style="' . esc_attr( $heading_style ) . '"' : '',
			$copy
		);
	}
}
