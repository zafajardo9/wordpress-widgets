<?php
namespace Omni\WidgetPack\Widgets;

use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class FormSection extends SiteContainer {
	private const ACCENT_OPEN = '<span style="color: #926700;">';

	public function get_name() {
		return 'owp-form-section';
	}

	public function get_title() {
		return esc_html__( 'Form Section', 'omni-widget-pack' );
	}

	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Plugin::FILEPINO_FONT_HANDLE ) );
	}

	protected function get_shell_classes() {
		return 'owp-container owp-form-section';
	}

	protected function register_background_preset() {
		// The FilePino contact surface is the default for this widget.
	}

	protected function get_default_children_elements() {
		$form = $this->container(
			__( 'Form Content', 'omni-widget-pack' ),
			'owp-form-section__form',
			array(
				$this->widget( 'heading', array(
					'title' => __( 'Tell us about your business', 'omni-widget-pack' ),
					'header_size' => 'h2',
					'_css_classes' => 'owp-form-section__form-heading',
				) ),
			)
		);

		$contact = $this->container(
			__( 'Contact Information', 'omni-widget-pack' ),
			'owp-form-section__contact',
			array(
				$this->widget( 'text-editor', array(
					/* translators: %s: Highlighted phrase in the contact heading. */
					'editor' => '<h2>' . sprintf( esc_html__( 'Let’s Find the %s for Your Business!', 'omni-widget-pack' ), self::ACCENT_OPEN . esc_html__( 'Right Support', 'omni-widget-pack' ) . '</span>' ) . '</h2>',
					'_css_classes' => 'owp-form-section__contact-heading',
				) ),
				$this->widget( 'text-editor', array(
					'editor' => '<p>' . esc_html__( 'Tell us about your business and what you need help with. Share your details and requirements through the form, and our team will get in touch to discuss how FilePino can support you.', 'omni-widget-pack' ) . '</p>',
					'_css_classes' => 'owp-form-section__intro',
				) ),
				$this->widget( 'owp-office-hours', array( '_title' => __( 'Office Hours', 'omni-widget-pack' ) ) ),
				$this->widget( 'owp-contact-details', array( '_title' => __( 'Contact Details', 'omni-widget-pack' ) ) ),
			)
		);

		return array( $this->container(
			__( 'Section Content', 'omni-widget-pack' ),
			'owp-form-section__layout',
			array( $form, $contact )
		) );
	}

	/**
	 * Convert the original highlighted starter heading when an Elementor document loads.
	 */
	public static function upgrade_contact_heading( $elements ) {
		return self::upgrade_elements( $elements, false );
	}

	private static function upgrade_elements( $elements, $in_form_section ) {
		foreach ( $elements as &$element ) {
			$type = $element['widgetType'] ?? '';
			if ( $in_form_section && 'heading' === $type ) {
				$element = self::upgrade_heading( $element );
			}
			if ( ! empty( $element['elements'] ) ) {
				$element['elements'] = self::upgrade_elements( $element['elements'], $in_form_section || 'owp-form-section' === $type );
			}
		}
		return $elements;
	}

	private static function upgrade_heading( $element ) {
		$settings = $element['settings'] ?? array();
		$classes  = preg_split( '/\s+/', $settings['_css_classes'] ?? '' );
		if ( ! in_array( 'owp-form-section__contact-heading', $classes, true ) || ! empty( $settings['__dynamic__']['title'] ) || ! empty( $settings['link']['url'] ) || ! empty( $settings['__dynamic__']['link'] ) ) {
			return $element;
		}

		$title = html_entity_decode( $settings['title'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! preg_match( '~^(.*?)<span class="owp-form-section__accent">(.*?)</span>(.*)$~s', $title, $parts ) ) {
			return $element;
		}

		$tag = $settings['header_size'] ?? 'h2';
		$tag = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $tag : 'h2';
		$settings['editor'] = sprintf( '<%1$s>%2$s%3$s%4$s</span>%5$s</%1$s>', $tag, esc_html( $parts[1] ), self::ACCENT_OPEN, esc_html( $parts[2] ), esc_html( $parts[3] ) );
		if ( isset( $settings['title_color'] ) ) {
			$settings['text_color'] = $settings['title_color'];
		}
		if ( isset( $settings['__globals__']['title_color'] ) ) {
			$settings['__globals__']['text_color'] = $settings['__globals__']['title_color'];
			unset( $settings['__globals__']['title_color'] );
		}
		unset( $settings['title'], $settings['header_size'], $settings['title_color'] );
		$element['widgetType'] = 'text-editor';
		$element['settings'] = $settings;
		return $element;
	}

	private function container( $title, $class, $children ) {
		return array(
			'elType' => 'container',
			'settings' => array(
				'_title' => $title,
				'css_classes' => $class,
				'content_width' => 'full',
				'flex_direction' => 'column',
			),
			'elements' => $children,
		);
	}

	private function widget( $type, $settings ) {
		return array(
			'elType' => 'widget',
			'widgetType' => $type,
			'settings' => $settings,
			'elements' => array(),
		);
	}
}
