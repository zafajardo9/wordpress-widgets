<?php
/**
 * Configurable icon, logo and service groups.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager as Controls;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class IconText extends BaseWidget {
	private const ROOT = '{{WRAPPER}} .owp-it';

	public function get_name() {
		return 'owp-icon-text';
	}

	public function get_title() {
		return esc_html__( 'Omni Icon & Text Groups', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-icon-box';
	}

	public function get_keywords() {
		return [ 'omni', 'filepino', 'icon', 'text', 'groups', 'process', 'logo', 'services', 'cards' ];
	}

	public function get_style_depends() {
		return [ Plugin::ICON_TEXT_HANDLE ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'content_items', [ 'label' => esc_html__( 'Items', 'omni-widget-pack' ) ] );
		$this->field( 'layout', esc_html__( 'Layout', 'omni-widget-pack' ), Controls::SELECT, 'grid', [
			'options' => [
				'grid' => esc_html__( 'Original icon grid', 'omni-widget-pack' ),
				'arrows' => esc_html__( 'Process sequence with arrows', 'omni-widget-pack' ),
				'dividers' => esc_html__( 'Logo / text row with vertical dividers', 'omni-widget-pack' ),
				'cards' => esc_html__( 'Service cards with alternating panels', 'omni-widget-pack' ),
			],
		] );
		$this->field( 'connector', esc_html__( 'Connector arrow', 'omni-widget-pack' ), Controls::SELECT, 'default', [
			'options' => [
				'default' => esc_html__( 'Default drawn arrow', 'omni-widget-pack' ),
				'custom' => esc_html__( 'Custom icon / SVG', 'omni-widget-pack' ),
			],
			'condition' => [ 'layout' => 'arrows' ],
		] );
		$this->field( 'arrow_icon', esc_html__( 'Arrow icon / SVG', 'omni-widget-pack' ), Controls::ICONS, null, [
			'condition' => [ 'layout' => 'arrows', 'connector' => 'custom' ],
		] );
		$this->field( 'background', esc_html__( 'Show visual background', 'omni-widget-pack' ), Controls::SWITCHER, 'yes', [
			'condition' => [ 'layout!' => 'cards' ],
		] );
		$row = new Repeater();
		$row->add_control( 'visual', [
			'label' => esc_html__( 'Visual', 'omni-widget-pack' ),
			'type' => Controls::SELECT,
			'default' => 'icon',
			'options' => [
				'icon' => esc_html__( 'Icon / SVG', 'omni-widget-pack' ),
				'image' => esc_html__( 'Image', 'omni-widget-pack' ),
				'none' => esc_html__( 'Text only', 'omni-widget-pack' ),
			],
		] );
		$row->add_control( 'icon', [
			'label' => esc_html__( 'Icon', 'omni-widget-pack' ),
			'type' => Controls::ICONS,
			'default' => [ 'library' => 'fa-solid', 'value' => 'fas fa-star' ],
			'condition' => [ 'visual' => 'icon' ],
		] );
		$row->add_control( 'image', [
			'label' => esc_html__( 'Image', 'omni-widget-pack' ),
			'type' => Controls::MEDIA,
			'condition' => [ 'visual' => 'image' ],
		] );
		$row->add_control( 'alt', [
			'label' => esc_html__( 'Image description', 'omni-widget-pack' ),
			'type' => Controls::TEXT,
			'condition' => [ 'visual' => 'image' ],
		] );
		foreach ( [ 'title' => esc_html__( 'Title', 'omni-widget-pack' ), 'description' => esc_html__( 'Description', 'omni-widget-pack' ) ] as $key => $label ) {
			$row->add_control( $key, [
				'label' => $label,
				'type' => Controls::TEXTAREA,
				'rows' => 3,
				'dynamic' => [ 'active' => true ],
			] );
		}
		$row->add_control( 'link', [
			'label' => esc_html__( 'Link', 'omni-widget-pack' ),
			'type' => Controls::URL,
			'options' => [ 'url', 'is_external', 'nofollow' ],
			'dynamic' => [ 'active' => true ],
		] );
		foreach ( [
			'circle_color' => [ esc_html__( 'Visual background', 'omni-widget-pack' ), 'bg', 'alt-bg' ],
			'card_color' => [ esc_html__( 'Card background', 'omni-widget-pack' ), 'card-bg', 'card-alt-bg' ],
			'icon_color' => [ esc_html__( 'Icon color', 'omni-widget-pack' ), 'icon', 'card-icon' ],
			'title_color' => [ esc_html__( 'Title color', 'omni-widget-pack' ), 'text', 'card-title' ],
			'description_color' => [ esc_html__( 'Description color', 'omni-widget-pack' ), 'description', 'card-description' ],
		] as $key => [ $label, $normal, $alternate ] ) {
			$row->add_control( $key, [
				'label' => $label,
				'type' => Controls::COLOR,
				'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}}' => "--fpit-$normal: {{VALUE}}; --fpit-$alternate: {{VALUE}};" ],
			] );
		}
		$this->copy_typography( $row, 'item', self::ROOT . ' {{CURRENT_ITEM}}' );

		$items = [];
		foreach ( [
			'building' => esc_html__( 'Business Formation', 'omni-widget-pack' ),
			'briefcase' => esc_html__( 'Business Operations & Outsourcing', 'omni-widget-pack' ),
			'clipboard-check' => esc_html__( 'Business Compliance & Corporate Changes', 'omni-widget-pack' ),
			'passport' => esc_html__( 'Philippine Visa & Immigration', 'omni-widget-pack' ),
			'cogs' => esc_html__( 'Specialized Services', 'omni-widget-pack' ),
		] as $icon => $title ) {
			$items[] = [ 'title' => $title, 'visual' => 'icon', 'icon' => [ 'library' => 'fa-solid', 'value' => 'fas fa-' . $icon ] ];
		}
		$this->field( 'items', esc_html__( 'Items', 'omni-widget-pack' ), Controls::REPEATER, $items, [
			'fields' => $row->get_controls(),
			'title_field' => '{{ title }}',
		] );
		$this->end_controls_section();
		$this->layout_controls( false );
		$this->layout_controls( true );
		$this->spotlight_controls();
	}

	private function copy_typography( $target, $prefix, $selector ) {
		foreach ( [ 'text' => esc_html__( 'Title typography', 'omni-widget-pack' ), 'description' => esc_html__( 'Description typography', 'omni-widget-pack' ) ] as $part => $label ) {
			$target->add_group_control( Group_Control_Typography::get_type(), [
				'name' => $prefix . '_' . $part . '_font',
				'label' => $label,
				'selector' => $selector . ' .owp-it__' . $part,
			] );
		}
	}

	private function palette( $colors, $condition = [] ) {
		foreach ( $colors as $key => $label ) {
			$this->add_control( str_replace( '-', '_', $key ) . '_color', [
				'label' => $label,
				'type' => Controls::COLOR,
				'condition' => $condition,
				'render_type' => 'hover-background' === $key ? 'template' : 'ui',
				'selectors' => [ self::ROOT => "--fpit-$key: {{VALUE}};" ],
			] );
		}
	}

	private function layout_controls( $cards ) {
		$prefix = $cards ? 'card' : 'group';
		$this->start_controls_section( $prefix . '_style', [
			'label' => $cards ? esc_html__( 'Service cards', 'omni-widget-pack' ) : esc_html__( 'Layout & appearance', 'omni-widget-pack' ),
			'tab' => Controls::TAB_STYLE,
			'condition' => $cards ? [ 'layout' => 'cards' ] : [ 'layout!' => 'cards' ],
		] );
		$columns = $cards ? 'card-cols' : 'cols';
		$this->add_responsive_control( $prefix . '_columns', [
			'label' => esc_html__( 'Columns', 'omni-widget-pack' ),
			'type' => Controls::NUMBER,
			'min' => 1, 'max' => 12, 'step' => 1,
			'default' => $cards ? 2 : 5,
			'tablet_default' => $cards ? 2 : 3,
			'mobile_default' => $cards ? 1 : 2,
			'selectors' => [ self::ROOT => "--fpit-$columns: {{VALUE}};" ],
		] );
		$sizes = $cards ? [
			'card-gap' => esc_html__( 'Card spacing', 'omni-widget-pack' ),
			'card-pad' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'card-radius' => esc_html__( 'Corner radius', 'omni-widget-pack' ),
			'card-min-height' => esc_html__( 'Minimum height', 'omni-widget-pack' ),
			'card-icon-size' => esc_html__( 'Icon size', 'omni-widget-pack' ),
			'card-inner-gap' => esc_html__( 'Icon to text spacing', 'omni-widget-pack' ),
		] : [
			'gap' => esc_html__( 'Item spacing', 'omni-widget-pack' ),
			'circle' => esc_html__( 'Circle size', 'omni-widget-pack' ),
			'visual' => esc_html__( 'Visual size', 'omni-widget-pack' ),
			'radius' => esc_html__( 'Corner radius', 'omni-widget-pack' ),
			'text-gap' => esc_html__( 'Visual to text spacing', 'omni-widget-pack' ),
			'arrow-size' => esc_html__( 'Arrow size', 'omni-widget-pack' ),
			'divider' => esc_html__( 'Divider thickness', 'omni-widget-pack' ),
		];
		$sizes['description-gap'] = esc_html__( 'Title to description spacing', 'omni-widget-pack' );
		foreach ( $sizes as $key => $label ) {
			$this->add_responsive_control( $prefix . '_' . str_replace( '-', '_', $key ), [
				'label' => $label, 'type' => Controls::SLIDER,
				'range' => [ 'px' => [ 'min' => 0, 'max' => 'card-min-height' === $key ? 800 : 250 ] ],
				'selectors' => [ self::ROOT => "--fpit-$key: {{SIZE}}{{UNIT}};" ],
			] );
		}
		$this->field( $prefix . '_fit', esc_html__( 'Image fit', 'omni-widget-pack' ), Controls::SELECT, 'contain', [
			'options' => [ 'contain' => esc_html__( 'Contain', 'omni-widget-pack' ), 'cover' => esc_html__( 'Cover', 'omni-widget-pack' ) ],
			'selectors' => [ self::ROOT => '--fpit-fit: {{VALUE}};' ],
		] );
		if ( $cards ) {
			$this->field( 'card_uppercase', esc_html__( 'Uppercase titles', 'omni-widget-pack' ), Controls::SWITCHER, 'yes' );
			$this->field( 'card_alignment', esc_html__( 'Content alignment', 'omni-widget-pack' ), Controls::SELECT, 'start', [
				'options' => [
					'start' => esc_html__( 'Start', 'omni-widget-pack' ),
					'center' => esc_html__( 'Center', 'omni-widget-pack' ),
					'end' => esc_html__( 'End', 'omni-widget-pack' ),
				],
				'selectors' => [ self::ROOT => '--fpit-align: {{VALUE}}; --fpit-text-align: {{VALUE}};' ],
			] );
		}
		$this->palette( $cards ? [
			'card-bg' => esc_html__( 'Card background', 'omni-widget-pack' ),
			'card-alt-bg' => esc_html__( 'Alternate card background', 'omni-widget-pack' ),
			'card-icon' => esc_html__( 'Icon', 'omni-widget-pack' ),
			'card-title' => esc_html__( 'Title', 'omni-widget-pack' ),
			'card-description' => esc_html__( 'Description', 'omni-widget-pack' ),
		] : [
			'bg' => esc_html__( 'Visual background', 'omni-widget-pack' ),
			'alt-bg' => esc_html__( 'Alternate visual background', 'omni-widget-pack' ),
			'icon' => esc_html__( 'Icon', 'omni-widget-pack' ),
			'text' => esc_html__( 'Title', 'omni-widget-pack' ),
			'description' => esc_html__( 'Description', 'omni-widget-pack' ),
			'separator' => esc_html__( 'Arrow / divider color', 'omni-widget-pack' ),
		] );
		$this->copy_typography( $this, $prefix, self::ROOT );
		$this->end_controls_section();
	}

	private function spotlight_controls() {
		$this->start_controls_section( 'spotlight_style', [
			'label' => esc_html__( 'Hover spotlight', 'omni-widget-pack' ),
			'tab' => Controls::TAB_STYLE,
		] );
		$this->field( 'spotlight', esc_html__( 'Enable hover spotlight', 'omni-widget-pack' ), Controls::SWITCHER, 'yes' );
		foreach ( [
			'blur' => [ esc_html__( 'Other cards blur', 'omni-widget-pack' ), 3, 20, .1, 'px' ],
			'opacity' => [ esc_html__( 'Other cards opacity', 'omni-widget-pack' ), .65, 1, .01, '' ],
			'scale' => [ esc_html__( 'Hovered card scale', 'omni-widget-pack' ), 1.03, 1.5, .01, '' ],
			'ring' => [ esc_html__( 'Highlight border width', 'omni-widget-pack' ), 0, 20, 1, 'px' ],
			'duration' => [ esc_html__( 'Transition duration (ms)', 'omni-widget-pack' ), 200, 2000, 10, 'ms' ],
		] as $key => [ $label, $default, $max, $step, $unit ] ) {
			$this->add_control( 'hover_' . $key, [
				'label' => $label, 'type' => Controls::NUMBER,
				'default' => $default, 'min' => 'scale' === $key ? 1 : 0, 'max' => $max, 'step' => $step,
				'condition' => [ 'spotlight' => 'yes' ],
				'selectors' => [ self::ROOT => "--fpit-hover-$key: {{VALUE}}$unit;" ],
			] );
		}
		$this->palette( [
			'hover-ring-color' => esc_html__( 'Highlight border color', 'omni-widget-pack' ),
			'hover-background' => esc_html__( 'Highlight background', 'omni-widget-pack' ),
		], [ 'spotlight' => 'yes' ] );
		$this->end_controls_section();
	}

	/** Largest configured visual across devices, so enlarged images stay sharp. */
	private function image_args( $settings, $cards ) {
		$size = 40;
		foreach ( $settings as $key => $value ) {
			if ( preg_match( $cards ? '/^card_card_icon_size(_|$)/' : '/^group_visual(_|$)/', $key ) && is_array( $value ) && is_numeric( $value['size'] ?? '' ) ) {
				$size = max( $size, $value['size'] );
			}
		}
		return [
			'fit' => $settings[ $cards ? 'card_fit' : 'group_fit' ] ?? 'contain',
			'slots' => [ [ $size, 'px', 1 ] ],
		];
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$items = array_values( array_filter( $s['items'] ?? [], static function ( $item ) {
			return '' !== trim( $item['title'] ?? '' );
		} ) );
		if ( ! $items ) {
			return;
		}
		$layout = $s['layout'] ?? 'grid';
		$classes = [ 'owp-it', 'owp-it--' . sanitize_key( $layout ) ];
		if ( 'yes' !== ( $s['background'] ?? 'yes' ) ) {
			$classes[] = 'owp-it--no-circle';
		}
		if ( 'cards' === $layout && 'yes' !== ( $s['card_uppercase'] ?? 'yes' ) ) {
			$classes[] = 'owp-it--mixed-case';
		}
		if ( 'yes' === ( $s['spotlight'] ?? 'yes' ) ) {
			$classes[] = 'owp-it--hover-focus';
			if ( ! empty( $s['hover_background_color'] ) || ! empty( $s['__globals__']['hover_background_color'] ) ) {
				$classes[] = 'owp-it--hover-background';
			}
		}
		$image_args = $this->image_args( $s, 'cards' === $layout );
		$scrollable = in_array( $layout, [ 'arrows', 'dividers' ], true );
		?>
		<ul class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" <?php if ( $scrollable ) : ?>tabindex="0" aria-label="<?php echo esc_attr( $this->get_title() ); ?>"<?php endif; ?>>
			<?php foreach ( $items as $index => $item ) : ?>
				<li class="owp-it__item elementor-repeater-item-<?php echo esc_attr( $item['_id'] ?? $index ); ?>">
					<?php
					$this->render_group_item( $item, $image_args );
					if ( 'arrows' === $layout && $index < count( $items ) - 1 ) {
						$this->render_connector( $s );
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private function render_group_item( $item, array $image_args ) {
		$link = $item['link'] ?? [];
		$external = ! empty( $link['is_external'] );
		$rel = $external ? [ 'noopener', 'noreferrer' ] : [];
		if ( ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		$url = esc_url( $link['url'] ?? '' );
		$visual = $item['visual'] ?? 'icon';
		$image = 'image' === $visual ? esc_url( $item['image']['url'] ?? '' ) : '';
		$icon = 'icon' === $visual && ! empty( $item['icon']['value'] );
		?>
		<?php if ( $url ) : ?>
			<a class="owp-it__content" href="<?php echo $url; ?>" <?php if ( $external ) : ?>target="_blank"<?php endif; ?> <?php if ( $rel ) : ?>rel="<?php echo esc_attr( implode( ' ', $rel ) ); ?>"<?php endif; ?>>
		<?php else : ?>
			<div class="owp-it__content">
		<?php endif; ?>
			<?php if ( $icon || $image ) : ?>
				<span class="owp-it__visual">
					<?php if ( $image ) : ?>
						<?php echo \Omni\WidgetPack\Images::html( $item['image'], [ 'alt' => $item['alt'] ?? '', 'loading' => 'lazy' ] + $image_args ); ?>
					<?php else : ?>
						<?php Icons_Manager::render_icon( $item['icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php endif; ?>
				</span>
			<?php endif; ?>
			<span class="owp-it__copy">
				<span class="owp-it__text"><?php echo nl2br( esc_html( $item['title'] ) ); ?></span>
				<?php if ( '' !== trim( $item['description'] ?? '' ) ) : ?>
					<span class="owp-it__description"><?php echo nl2br( esc_html( $item['description'] ) ); ?></span>
				<?php endif; ?>
			</span>
		<?php echo $url ? '</a>' : '</div>'; ?>
		<?php
	}

	private function render_connector( $settings ) {
		$custom = 'custom' === ( $settings['connector'] ?? '' ) && ! empty( $settings['arrow_icon']['value'] );
		?>
		<span class="owp-it__connector<?php echo $custom ? ' owp-it__connector--custom' : ''; ?>" aria-hidden="true">
			<?php if ( $custom ) : ?>
				<?php Icons_Manager::render_icon( $settings['arrow_icon'], [ 'aria-hidden' => 'true' ] ); ?>
			<?php else : ?>
				<svg viewBox="0 0 100 20" preserveAspectRatio="none" fill="none" aria-hidden="true">
					<path d="M1 10H98M89 2L98 10L89 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
				</svg>
			<?php endif; ?>
		</span>
		<?php
	}
}
