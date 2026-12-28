<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class ContactDetails extends BaseWidget {
	public function get_name() {
		return 'owp-contact-details';
	}

	public function get_title() {
		return esc_html__( 'Contact Details', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-icon-box';
	}

	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Plugin::FILEPINO_FONT_HANDLE ) );
	}

	protected function register_controls() {
		$this->content_section();
		$row = new Repeater();
		$row->add_control( 'label', array(
			'label' => esc_html__( 'Label', 'omni-widget-pack' ),
			'type' => Controls_Manager::TEXT,
			'label_block' => true,
		) );
		$row->add_control( 'icon', array(
			'label' => esc_html__( 'Icon Image', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
		) );
		$row->add_control( 'details', array(
			'label' => esc_html__( 'Details', 'omni-widget-pack' ),
			'type' => Controls_Manager::WYSIWYG,
		) );
		$this->field( 'rows', esc_html__( 'Contact Rows', 'omni-widget-pack' ), Controls_Manager::REPEATER, $this->default_rows(), array(
			'fields' => $row->get_controls(),
			'title_field' => '{{{ label }}}',
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'row_style', array(
			'label' => esc_html__( 'Contact Rows', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->field( 'label_color', esc_html__( 'Label Color', 'omni-widget-pack' ), Controls_Manager::COLOR, null, array(
			'selectors' => array( '{{WRAPPER}} .owp-contact-details__label' => 'color: {{VALUE}};' ),
		) );
		$this->field( 'details_color', esc_html__( 'Details Color', 'omni-widget-pack' ), Controls_Manager::COLOR, null, array(
			'selectors' => array( '{{WRAPPER}} .owp-contact-details__value' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();

		$this->typography_section( array(
			'label'   => array( esc_html__( 'Label', 'omni-widget-pack' ), '.owp-contact-details__label' ),
			'details' => array( esc_html__( 'Details', 'omni-widget-pack' ), '.owp-contact-details__value' ),
		) );
	}

	private function default_rows() {
		$icons = OWP_URL . 'assets/images/contact/';
		return array(
			array(
				'label'   => __( 'Email', 'omni-widget-pack' ),
				'icon'    => array( 'url' => $icons . 'email.svg' ),
				'details' => '<p><a href="mailto:info@filepino.com">info@filepino.com</a></p>',
			),
			array(
				'label'   => __( 'Phone', 'omni-widget-pack' ),
				'icon'    => array( 'url' => $icons . 'phone.svg' ),
				'details' => '<p><a href="tel:+639178922337">+63 917 892 2337</a></p><p><a href="tel:+63270007500">(02) 7000 7500</a></p>',
			),
			array(
				'label'   => __( 'Visit our office', 'omni-widget-pack' ),
				'icon'    => array( 'url' => $icons . 'office.svg' ),
				'details' => '<p>' . esc_html__( 'Unit 1007, One World Place, 32nd Street, Bonifacio Global City, Taguig City, 1635, Metro Manila, Philippines', 'omni-widget-pack' ) . '</p>',
			),
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( empty( $settings['rows'] ) ) {
			return;
		}
		?>
		<ul class="owp-contact-details owp-widget" role="list">
			<?php foreach ( $settings['rows'] as $row ) : ?>
				<li class="owp-contact-details__row">
					<?php if ( ! empty( $row['icon']['id'] ) || ! empty( $row['icon']['url'] ) ) : ?>
						<span class="owp-contact-details__icon" aria-hidden="true"><?php $this->image( $row['icon'], array( 'slots' => array( array( 48, 'px', 1 ) ) ) ); ?></span>
					<?php endif; ?>
					<div class="owp-contact-details__text">
						<p class="owp-contact-details__label"><?php echo esc_html( $row['label'] ?? '' ); ?></p>
						<div class="owp-contact-details__value"><?php echo wp_kses_post( $row['details'] ?? '' ); ?></div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
