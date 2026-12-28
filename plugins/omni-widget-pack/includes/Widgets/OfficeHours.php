<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class OfficeHours extends BaseWidget {
	public function get_name() {
		return 'owp-office-hours';
	}

	public function get_title() {
		return esc_html__( 'Office Hours', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-clock-o';
	}

	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Plugin::FILEPINO_FONT_HANDLE ) );
	}

	protected function register_controls() {
		$this->content_section();
		$this->heading_tag_control( 'heading_tag', 'h3' );
		$this->field( 'heading', esc_html__( 'Heading', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Our Response Commitment', 'omni-widget-pack' ) );
		$this->field( 'message', esc_html__( 'Message', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'We respond by email or phone during office hours.', 'omni-widget-pack' ) );
		$this->field( 'hours', esc_html__( 'Office Hours', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Monday to Friday, 8:00 AM–5:00 PM', 'omni-widget-pack' ) );
		$this->field( 'time_zone', esc_html__( 'Time Zone', 'omni-widget-pack' ), Controls_Manager::TEXT, __( '(Philippine Time)', 'omni-widget-pack' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'card_style', array(
			'label' => esc_html__( 'Card', 'omni-widget-pack' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		$this->field( 'card_background', esc_html__( 'Background Color', 'omni-widget-pack' ), Controls_Manager::COLOR, null, array(
			'selectors' => array( '{{WRAPPER}} .owp-office-hours' => 'background-color: {{VALUE}};' ),
		) );
		$this->field( 'heading_color', esc_html__( 'Heading Color', 'omni-widget-pack' ), Controls_Manager::COLOR, null, array(
			'selectors' => array( '{{WRAPPER}} .owp-office-hours__heading' => 'color: {{VALUE}};' ),
		) );
		$this->field( 'text_color', esc_html__( 'Text Color', 'omni-widget-pack' ), Controls_Manager::COLOR, null, array(
			'selectors' => array( '{{WRAPPER}} .owp-office-hours' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();

		$this->typography_section( array(
			'heading' => array( esc_html__( 'Heading', 'omni-widget-pack' ), '.owp-office-hours__heading' ),
			'body'    => array( esc_html__( 'Body', 'omni-widget-pack' ), '.owp-office-hours__body' ),
		) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h3' );
		$lines    = array_filter( array( $settings['message'], $settings['hours'], $settings['time_zone'] ), 'strlen' );
		?>
		<div class="owp-office-hours owp-widget">
			<?php if ( '' !== $settings['heading'] ) : ?>
				<<?php echo esc_html( $tag ); ?> class="owp-office-hours__heading"><?php echo esc_html( $settings['heading'] ); ?></<?php echo esc_html( $tag ); ?>>
			<?php endif; ?>
			<?php if ( $lines ) : ?>
				<div class="owp-office-hours__body">
					<?php foreach ( $lines as $index => $line ) : ?>
						<p><?php if ( 1 === $index ) : ?><strong><?php echo esc_html( $line ); ?></strong><?php else : ?><?php echo esc_html( $line ); ?><?php endif; ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
