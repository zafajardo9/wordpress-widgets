<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager as Controls;
use Elementor\Repeater;
use Omni\WidgetPack\Plugin;

defined( 'ABSPATH' ) || exit;

final class CategoryFaq extends BaseWidget {
	public function get_name() {
		return 'owp-category-faq';
	}

	public function get_title() {
		return esc_html__( 'Category FAQ', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-accordion';
	}

	public function get_keywords() {
		return array( 'omni', 'faq', 'accordion', 'tabs', 'excel', 'sheets', 'csv' );
	}

	public function get_style_depends() {
		return array( Plugin::CATEGORY_FAQ_HANDLE );
	}

	public function get_script_depends() {
		return array( Plugin::CATEGORY_FAQ_HANDLE );
	}

	protected function register_controls() {
		$examples = array(
			'business-formation' => array(
				'Business Formation',
				array( 'Where should I start?', 'Start with your business activities, proposed owners and preferred location.' ),
				array( 'What should I prepare for a consultation?', 'Bring your proposed business names and a short description of what you plan to sell.' ),
				array( 'Can I compare business structures?', 'Yes. Tell us how many owners you expect and how you plan to manage the business.' ),
			),
			'business-operations' => array( 'Business Operations & Outsourcing', array( 'Which tasks can I outsource?', 'Common examples include payroll, bookkeeping and administrative support.' ) ),
			'business-compliance' => array( 'Business Compliance & Corporate Changes', array( 'How can I organize filing deadlines?', 'Keep a calendar with each filing, its due date and the person responsible.' ) ),
			'philippine-visas' => array( 'Philippine Visas & Immigration', array( 'What information should I share about my visit?', 'Include your purpose of travel and expected arrival and departure dates.' ) ),
			'specialized-services' => array( 'Specialized Services', array( 'How do I request a custom proposal?', 'Send a summary of your project, timeline and desired outcome.' ) ),
		);
		$categories = array();
		$questions = array();
		foreach ( $examples as $slug => $rows ) {
			$name = array_shift( $rows );
			$categories[] = array(
				'category' => $name,
				'image' => array( 'url' => OWP_URL . 'assets/images/services/' . $slug . '.jpg' ),
			);
			foreach ( $rows as list( $question, $answer ) ) {
				$questions[] = array( 'category' => $name, 'question' => $question, 'answer' => $answer );
			}
		}

		$this->content_section();
		$this->add_control( 'import_faq', array(
			'type' => Controls::RAW_HTML,
			'raw' => '<div class="owp-faq-import"><p>' .
				esc_html__( 'Excel or Google Sheets export (.xlsx first sheet, .csv or .tsv). Use Category, Question and Answer headers.', 'omni-widget-pack' ) .
				'</p><a download href="' . esc_url( OWP_URL . 'assets/faq-template.csv' ) . '">' . esc_html__( 'Download CSV template', 'omni-widget-pack' ) . '</a>' .
				'<br><br><select aria-label="' . esc_attr__( 'Import mode', 'omni-widget-pack' ) . '">' .
				'<option value="replace">' . esc_html__( 'Replace FAQs', 'omni-widget-pack' ) . '</option>' .
				'<option value="append">' . esc_html__( 'Append FAQs', 'omni-widget-pack' ) . '</option></select><br><br>' .
				'<button type="button" class="elementor-button elementor-button-success">' . esc_html__( 'Import spreadsheet', 'omni-widget-pack' ) . '</button>' .
				'<input type="file" hidden accept=".xlsx,.csv,.tsv"><p role="status"></p></div>',
		) );
		$key = array(
			'type' => Controls::TEXT,
			'label' => esc_html__( 'Category', 'omni-widget-pack' ),
			'label_block' => true,
			'description' => esc_html__( 'Use the same category here and in the questions.', 'omni-widget-pack' ),
		);
		$tab = new Repeater();
		$tab->add_control( 'category', $key );
		$tab->add_control( 'label', array(
			'type' => Controls::TEXT,
			'label' => esc_html__( 'Display name (optional)', 'omni-widget-pack' ),
			'label_block' => true,
			'description' => esc_html__( 'Rename the visible tab without changing its questions.', 'omni-widget-pack' ),
		) );
		$tab->add_control( 'image', array(
			'type' => Controls::MEDIA,
			'label' => esc_html__( 'Category image', 'omni-widget-pack' ),
		) );
		$this->field( 'faq_tabs', esc_html__( 'Categories & images', 'omni-widget-pack' ), Controls::REPEATER, $categories, array(
			'fields' => $tab->get_controls(),
			'title_field' => '{{ label || category }}',
			'prevent_empty' => false,
			'description' => esc_html__( 'Drag to reorder. Only categories with questions appear. Unlisted categories appear last without images.', 'omni-widget-pack' ),
		) );

		$item = new Repeater();
		$item->add_control( 'category', $key );
		$item->add_control( 'question', array(
			'type' => Controls::TEXTAREA,
			'label' => esc_html__( 'Question', 'omni-widget-pack' ),
			'rows' => 2,
		) );
		$item->add_control( 'answer', array(
			'type' => Controls::TEXTAREA,
			'label' => esc_html__( 'Answer', 'omni-widget-pack' ),
			'rows' => 6,
		) );
		$this->field( 'faq_items', esc_html__( 'Questions & answers', 'omni-widget-pack' ), Controls::REPEATER, $questions, array(
			'fields' => $item->get_controls(),
			'title_field' => '{{ category }} · {{ question }}',
			'prevent_empty' => false,
		) );
		$this->end_controls_section();

		$this->start_controls_section( 'faq_colors', array(
			'label' => esc_html__( 'Colors', 'omni-widget-pack' ),
			'tab' => Controls::TAB_STYLE,
		) );
		foreach ( array(
			'accent' => esc_html__( 'Active tab and icons', 'omni-widget-pack' ),
			'active' => esc_html__( 'Active tab text', 'omni-widget-pack' ),
			'background' => esc_html__( 'Tab background', 'omni-widget-pack' ),
			'text' => esc_html__( 'Tab text', 'omni-widget-pack' ),
			'heading' => esc_html__( 'Category heading', 'omni-widget-pack' ),
			'body' => esc_html__( 'Questions and answers', 'omni-widget-pack' ),
		) as $id => $label ) {
			$this->field( 'faq_' . $id, $label, Controls::COLOR, null, array(
				'selectors' => array( '{{WRAPPER}} .owp-cfaq' => '--faq-' . $id . ': {{VALUE}};' ),
			) );
		}
		$this->end_controls_section();
		$this->typography_section( array(
			'tabs' => array( esc_html__( 'Tabs', 'omni-widget-pack' ), '.owp-cfaq__tab' ),
			'heading' => array( esc_html__( 'Heading', 'omni-widget-pack' ), '.owp-cfaq__heading' ),
			'question' => array( esc_html__( 'Questions', 'omni-widget-pack' ), '.owp-cfaq summary' ),
			'answer' => array( esc_html__( 'Answers', 'omni-widget-pack' ), '.owp-cfaq__answer' ),
		) );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$groups = array();
		foreach ( $settings['faq_tabs'] as $tab ) {
			$name = trim( $tab['category'] ?? '' );
			if ( '' !== $name ) {
				$groups[ strtolower( $name ) ] = array(
					'label' => trim( $tab['label'] ?? '' ) ?: $name,
					'image' => $tab['image'] ?? array(),
					'items' => array(),
				);
			}
		}
		foreach ( $settings['faq_items'] as $item ) {
			if ( '' === trim( $item['question'] ?? '' ) ) {
				continue;
			}
			$name = trim( $item['category'] ?? '' );
			if ( '' === $name ) {
				$name = __( 'General', 'omni-widget-pack' );
			}
			$key = strtolower( $name );
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array( 'label' => $name, 'image' => array(), 'items' => array() );
			}
			$groups[ $key ]['items'][] = $item;
		}
		$groups = array_values( array_filter( $groups, static function ( $group ) {
			return ! empty( $group['items'] );
		} ) );
		if ( ! $groups ) {
			echo '<div class="owp-cfaq"></div>';
			return;
		}
		$id = 'faq-' . wp_generate_uuid4();
		?>
		<div class="owp-cfaq">
			<div class="owp-cfaq__tabs" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'FAQ categories', 'omni-widget-pack' ); ?>">
				<?php foreach ( $groups as $i => $group ) : ?>
					<button type="button" role="tab" class="owp-cfaq__tab" id="<?php echo esc_attr( "$id-tab-$i" ); ?>"
						aria-controls="<?php echo esc_attr( "$id-panel-$i" ); ?>" aria-selected="<?php echo $i ? 'false' : 'true'; ?>" tabindex="<?php echo $i ? '-1' : '0'; ?>">
						<?php $this->image( $group['image'], array( 'class' => 'owp-cfaq__image', 'fit' => 'cover', 'slots' => array( array( 240, 'px', 240 / 140, '(max-width: 767px)' ), array( 360, 'px', 360 / 140 ) ) ) ); ?>
						<span><?php echo esc_html( $group['label'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<?php foreach ( $groups as $i => $group ) : ?>
				<div role="tabpanel" id="<?php echo esc_attr( "$id-panel-$i" ); ?>" aria-labelledby="<?php echo esc_attr( "$id-tab-$i" ); ?>" <?php echo $i ? 'hidden' : ''; ?>>
					<div class="owp-cfaq__heading"><?php echo esc_html( $group['label'] ); ?></div>
					<?php foreach ( $group['items'] as $index => $item ) : ?>
						<details name="<?php echo esc_attr( "$id-group-$i" ); ?>">
							<summary><span><?php echo ( $index + 1 ) . '.'; ?></span><span><?php echo esc_html( $item['question'] ); ?></span></summary>
							<div class="owp-cfaq__answer"><?php echo esc_html( $item['answer'] ?? '' ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
