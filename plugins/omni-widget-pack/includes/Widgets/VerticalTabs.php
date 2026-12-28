<?php
/**
 * Vertical navigation with Elementor containers and optional page links.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack\Widgets;

use Omni\WidgetPack\VerticalTabRoutes;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Modules\NestedTabs\Widgets\NestedTabs;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

class VerticalTabs extends NestedTabs {
	protected const DEFAULT_APPEARANCE = 'article';

	public function get_name() {
		return 'owp-vertical-tabs';
	}

	public function get_title() {
		return esc_html__( 'Vertical Tabs', 'omni-widget-pack' );
	}

	public function get_categories() {
		return [ Plugin::CATEGORY ];
	}

	public function get_keywords() {
		return [ 'tabs', 'vertical', 'nested', 'container', 'navigation', 'anchor' ];
	}

	public function get_style_depends(): array {
		return array_merge( parent::get_style_depends(), [ Plugin::VERTICAL_TABS_HANDLE ] );
	}

	// Initial selection depends on the request path, even for the same page ID.
	protected function is_dynamic_content(): bool {
		return true;
	}

	public function get_script_depends(): array {
		return [ Plugin::VERTICAL_TABS_HANDLE ];
	}

	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' owp-vertical-tabs';
	}

	protected function register_controls() {
		parent::register_controls();

		$tabs = $this->get_controls( 'tabs' );
		$fields = $tabs['fields'];
		$fields['owp_default_active'] = [
			'name' => 'owp_default_active',
			'label' => esc_html__( 'Set as default active tab', 'omni-widget-pack' ),
			'type' => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default' => '',
			'description' => esc_html__( 'Overrides the numbered Active item. A direct tab URL still takes priority.', 'omni-widget-pack' ),
		];
		$fields['owp_action'] = [
			'name' => 'owp_action',
			'label' => esc_html__( 'When clicked', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => 'panel',
			'options' => [
				'panel' => esc_html__( 'Show tab content', 'omni-widget-pack' ),
				'link' => esc_html__( 'Open a page', 'omni-widget-pack' ),
			],
		];
		$fields['owp_page_url'] = [
			'name' => 'owp_page_url',
			'label' => esc_html__( 'Page URL', 'omni-widget-pack' ),
			'type' => Controls_Manager::URL,
			'placeholder' => '/services/#registration',
			'dynamic' => [ 'active' => true ],
			'condition' => [ 'owp_action' => 'link' ],
		];
		$fields['element_id']['label'] = esc_html__( 'Tab slug / anchor / CSS ID', 'omni-widget-pack' );
		$fields['element_id']['description'] = esc_html__( 'Enter a unique slug such as business-formation. Clean URL mode also accepts /business-formation/ or the full path under this page.', 'omni-widget-pack' );
		$fields['element_id']['condition'] = [ 'owp_action' => 'panel' ];
		$fields['owp_deck_image'] = [
			'name' => 'owp_deck_image',
			'label' => esc_html__( 'Image Deck photo', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
			'media_types' => [ 'image' ],
			'condition' => [ 'owp_action' => 'panel' ],
		];
		$this->update_control( 'tabs', [ 'fields' => $fields ] );
		// Extend Elementor's responsive Direction control without changing its
		// native flex rules for the article and image deck layouts.
		$left = '--owp-areas: "hero hero hero hero hero" ". menu . body ."; --owp-columns: var(--owp-left-columns);';
		$right = '--owp-areas: "hero hero hero hero hero" ". body . menu ."; --owp-columns: var(--owp-right-columns);';
		$above = '--owp-areas: "hero hero hero" ". menu ." ". body ."; --owp-columns: var(--owp-stacked-columns);';
		$below = '--owp-areas: "hero hero hero" ". body ." ". menu ."; --owp-columns: var(--owp-stacked-columns);';
		$layouts = [
			'inline-start' => $left, 'start' => $left,
			'inline-end' => $right, 'end' => $right,
			'block-start' => $above, 'top' => $above,
			'block-end' => $below, 'bottom' => $below,
		];
		foreach ( $this->get_controls() as $name => $control ) {
			if ( 'tabs_width' === $name || 0 === strpos( $name, 'tabs_width_' ) ) {
				$this->update_control( $name, [
					'selectors' => [ '{{WRAPPER}}' => '--n-tabs-heading-width: {{SIZE}}{{UNIT}}; --owp-menu-width: {{SIZE}}{{UNIT}};' ],
				] );
				continue;
			}
			if ( 'tabs_direction' !== $name && 0 !== strpos( $name, 'tabs_direction_' ) ) {
				continue;
			}
			$dictionary = $control['selectors_dictionary'] ?? [];
			foreach ( $dictionary as $key => $rules ) {
				if ( isset( $layouts[ $key ] ) ) {
					$horizontal = in_array( $layouts[ $key ], [ $above, $below ], true );
					$dictionary[ $key ] = rtrim( $rules, ';' ) . '; ' . $layouts[ $key ]
						. ( $horizontal ? ' --owp-menu-axis: row; --owp-item-width: auto;' : ' --owp-menu-axis: column; --owp-item-width: 100%;' )
						. ( $below === $layouts[ $key ] ? ' --owp-mobile-areas: "hero hero hero" ". body ." ". menu .";' : ' --owp-mobile-areas: "hero hero hero" ". menu ." ". body .";' );
				}
			}
			$args = [ 'selectors_dictionary' => $dictionary ];
			if ( 'tabs_direction' === $name ) {
				$args['default'] = 'inline-start';
				$args['label'] = esc_html__( 'Tab menu position', 'omni-widget-pack' );
			}
			$this->update_control( $name, $args );
		}
		$this->update_control( 'breakpoint_selector', [
			'type' => Controls_Manager::HIDDEN,
			'default' => 'none',
		] );

		$this->start_controls_section( 'owp_tabs_layout', [ 'label' => esc_html__( 'FilePino Layout', 'omni-widget-pack' ) ] );
		$this->add_control( 'owp_url_mode', [
			'label' => esc_html__( 'URL mode', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => 'hash',
			'options' => [
				'hash' => esc_html__( 'Hash anchor (#page-1)', 'omni-widget-pack' ),
				'clean' => esc_html__( 'Clean URL (/services/page-1)', 'omni-widget-pack' ),
			],
			'description' => esc_html__( 'For menu links, publish the page with pretty permalinks and copy the tab link from the live page into a Custom Link. Conflicting or unsupported paths use hash anchors.', 'omni-widget-pack' ),
		] );
		$this->add_control( 'owp_active_item', [
			'label' => esc_html__( 'Active item', 'omni-widget-pack' ),
			'type' => Controls_Manager::NUMBER,
			'min' => 1,
			'step' => 1,
			'description' => esc_html__( 'Used when no item is marked as the default. Count from 1, including page links. Leave blank for the first content panel.', 'omni-widget-pack' ),
		] );
		$this->add_control( 'owp_tabs_appearance', [
			'label' => esc_html__( 'Appearance', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => static::DEFAULT_APPEARANCE,
			'options' => [
				'article' => esc_html__( 'Article Tabs', 'omni-widget-pack' ),
				'hero' => esc_html__( 'Hero + Vertical Tabs', 'omni-widget-pack' ),
				'deck' => esc_html__( 'Image Deck', 'omni-widget-pack' ),
			],
			'prefix_class' => 'owp-vertical-tabs--',
			'frontend_available' => true,
		] );
		$this->add_control( 'owp_hero_help', [
			'type' => Controls_Manager::RAW_HTML,
			'raw' => esc_html__( 'Inside each tab, use two full-width containers. The first holds the hero above the menu. The second holds the content beside it. Select Hero / Banner to edit Style > Background and Background Overlay. Use Tab menu position to move the navigation.', 'omni-widget-pack' ),
			'condition' => [ 'owp_tabs_appearance' => 'hero' ],
		] );
		foreach ( [
			'banner' => [ esc_html__( 'Banner width', 'omni-widget-pack' ), 100 ],
			'row' => [ esc_html__( 'Menu and content width', 'omni-widget-pack' ), 90.5 ],
		] as $key => [ $label, $width ] ) {
			$this->add_responsive_control( 'owp_hero_' . $key . '_width', [
				'label' => $label,
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ '%', 'px' ],
				'range' => [
					'%' => [ 'min' => 40, 'max' => 100, 'step' => 0.5 ],
					'px' => [ 'min' => 320, 'max' => 2560 ],
				],
				'default' => [ 'unit' => '%', 'size' => $width ],
				'selectors' => [ '{{WRAPPER}}' => '--owp-' . $key . '-width: {{SIZE}}{{UNIT}};' ],
				'condition' => [ 'owp_tabs_appearance' => 'hero' ],
			] );
		}
		$this->add_responsive_control( 'owp_hero_gap', [
			'label' => esc_html__( 'Space below hero', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'range' => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
			'selectors' => [ '{{WRAPPER}}' => '--owp-hero-gap: {{SIZE}}{{UNIT}};' ],
			'condition' => [ 'owp_tabs_appearance' => 'hero' ],
		] );
		foreach ( [
			'eyebrow' => [ esc_html__( 'Eyebrow', 'omni-widget-pack' ), Controls_Manager::TEXT ],
			'heading' => [ esc_html__( 'Heading', 'omni-widget-pack' ), Controls_Manager::TEXT ],
			'description' => [ esc_html__( 'Description', 'omni-widget-pack' ), Controls_Manager::TEXTAREA ],
		] as $key => [ $label, $type ] ) {
			$this->add_control( 'owp_deck_' . $key, [
				'label' => $label,
				'type' => $type,
				'label_block' => true,
				'condition' => [ 'owp_tabs_appearance' => 'deck' ],
			] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'owp_navigation_style', [
			'label' => esc_html__( 'Tab navigation', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		] );
		foreach ( [
			'padding' => esc_html__( 'Menu padding', 'omni-widget-pack' ),
			'radius' => esc_html__( 'Menu corner radius', 'omni-widget-pack' ),
			'icon-gap' => esc_html__( 'Icon to text spacing', 'omni-widget-pack' ),
		] as $key => $label ) {
			$this->add_responsive_control( 'owp_nav_' . $key, [
				'label' => $label,
				'type' => Controls_Manager::SLIDER,
				'range' => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
				'selectors' => [ '{{WRAPPER}}' => '--owp-nav-' . $key . ': {{SIZE}}{{UNIT}};' ],
			] );
		}
		$this->end_controls_section();

		$this->active_tab_controls();

		$this->start_controls_section( 'owp_tabs_colors', [
			'label' => esc_html__( 'FilePino Colors', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		] );
		$this->color( 'nav', esc_html__( 'Navigation background', 'omni-widget-pack' ), '--owp-tabs-navigation' );
		$this->color( 'focus', esc_html__( 'Keyboard focus', 'omni-widget-pack' ), '--owp-tabs-focus' );
		$this->start_controls_tabs( 'owp_tabs_color_states' );
		foreach ( [
			'normal' => esc_html__( 'Normal', 'omni-widget-pack' ),
			'hover' => esc_html__( 'Hover', 'omni-widget-pack' ),
		] as $state => $label ) {
			$this->start_controls_tab( 'owp_tabs_colors_' . $state, [ 'label' => $label ] );
			$this->color( $state . '_background', esc_html__( 'Background', 'omni-widget-pack' ), '--owp-tabs-bg-' . $state );
			$this->color( $state . '_text', esc_html__( 'Text', 'omni-widget-pack' ), '--owp-tabs-text-' . $state );
			$this->color( $state . '_icon', esc_html__( 'Icon', 'omni-widget-pack' ), '--owp-tabs-icon-' . $state );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$deck = [ 'owp_tabs_appearance' => 'deck' ];
		$this->color( 'deck_intro', esc_html__( 'Introduction text', 'omni-widget-pack' ), '--owp-tabs-intro', $deck );
		$this->color( 'deck_stage', esc_html__( 'Image fallback', 'omni-widget-pack' ), '--owp-tabs-stage', $deck );
		$this->color( 'deck_overlay', esc_html__( 'Image overlay', 'omni-widget-pack' ), '--owp-tabs-scrim', $deck );
		$this->color( 'deck_card', esc_html__( 'Detail box background', 'omni-widget-pack' ), '--owp-tabs-card', $deck );
		$this->color( 'deck_card_text', esc_html__( 'Detail box text', 'omni-widget-pack' ), '--owp-tabs-card-text', $deck );
		$this->end_controls_section();
	}

	private function active_tab_controls(): void {
		$this->start_controls_section( 'owp_active_tab_style', [
			'label' => esc_html__( 'Active Tab', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		] );

		// Outrank Elementor's generated Nested Tabs rules in both wrapper modes.
		// Match editor buttons, published tabs and current page links only.
		$widget = '{{WRAPPER}}.elementor-widget-n-tabs.owp-vertical-tabs';
		$active = ':is(' . $widget . ', ' . $widget . ' > .elementor-widget-container) > .e-n-tabs > .e-n-tabs-heading > .e-n-tab-title:is([aria-selected="true"], [aria-current])';
		$this->add_control( 'owp_tabs_color_active_background', [
			'label' => esc_html__( 'Background', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => [ $active => 'background: {{VALUE}};' ],
		] );
		$this->add_control( 'owp_tabs_color_active_text', [
			'label' => esc_html__( 'Text color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => [
				$active => 'color: {{VALUE}};',
				$active . ' .e-n-tab-title-text' => 'color: {{VALUE}};',
			],
		] );
		$this->add_control( 'owp_tabs_color_active_icon', [
			'label' => esc_html__( 'Icon color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => [
				$active . ' .e-n-tab-icon' => 'color: {{VALUE}};',
				$active . ' .e-n-tab-icon i' => 'color: {{VALUE}};',
				$active . ' .e-n-tab-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
			],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name' => 'owp_active_typography',
			'selector' => $active . ' .e-n-tab-title-text',
		] );
		$this->add_control( 'owp_tabs_color_active_border', [
			'label' => esc_html__( 'Image Deck border color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'condition' => [ 'owp_tabs_appearance' => 'deck' ],
			'selectors' => [ $active => 'border-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name' => 'owp_active_border',
			'selector' => $active,
		] );
		foreach ( [
			'border-radius' => esc_html__( 'Corner radius', 'omni-widget-pack' ),
			'padding' => esc_html__( 'Padding', 'omni-widget-pack' ),
		] as $property => $label ) {
			$this->add_responsive_control( 'owp_active_' . str_replace( '-', '_', $property ), [
				'label' => $label,
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [ $active => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			] );
		}
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name' => 'owp_active_shadow',
			'selector' => $active,
		] );

		$this->add_control( 'owp_active_indicator', [
			'label' => esc_html__( 'Active indicator', 'omni-widget-pack' ),
			'separator' => 'before',
			'type' => Controls_Manager::SELECT,
			'default' => 'none',
			'options' => [
				'none' => esc_html__( 'None', 'omni-widget-pack' ),
				'left' => esc_html__( 'Left', 'omni-widget-pack' ),
				'right' => esc_html__( 'Right', 'omni-widget-pack' ),
				'top' => esc_html__( 'Top', 'omni-widget-pack' ),
				'bottom' => esc_html__( 'Bottom', 'omni-widget-pack' ),
			],
			'selectors_dictionary' => [
				'none' => 'content: none;',
				'left' => 'left: 0; top: 0; bottom: 0; width: var(--owp-indicator-size, 3px);',
				'right' => 'right: 0; top: 0; bottom: 0; width: var(--owp-indicator-size, 3px);',
				'top' => 'left: 0; right: 0; top: 0; height: var(--owp-indicator-size, 3px);',
				'bottom' => 'left: 0; right: 0; bottom: 0; height: var(--owp-indicator-size, 3px);',
			],
			'selectors' => [
				$active => 'position: relative;',
				$active . '::after' => 'content: ""; position: absolute; background: var(--owp-indicator-color, currentColor); pointer-events: none; {{VALUE}}',
			],
		] );
		$enabled = [ 'owp_active_indicator!' => 'none' ];
		$this->add_control( 'owp_indicator_color', [
			'label' => esc_html__( 'Indicator color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'condition' => $enabled,
			'selectors' => [ $active => '--owp-indicator-color: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'owp_indicator_size', [
			'label' => esc_html__( 'Indicator thickness', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'condition' => $enabled,
			'range' => [ 'px' => [ 'min' => 1, 'max' => 20 ] ],
			'selectors' => [ $active => '--owp-indicator-size: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();
	}

	private function color( string $id, string $label, string $property, array $condition = [] ): void {
		$this->add_control( 'owp_tabs_color_' . $id, [
			'label' => $label,
			'type' => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}}' => $property . ': {{VALUE}};' ],
			'condition' => $condition,
		] );
	}

	protected function content_template() {
		parent::content_template();
		?>
		<# if ( settings.owp_tabs_appearance === 'deck' ) { #>
			<div class="owp-vertical-tabs__intro">
				<# if ( settings.owp_deck_eyebrow ) { #><span>{{ settings.owp_deck_eyebrow }}</span><# } #>
				<# if ( settings.owp_deck_heading ) { #><h2>{{ settings.owp_deck_heading }}</h2><# } #>
				<# if ( settings.owp_deck_description ) { #><p>{{ settings.owp_deck_description }}</p><# } #>
			</div>
		<# } #>
		<?php
	}

	protected function render() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			parent::render();
			return;
		}

		$settings = $this->get_settings_for_display();
		$deck = 'deck' === ( $settings['owp_tabs_appearance'] ?? '' );
		$children = array_values( $this->get_children() );
		$clean = 'clean' === ( $settings['owp_url_mode'] ?? '' ) && is_page();
		$page_id = $clean ? get_queried_object_id() : 0;
		$links = $clean ? VerticalTabRoutes::links( $page_id ) : [];
		$base = $clean ? (string) get_permalink( $page_id ) : '';
		$requested = $clean ? VerticalTabRoutes::requested_slug() : '';
		$requested_item = null;
		$items = [];
		$first_panel = null;
		$default_item = null;
		$used_anchors = [];
		foreach ( array_values( $settings['tabs'] ?? [] ) as $index => $tab ) {
			$url = $tab['owp_page_url'] ?? [];
			$is_link = 'link' === ( $tab['owp_action'] ?? '' ) && ! empty( $url['url'] ) && '' !== esc_url( $url['url'] );
			if ( ! $is_link && ! isset( $children[ $index ] ) ) {
				continue;
			}

			$id = 'owp-tab-' . $this->get_id() . '-' . ( sanitize_key( $tab['_id'] ?? '' ) ?: $index + 1 );
			$value = trim( $tab['element_id'] ?? '' );
			$anchor = $clean ? VerticalTabRoutes::slug( $value, $base ) : ltrim( $value, '#' );
			if ( ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $anchor ) || isset( $used_anchors[ $anchor ] ) ) {
				$anchor = $id;
			}
			if ( ! $is_link ) {
				$used_anchors[ $anchor ] = true;
				if ( $anchor === $requested && isset( $links[ $anchor ] ) ) {
					$requested_item = $index;
				}
			}
			if ( ! $is_link && null === $first_panel ) {
				$first_panel = $index;
			}
			if ( null === $default_item && 'yes' === ( $tab['owp_default_active'] ?? '' ) ) {
				$default_item = $index;
			}
			$items[ $index ] = [
				'id' => $id,
				'anchor' => $anchor,
				'href' => $links[ $anchor ] ?? '#' . $anchor,
				'title' => $tab['tab_title'] ?? '',
				'icon' => $tab['tab_icon'] ?? [],
				'active_icon' => $tab['tab_icon_active'] ?? [],
				'link' => $is_link ? $url : [],
				'image' => $tab['owp_deck_image'] ?? [],
			];
		}
		if ( ! $items ) {
			return;
		}

		$active = $default_item ?? ( (int) ( $settings['owp_active_item'] ?? 0 ) - 1 );
		if ( ! isset( $items[ $active ] ) ) {
			$active = $first_panel;
		}

		$default_index = $active;
		$active = $requested_item ?? $default_index;
		// Hide inactive panels in the markup so the page stays intact before
		// (or without) the script. A current page link shows the first panel.
		$visible_panel = empty( $items[ $active ]['link'] ) ? $active : $first_panel;

		$mixed = count( array_filter( $items, static function ( $item ) {
			return ! empty( $item['link'] );
		} ) ) > 0;
		$label = esc_attr__( 'Section navigation', 'omni-widget-pack' );
		?>
		<div class="e-n-tabs" data-owp-vertical-tabs data-touch-mode="false" style="--owp-tabs-slide: <?php echo (int) array_search( $visible_panel, array_keys( array_filter( $items, static function ( $item ) {
			return empty( $item['link'] );
		} ) ), true ); ?>">
			<?php if ( $deck ) : ?>
				<div class="owp-vertical-tabs__intro">
					<?php if ( ! empty( $settings['owp_deck_eyebrow'] ) ) : ?><span><?php echo esc_html( $settings['owp_deck_eyebrow'] ); ?></span><?php endif; ?>
					<?php if ( ! empty( $settings['owp_deck_heading'] ) ) : ?><h2><?php echo esc_html( $settings['owp_deck_heading'] ); ?></h2><?php endif; ?>
					<?php if ( ! empty( $settings['owp_deck_description'] ) ) : ?><p><?php echo esc_html( $settings['owp_deck_description'] ); ?></p><?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="e-n-tabs-heading" aria-label="<?php echo $label; ?>" <?php echo $mixed ? 'role="navigation"' : 'role="tablist" aria-orientation="vertical"'; ?>>
				<?php foreach ( $items as $index => $item ) {
					if ( $index === $default_index ) {
						$this->add_render_attribute( $item['id'], 'data-owp-default', 'true' );
					}
					$this->render_item( $item, $index === $active, $mixed );
				} ?>
			</div>
			<?php if ( null !== $first_panel ) : ?>
				<div class="e-n-tabs-content">
					<?php if ( $deck ) {
						$this->render_deck( $items );
					} ?>
					<?php foreach ( $items as $index => $item ) :
						if ( $item['link'] ) {
							continue;
						}
						?>
						<div class="owp-vertical-tabs__panel" <?php if ( $index !== $visible_panel ) : ?>hidden<?php endif; ?> id="<?php echo esc_attr( $item['anchor'] ); ?>" aria-labelledby="<?php echo esc_attr( $item['id'] . '-label' ); ?>" role="<?php echo $mixed ? 'region' : 'tabpanel'; ?>">
							<?php if ( $deck ) : ?><div class="owp-vertical-tabs__card"><?php endif; ?>
							<?php $children[ $index ]->print_element(); ?>
							<?php if ( $deck ) : ?></div><?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_deck( array $items ): void {
		?>
		<div class="owp-vertical-tabs__stage" aria-hidden="true">
			<div class="owp-vertical-tabs__track">
				<?php $first = true;
				foreach ( $items as $item ) :
					if ( $item['link'] ) {
						continue;
					}
					?>
					<div class="owp-vertical-tabs__image">
						<?php
						if ( ! empty( $item['image']['url'] ) ) {
							echo \Omni\WidgetPack\Images::html( $item['image'], array(
								'alt' => '',
								'loading' => $first ? '' : 'lazy',
								'fit' => 'cover',
								'slots' => array( array( 100, 'vw', 390 / 560, '(max-width: 767px)' ), array( 75, 'vw', 900 / 560 ) ),
							) );
						}
						$first = false;
						?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private function render_item( array $item, bool $active, bool $mixed ): void {
		$key = $item['id'];
		$this->add_render_attribute( $key, [
			'class' => 'e-n-tab-title',
			'id' => $key . '-label',
		] );

		if ( $item['link'] ) {
			$this->add_link_attributes( $key, $item['link'] );
			if ( $active ) {
				$this->add_render_attribute( $key, 'aria-current', 'page' );
			}
		} else {
			$this->add_render_attribute( $key, [
				'href' => $item['href'],
				'data-owp-panel' => $item['anchor'],
				'aria-controls' => $item['anchor'],
			] );
			if ( $mixed ) {
				if ( $active ) {
					$this->add_render_attribute( $key, 'aria-current', 'true' );
				}
			} else {
				$this->add_render_attribute( $key, [
					'role' => 'tab',
					'aria-selected' => $active ? 'true' : 'false',
				] );
			}
		}
		?>
		<a <?php $this->print_render_attribute_string( $key ); ?>>
			<?php if ( ! empty( $item['icon']['value'] ) ) : ?>
				<span class="e-n-tab-icon">
					<?php Icons_Manager::render_icon( $item['icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php Icons_Manager::render_icon( empty( $item['active_icon']['value'] ) ? $item['icon'] : $item['active_icon'], [ 'aria-hidden' => 'true' ] ); ?>
				</span>
			<?php endif; ?>
			<span class="e-n-tab-title-text"><?php echo esc_html( $item['title'] ); ?></span>
		</a>
		<?php
	}
}
