<?php
/**
 * Resolve clean Vertical Tabs paths only when WordPress has no matching content.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack;

defined( 'ABSPATH' ) || exit;

final class VerticalTabRoutes {
	private static $routes = [];
	private static $requested_slug = '';

	public static function requested_slug(): string {
		return self::$requested_slug;
	}

	/** Keep saved Elementor values intact and use the same slug when linking and routing. */
	public static function slug( string $value, string $base ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( '#' === $value[0] ) {
			$value = substr( $value, 1 );
		}
		$url = wp_parse_url( $value );
		if ( ! $url || isset( $url['query'] ) || isset( $url['fragment'] ) || isset( $url['user'] ) ) {
			return '';
		}
		$path = trim( $url['path'] ?? '', '/' );
		if ( isset( $url['host'] ) || isset( $url['scheme'] ) ) {
			if ( 0 !== strpos( $value, trailingslashit( $base ) ) ) {
				return '';
			}
		}
		$parent = trim( (string) wp_parse_url( $base, PHP_URL_PATH ), '/' );
		if ( '' !== $parent && 0 === strpos( $path, $parent . '/' ) ) {
			$path = substr( $path, strlen( $parent ) + 1 );
		}
		if ( false !== strpos( $path, '/' ) ) {
			return '';
		}
		// Preserve existing case-sensitive anchors. Normalize labels pasted with spaces.
		if ( preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $path ) ) {
			return $path;
		}
		$slug = sanitize_title( $path );
		return preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $slug ) ? $slug : '';
	}

	/** Only expose panels stored directly in this page's Elementor document. */
	public static function links( int $page_id ): array {
		if ( isset( self::$routes[ $page_id ] ) ) {
			return self::$routes[ $page_id ];
		}
		if ( ! $page_id || ! get_option( 'permalink_structure' ) || 'page' !== get_post_type( $page_id )
			|| 'publish' !== get_post_status( $page_id ) ) {
			return [];
		}

		$base = get_permalink( $page_id );
		if ( ! $base || false !== strpos( $base, '?' ) ) {
			return [];
		}
		$data = json_decode( get_post_meta( $page_id, '_elementor_data', true ), true );
		$routes = [];
		$seen = [];
		$parent = (int) get_option( 'page_on_front' ) === $page_id ? '' : get_page_uri( $page_id ) . '/';
		$stack = is_array( $data ) ? $data : [];
		while ( $stack ) {
			$node = array_pop( $stack );
			foreach ( $node['elements'] ?? [] as $child ) {
				$stack[] = $child;
			}
			$settings = $node['settings'] ?? [];
			if ( ! in_array( $node['widgetType'] ?? '', [ 'owp-vertical-tabs', 'owp-vertical-tabs-container' ], true ) || 'clean' !== ( $settings['owp_url_mode'] ?? '' ) ) {
				continue;
			}
			foreach ( $settings['tabs'] ?? [] as $index => $tab ) {
				if ( 'link' === ( $tab['owp_action'] ?? '' ) ) {
					continue;
				}
				$value = trim( $tab['element_id'] ?? '' );
				$slug = self::slug( $value, $base );
				if ( '' === $value ) {
					$slug = 'owp-tab-' . $node['id'] . '-' . ( sanitize_key( $tab['_id'] ?? '' ) ?: $index + 1 );
				}
				if ( ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $slug ) || is_numeric( $slug )
					|| in_array( strtolower( $slug ), [ 'feed', 'rss', 'rss2', 'atom', 'rdf', 'embed', 'trackback' ], true ) ) {
					continue;
				}
				if ( isset( $seen[ $slug ] ) ) {
					unset( $routes[ $slug ] );
					continue;
				}
				$seen[ $slug ] = true;
				// A real child page wins. get_page_by_path() also returns media, and an
				// image named like the tab must not take the tab's URL.
				$existing = get_page_by_path( $parent . $slug );
				if ( ! $existing || 'attachment' === $existing->post_type ) {
					$routes[ $slug ] = user_trailingslashit( trailingslashit( $base ) . $slug, 'page' );
				}
			}
		}
		self::$routes[ $page_id ] = $routes;
		return $routes;
	}

	/**
	 * Claim /parent-page/tab-slug/ before WordPress matches it to something else.
	 * Otherwise an image or post that shares the slug (an attachment named
	 * business-formation, for example) wins and the visitor lands on it.
	 */
	public static function route( $query_vars ) {
		global $wp;
		if ( is_admin() || ! get_option( 'permalink_structure' ) || ! is_array( $query_vars ) ) {
			return $query_vars;
		}
		$path = trim( (string) $wp->request, '/' );
		$parts = explode( '/', $path );
		$slug = array_pop( $parts );
		// Tabs on the front page sit at the top level, where real posts must win.
		// Those keep using the 404 fallback in resolve().
		if ( ! $parts || ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $slug ) ) {
			return $query_vars;
		}
		$page = get_page_by_path( implode( '/', $parts ) );
		if ( ! $page ) {
			return $query_vars;
		}
		// links() skips slugs that belong to a real child page.
		$url = self::links( $page->ID )[ $slug ] ?? '';
		if ( ! $url || untrailingslashit( $url ) !== untrailingslashit( home_url( '/' . $path ) ) ) {
			return $query_vars;
		}
		self::claim( $slug );
		return [ 'page_id' => $page->ID ];
	}

	/**
	 * Keep the visitor on the tab URL. WordPress and permalink plugins would
	 * otherwise send /services/tab-slug/ back to the page's own permalink.
	 */
	private static function claim( string $slug ): void {
		self::$requested_slug = $slug;
		add_filter( 'redirect_canonical', '__return_false' );
		// Permalink Manager: its canonical redirect returns to /services/.
		add_filter( 'permalink_manager_filter_redirect', '__return_false', 99 );
	}

	public static function resolve( $handled, $query ) {
		global $wp;
		if ( false !== $handled || ! $query->is_main_query() || $query->posts || is_admin()
			|| ( ! $query->is_404() && ! $query->is_singular() ) || ! get_option( 'permalink_structure' ) ) {
			return $handled;
		}

		$path = trim( $wp->request, '/' );
		$parts = explode( '/', $path );
		$slug = array_pop( $parts );
		if ( ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $slug ) ) {
			return $handled;
		}
		if ( ! $parts && ! get_option( 'page_on_front' ) ) {
			return $handled;
		}
		$page = $parts ? get_page_by_path( implode( '/', $parts ) ) : get_post( (int) get_option( 'page_on_front' ) );
		if ( ! $page ) {
			return $handled;
		}
		$url = self::links( $page->ID )[ $slug ] ?? '';
		if ( ! $url || untrailingslashit( $url ) !== untrailingslashit( home_url( '/' . $path ) ) ) {
			return $handled;
		}

		// Run the normal page query so WordPress still applies visibility and template rules.
		$wp->query_vars = [ 'page_id' => $page->ID ];
		$query->query( $wp->query_vars );
		if ( $query->is_page( $page->ID ) ) {
			self::claim( $slug );
		}
		return $handled;
	}
}
