<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

class ServiceOverviewCard extends BaseWidget {
	public function get_name() {
		return 'owp-service-overview-card';
	}

	public function get_title() {
		return esc_html__( 'Service Overview Card', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_style_depends() {
		return array( Plugin::STYLE_HANDLE, Plugin::FILEPINO_FONT_HANDLE );
	}

	protected function register_controls() {
		$this->content_section();
		$this->heading_tag_control( 'heading_tag', 'h3' );
		$this->field( 'heading', esc_html__( 'Title', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Business Formation', 'omni-widget-pack' ) );
		$this->field( 'subtitle', esc_html__( 'Subtitle', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'We Lay the Groundwork for Your Business.', 'omni-widget-pack' ) );
		$this->field( 'description', esc_html__( 'Description', 'omni-widget-pack' ), Controls_Manager::WYSIWYG, __( 'We help turn your business plans into a legally established entity by managing the documentation, registrations, and requirements needed to start your business operations.', 'omni-widget-pack' ) );
		$this->field( 'thumbnail', esc_html__( 'Thumbnail', 'omni-widget-pack' ), Controls_Manager::MEDIA, array( 'url' => OWP_URL . 'assets/images/cta-team.jpg' ) );
		$this->field( 'action_text', esc_html__( 'Button Label', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Talk to Us', 'omni-widget-pack' ) );
		$this->field( 'action_url', esc_html__( 'Button Link', 'omni-widget-pack' ), Controls_Manager::URL, array( 'url' => '#contact' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'appearance', array(
			'label' => esc_html__( 'Appearance', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'surface_color', array(
			'label' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .owp-service-overview' => 'background-color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
		$this->typography_section( array(
			'heading' => array( esc_html__( 'Title', 'omni-widget-pack' ), '.owp-service-overview__title' ),
			'subtitle' => array( esc_html__( 'Subtitle', 'omni-widget-pack' ), '.owp-service-overview__subtitle' ),
			'body' => array( esc_html__( 'Description', 'omni-widget-pack' ), '.owp-service-overview__description' ),
			'action' => array( esc_html__( 'Button', 'omni-widget-pack' ), '.owp-service-overview .owp-action' ),
		) );
	}

	protected function render() {
		?>
		<div class="owp-service-overview-shell">
			<?php $this->render_card( $this->get_settings_for_display() ); ?>
		</div>
		<?php
	}

	protected function render_card( $settings ) {
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h3' );
		?>
		<article class="owp-service-overview owp-widget">
			<div class="owp-service-overview__copy">
				<?php if ( $settings['heading'] ?? '' ) : ?>
					<<?php echo esc_html( $tag ); ?> class="owp-service-overview__title"><?php echo esc_html( $settings['heading'] ); ?></<?php echo esc_html( $tag ); ?>>
				<?php endif; ?>
				<?php if ( $settings['subtitle'] ?? '' ) : ?>
					<p class="owp-service-overview__subtitle"><?php echo esc_html( $settings['subtitle'] ); ?></p>
				<?php endif; ?>
				<?php if ( $settings['description'] ?? '' ) : ?>
					<div class="owp-service-overview__description"><?php echo wp_kses_post( wpautop( $settings['description'] ) ); ?></div>
				<?php endif; ?>
			</div>
			<div class="owp-service-overview__aside">
				<?php
				$this->image( $settings['thumbnail'] ?? array(), array( 'class' => 'owp-service-overview__image', 'loading' => 'lazy', 'fit' => 'cover', 'slots' => array( array( 180, 'px', 1.8 ) ) ) );
				$this->link( $settings['action_text'] ?? '', $settings['action_url'] ?? array(), 'owp-action owp-action--primary' );
				?>
			</div>
		</article>
		<?php
	}
}
