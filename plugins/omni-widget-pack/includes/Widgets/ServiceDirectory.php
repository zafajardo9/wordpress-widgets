<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class ServiceDirectory extends ServiceOverviewCard {
	public function get_name() {
		return 'owp-service-directory';
	}

	public function get_title() {
		return esc_html__( 'Service Directory', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	protected function register_controls() {
		$this->content_section();
		$this->heading_tag_control( 'heading_tag', 'h2' );
		$this->heading_tag_control( 'card_heading_tag', 'h3', esc_html__( 'Card Heading HTML Tag', 'omni-widget-pack' ) );
		$this->field( 'directory_heading', esc_html__( 'Heading', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Our', 'omni-widget-pack' ) );
		$this->field( 'directory_accent', esc_html__( 'Highlighted Heading Text', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Services', 'omni-widget-pack' ) );
		$this->field( 'directory_intro', esc_html__( 'Introduction', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Find the support your business needs.', 'omni-widget-pack' ) );

		$service = new Repeater();
		foreach ( array(
			'heading' => array( esc_html__( 'Title', 'omni-widget-pack' ), Controls_Manager::TEXT ),
			'subtitle' => array( esc_html__( 'Subtitle', 'omni-widget-pack' ), Controls_Manager::TEXT ),
			'description' => array( esc_html__( 'Description', 'omni-widget-pack' ), Controls_Manager::WYSIWYG ),
			'thumbnail' => array( esc_html__( 'Thumbnail', 'omni-widget-pack' ), Controls_Manager::MEDIA ),
			'action_text' => array( esc_html__( 'Button Label', 'omni-widget-pack' ), Controls_Manager::TEXT ),
			'action_url' => array( esc_html__( 'Button Link', 'omni-widget-pack' ), Controls_Manager::URL ),
		) as $id => list( $label, $type ) ) {
			$service->add_control( $id, array(
				'label' => $label,
				'type' => $type,
				'label_block' => true,
			) );
		}

		$this->field( 'services', esc_html__( 'Services', 'omni-widget-pack' ), Controls_Manager::REPEATER, $this->default_services(), array(
			'fields' => $service->get_controls(),
			'title_field' => '{{{ heading }}}',
		) );
		$this->end_controls_section();
	}

	private function default_services() {
		$services = array(
			array(
				'business-formation',
				__( 'Business Formation', 'omni-widget-pack' ),
				__( 'We Lay the Groundwork for Your Business.', 'omni-widget-pack' ),
				__( 'Business establishment services that help entrepreneurs and companies legally set up, register, and prepare their business to operate in the Philippines.', 'omni-widget-pack' ),
			),
			array(
				'business-operations',
				__( 'Business Operations & Outsourcing', 'omni-widget-pack' ),
				__( 'We Keep Your Business Moving', 'omni-widget-pack' ),
				__( 'Ongoing business support for established companies operating in the Philippines. We help you manage financial, people, intellectual property, and administrative requirements and maintain compliance.', 'omni-widget-pack' ),
			),
			array(
				'business-compliance',
				__( 'Business Compliance & Corporate Changes', 'omni-widget-pack' ),
				__( 'We Lay the Groundwork for Your Business.', 'omni-widget-pack' ),
				__( 'Ongoing regulatory and corporate services to help businesses in the Philippines maintain required permits and registrations. We also help you properly implement changes to your company, business activities, or operating status.', 'omni-widget-pack' ),
			),
			array(
				'philippine-visas',
				__( 'Philippine Visas & Immigration', 'omni-widget-pack' ),
				__( 'We Help You Navigate Your Philippine Journey.', 'omni-widget-pack' ),
				__( 'We help foreign nationals obtain the appropriate Philippine visas, work permits, and immigration documentation. This support helps you work, stay, or conduct permitted activities in the Philippines.', 'omni-widget-pack' ),
			),
			array(
				'specialized-services',
				__( 'Specialized Services', 'omni-widget-pack' ),
				__( 'We Address the Needs That Require a Specialized Approach.', 'omni-widget-pack' ),
				__( 'Specialized business services that address specific legal, commercial, operational, or other needs beyond FilePino’s core formation, ongoing business support, and compliance services. This category may expand as additional specialized services are developed and offered by FilePino.', 'omni-widget-pack' ),
			),
		);

		$rows = array();
		foreach ( $services as list( $slug, $heading, $subtitle, $description ) ) {
			$rows[] = array(
				'_id' => substr( md5( $slug ), 0, 7 ),
				'heading' => $heading,
				'subtitle' => $subtitle,
				'description' => $description,
				'thumbnail' => array( 'url' => OWP_URL . 'assets/images/services/' . $slug . '.jpg' ),
				'action_text' => __( 'Talk to Us', 'omni-widget-pack' ),
				'action_url' => array( 'url' => '#contact' ),
			);
		}
		return $rows;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h2' );
		$heading = $settings['directory_heading'];
		$accent = $settings['directory_accent'];
		?>
		<section class="owp-service-directory owp-widget">
			<?php if ( $heading || $accent ) : ?>
				<<?php echo esc_html( $tag ); ?> class="owp-service-directory__title"><?php echo esc_html( $heading ); ?><?php if ( $accent ) : ?> <span><?php echo esc_html( $accent ); ?></span><?php endif; ?></<?php echo esc_html( $tag ); ?>>
			<?php endif; ?>
			<?php if ( $settings['directory_intro'] ) : ?>
				<p class="owp-service-directory__intro"><?php echo esc_html( $settings['directory_intro'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $settings['services'] ) ) : ?>
				<div class="owp-service-directory__cards owp-service-overview-shell">
					<?php foreach ( $settings['services'] as $service ) : ?>
						<?php $this->render_card( array( 'heading_tag' => $settings['card_heading_tag'] ?? 'h3' ) + $service ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
