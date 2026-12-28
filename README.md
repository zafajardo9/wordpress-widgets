# Omni WordPress Plugins

This repository ships four independently installable WordPress plugins.

| Plugin | Source | Release ZIP |
| --- | --- | --- |
| Omni Widget Pack for Elementor | [plugins/omni-widget-pack](plugins/omni-widget-pack) | `dist/omni-widget-pack.zip` |
| Omni File Manager | [plugins/omni-file-manager](plugins/omni-file-manager) | `dist/omni-file-manager.zip` |
| Omni Fonts | [plugins/omni-fonts](plugins/omni-fonts) | `dist/omni-fonts.zip` |
| Omni Image Quality | [plugins/omni-image-quality](plugins/omni-image-quality) | `dist/omni-image-quality.zip` |

Build the packages from the repository root.

```sh
python build.py omni-widget-pack
python build.py omni-file-manager
python build.py omni-fonts
python build.py omni-image-quality
```

Upload each ZIP through **Plugins ? Add New Plugin ? Upload Plugin**. For local
development, link or copy the individual folders from `plugins/` into
`wp-content/plugins/`.

**File Manager** appears in the main WordPress admin sidebar. See its
[plugin README](plugins/omni-file-manager/readme.txt) for write access,
supported text formats, and export limits.

**Omni Fonts** appears under Appearance. Register fonts from the WordPress Media
Library for Elementor and the block editor, or choose site-wide font defaults.

**Omni Image Quality** appears under Media. It rebuilds image sizes from the original
uploads, serves smaller WebP copies and corrects undersized images site-wide.

## Omni Widget Pack for Elementor

**One plugin. Many widgets.**

A WordPress plugin that ships a growing pack of custom **Elementor widgets** — reusable
components and elements you can drop into any site instead of rebuilding the same
sections page after page.

The widgets appear in the **Omni Widget Pack** category in Elementor. They share a
stylesheet with the brand tokens and expose Elementor controls for content and
typography.

## Requirements

- WordPress 6.2+
- PHP 7.4+
- Elementor **3.5+** for standalone widgets
- Elementor **3.16+** with Flexbox Containers and Nested Elements enabled for Site Container, Hero Container, and Form Section

## Installation

1. Copy `plugins/omni-widget-pack` into `wp-content/plugins/`.
2. Activate **Elementor**.
3. Activate **Omni Widget Pack for Elementor**.

