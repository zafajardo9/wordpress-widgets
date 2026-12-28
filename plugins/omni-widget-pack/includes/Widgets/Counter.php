<?php
/**
 * Count-up number whose final value is always in the HTML for crawlers.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class Counter extends BaseWidget {
	private const TAGS = array( 'div', 'span', 'p', 'h2', 'h3', 'h4', 'h5', 'h6' );

	public function get_name() {
		return 'owp-counter';
	}

	public function get_title() {
		return esc_html__( 'Number Counter', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-counter';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'counter', 'number', 'count', 'stats', 'statistic' ) );
	}

	public function get_script_depends() {
		return array( Plugin::INTERACTION_HANDLE );
	}

	private function separators() {
		return array(
			','    => esc_html__( 'Comma (1,000)', 'omni-widget-pack' ),
			'.'    => esc_html__( 'Dot (1.000)', 'omni-widget-pack' ),
			'space' => esc_html__( 'Space (1 000)', 'omni-widget-pack' ),
			'none' => esc_html__( 'None (1000)', 'omni-widget-pack' ),
		);
	}

	protected function register_controls() {
		$this->content_section();
		$this->field( 'start_number', esc_html__( 'Starting Number', 'omni-widget-pack' ), Controls_Manager::NUMBER, 0, array( 'label_block' => false ) );
		$this->field( 'end_number', esc_html__( 'Ending Number', 'omni-widget-pack' ), Controls_Manager::NUMBER, 500, array(
			'label_block' => false,
			'description' => esc_html__( 'The page HTML always contains this number, so search engines read the final value.', 'omni-widget-pack' ),
		) );
		$this->field( 'decimals', esc_html__( 'Decimal Places', 'omni-widget-pack' ), Controls_Manager::NUMBER, 0, array(
			'label_block' => false,
			'min' => 0,
			'max' => 4,
		) );
		$this->field( 'separator', esc_html__( 'Thousands Separator', 'omni-widget-pack' ), Controls_Manager::SELECT, ',', array(
			'label_block' => false,
			'options' => $this->separators(),
		) );
		$this->field( 'prefix', esc_html__( 'Prefix', 'omni-widget-pack' ), Controls_Manager::TEXT, '', array( 'placeholder' => '₱' ) );
		$this->field( 'suffix', esc_html__( 'Suffix', 'omni-widget-pack' ), Controls_Manager::TEXT, '+', array( 'placeholder' => '+' ) );
		$this->field( 'suffix_position', esc_html__( 'Suffix Position', 'omni-widget-pack' ), Controls_Manager::SELECT, 'super', array(
			'label_block' => false,
			'options' => array(
				'super' => esc_html__( 'Raised (10⁺)', 'omni-widget-pack' ),
				'inline' => esc_html__( 'Inline (10+)', 'omni-widget-pack' ),
			),
			'prefix_class' => 'owp-counter-suffix-',
			'condition' => array( 'suffix!' => '' ),
		) );
		$this->field( 'label', esc_html__( 'Label', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Businesses registered', 'omni-widget-pack' ) );
		$this->field( 'number_tag', esc_html__( 'Number HTML Tag', 'omni-widget-pack' ), Controls_Manager::SELECT, 'div', array(
			'label_block' => false,
			'options' => array_combine( self::TAGS, self::TAGS ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'animation', array( 'label' => esc_html__( 'Animation', 'omni-widget-pack' ) ) );
		$this->field( 'duration', esc_html__( 'Duration (ms)', 'omni-widget-pack' ), Controls_Manager::NUMBER, 2000, array(
			'label_block' => false,
			'min' => 0,
			'max' => 20000,
			'step' => 100,
		) );
		$this->field( 'delay', esc_html__( 'Delay (ms)', 'omni-widget-pack' ), Controls_Manager::NUMBER, 0, array(
			'label_block' => false,
			'min' => 0,
			'max' => 10000,
			'step' => 100,
		) );
		$this->field( 'repeat', esc_html__( 'Replay Each Time It Scrolls Into View', 'omni-widget-pack' ), Controls_Manager::SWITCHER, '', array(
			'label_block' => false,
			'return_value' => 'yes',
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'counter_style', array(
			'label' => esc_html__( 'Counter', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_responsive_control( 'align', array(
			'label' => esc_html__( 'Alignment', 'omni-widget-pack' ),
			'type' => Controls_Manager::CHOOSE,
			'options' => array(
				'left' => array( 'title' => esc_html__( 'Left', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => esc_html__( 'Center', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-center' ),
				'right' => array( 'title' => esc_html__( 'Right', 'omni-widget-pack' ), 'icon' => 'eicon-text-align-right' ),
			),
			'default' => 'center',
			'selectors' => array( '{{WRAPPER}} .owp-counter' => 'text-align: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'gap', array(
			'label' => esc_html__( 'Space Between Number and Label', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'selectors' => array( '{{WRAPPER}} .owp-counter' => '--owp-counter-gap: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();

		$parts = array(
			'number' => array( esc_html__( 'Number', 'omni-widget-pack' ), '.owp-counter__number', '' ),
			'affix'  => array( esc_html__( 'Prefix & Suffix', 'omni-widget-pack' ), '.owp-counter__affix', '' ),
			'label'  => array( esc_html__( 'Label', 'omni-widget-pack' ), '.owp-counter__label', '' ),
		);
		foreach ( $parts as $id => list( $label, $selector, $color ) ) {
			$this->start_controls_section( $id . '_style', array(
				'label' => $label,
				'tab' => Controls_Manager::TAB_STYLE,
			) );
			$this->add_control( $id . '_color', array(
				'label' => esc_html__( 'Color', 'omni-widget-pack' ),
				'type' => Controls_Manager::COLOR,
				'default' => $color,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
			) );
			if ( 'affix' === $id ) {
				$this->add_responsive_control( 'suffix_size', array(
					'label' => esc_html__( 'Raised Suffix Size', 'omni-widget-pack' ),
					'description' => esc_html__( 'Relative to the number size.', 'omni-widget-pack' ),
					'type' => Controls_Manager::SLIDER,
					'size_units' => array( 'em' ),
					'range' => array( 'em' => array( 'min' => 0.2, 'max' => 1, 'step' => 0.05 ) ),
					'condition' => array( 'suffix_position' => 'super' ),
					'selectors' => array( '{{WRAPPER}} .owp-counter' => '--owp-counter-suffix-size: {{SIZE}}em;' ),
				) );
				$this->add_responsive_control( 'suffix_offset', array(
					'label' => esc_html__( 'Raised Suffix Vertical Offset', 'omni-widget-pack' ),
					'type' => Controls_Manager::SLIDER,
					'size_units' => array( 'em' ),
					'range' => array( 'em' => array( 'min' => -1, 'max' => 1, 'step' => 0.05 ) ),
					'condition' => array( 'suffix_position' => 'super' ),
					'selectors' => array( '{{WRAPPER}} .owp-counter' => '--owp-counter-suffix-offset: {{SIZE}}em;' ),
				) );
				$this->add_responsive_control( 'suffix_spacing', array(
					'label' => esc_html__( 'Space Before Suffix', 'omni-widget-pack' ),
					'type' => Controls_Manager::SLIDER,
					'size_units' => array( 'em', 'px' ),
					'range' => array( 'em' => array( 'min' => 0, 'max' => 1, 'step' => 0.02 ), 'px' => array( 'min' => 0, 'max' => 40 ) ),
					'selectors' => array( '{{WRAPPER}} .owp-counter' => '--owp-counter-suffix-gap: {{SIZE}}{{UNIT}};' ),
				) );
			}
			$this->add_group_control( Group_Control_Typography::get_type(), array(
				'name' => $id . '_typography',
				'selector' => '{{WRAPPER}} ' . $selector,
			) );
			$this->end_controls_section();
		}
	}

	/**
	 * Format a number the same way the front-end script does.
	 */
	private static function format( $value, $decimals, $separator ) {
		$thousands = 'space' === $separator ? ' ' : ( 'none' === $separator ? '' : $separator );
		$point = '.' === $separator ? ',' : '.';
		return number_format( (float) $value, $decimals, $point, $thousands );
	}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$decimals  = max( 0, min( 4, (int) ( $settings['decimals'] ?? 0 ) ) );
		$separator = $settings['separator'] ?? ',';
		$separator = isset( $this->separators()[ $separator ] ) ? $separator : ',';
		$start     = is_numeric( $settings['start_number'] ?? '' ) ? (float) $settings['start_number'] : 0;
		$end       = is_numeric( $settings['end_number'] ?? '' ) ? (float) $settings['end_number'] : 0;
		$tag       = in_array( $settings['number_tag'] ?? 'div', self::TAGS, true ) ? $settings['number_tag'] : 'div';
		$prefix    = (string) ( $settings['prefix'] ?? '' );
		$suffix    = (string) ( $settings['suffix'] ?? '' );
		$label     = (string) ( $settings['label'] ?? '' );

		$this->add_render_attribute( 'counter', array(
			'class' => 'owp-counter owp-widget',
			'data-start' => $start,
			'data-end' => $end,
			'data-decimals' => $decimals,
			'data-separator' => $separator,
			'data-duration' => max( 0, (int) ( $settings['duration'] ?? 2000 ) ),
			'data-delay' => max( 0, (int) ( $settings['delay'] ?? 0 ) ),
		) );
		if ( 'yes' === ( $settings['repeat'] ?? '' ) ) {
			$this->add_render_attribute( 'counter', 'data-repeat', '' );
		}
		?>
		<div <?php $this->print_render_attribute_string( 'counter' ); ?>>
			<<?php echo esc_html( $tag ); ?> class="owp-counter__number">
				<?php if ( '' !== $prefix ) : ?><span class="owp-counter__affix owp-counter__affix--prefix"><?php echo esc_html( $prefix ); ?></span><?php endif; ?><span class="owp-counter__value"><?php echo esc_html( self::format( $end, $decimals, $separator ) ); ?></span><?php if ( '' !== $suffix ) : ?><span class="owp-counter__affix owp-counter__affix--suffix"><?php echo esc_html( $suffix ); ?></span><?php endif; ?>
			</<?php echo esc_html( $tag ); ?>>
			<?php if ( '' !== $label ) : ?>
				<p class="owp-counter__label"><?php echo esc_html( $label ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
