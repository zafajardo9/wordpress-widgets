<?php
/**
 * Plugin bootstrap: requirements, widget registry, and Elementor hooks.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the widget pack into Elementor.
 *
 * The pack is deliberately single-purpose: one plugin that registers many
 * widgets. New widgets are added to the registry below and nowhere else.
 */
final class Plugin {

	/**
	 * Minimum Elementor version required by the APIs this plugin uses.
	 */
	const MIN_ELEMENTOR_VERSION = '3.5.0';

	/**
	 * Elementor category that groups every widget in this pack.
	 */
	const CATEGORY = 'omni-widget-pack';

	/**
	 * Shared frontend stylesheet handle.
	 */
	const STYLE_HANDLE = 'omni-widget-pack';
	const FILEPINO_FONT_HANDLE = 'owp-filepino-hero-font';
	const FILEPINO_HERO_STYLE_HANDLE = 'owp-filepino-hero';
	const INTERACTION_HANDLE = 'omni-widget-pack-interactions';
	const ICON_TEXT_HANDLE = 'owp-icon-text';
	const VERTICAL_TABS_HANDLE = 'owp-vertical-tabs';
	const CATEGORY_FAQ_HANDLE = 'owp-category-faq';

	/**
	 * The widget registry.
	 *
	 * This is the only list that needs to know a widget exists. Each class
	 * lives in includes/Widgets/ and extends BaseWidget.
	 *
	 * @var string[]
	 */
	private $widgets = array(
		Widgets\Button::class,
		Widgets\HighlightText::class,
		Widgets\Counter::class,
		Widgets\Navbar::class,
		Widgets\Footer::class,
		Widgets\Hero::class,
		Widgets\ServiceMilestones::class,
		Widgets\CtaBanner::class,
		Widgets\PartnersAccreditations::class,
		Widgets\ServiceCard::class,
		Widgets\ServiceOverviewCard::class,
		Widgets\ServiceDirectory::class,
		Widgets\ServiceWheel::class,
		Widgets\FeatureCard::class,
		Widgets\IconText::class,
		Widgets\Accordion::class,
		Widgets\CategoryFaq::class,
		Widgets\TeamCarousel::class,
		Widgets\OfficeHours::class,
		Widgets\ContactDetails::class,
		Widgets\InfoCard::class,
		Widgets\ContentPanel::class,
		Widgets\LegacyInfoCard::class,
	);

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/init', array( $this, 'register_document_filters' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_styles' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_scripts' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
		add_filter( 'wp_content_img_tag', array( Images::class, 'keep_sizes' ), 20 );
		add_action( 'admin_menu', array( $this, 'register_widget_catalog' ) );
		add_action( 'admin_init', array( ButtonStyles::class, 'register_setting' ) );
		add_action( 'admin_notices', array( $this, 'render_requirements_notice' ) );
	}

	/**
	 * Load translations from /languages when present.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'omni-widget-pack',
			false,
			dirname( plugin_basename( OWP_FILE ) ) . '/languages'
		);
	}

	public function register_document_filters() {
		if ( $this->supports_nested_elements() ) {
			add_filter( 'request', [ VerticalTabRoutes::class, 'route' ] );
			add_filter( 'pre_handle_404', [ VerticalTabRoutes::class, 'resolve' ], 10, 2 );
			$callback = array( Widgets\FormSection::class, 'upgrade_contact_heading' );
			add_filter( 'elementor/document/load/data', $callback );
			// Before Elementor 4.0, frontend rendering uses its own filter.
			if ( version_compare( ELEMENTOR_VERSION, '4.0.0', '<' ) ) {
				add_filter( 'elementor/frontend/builder_content_data', $callback );
			}
		}
	}

	/**
	 * Register every widget in the pack with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {
		if ( ! $this->is_elementor_compatible() ) {
			return;
		}

		if ( $this->supports_nested_elements() ) {
			$widgets_manager->register( new Widgets\SiteContainer() );
			$widgets_manager->register( new Widgets\HeroContainer() );
			$widgets_manager->register( new Widgets\FormSection() );
			$widgets_manager->register( new Widgets\CurvedSection() );
			if ( class_exists( \Elementor\Modules\NestedTabs\Widgets\NestedTabs::class ) ) {
				$widgets_manager->register( new Widgets\VerticalTabs() );
				$widgets_manager->register( new Widgets\VerticalTabsContainer() );
			}
		}

		foreach ( $this->widgets as $widget_class ) {
			$widgets_manager->register( new $widget_class() );
		}
	}

	/**
	 * Add the pack category so all widgets sit together in the Elementor panel.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			self::CATEGORY,
			array(
				'title' => esc_html__( 'Omni Widget Pack', 'omni-widget-pack' ),
				'icon'  => 'eicon-plug',
			)
		);
	}

	/**
	 * Register the shared stylesheet used by every widget in the pack.
	 */
	public function register_styles() {
		wp_register_style( self::CATEGORY_FAQ_HANDLE, OWP_URL . 'assets/css/category-faq.css', array( self::FILEPINO_FONT_HANDLE ), OWP_VERSION );
		wp_register_style(
			self::STYLE_HANDLE,
			OWP_URL . 'assets/css/omni-widget-pack.css',
			array(),
			OWP_VERSION
		);
		wp_register_style(
			self::FILEPINO_FONT_HANDLE,
			'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
			array(),
			null
		);
		wp_register_style(
			self::FILEPINO_HERO_STYLE_HANDLE,
			OWP_URL . 'assets/css/owp-filepino-hero.css',
			array( self::STYLE_HANDLE, self::FILEPINO_FONT_HANDLE ),
			OWP_VERSION
		);
		wp_register_style(
			self::VERTICAL_TABS_HANDLE,
			OWP_URL . 'assets/css/owp-vertical-tabs.css',
			// WordPress drops a style whose dependency is not registered.
			wp_style_is( 'widget-nested-tabs', 'registered' ) ? array( 'widget-nested-tabs' ) : array(),
			OWP_VERSION
		);
		wp_register_style(
			self::ICON_TEXT_HANDLE,
			OWP_URL . 'assets/css/owp-icon-text.css',
			[],
			OWP_VERSION
		);
		ButtonStyles::add_styles();
	}

	public function register_scripts() {
		wp_register_script( self::CATEGORY_FAQ_HANDLE, OWP_URL . 'assets/js/category-faq.js', array(), OWP_VERSION, true );
		wp_register_script(
			self::VERTICAL_TABS_HANDLE,
			OWP_URL . 'assets/js/owp-vertical-tabs.js',
			array( 'jquery', 'elementor-frontend' ),
			OWP_VERSION,
			true
		);
		wp_register_script(
			self::INTERACTION_HANDLE,
			OWP_URL . 'assets/js/omni-interactions.js',
			array( 'elementor-frontend' ),
			OWP_VERSION,
			true
		);
	}

	public function enqueue_editor_script() {
		wp_enqueue_script( 'owp-faq-import', OWP_URL . 'assets/js/faq-import.js', array( 'elementor-editor', 'wp-i18n' ), OWP_VERSION, true );
		wp_localize_script( 'owp-faq-import', 'owpFaqImport', array(
			'parser' => OWP_URL . 'assets/js/faq-parsers.min.js?ver=' . OWP_VERSION,
		) );
		if ( $this->supports_nested_elements() ) {
			wp_enqueue_script(
				'omni-widget-pack-editor',
				OWP_URL . 'assets/js/omni-editor.js',
				array( 'elementor-editor', 'nested-elements' ),
				OWP_VERSION,
				true
			);
		}
	}

	private function supports_nested_elements() {
		return $this->is_elementor_compatible()
			&& version_compare( ELEMENTOR_VERSION, '3.16.0', '>=' )
			&& \Elementor\Plugin::$instance->modules_manager->get_modules( 'nested-elements' )
			&& class_exists( \Elementor\Modules\NestedElements\Base\Widget_Nested_Base::class );
	}

	public function register_widget_catalog() {
		add_menu_page(
			__( 'Omni Widget Pack', 'omni-widget-pack' ),
			__( 'Omni Widgets', 'omni-widget-pack' ),
			'edit_posts',
			self::CATEGORY,
			array( $this, 'render_widget_catalog' ),
			'dashicons-screenoptions'
		);
	}

	public function render_widget_catalog() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'omni-widget-pack' ) );
		}

		$widgets = array();
		$compatible = $this->is_elementor_compatible();
		if ( $compatible ) {
			foreach ( \Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $widget ) {
				if ( in_array( self::CATEGORY, $widget->get_categories(), true ) && $widget->show_in_panel() ) {
					$widgets[ $widget->get_name() ] = $widget->get_title();
				}
			}
			asort( $widgets, SORT_NATURAL | SORT_FLAG_CASE );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Omni Widget Pack', 'omni-widget-pack' ); ?></h1>
			<p><?php esc_html_e( 'In the Elementor editor, find these widgets under Omni Widget Pack.', 'omni-widget-pack' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( OWP_URL . 'demo.html' ); ?>"><?php esc_html_e( 'Open widget demo', 'omni-widget-pack' ); ?></a></p>
			<?php if ( $compatible ) : ?>
				<table class="widefat striped">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Widget', 'omni-widget-pack' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Elementor ID', 'omni-widget-pack' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'omni-widget-pack' ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( $widgets as $slug => $title ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $title ); ?></th>
								<td><code><?php echo esc_html( $slug ); ?></code></td>
								<td><?php esc_html_e( 'Available', 'omni-widget-pack' ); ?></td>
							</tr>
						<?php endforeach; ?>
						<?php foreach ( array(
							'owp-container' => __( 'Site Container', 'omni-widget-pack' ),
							'owp-hero-container' => __( 'Hero Container', 'omni-widget-pack' ),
							'owp-curved-section' => __( 'Curved Section', 'omni-widget-pack' ),
							'owp-vertical-tabs-container' => __( 'Omni Vertical Tabs Container', 'omni-widget-pack' ),
							'owp-vertical-tabs' => __( 'Vertical Tabs', 'omni-widget-pack' ),
						) as $slug => $title ) : ?>
							<?php
							if ( isset( $widgets[ $slug ] ) ) {
								continue;
							}
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $title ); ?></th>
								<td><code><?php echo esc_html( $slug ); ?></code></td>
								<td><?php esc_html_e( 'Requires Elementor 3.16+ with Flexbox Containers and Nested Elements enabled.', 'omni-widget-pack' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p><?php esc_html_e( 'Activate Elementor 3.5 or later to see the widgets available in your editor. The HTML demo is available now.', 'omni-widget-pack' ); ?></p>
			<?php endif; ?>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<?php ButtonStyles::render_settings(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Tell administrators when Elementor is missing or too old.
	 */
	public function render_requirements_notice() {
		if ( $this->is_elementor_compatible() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			$message = sprintf(
				/* translators: 1: plugin name, 2: required Elementor version. */
				esc_html__( '%1$s requires Elementor %2$s or newer. Please update Elementor to use this widget pack.', 'omni-widget-pack' ),
				'<strong>Omni Widget Pack</strong>',
				esc_html( self::MIN_ELEMENTOR_VERSION )
			);
		} else {
			$message = sprintf(
				/* translators: %s: plugin name. */
				esc_html__( '%s requires Elementor to be installed and activated.', 'omni-widget-pack' ),
				'<strong>Omni Widget Pack</strong>'
			);
		}

		printf( '<div class="notice notice-warning"><p>%s</p></div>', wp_kses_post( $message ) );
	}

	/**
	 * Whether the active Elementor version supports the APIs used here.
	 *
	 * @return bool
	 */
	private function is_elementor_compatible() {
		return defined( 'ELEMENTOR_VERSION' )
			&& version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR_VERSION, '>=' );
	}
}