For distribution, run `python3 build.py` to produce an upload-ready ZIP (see
[Building a distributable ZIP](#building-a-distributable-zip)).

## Building a distributable ZIP

For each updated plugin, bump the plugin header and its version constant
(`OWP_VERSION` or `OFM_VERSION`), update the stable tag and changelog in its
`readme.txt`, then rebuild its ZIP.

`build.py` packages one plugin directory into a WordPress-ready ZIP using only the Python
standard library.

```bash
python3 build.py
```

Output: `dist/omni-widget-pack.zip` — the filename carries no version, so each build
overwrites the previous archive instead of piling up `-0.2.x` copies. The archive contains
a single top-level `omni-widget-pack/` folder, which is exactly what **Plugins → Add New →
Upload Plugin** expects.

| Option | Description |
| --- | --- |
| `-o DIR`, `--output-dir DIR` | Write the archive elsewhere (relative paths resolve from the repository root). |
| `--no-lint` | Skip the PHP syntax check. |
| `-q`, `--quiet` | Print only errors. |

### Packaging rules

These are enforced by `build.py`, not conventions. A violation stops the build with an
error, so a bad archive is never written.

| # | Rule | What it prevents |
| --- | --- | --- |
| 1 | **One stable archive name:** `<slug>.zip`, never a version suffix. | `omni-widget-pack-0.2.33.zip` vs `-0.2.34.zip` confusion at upload time. |
| 2 | **One top-level folder** inside the archive, named `<slug>/`. | WordPress rejecting the upload or unpacking into a stray directory. |
| 3 | **Version agreement:** the header `Version:`, plugin version constant, `readme.txt` `Stable tag`, and the newest changelog entry all carry the same number. | A stale constant shipping stale cache-busting keys, or a readme contradicting the plugin. |
| 4 | **No development files:** `.git`, `dist`, `node_modules`, `vendor`, `build.py`, `concepts_brief.md`, archives, logs, backups, `.gitkeep`, `.DS_Store`. | Shipping the repo's history, an old ZIP, or a 20 MB `concepts_brief.md`. |
| 5 | **Every entry is byte-identical to its source file.** The finished archive is re-opened and each entry compared with the working tree. | A stale copy hiding inside an otherwise correct archive. |
| 6 | **Reproducible output:** sorted entries, fixed `1980-01-01` timestamps, fixed `0644` file mode, deflate level 9, no host-specific metadata. | Two builds of the same tree producing different bytes, so a hash can't identify a release. |
| 7 | **Media is not deflated twice:** already-compressed containers (`.zip`, `.gz`, `.mp3`, `.mp4`, `.webm`, `.pdf`, `.woff2`, `.avif`) are stored. PNG/JPEG stay in deflate — measured here at ~8% and ~1.4% savings, so storing them would just inflate the download. | Pointless build time and a larger archive. |

A custom `--output-dir` inside the project is excluded from the archive automatically, so a
build can never pack its own previous output.

To verify rule 6 by hand:

```bash
python3 build.py && sha256sum dist/omni-widget-pack.zip
python3 build.py && sha256sum dist/omni-widget-pack.zip   # same hash
```

What the script does, in order:

1. Reads `Plugin Name`, `Version`, and `Text Domain` from the main plugin file.
2. Fails if `includes/`, `assets/`, or `readme.txt` is missing.
3. Checks the four version locations for agreement.
4. Collects the file list, excluding development-only content.
5. Lints every PHP file with `php -n -l` when the PHP CLI is available.
6. Writes the archive deterministically, then re-opens it to re-check the entry count, the
   top-level folder, the exclusions, and every entry's bytes.

Requires Python 3.8+. `dist/` is generated output and is ignored by Git.

## Previewing the widgets

Open `demo.html` in a browser from the plugin folder to see sample content for the
widgets. In WordPress, open **Omni Widgets** in the admin sidebar to see which widgets
are available in Elementor and open the same demo.

## Vertical Tabs

Add **Vertical Tabs** from the Omni Widget Pack category in Elementor. When a
tab uses **Show tab content**, select it on the canvas and drop Elementor
widgets into its container. Each tab has a shareable URL fragment. Set
**Tab anchor / CSS ID** to a unique value like `registration`, then link to
`#registration` on the page or `/services/#registration` from another page.
Choose **Open a page** and enter a **Page URL** to make an item navigate to a
different page or section. Link items remain editable as tabs in Elementor.

Under **Content > FilePino Layout**, select **Article Tabs** for the rounded
navigation panel or **Image Deck** for the sliding image stage and floating
content box. In Image Deck, choose an **Image Deck photo** for each content
tab. Use **Style > FilePino Colors** to set navigation, tab state, focus,
and deck colors. Both layouts are interactive in the widget demo.

## Current widgets

| Widget | Slug | Description |
| --- | --- | --- |
| Site Container | `owp-container` | Nested layout shell with responsive gutters and shared typography. |
| Form Section | `owp-form-section` | Nested contact section with a built-in FilePino background and an editable form area. |
| Curved Section | `owp-curved-section` | Nested section with a layered wave along the bottom; background, curve, and accent band colors are editable. |
| Button | `owp-button` | Primary, Secondary, Accent, Ghost, Text Link, Custom, and Icon Only variants. |
| Navigation Bar | `owp-navbar` | WordPress menus, dropdowns, brand, action, and responsive drawer. |
| Universal Footer | `owp-footer` | Four columns, contact details, social links, and an automatic copyright year. |
| Hero Section | `owp-hero` | Standard hero and a responsive FilePino Homepage layout with editable copy. |
| Hero Container | `owp-hero-container` | FilePino Homepage hero with drag-and-drop Elementor content. |
| Service Milestones | `owp-service-milestones` | Glowing connector, white-bordered markers, and editable labels and icons. |
| CTA Banner | `owp-cta-banner` | Cover photo, badge, highlighted heading, and action. |
| Partners and Accreditations | `owp-partners-accreditations` | Editable partner logos and registration seals that wrap to fit the available width. |
| Service Card | `owp-service-card` | Text category badge, service name, rich text editor, and a site-styled button. |
| Service Overview Card | `owp-service-overview-card` | FilePino service summary with a thumbnail and consultation button. |
| Service Wheel | `owp-service-wheel` | Interactive puzzle wheel with individual rich-text service panels. |
| Feature Card | `owp-feature-card` | Icon, title, and description with a bottom divider. |
| Animated Highlight Text | `owp-highlight-text` | Rich text with animated highlights, configurable color and timing, and a selectable HTML element. |
| Number Counter | `owp-counter` | Counts from a starting to an ending number when scrolled into view; the final number is always in the page HTML for search engines. |
| Accordion / FAQ | `owp-accordion` | Single or multiple expansion and optional FAQ JSON-LD. |
| Our Team Carousel | `owp-team-carousel` | Selectable team cards with a featured portrait and rich-text profile. |
| Office Hours | `owp-office-hours` | Response commitment with editable hours and time zone. |
| Contact Details | `owp-contact-details` | Editable contact rows with icons, email, phone, and office address. |
| Info Card | `owp-info-card` | Icon, title, description, and optional link. |

In **Partners and Accreditations**, use **Content → Partner logos** to add and reorder logos.
Under **Logo Layout**, set separate row counts for desktop, tablet, and mobile, or use
`0` to wrap automatically. Layouts follow the widget container’s width, and logos
can wrap onto extra rows when they need more space.

## Highlighting text

Add **Animated Highlight Text** in Elementor and select the **HTML element** under
**Content**. In the rich-text editor's **Text** tab, wrap each word or phrase you
want to highlight in `<mark>` tags, such as `Build with <mark>confidence</mark>.`.
Use **Style → Highlight** to choose the color, sweep direction, duration, and
delay, or switch to a static highlight.


## Shared button styles

In WordPress, open **Omni Widgets → Button Styles** to set the shared background
and text colors. Clear a field to restore the preset. In Elementor, select a
variant under the Button widget's **Content** tab. **Style → Button** overrides
colors and radius for the selected widget. The Custom variant starts with
Primary's colors and supports its own overrides.

## Changing the CTA Banner panel background

In Elementor, select **CTA Banner → Style → Content Panel → Background Color**.
The color applies to the panel that contains the text and button, including
the stacked layout on smaller screens. Clear the color to restore the preset.

## Using the WordPress menu in Navigation Bar

In Elementor, select **Navigation Bar → Content → Menu**. Choose an existing
WordPress menu by name, or choose a theme location so the widget follows its
assigned menu. **Automatic** uses an assigned primary or header location, or
the only WordPress menu when no primary location is assigned. Select **Manual
Links** to edit links independently in Elementor.

Edit the menu in **Appearance → Menus** to update its hierarchy, labels, and
links across desktop and mobile. The separate action link is set on the widget.
Use **Style → Typography → Navigation** to set the type for menu links and
mobile menu labels. Brand and action typography have separate controls.

For a mega menu, nest links under their top-level item in **Appearance → Menus**.
For example, nest **Our Story** under **About Us** and **Business Formation**
under **Services**. In the widget, **Content → Desktop Submenu** defaults to
**Centered Mega Menu** and also offers **Compact Dropdown**. The mobile drawer
uses the same menu hierarchy with tap-to-expand controls.

In your Elementor header, set **Navigation Bar → Content → Sticky Navigation**
to **Yes** (the default). The widget pins itself within the width you set in
Elementor. Both variants start transparent unless you set **Style → Top Navbar**.
Under **Scroll Appearance**, choose **Normal** for a white bar with the usual
responsive navigation, or **Floating** for a transparent bar with the logo and a
round menu button. You can override Normal's white background under **Style →
Scrolled Navbar**. Scroll on the frontend or while editing a page that uses the
header template. While editing the header template itself, use Elementor's
preview mode to see the scroll effects. A transparent navbar shows whatever is
behind it, so a hero that begins below the header leaves the page background
visible through the navbar.

Desktop submenus open on hover or with the arrow control. In the menu drawer,
tap the arrow beside a parent link to expand its submenu.

## Using Hero Container

1. In **Omni Widget Pack**, drag **Hero Container** into the **Section Content**
   of a Site Container or into a regular Elementor container.
2. In **Structure** (**Navigator** in older Elementor versions), expand
   **Hero Content → Hero Copy** to edit the Heading and
   Text Editor. Use **Hero Copy** layout and spacing controls to move the text
   or change its width.
3. Drag an Omni **Button** into **Hero Actions** to add another action. Edit,
   move, or remove the two starter buttons as you would any Elementor widget.
4. Select **Hero Container → Content → Hero Layout** to set desktop and mobile
   backgrounds, minimum height, or top spacing. The mobile background uses the
   desktop image when left empty. Turn on **Hide Framed Photo** to remove the
   photo below the text on tablet and mobile, or use **Framed Photo Image** to
   replace it. Edit the labels and icons in the **Service Milestones** widget.

The layout responds to the space inside its parent. For an edge-to-edge skyline
inside Site Container, set **Content Max Width** to **Full Width**, **Horizontal
Gutters** to **Custom** with a value of **0**, and **Vertical Padding** to **None**.
The **FilePino Homepage** layout of the original **Hero Section** widget also
has these image controls under **Content → Hero Layout**.

## Using Service Overview Card

Drag **Service Overview Card** from **Omni Widget Pack** into your Elementor
container. It starts with the Business Formation example. Edit the title,
subtitle, description, thumbnail, and button link under **Content**. The
thumbnail moves beside the title in narrower containers, and the button moves
below the description.

## Using Service Directory

Drag **Service Directory** from **Omni Widget Pack** into your Elementor
container. Under **Content**, edit the section heading and introduction or
reorder the five service cards. Each card has its own copy, photo, and button
settings. Set the **Talk to Us** links to your contact section or page.

## Using Service Wheel

In Elementor, drag **Service Wheel** from **Omni Widget Pack** into a container.
Use **Content → Wheel Center Logo** to select an image or SVG. In
**Content → Services**, add, remove, or reorder pieces and set the label, icon,
label typography, and colors for each piece. Open **Service Details** to format
its headings, body copy, lists, and links. Each service also has an optional
button. Use **Style → Typography → Piece Labels** to set typography for the
whole wheel.

The widget starts with eight FilePino stages. The SVG puzzle adjusts as you
change the number or order of services.

- **Side panel (default).** The first service is selected on load. Hover over
  a piece to preview its details. Click, tap, or use the arrow keys to select
  a service. Press `Home` or `End` to jump to the first or last service. The
  panel appears below the wheel on narrow layouts.
- **Wheel only.** Set **Content → Details Display → Wheel only** to show a
  centered diagram with the logo, icons, and service labels. Hover over a
  piece to lift and highlight it.

## Using the Navigation Bar

- **Sticky by default.** The bar stays at the top of the screen while the page scrolls.
  It is transparent at the top of the page and becomes a white surface with a subtle
  bottom shadow after a few pixels of scrolling.
- **Transparent state.** In Elementor, open **Style → Top Navbar** to set the background
  and text colors for the top state. Leave **Background Color** empty to keep the bar
  transparent. For the transparent look to reveal your hero, place the widget in a
  full-width header that overlaps the hero (for example, an absolutely positioned
  Elementor container); otherwise the bar reveals the page background.
- **Scrolled state.** **Style → Scrolled Navbar** controls the background and text colors
  used once the page scrolls.
- **Mobile.** At container widths up to 1024 px the desktop links collapse into a
  hamburger on the right. The bar floats with an inset margin and rounded corners, and
  the hamburger opens a right-side drawer.

## Using Site Container

1. Drag **Site Container** from the Omni Widget Pack category into a full-width section.
2. Drop widgets inside its **Section Content** container. Elementor manages the inner
   container and its children.
3. Use **Layout** to set maximum width and spacing. Standard gutters are 80 px on
   desktop, 40 px on tablet, and 20 px on mobile. The default content maximum is
   1280 px, which leaves 80 px on each side at 1440 px.
4. In **Style → Appearance**, set the **Base Typography** family to apply it
   across text inside the container, including widgets with their own font
   settings. Use **Heading Font Family** to set a separate family for headings.
   Sections need to be inside the Site Container to use its font settings.

On an existing Duran installation, activate **Omni Widget Pack for Elementor** after
installing it. Pages saved with the `duran-info-card` widget continue to render with
their saved content.

## Using Form Section

1. Drop **Form Section** into a full-width Elementor parent. Its background
   includes the pale blue surface and both FilePino corner shapes.
2. Under **Content → Layout → Content Max Width**, keep **1280 px** or select
   another width.
3. In **Structure → Section Content → Form Content**, drop your Elementor Form
   or a Shortcode widget for your WordPress form under the starter heading.
4. Edit the heading, introduction, Office Hours, and Contact Details inside
   **Contact Information**. The two columns stack as the available width shrinks.

## Project structure

```text
omni-widget-pack.php           Plugin header, constants, namespace autoloader
includes/
  Plugin.php                   Bootstrap, Elementor hooks, widget registry, requirements notice
  Widgets/
    BaseWidget.php             Shared category, keywords, stylesheet dependency
    SiteContainer.php          Nested Elementor layout shell
    HeroContainer.php          FilePino hero with nested Elementor content
    InfoCard.php               Original widget and reference implementation
assets/
  css/
    omni-widget-pack.css       Brand tokens and shared widget styles
  js/
    omni-editor.js             Nested widget registration in the editor
    omni-interactions.js       Mobile navigation and accordion interactions
languages/                     Translation files (optional)
demo.html                      Standalone preview of every widget (linked from wp-admin)
readme.txt                     WordPress.org-style readme
dist/                          Generated ZIP archives (not committed)
```

## Adding a new widget

**1. Create the class** in `includes/Widgets/`, extending `BaseWidget`:

```php
<?php
namespace Omni\WidgetPack\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Testimonial extends BaseWidget {

	public function get_name() {
		return 'owp-testimonial';
	}

	public function get_title() {
		return esc_html__( 'Testimonial', 'omni-widget-pack' );
	}

	public function get_icon() {
		return 'eicon-testimonial';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Content', 'omni-widget-pack' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'quote',
			array(
				'label'   => esc_html__( 'Quote', 'omni-widget-pack' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => esc_html__( 'A great product.', 'omni-widget-pack' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		?>
		<blockquote class="owp-testimonial owp-widget">
			<?php echo esc_html( $settings['quote'] ); ?>
		</blockquote>
		<?php
	}
}
```

**2. Add the class** to the widget registry in `includes/Plugin.php`.

**3. Add baseline styles** to `assets/css/omni-widget-pack.css` if the widget needs them
beyond what Elementor controls provide.

## Conventions

- **Prefix everything.** PHP class names live under `Omni\WidgetPack`, widget slugs start
  with `owp-`, CSS classes start with `owp-`, and the text domain is
  `omni-widget-pack`.
- **Style controls over hard-coded CSS.** Use Elementor controls for colors, spacing,
  and typography; keep CSS for structure and defaults.
- **Escape output.** Use `esc_html()`, `esc_attr()`, or `wp_kses_post()` in `render()`.
- **Cache-busting is automatic** through `OWP_VERSION` in the stylesheet handle.
- **Accessibility first.** Decorative icons get `aria-hidden="true"`; interactive
  elements must be real links or buttons.

## License

GPL-2.0-or-later. See <https://www.gnu.org/licenses/gpl-2.0.html>.
