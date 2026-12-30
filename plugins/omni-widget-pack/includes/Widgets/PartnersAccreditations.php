<?php
/**
 * Responsive partner logos and registration seals.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class PartnersAccreditations extends BaseWidget {
	public function get_name() {
		return 'owp-partners-accreditations';
	}

	public function get_title() {
		return esc_html__( 'Partners and Accreditations', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Plugin::FILEPINO_FONT_HANDLE ) );
	}

	protected function register_controls() {
		$this->content_section();
		$this->heading_tag_control( 'heading_tag', 'h2' );
		$this->field( 'heading', esc_html__( 'Heading', 'omni-widget-pack' ), Controls_Manager::TEXT, __( 'Our Key Partners and Accreditations', 'omni-widget-pack' ) );

		$logo = new Repeater();
		$logo->add_control( 'label', array(
			'label' => esc_html__( 'Partner name or image description', 'omni-widget-pack' ),
			'type'  => Controls_Manager::TEXT,
		) );
		$logo->add_control( 'image', array(
			'label' => esc_html__( 'Logo', 'omni-widget-pack' ),
			'type'  => Controls_Manager::MEDIA,
		) );
		$this->add_control( 'partners', array(
			'label'       => esc_html__( 'Partner logos', 'omni-widget-pack' ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $logo->get_controls(),
			'title_field' => '{{{ label }}}',
			'default'     => $this->default_partners(),
		) );
		$this->field( 'bir_seal', esc_html__( 'BIR registration seal', 'omni-widget-pack' ), Controls_Manager::MEDIA, $this->asset( 'bir-seal' ) );
		$this->field( 'npc_seal', esc_html__( 'NPC registration seal', 'omni-widget-pack' ), Controls_Manager::MEDIA, $this->asset( 'npc-seal' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'logo_layout', array(
			'label' => esc_html__( 'Logo Layout', 'omni-widget-pack' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );
		foreach ( array(
			'desktop_rows' => esc_html__( 'Desktop rows (1100 px and wider)', 'omni-widget-pack' ),
			'tablet_rows'  => esc_html__( 'Tablet rows (600–1099 px)', 'omni-widget-pack' ),
			'mobile_rows'  => esc_html__( 'Mobile rows (under 600 px)', 'omni-widget-pack' ),
		) as $id => $label ) {
			$this->field( $id, $label, Controls_Manager::NUMBER, 0, array(
				'min'         => 0,
				'step'        => 1,
				'description' => esc_html__( 'Use 0 for automatic wrapping. The widget can add rows when its container is too narrow to fit the logos.', 'omni-widget-pack' ),
			) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'appearance', array(
			'label' => esc_html__( 'Appearance', 'omni-widget-pack' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		foreach ( array(
			'surface' => esc_html__( 'Background', 'omni-widget-pack' ),
			'text'    => esc_html__( 'Heading color', 'omni-widget-pack' ),
		) as $key => $label ) {
			$this->field( $key, $label, Controls_Manager::COLOR, null, array(
				'selectors' => array( '{{WRAPPER}} .owp-partners' => '--owp-partners-' . $key . ': {{VALUE}};' ),
			) );
		}
		$this->end_controls_section();
		$this->typography_section( array(
			'heading' => array( esc_html__( 'Heading', 'omni-widget-pack' ), '.owp-partners .owp-partners__heading' ),
		) );
	}

	private function asset( $name ) {
		return array( 'url' => OWP_URL . 'assets/images/partners/' . $name . '.png' );
	}

	private function default_partners() {
		$partners = array();
		foreach ( array(
			'dds-law'               => __( 'DDS Law', 'omni-widget-pack' ),
			'green-teal-emblem'     => __( 'Green and teal emblem', 'omni-widget-pack' ),
			'city-leaf-emblem'      => __( 'Green city and leaf emblem', 'omni-widget-pack' ),
			'blue-purple-emblem'    => __( 'Blue and purple emblem', 'omni-widget-pack' ),
			'security-bank'        => __( 'Security Bank', 'omni-widget-pack' ),
			'pagcor'               => __( 'PAGCOR', 'omni-widget-pack' ),
			'cmap'                 => __( 'Credit Management Association of the Philippines', 'omni-widget-pack' ),
			'bureau-of-immigration' => __( 'Bureau of Immigration', 'omni-widget-pack' ),
			'm-lhuillier'          => __( 'M Lhuillier', 'omni-widget-pack' ),
			'pbsa'                 => __( 'Professional Background Screening Association', 'omni-widget-pack' ),
		) as $name => $label ) {
			$partners[] = array( 'label' => $label, 'image' => $this->asset( $name ) );
		}
		return $partners;
	}

	private function media_url( $image ) {
		$attachment = empty( $image['id'] ) ? '' : wp_get_attachment_image_url( absint( $image['id'] ), 'full' );
		return esc_url( $attachment ?: ( $image['url'] ?? '' ) );
	}

	private function logo_row_sizes( $settings, $logo_count ) {
		$sizes = array();
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $layout ) {
			$rows = min( $logo_count, max( 0, (int) ( $settings[ $layout . '_rows' ] ?? 0 ) ) );
			if ( ! $rows ) {
				continue;
			}

			$per_row = intdiv( $logo_count, $rows );
			$extra_rows = $logo_count % $rows;
			// Give one extra logo to each of the first rows to balance the list.
			$sizes[ $layout ] = array_merge(
				array_fill( 0, $extra_rows * ( $per_row + 1 ), $per_row + 1 ),
				array_fill( 0, ( $rows - $extra_rows ) * $per_row, $per_row )
			);
		}
		return $sizes;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$tag = $this->heading_tag( $settings['heading_tag'] ?? '', 'h2' );
		$heading = trim( $settings['heading'] ?? '' );
		$partners = array();
		foreach ( $settings['partners'] ?? array() as $partner ) {
			$image = $partner['image'] ?? array();
			$url = $this->media_url( $image );
			if ( '' === $url ) {
				continue;
			}
			$alt = trim( $partner['label'] ?? '' );
			if ( '' === $alt && ! empty( $image['id'] ) ) {
				$alt = get_post_meta( absint( $image['id'] ), '_wp_attachment_image_alt', true );
			}
			$partners[] = array( 'image' => $image, 'alt' => $alt );
		}

		$bir = $this->media_url( $settings['bir_seal'] ?? array() );
		$npc = $this->media_url( $settings['npc_seal'] ?? array() );
		if ( '' === $heading && ! $partners && ! $bir && ! $npc ) {
			return;
		}
		$row_sizes = $this->logo_row_sizes( $settings, count( $partners ) );
		?>
		<section class="owp-partners">
			<?php if ( '' !== $heading || $partners ) : ?>
				<div class="owp-partners__top">
					<?php if ( '' !== $heading ) : ?>
						<<?php echo esc_html( $tag ); ?> class="owp-partners__heading"><?php echo esc_html( $heading ); ?></<?php echo esc_html( $tag ); ?>>
					<?php endif; ?>
					<?php if ( $partners ) : ?>
						<ul class="owp-partners__logos" aria-label="<?php esc_attr_e( 'Partner logos', 'omni-widget-pack' ); ?>">
							<?php
							foreach ( $partners as $index => $partner ) :
								$style = '';
								foreach ( $row_sizes as $layout => $sizes ) {
									$style .= '--owp-logo-' . $layout . '-columns:' . $sizes[ $index ] . ';';
								}
								?>
								<li<?php if ( $style ) : ?> style="<?php echo esc_attr( $style ); ?>"<?php endif; ?>><?php $this->image( $partner['image'], array( 'alt' => $partner['alt'], 'loading' => 'lazy', 'slots' => array( array( 108, 'px', 108 / 80 ) ) ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( $bir || $npc ) : ?>
				<div class="owp-partners__seals">
					<?php if ( $bir ) : ?>
						<a class="owp-partners__seal owp-partners__seal--bir" href="<?php echo $bir; ?>"><?php $this->image( $settings['bir_seal'], array( 'alt' => __( 'View the Bureau of Internal Revenue registration seal at full size', 'omni-widget-pack' ), 'loading' => 'lazy', 'slots' => array( array( 304, 'px', 0 ) ) ) ); ?></a>
					<?php endif; ?>
					<?php if ( $npc ) : ?>
						<a class="owp-partners__seal owp-partners__seal--npc" href="<?php echo $npc; ?>"><?php $this->image( $settings['npc_seal'], array( 'alt' => __( 'View the National Privacy Commission DPO/DPS registration seal at full size', 'omni-widget-pack' ), 'loading' => 'lazy', 'slots' => array( array( 140, 'px', 0 ) ) ) ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
