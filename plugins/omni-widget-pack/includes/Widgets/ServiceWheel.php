<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Omni\WidgetPack\Plugin;
use Omni\WidgetPack\ServiceWheelGeometry;

defined( 'ABSPATH' ) || exit;

final class ServiceWheel extends BaseWidget {
	public function get_name() {
		return 'owp-service-wheel';
	}

	public function get_title() {
		return esc_html__( 'Service Wheel', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-pie-chart';
	}

	public function get_style_depends() {
		$styles = array( Plugin::STYLE_HANDLE, Plugin::FILEPINO_FONT_HANDLE, 'elementor-icons-fa-solid' );
		if ( $this->is_type_instance() ) {
			return $styles;
		}
		$settings = $this->get_data( 'settings' );
		foreach ( $settings['services'] ?? array() as $service ) {
			$library = $service['piece_icon']['library'] ?? '';
			if ( $library && 'svg' !== $library ) {
				$styles[] = 'elementor-icons-' . sanitize_key( $library );
			}
		}
		return array_unique( $styles );
	}

	public function get_script_depends() {
		return array( Plugin::INTERACTION_HANDLE );
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	private function stage_icons() {
		return array(
			'Explore' => 'seedling',
			'Register' => 'file-signature',
			'Comply' => 'shield-alt',
			'Account' => 'calculator',
			'Manage People' => 'users',
			'Maintain' => 'sync-alt',
			'Support' => 'headset',
			'Grow' => 'chart-line',
		);
	}

	private function center_logo() {
		return array( 'url' => OWP_URL . 'assets/images/services/filepino-logo.png', 'alt' => 'FilePino' );
	}

	private function default_icon( $name ) {
		return array( 'value' => 'fas fa-' . $name, 'library' => 'fa-solid' );
	}

	private function default_services() {
		$details = array(
			array(
				__( "A strong start for\nyour Philippine business.", 'omni-widget-pack' ),
				__( 'Business Formation & Setup', 'omni-widget-pack' ),
				__( 'Turn your plans into a legally established business. Our team helps you understand the requirements and coordinates the registrations and documentation needed to begin.', 'omni-widget-pack' ),
			),
			array( __( 'Register your business.', 'omni-widget-pack' ), __( 'Registration & Permits', 'omni-widget-pack' ), __( 'Get help preparing registration documents and coordinating the permits your business needs to get started.', 'omni-widget-pack' ) ),
			array( __( 'Stay on top of compliance.', 'omni-widget-pack' ), __( 'Corporate Compliance', 'omni-widget-pack' ), __( 'Identify your ongoing reporting and filing obligations and plan for upcoming deadlines.', 'omni-widget-pack' ) ),
			array( __( 'Keep your accounts in order.', 'omni-widget-pack' ), __( 'Accounting & Tax', 'omni-widget-pack' ), __( 'Organize your books and get support for financial reporting and tax preparation.', 'omni-widget-pack' ) ),
			array( __( 'Set up your team for success.', 'omni-widget-pack' ), __( 'People & HR', 'omni-widget-pack' ), __( 'Get help setting up payroll and supporting the day-to-day needs of your team.', 'omni-widget-pack' ) ),
			array( __( 'Keep your business records current.', 'omni-widget-pack' ), __( 'Corporate Maintenance', 'omni-widget-pack' ), __( 'Coordinate renewals and update your records as the business changes.', 'omni-widget-pack' ) ),
			array( __( 'Get support when you need it.', 'omni-widget-pack' ), __( 'Business Support', 'omni-widget-pack' ), __( 'Find help with operational and administrative work as new needs arise.', 'omni-widget-pack' ) ),
			array( __( 'Plan your next stage of growth.', 'omni-widget-pack' ), __( 'Business Growth', 'omni-widget-pack' ), __( 'Understand the registrations, processes, and resources you may need as you expand.', 'omni-widget-pack' ) ),
		);
		$services = array();
		$icons = $this->stage_icons();
		foreach ( array_keys( $icons ) as $index => $label ) {
			list( $heading, $subtitle, $description ) = $details[ $index ];
			$body = '<h3>' . nl2br( esc_html( $heading ), false ) . '</h3><p class="owp-service-wheel__subtitle">' . esc_html( $subtitle ) . '</p><p>' . esc_html( $description ) . '</p>';
			if ( 0 === $index ) {
				$body .= '<ul class="owp-service-wheel__points"><li>' . esc_html__( 'Company formation', 'omni-widget-pack' ) . '</li><li>'
					. esc_html__( 'Government registrations', 'omni-widget-pack' ) . '</li><li>'
					. esc_html__( 'Business permits & setup support', 'omni-widget-pack' ) . '</li></ul>';
			}
			$services[] = array(
				'_id' => substr( md5( $label ), 0, 7 ),
				'label' => $label,
				'piece_icon' => $this->default_icon( $icons[ $label ] ),
				'piece_fill' => array( '#1486b2', '#ffbf00', '#dceaf7' )[ $index % 3 ],
				'piece_icon_color' => 0 === $index % 3 ? '#ffffff' : '#064b72',
				'details' => $body,
				'action_text' => __( 'Talk to Us', 'omni-widget-pack' ),
				'action_url' => array( 'url' => '#contact' ),
			);
		}
		return $services;
	}

	protected function register_controls() {
		$this->content_section();
		$this->field( 'section_heading', esc_html__( 'Section Heading', 'omni-widget-pack' ) );
		$this->heading_tag_control( 'heading_tag', 'h2' );
		$service = new Repeater();
		$service->add_control( 'label', array(
			'label' => esc_html__( 'Service Label', 'omni-widget-pack' ),
			'type' => Controls_Manager::TEXT,
			'label_block' => true,
		) );
		$service->add_control( 'show_piece_icon', array(
			'label' => esc_html__( 'Show Piece Icon', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'default' => 'yes',
		) );
		$service->add_control( 'piece_icon', array(
			'label' => esc_html__( 'Piece Icon', 'omni-widget-pack' ),
			'type' => Controls_Manager::ICONS,
			'condition' => array( 'show_piece_icon' => 'yes' ),
		) );
		$piece_selector = '{{WRAPPER}} {{CURRENT_ITEM}}';
		foreach ( array(
			'piece_fill' => esc_html__( 'Piece Color', 'omni-widget-pack' ),
			'piece_active_fill' => esc_html__( 'Active Piece Color', 'omni-widget-pack' ),
			'piece_label_color' => esc_html__( 'Label Color', 'omni-widget-pack' ),
			'piece_icon_color' => esc_html__( 'Icon Color', 'omni-widget-pack' ),
		) as $key => $label ) {
			$service->add_control( $key, array(
				'label' => $label,
				'type' => Controls_Manager::COLOR,
				'selectors' => array( $piece_selector => '--owp-wheel-' . str_replace( '_', '-', $key ) . ': {{VALUE}};' ),
			) );
		}
		$service->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'piece_typography',
			'label' => esc_html__( 'Label Typography', 'omni-widget-pack' ),
			'selector' => $piece_selector . ' .owp-service-wheel__piece-label',
		) );
		foreach ( array(
			'details' => array( __( 'Service Details', 'omni-widget-pack' ), Controls_Manager::WYSIWYG ),
			'action_text' => array( __( 'Button Label', 'omni-widget-pack' ), Controls_Manager::TEXT ),
			'action_url' => array( __( 'Button Link', 'omni-widget-pack' ), Controls_Manager::URL ),
		) as $key => list( $label, $type ) ) {
			$service->add_control( $key, array( 'label' => $label, 'type' => $type, 'label_block' => true ) );
		}
		$this->field( 'details_display', esc_html__( 'Details Display', 'omni-widget-pack' ), Controls_Manager::SELECT, 'panel', array(
			'options' => array(
				'panel' => esc_html__( 'Side panel', 'omni-widget-pack' ),
				'wheel' => esc_html__( 'Wheel only', 'omni-widget-pack' ),
			),
			'description' => esc_html__( 'Side panel shows service details. Wheel only displays the centered wheel with its service labels and icons.', 'omni-widget-pack' ),
		) );
		$this->field( 'services', esc_html__( 'Services', 'omni-widget-pack' ), Controls_Manager::REPEATER, $this->default_services(), array(
			'fields' => $service->get_controls(),
			'title_field' => '{{ label }}',
			'description' => esc_html__( 'Add, remove, or reorder services. The SVG pieces adjust to fit the wheel.', 'omni-widget-pack' ),
		) );
		$this->field( 'center_logo', esc_html__( 'Wheel Center Logo', 'omni-widget-pack' ), Controls_Manager::MEDIA, $this->center_logo(), array(
			'media_types' => array( 'image', 'svg' ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'panel_style', array(
			'label' => esc_html__( 'Details Panel', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'panel_color', array(
			'label' => esc_html__( 'Panel Background', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .owp-service-wheel__panel' => 'background-color: {{VALUE}};' ),
		) );
		$this->end_controls_section();

		$this->typography_section( array(
			'piece_label' => array( esc_html__( 'Piece Labels', 'omni-widget-pack' ), '.owp-service-wheel__piece-label' ),
			'stage' => array( esc_html__( 'Stage Label', 'omni-widget-pack' ), '.owp-service-wheel__stage' ),
			'heading' => array( esc_html__( 'Heading', 'omni-widget-pack' ), '.owp-service-wheel__details h3' ),
			'subheading' => array( esc_html__( 'Subheading', 'omni-widget-pack' ), '.owp-service-wheel__details :is(h4, .owp-service-wheel__subtitle)' ),
			'body' => array( esc_html__( 'Details', 'omni-widget-pack' ), '.owp-service-wheel__details' ),
			'action' => array( esc_html__( 'Button', 'omni-widget-pack' ), '.owp-service-wheel__panel .owp-action' ),
		) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$services = array_values( $settings['services'] ?? array() );
		if ( ! $services ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Add a service to build the wheel.', 'omni-widget-pack' ) . '</p>';
			}
			return;
		}

		$id = 'owp-wheel-' . wp_generate_uuid4();
		$labels = array();
		foreach ( $services as $index => $service ) {
			$label = trim( $service['label'] ?? '' );
			/* translators: %d: position of the service on the wheel. */
			$labels[] = '' === $label ? sprintf( __( 'Service %d', 'omni-widget-pack' ), $index + 1 ) : $label;
		}
		$count = count( $labels );
		$piece_positions = array();
		foreach ( $labels as $index => $label ) {
			$piece_positions[] = ServiceWheelGeometry::piece_position( $index, $count );
		}
		$logo = $settings['center_logo'] ?? array();
		if ( empty( $logo['url'] ) && ! empty( $logo['id'] ) ) {
			$logo['url'] = wp_get_attachment_url( absint( $logo['id'] ) );
		}
		if ( empty( $logo['url'] ) ) {
			$logo = $this->center_logo();
		}
		$default_icons = $this->stage_icons();
		$heading = trim( $settings['section_heading'] ?? '' );
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h2' );
		$details_display = $settings['details_display'] ?? 'panel';
		$wheel_only = 'wheel' === $details_display;
		$wheel_classes = 'owp-service-wheel owp-widget' . ( $wheel_only ? ' owp-service-wheel--wheel-only' : '' );
		$diagram_style = sprintf( '--owp-wheel-caption-width:%.3F%%;--owp-wheel-caption-scale:%.3F;', min( 24, 180 / $count ), max( .45, min( 1, 8 / $count ) ) );
		?>
		<section class="owp-service-wheel-shell" aria-label="<?php echo esc_attr( $heading ?: __( 'Service Wheel', 'omni-widget-pack' ) ); ?>">
			<?php if ( '' !== $heading ) : ?>
				<<?php echo esc_html( $tag ); ?> class="owp-widget-heading"><?php echo esc_html( $heading ); ?></<?php echo esc_html( $tag ); ?>>
			<?php endif; ?>
			<div class="<?php echo esc_attr( $wheel_classes ); ?>">
				<div class="owp-service-wheel__diagram" style="<?php echo esc_attr( $diagram_style ); ?>">
					<div class="owp-service-wheel__center">
						<?php $this->image( $logo, array( 'slots' => array( array( 320, 'px', 1 ) ) ) ); ?>
					</div>
					<svg class="owp-service-wheel__clips" width="0" height="0" aria-hidden="true" focusable="false">
						<defs>
							<?php foreach ( $piece_positions as $index => list( , , $lift_x, $lift_y ) ) :
								$shape = $id . '-shape-' . $index;
								$shift = sprintf( 'translate(%.5F %.5F)', $lift_x / 100, $lift_y / 100 );
								?>
								<path id="<?php echo esc_attr( $shape ); ?>" fill-rule="evenodd" clip-rule="evenodd" d="<?php echo esc_attr( ServiceWheelGeometry::piece( $index, $count ) ); ?>"></path>
								<clipPath id="<?php echo esc_attr( $id . '-clip-' . $index ); ?>" clipPathUnits="objectBoundingBox">
									<use href="<?php echo esc_attr( '#' . $shape ); ?>"></use>
								</clipPath>
								<clipPath id="<?php echo esc_attr( $id . '-raised-clip-' . $index ); ?>" clipPathUnits="objectBoundingBox">
									<?php // Keep the resting hit area while the raised piece moves under the pointer. ?>
									<use href="<?php echo esc_attr( '#' . $shape ); ?>"></use>
									<use href="<?php echo esc_attr( '#' . $shape ); ?>" transform="<?php echo esc_attr( $shift ); ?>"></use>
								</clipPath>
							<?php endforeach; ?>
						</defs>
					</svg>
					<div class="owp-service-wheel__choices" aria-label="<?php esc_attr_e( 'Services', 'omni-widget-pack' ); ?>">
						<?php foreach ( $labels as $index => $label ) :
							$control_id = $id . '-choice-' . $index;
							list( $x, $y, $lift_x, $lift_y ) = $piece_positions[ $index ];
							$style = sprintf( '--owp-wheel-x:%.3F%%;--owp-wheel-y:%.3F%%;--owp-wheel-lift-x:%.3F%%;--owp-wheel-lift-y:%.3F%%;', $x, $y, $lift_x, $lift_y );
							$clip = sprintf( '--owp-wheel-clip:url(#%1$s-clip-%2$d);--owp-wheel-raised-clip:url(#%1$s-raised-clip-%2$d);', $id, $index );
							$service = $services[ $index ];
							$icon = $service['piece_icon'] ?? array();
							if ( empty( $icon['value'] ) && isset( $default_icons[ $label ] ) ) {
								$icon = $this->default_icon( $default_icons[ $label ] );
							}
							?>
							<div class="owp-service-wheel__option elementor-repeater-item-<?php echo esc_attr( sanitize_html_class( $service['_id'] ?? '' ) ); ?>" role="presentation" style="<?php echo esc_attr( $style ); ?>">
								<div class="owp-service-wheel__piece-art" <?php if ( ! $wheel_only ) : ?>aria-hidden="true"<?php endif; ?>>
									<svg class="owp-service-wheel__piece-shape" viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true" focusable="false">
										<use href="<?php echo esc_attr( '#' . $id . '-shape-' . $index ); ?>"></use>
									</svg>
									<span class="owp-service-wheel__piece-caption">
										<?php if ( 'yes' === ( $service['show_piece_icon'] ?? 'yes' ) && ! empty( $icon['value'] ) ) : ?>
											<span class="owp-service-wheel__piece-icon"><?php Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?></span>
										<?php endif; ?>
										<span class="owp-service-wheel__piece-label"><?php echo esc_html( $label ); ?></span>
									</span>
								</div>
								<?php if ( $wheel_only ) : ?>
									<span class="owp-service-wheel__piece-hit-area" style="<?php echo esc_attr( $clip ); ?>" aria-hidden="true"></span>
								<?php else : ?>
									<button class="owp-service-wheel__piece" type="button" id="<?php echo esc_attr( $control_id ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" aria-controls="<?php echo esc_attr( $id . '-panel-' . $index ); ?>" style="<?php echo esc_attr( $clip ); ?>" disabled></button>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php if ( ! $wheel_only ) : ?>
					<div class="owp-service-wheel__panels">
						<?php foreach ( $services as $index => $service ) : ?>
							<article class="owp-service-wheel__panel" id="<?php echo esc_attr( $id . '-panel-' . $index ); ?>">
								<p class="owp-service-wheel__stage"><?php echo esc_html( sprintf( '%02d / %s', $index + 1, $labels[ $index ] ) ); ?></p>
								<div class="owp-service-wheel__details"><?php echo wp_kses_post( wpautop( $service['details'] ?? '' ) ); ?></div>
								<?php $this->link( $service['action_text'] ?? '', $service['action_url'] ?? array(), 'owp-action owp-action--primary' ); ?>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}
}
