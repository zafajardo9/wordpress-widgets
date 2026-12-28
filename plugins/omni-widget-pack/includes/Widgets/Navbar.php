<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;
use Omni\WidgetPack\ButtonStyles;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class Navbar extends BaseWidget {
	public function __construct( $data = array(), $args = null ) {
		$legacy_sticky = $data['settings']['sticky'] ?? null;
		if ( in_array( $legacy_sticky, array( 'yes', 'no' ), true ) ) {
			// Elementor also uses the unprefixed setting for its Motion Effects.
			$data['settings']['owp_sticky_navigation'] = $data['settings']['owp_sticky_navigation'] ?? $legacy_sticky;
			unset( $data['settings']['sticky'] );
		}

		parent::__construct( $data, $args );
	}

	public function get_name() {
		return 'owp-navbar';
	}

	public function get_title() {
		return esc_html__( 'Navigation Bar', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_script_depends() {
		return array( Plugin::INTERACTION_HANDLE );
	}

	public function get_style_depends() {
		return array( Plugin::STYLE_HANDLE, Plugin::FILEPINO_FONT_HANDLE );
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->content_section();
		$this->field( 'logo', esc_html__( 'Brand Logo', 'omni-widget-pack' ), Controls_Manager::MEDIA );
		$this->field( 'brand', esc_html__( 'Brand Name', 'omni-widget-pack' ), Controls_Manager::TEXT, '', array(
			'description' => esc_html__( 'Defaults to the WordPress site name.', 'omni-widget-pack' ),
		) );
		$menu_options = array( 'auto' => esc_html__( 'Automatic (WordPress menu)', 'omni-widget-pack' ) );
		foreach ( get_registered_nav_menus() as $location => $label ) {
			/* translators: %s: WordPress theme menu location. */
			$menu_options[ 'location:' . $location ] = sprintf( esc_html__( 'Theme Location: %s', 'omni-widget-pack' ), esc_html( $label ) );
		}
		foreach ( wp_get_nav_menus() as $menu ) {
			$menu_options[ 'menu:' . $menu->term_id ] = esc_html( $menu->name );
		}
		$menu_options['manual'] = esc_html__( 'Manual Links', 'omni-widget-pack' );
		$this->field( 'menu_source', esc_html__( 'Menu', 'omni-widget-pack' ), Controls_Manager::SELECT, 'auto', array(
			'options' => $menu_options,
			'description' => esc_html__( 'Choose a menu managed in WordPress or follow a theme menu location. Automatic uses the assigned primary menu or the only menu on the site.', 'omni-widget-pack' ),
		) );
		$this->link_repeater( 'items', esc_html__( 'Navigation Links', 'omni-widget-pack' ), array(
			array( 'label' => esc_html__( 'Home', 'omni-widget-pack' ), 'url' => array( 'url' => home_url( '/' ) ) ),
			array( 'label' => esc_html__( 'Services', 'omni-widget-pack' ), 'url' => array( 'url' => '#services' ) ),
			array( 'label' => esc_html__( 'About', 'omni-widget-pack' ), 'url' => array( 'url' => '#about' ) ),
		), false, array( 'condition' => array( 'menu_source' => 'manual' ) ) );
		$this->field( 'desktop_submenu', esc_html__( 'Desktop Submenu', 'omni-widget-pack' ), Controls_Manager::SELECT, 'mega', array(
			'options' => array(
				'mega' => esc_html__( 'Centered Mega Menu', 'omni-widget-pack' ),
				'categories' => esc_html__( 'Category Panel', 'omni-widget-pack' ),
				'compact' => esc_html__( 'Compact Dropdown', 'omni-widget-pack' ),
			),
			'condition' => array( 'menu_source!' => 'manual' ),
			'description' => esc_html__( 'Nest links under a parent item in your WordPress menu to show its submenu. Category Panel uses three levels: menu item, category, then the links shown when the category is hovered. Phones use the navigation drawer.', 'omni-widget-pack' ),
		) );
		$this->field( 'owp_sticky_navigation', esc_html__( 'Sticky Navigation', 'omni-widget-pack' ), Controls_Manager::SELECT, 'yes', array(
			'options' => array(
				'yes' => esc_html__( 'Yes', 'omni-widget-pack' ),
				'no' => esc_html__( 'No', 'omni-widget-pack' ),
			),
			'description' => esc_html__( 'Pin this widget to the top on the published page, including when it is inside an Elementor header container.', 'omni-widget-pack' ),
		) );
		$this->field( 'scroll_appearance', esc_html__( 'Scroll Appearance', 'omni-widget-pack' ), Controls_Manager::SELECT, 'background', array(
			'options' => array(
				'background' => esc_html__( 'Normal', 'omni-widget-pack' ),
				'floating' => esc_html__( 'Floating', 'omni-widget-pack' ),
			),
			'description' => esc_html__( 'Normal adds a solid background on scroll. Floating shows the logo and a round menu button on a transparent bar.', 'omni-widget-pack' ),
			'condition' => array( 'owp_sticky_navigation!' => 'no' ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'action_content', array(
			'label' => esc_html__( 'Action Button', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_CONTENT,
		) );
		$this->field( 'action_visibility', esc_html__( 'Show Action Button', 'omni-widget-pack' ), Controls_Manager::SWITCHER, 'yes' );
		$action_enabled = array( 'action_visibility' => 'yes' );
		$this->field( 'action_text', esc_html__( 'Label', 'omni-widget-pack' ), Controls_Manager::TEXT, esc_html__( 'Talk to Us', 'omni-widget-pack' ), array(
			'condition' => $action_enabled,
		) );
		$this->field( 'action_url', esc_html__( 'Link', 'omni-widget-pack' ), Controls_Manager::URL, array( 'url' => '#contact' ), array(
			'options' => array( 'url', 'is_external', 'nofollow' ),
			'condition' => $action_enabled,
		) );
		$this->field( 'action_variant', esc_html__( 'Variant', 'omni-widget-pack' ), Controls_Manager::SELECT, 'primary', array(
			'options' => ButtonStyles::variants(),
			'condition' => $action_enabled,
		) );
		$this->end_controls_section();

		$this->register_logo_style();

		$this->start_controls_section( 'top_style', array(
			'label' => esc_html__( 'Top Navbar', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
			'condition' => array( 'owp_sticky_navigation!' => 'no' ),
		) );
		$this->add_control( 'top_background', array(
			'label' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'description' => esc_html__( 'Leave empty for a transparent navigation bar at the top of the page.', 'omni-widget-pack' ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-top-background: {{VALUE}};' ),
		) );
		$this->add_control( 'top_text', array(
			'label' => esc_html__( 'Text Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-top-text: {{VALUE}};' ),
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'scroll_style', array(
			'label' => esc_html__( 'Scrolled Navbar', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
			'condition' => array( 'owp_sticky_navigation!' => 'no' ),
		) );
		$this->add_control( 'scroll_logo', array(
			'label' => esc_html__( 'Scrolled Logo', 'omni-widget-pack' ),
			'type' => Controls_Manager::MEDIA,
			'description' => esc_html__( 'Replaces the Brand Logo while the page is scrolled. Leave empty to keep the same logo.', 'omni-widget-pack' ),
		) );
		foreach ( array(
			'background' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'text' => esc_html__( 'Text Color', 'omni-widget-pack' ),
		) as $property => $label ) {
			$this->add_control( 'scroll_' . $property, array(
				'label' => $label,
				'type' => Controls_Manager::COLOR,
				'condition' => 'background' === $property ? array( 'scroll_appearance' => 'background' ) : array(),
				'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-scroll-' . $property . ': {{VALUE}};' ),
			) );
		}
		$this->end_controls_section();

		$this->register_category_style();

		$this->start_controls_section( 'action_style', array(
			'label' => esc_html__( 'Action Button', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
			'condition' => $action_enabled,
		) );
		$this->add_control( 'action_background', array(
			'label' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'condition' => array( 'action_variant!' => 'text' ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar .owp-action' => '--owp-action-bg: {{VALUE}};' ),
		) );
		$this->add_control( 'action_text_color', array(
			'label' => esc_html__( 'Text Color', 'omni-widget-pack' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .owp-navbar .owp-action' => '--owp-action-fg: {{VALUE}};' ),
		) );
		$this->add_responsive_control( 'action_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem', '%' ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar .owp-action' => 'border-radius: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'action_padding', array(
			'label' => esc_html__( 'Padding', 'omni-widget-pack' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', 'rem', '%' ),
			'selectors' => array(
				'{{WRAPPER}} .owp-navbar .owp-action' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );
		$this->end_controls_section();

		$this->typography_section( array(
			'brand' => array( esc_html__( 'Brand Name', 'omni-widget-pack' ), '.owp-navbar .owp-navbar__brand' ),
			'nav' => array( esc_html__( 'Navigation', 'omni-widget-pack' ), '.owp-navbar .owp-navbar__nav-text' ),
			'submenu' => array( esc_html__( 'Desktop Submenu', 'omni-widget-pack' ), '.owp-navbar .owp-navbar__desktop .sub-menu .owp-navbar__nav-text' ),
			'action' => array( esc_html__( 'Action', 'omni-widget-pack' ), '.owp-navbar .owp-action' ),
		) );
	}

	private function is_current_link( $url ) {
		$link = wp_parse_url( $url );
		if ( '' === $url || ! $link || isset( $link['fragment'] )
			|| ( isset( $link['scheme'] ) && ! in_array( strtolower( $link['scheme'] ), array( 'http', 'https' ), true ) ) ) {
			return false;
		}
		if ( isset( $link['host'] ) && 0 !== strcasecmp( $link['host'], wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return false;
		}
		$request = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) );
		$request_path = $request['path'] ?? '/';
		$link_path = $link['path'] ?? ( isset( $link['host'] ) ? '/' : $request_path );
		return untrailingslashit( $link_path ) === untrailingslashit( $request_path )
			&& $this->navigation_query( $link['query'] ?? '' ) === $this->navigation_query( $request['query'] ?? '' );
	}

	private function navigation_query( $query ) {
		wp_parse_str( $query, $parameters );
		foreach ( array_keys( $parameters ) as $key ) {
			if ( 0 === stripos( $key, 'utm_' ) ) {
				unset( $parameters[ $key ] );
			}
		}
		ksort( $parameters );
		return $parameters;
	}

	private function resolve_menu( $source ) {
		if ( 0 === strpos( $source, 'menu:' ) ) {
			return absint( substr( $source, 5 ) );
		}
		$locations = array_intersect_key( get_nav_menu_locations(), get_registered_nav_menus() );
		if ( 0 === strpos( $source, 'location:' ) ) {
			return $locations[ substr( $source, 9 ) ] ?? 0;
		}
		foreach ( array( 'primary', 'primary-menu', 'main', 'main-menu', 'header', 'header-menu', 'menu-1' ) as $location ) {
			if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
				return $locations[ $location ];
			}
		}
		$menus = wp_get_nav_menus();
		return 1 === count( $menus ) ? reset( $menus )->term_id : 0;
	}

	private function wordpress_menu( $menu, $menu_id ) {
		if ( ! $menu || ! wp_get_nav_menu_object( $menu ) ) {
			return '';
		}

		$link_attributes = function ( $attributes, $item, $args ) use ( $menu_id ) {
			if ( $args->menu_id === $menu_id ) {
				$attributes['class'] = trim( ( $attributes['class'] ?? '' ) . ' owp-nav-link owp-navbar__nav-text' );
				if ( empty( $attributes['aria-current'] ) && $this->is_current_link( $item->url ) ) {
					$attributes['aria-current'] = 'page';
				}
			}
			return $attributes;
		};
		$item_id = static function ( $id, $item, $args ) use ( $menu_id ) {
			return $id && $args->menu_id === $menu_id ? $menu_id . '-' . $id : $id;
		};
		$submenu_button = static function ( $html, $item, $depth, $args ) use ( $menu_id ) {
			if ( $args->menu_id !== $menu_id || ! in_array( 'menu-item-has-children', $item->classes, true ) ) {
				return $html;
			}
			/* translators: %s: parent navigation link label. */
			$label = sprintf( __( 'Toggle submenu for %s', 'omni-widget-pack' ), wp_strip_all_tags( $item->title ) );
			return $html . sprintf( '<button class="owp-navbar__submenu-toggle" type="button" aria-label="%s" aria-expanded="false" hidden></button>', esc_attr( $label ) );
		};

		add_filter( 'nav_menu_link_attributes', $link_attributes, 10, 3 );
		add_filter( 'nav_menu_item_id', $item_id, 10, 3 );
		add_filter( 'walker_nav_menu_start_el', $submenu_button, 10, 4 );
		try {
			return (string) wp_nav_menu( array(
				'menu' => $menu,
				'menu_id' => $menu_id,
				'menu_class' => 'owp-nav-links owp-navbar__wordpress-menu',
				'container' => false,
				'fallback_cb' => false,
				'echo' => false,
			) );
		} finally {
			remove_filter( 'nav_menu_link_attributes', $link_attributes, 10 );
			remove_filter( 'nav_menu_item_id', $item_id, 10 );
			remove_filter( 'walker_nav_menu_start_el', $submenu_button, 10 );
		}
	}

	private function render_manual_links() {
		$items = $this->get_parsed_dynamic_settings( 'items' ) ?? array();
		?>
		<ul class="owp-nav-links">
			<?php foreach ( $items as $item ) :
				$link = $item['url'] ?? array();
				if ( empty( $item['label'] ) || ! esc_url( $link['url'] ?? '' ) ) {
					continue;
				}
				?>
				<li><?php $this->link( $item['label'], $link, 'owp-nav-link owp-navbar__nav-text', false, array(), $this->is_current_link( $link['url'] ) ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private function render_links( $settings, $source, $menu, $menu_id ) {
		$markup = $this->wordpress_menu( $menu, $menu_id );
		if ( '' !== $markup ) {
			echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by wp_nav_menu().
		} elseif ( 'manual' === $source || ( 'auto' === $source && ! $menu ) ) {
			$this->render_manual_links();
		}
		if ( 'yes' !== ( $settings['action_visibility'] ?? 'yes' ) ) {
			return;
		}

		$variant = $settings['action_variant'] ?? 'primary';
		if ( ! isset( ButtonStyles::variants()[ $variant ] ) ) {
			$variant = 'primary';
		}
		$link = $settings['action_url'] ?? array();
		$this->link( $settings['action_text'] ?? '', $link, 'owp-action owp-action--' . $variant, 'text' === $variant, array(), $this->is_current_link( $link['url'] ?? '' ) );
	}

	private function register_category_style() {
		$this->start_controls_section( 'category_style', array(
			'label' => esc_html__( 'Category Panel', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
			'condition' => array( 'desktop_submenu' => 'categories', 'menu_source!' => 'manual' ),
		) );
		foreach ( array(
			'background' => esc_html__( 'Background Color', 'omni-widget-pack' ),
			'text' => esc_html__( 'Text Color', 'omni-widget-pack' ),
			'accent' => esc_html__( 'Highlight Color', 'omni-widget-pack' ),
			'active_text' => esc_html__( 'Highlighted Category Text', 'omni-widget-pack' ),
			'link_hover' => esc_html__( 'Link Hover Color', 'omni-widget-pack' ),
		) as $property => $label ) {
			$this->add_control( 'category_' . $property, array(
				'label' => $label,
				'type' => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-category-' . str_replace( '_', '-', $property ) . ': {{VALUE}};' ),
			) );
		}
		$this->add_control( 'category_width', array(
			'label' => esc_html__( 'Panel Width', 'omni-widget-pack' ),
			'description' => esc_html__( 'Default is 846px.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range' => array( 'px' => array( 'min' => 600, 'max' => 1280 ) ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-category-width: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_control( 'category_radius', array(
			'label' => esc_html__( 'Border Radius', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-category-radius: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	private function register_logo_style() {
		$this->start_controls_section( 'logo_style', array(
			'label' => esc_html__( 'Logo', 'omni-widget-pack' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'logo_layout', array(
			'label' => esc_html__( 'Logo Fit', 'omni-widget-pack' ),
			'type' => Controls_Manager::SELECT,
			'default' => 'fill',
			'options' => array(
				'fill' => esc_html__( 'Fill navbar height (no padding)', 'omni-widget-pack' ),
				'padded' => esc_html__( 'Padded (navbar grows with logo)', 'omni-widget-pack' ),
			),
			'description' => esc_html__( 'Fill: the navbar keeps its height and the logo can use all of it, edge to edge. Menu links and the button keep their padding.', 'omni-widget-pack' ),
			'prefix_class' => 'owp-navbar-logo-',
		) );
		$this->add_responsive_control( 'bar_height', array(
			'label' => esc_html__( 'Navbar Height', 'omni-widget-pack' ),
			'description' => esc_html__( 'Default is 84px on desktop and 64px on tablet and mobile. This is the largest the logo can be.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'range' => array(
				'px' => array( 'min' => 40, 'max' => 240 ),
				'rem' => array( 'min' => 2.5, 'max' => 15, 'step' => 0.1 ),
			),
			'condition' => array( 'logo_layout' => 'fill' ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-bar-height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'logo_height', array(
			'label' => esc_html__( 'Logo Height', 'omni-widget-pack' ),
			'description' => esc_html__( 'Default is 52px on desktop and 40px on tablet and mobile. Width follows the logo shape. With Logo Fit set to Fill, the logo stops growing at the Navbar Height.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'range' => array(
				'px' => array( 'min' => 16, 'max' => 200 ),
				'rem' => array( 'min' => 1, 'max' => 12, 'step' => 0.1 ),
			),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-logo-height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'logo_max_width', array(
			'label' => esc_html__( 'Logo Max Width', 'omni-widget-pack' ),
			'description' => esc_html__( 'Default is 180px. Raise this for wide logos.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%', 'vw' ),
			'range' => array( 'px' => array( 'min' => 40, 'max' => 600 ) ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-logo-width: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'scroll_logo_height', array(
			'label' => esc_html__( 'Logo Height When Scrolled', 'omni-widget-pack' ),
			'description' => esc_html__( 'Leave empty to keep the Logo Height.', 'omni-widget-pack' ),
			'type' => Controls_Manager::SLIDER,
			'size_units' => array( 'px', 'rem' ),
			'range' => array(
				'px' => array( 'min' => 16, 'max' => 200 ),
				'rem' => array( 'min' => 1, 'max' => 12, 'step' => 0.1 ),
			),
			'condition' => array( 'owp_sticky_navigation!' => 'no' ),
			'selectors' => array( '{{WRAPPER}} .owp-navbar' => '--owp-navbar-scroll-logo-height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->end_controls_section();
	}

	/**
	 * Largest logo box across every device setting, so a resized logo stays sharp.
	 * Relative widths depend on the page, so WordPress keeps its own sizes for those.
	 */
	private function logo_slots( $settings ) {
		$width = 180;
		$height = 52;
		foreach ( $settings as $key => $value ) {
			if ( ! preg_match( '/^(logo_max_width|logo_height|scroll_logo_height)(_|$)/', $key, $match ) || ! is_array( $value ) || ! is_numeric( $value['size'] ?? '' ) ) {
				continue;
			}
			$unit = $value['unit'] ?? 'px';
			if ( ! in_array( $unit, array( 'px', 'rem' ), true ) ) {
				return array();
			}
			$pixels = $value['size'] * ( 'rem' === $unit ? 20 : 1 );
			if ( 'logo_max_width' === $match[1] ) {
				$width = max( $width, $pixels );
			} else {
				$height = max( $height, $pixels );
			}
		}
		return array( array( $width, 'px', $width / $height ) );
	}

	/**
	 * Print the logo (or site name), plus the scrolled logo when one is set.
	 * CSS swaps the two on .owp-navbar__slot--scrolled, the same hook the scrolled colors use.
	 */
	private function render_brand( $settings, $brand, $sticky ) {
		$has_image = static function ( $image ) {
			return ! empty( $image['id'] ) || ! empty( $image['url'] );
		};
		$logo_args = array( 'loading' => 'eager', 'slots' => $this->logo_slots( $settings ) );
		$swap = $sticky && $has_image( $settings['scroll_logo'] ?? array() );

		if ( $swap ) {
			echo '<span class="owp-navbar__logo owp-navbar__logo--top">';
		}
		if ( $has_image( $settings['logo'] ?? array() ) ) {
			$this->image( $settings['logo'], $logo_args );
		} else {
			echo esc_html( $brand );
		}
		if ( $swap ) {
			echo '</span><span class="owp-navbar__logo owp-navbar__logo--scrolled">';
			$this->image( $settings['scroll_logo'], $logo_args );
			echo '</span>';
		}
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$brand = $settings['brand'] ?: get_bloginfo( 'name' );
		$dialog_id = 'owp-menu-' . wp_generate_uuid4();
		$menu_label = esc_attr__( 'Main menu', 'omni-widget-pack' );
		$source = $settings['menu_source'] ?? 'auto';
		$menu = 'manual' === $source ? 0 : $this->resolve_menu( $source );
		$classes = 'owp-navbar owp-widget';
		$submenu_style = $settings['desktop_submenu'] ?? 'mega';
		if ( $menu && in_array( $submenu_style, array( 'mega', 'categories' ), true ) ) {
			// Category Panel builds on the mega menu layout.
			$classes .= ' owp-navbar--mega' . ( 'categories' === $submenu_style ? ' owp-navbar--categories' : '' );
		}
		if ( 'floating' === ( $settings['scroll_appearance'] ?? '' ) ) {
			$classes .= ' owp-navbar--floating';
		}
		$sticky = 'no' !== ( $settings['owp_sticky_navigation'] ?? 'yes' );
		$slot_classes = 'owp-navbar__slot';
		if ( $sticky ) {
			$slot_classes .= ' owp-navbar__slot--sticky owp-navbar-sticky-yes';
		}
		?>
		<div class="<?php echo esc_attr( $slot_classes ); ?>">
			<div class="owp-navbar__frame">
				<header class="<?php echo esc_attr( $classes ); ?>">
					<a class="owp-navbar__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $brand ); ?>">
						<?php $this->render_brand( $settings, $brand, $sticky ); ?>
					</a>
					<nav class="owp-navbar__desktop" aria-label="<?php echo $menu_label; ?>"><?php $this->render_links( $settings, $source, $menu, $dialog_id . '-desktop' ); ?></nav>
					<button class="owp-navbar__open" type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $dialog_id ); ?>" aria-expanded="false" aria-label="<?php echo esc_attr__( 'Open menu', 'omni-widget-pack' ); ?>" hidden>
						<span class="owp-navbar__burger" aria-hidden="true"></span>
					</button>
					<dialog class="owp-navbar__drawer" id="<?php echo esc_attr( $dialog_id ); ?>" aria-label="<?php echo $menu_label; ?>">
						<form class="owp-navbar__drawer-bar" method="dialog"><button class="owp-navbar__close" type="submit" aria-label="<?php esc_attr_e( 'Close menu', 'omni-widget-pack' ); ?>"><span class="owp-navbar__close-icon" aria-hidden="true"></span></button></form>
						<nav aria-label="<?php echo $menu_label; ?>"><?php $this->render_links( $settings, $source, $menu, $dialog_id . '-mobile' ); ?></nav>
					</dialog>
				</header>
			</div>
		</div>
		<?php
	}
}
