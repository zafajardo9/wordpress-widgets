=== Omni Widget Pack for Elementor ===
Contributors: omniwidgetpack
Tags: elementor, elementor addon, widgets, components, page builder
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 0.2.36
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One plugin, many widgets: a growing pack of custom Elementor widgets for building reusable components on any site.

== Description ==

Omni Widget Pack is a single Elementor add-on that registers many custom widgets under
one **Omni Widget Pack** category in the Elementor panel. Install it once and reuse the
same components across every site instead of rebuilding them or bundling them into a
theme.

Included widgets:

* Site Container with responsive gutters, nested widgets, and shared typography.
* Hero Container with the FilePino homepage layout and drag-and-drop text and buttons.
* Navigation Bar with WordPress menus, dropdowns, and a mobile drawer.
* Universal Footer with a dynamic copyright year.
* Hero Section with service milestones and CTA Banner with a cover photo and badge.
* Service Card, Feature Card, and the original Info Card.
* Service Overview Card with a service summary, thumbnail, and consultation button.
* Service Wheel with interactive puzzle pieces and rich-text service details.
* Partners and Accreditations with editable logos, responsive row settings, and registration seals.
* Accordion / FAQ with optional structured data and a standalone Button with seven variants.
* Our Team Carousel with selectable cards, portraits, and editable profiles.

Every widget is a self-contained component with Elementor content and style controls.
The pack is designed to grow: new widgets are added to the same plugin rather than
shipped as separate add-ons.

== Installation ==

1. Install and activate Elementor.
2. Upload the plugin folder to `/wp-content/plugins/omni-widget-pack`, or install the
   ZIP through **Plugins → Add New → Upload Plugin**.
3. Activate **Omni Widget Pack for Elementor**.
4. Edit any page with Elementor and look for the **Omni Widget Pack** category.

== Frequently Asked Questions ==

= Does this work without Elementor? =

No. The plugin requires Elementor 3.5 or newer and stays inactive otherwise, showing an
administrator notice. Site Container and Hero Container require Elementor 3.16
or newer with Flexbox Containers and Nested Elements enabled.

= Will my widgets survive a theme change? =

Yes. Widgets are provided by this plugin, not by a theme, so switching themes keeps them
available.

== Changelog ==

= 0.2.36 =
* Form Section: top-to-bottom background fade (default #ffc000 to white) with Top Color, Bottom Color, Fade Starts At, Fade Ends At, and Direction settings.
* Form Section: corner shapes are now optional and off by default.

= 0.2.35 =
* Service Card: Text Category badge, Service Name, and a rich Text Editor for the body, with the button using the site-wide button styles.
* Service Card: default background #eaf0f5 with Card, Text Category, Service Name, Text Editor, and Button style settings.
* Bump asset versions so browsers and caches load the updated Service Card and Curved Section styles.

= 0.2.34 =
* Add the Curved Section nested container with a layered wave along its bottom edge.
* Add the Animated Highlight Text widget.
* Add background, border, padding, gap, HTML tag, and typography controls to Service Card.

= 0.2.33 =
* Add visibility and preset controls for the Navigation Bar action button.
* Add normal and hover colors, responsive padding, and border radius controls for the CTA Banner action button.

= 0.2.32 =
* Add responsive heading and body text colors and Elementor typography controls to Hero Container.

= 0.2.31 =
* Enforce Site Container font families across its sections, including widgets with their own font settings.

= 0.2.30 =
* Apply Site Container font selections across nested Omni and standard Elementor widgets.

= 0.2.29 =
* Let hero background overlays fade from the left, right, top, or bottom.

= 0.2.28 =
* Add separate desktop and mobile hero backgrounds and options to hide or replace the framed photo on tablet and mobile.

= 0.2.27 =
* Add background overlay color and opacity controls to Hero Container and the FilePino Homepage layout of Hero Section.

= 0.2.26 =
* Navigation: keep hovered links transparent and identify the active link with bold text.

= 0.2.25 =
* Fix mobile sizing for Form Section and Partners and Accreditations.
* Make CTA Banner stack when its container narrows and use a full-width action on phones.

= 0.2.24 =
* Site Container: keep nested widgets and adjacent sections in flow on mobile.
* Service Overview Card: fit smaller containers and give phone-width cards full-width buttons.

= 0.2.23 =
* Hero Container: fit the content on narrow layouts, keep the copy and artwork inside the container, and remove the extra space before the next section.

= 0.2.22 =
* Navigation: restore the Sticky Navigation control with a setting separate from Elementor Motion Effects.

= 0.2.21 =
* Navigation: preview the sticky header while editing a page that uses a separate Elementor header template.

= 0.2.20 =
* Navigation: keep the bar pinned inside Elementor header containers, with a white Normal variant and a transparent Floating variant on scroll.

= 0.2.19 =
* Make the highlighted Form Section heading editable with Elementor Text Editor.

= 0.2.18 =
* Add centered desktop mega menus with motion and highlighted active navigation links.

= 0.2.17 =
* Add the FilePino Form Section with nested Elementor content and built-in corner artwork.

= 0.2.16 =
* Add Office Hours and Contact Details Elementor widgets.
* Service Wheel: wheel-only mode displays a centered diagram with the logo, icons, and service labels.

= 0.2.15 =
* Adds the Partners and Accreditations widget with automatic wrapping and separate desktop, tablet, and mobile row settings.

= 0.2.14 =
* CTA Banner: adds a background color control for the text and button panel.

= 0.2.13 =
* Service Wheel: shows the first service in the details panel on first display instead of leaving the right side empty.
* Service Wheel: adds a Details Display option for the side panel or a wheel-only layout.
* Service Wheel: wheel-only mode centers the wheel and reveals a detail card on hover, focus, or tap.

= 0.2.12 =
* Navigation: raises the bar above overlapping hero sections so the logo, links, and action stay visible.

= 0.2.11 =
* Navigation: aligns the inner content with the site container instead of running edge to edge.
* Navigation: makes Sticky Navigation default to Yes for existing widgets and keeps the Top/Scrolled style controls visible.
* Navigation: transparent at the top, white surface with a subtle bottom shadow on scroll, and a floating rounded bar with a right-side hamburger on mobile.

= 0.2.10 =
* Starts the Service Wheel with all pieces at rest and opens details on interaction.

= 0.2.9 =
* Keeps the Service Wheel hub circular and centered regardless of logo dimensions.
* Aligns the Service Wheel hit areas with lifted pieces and stabilizes hover and selection.

= 0.2.8 =
* Rebuilds the Service Wheel as SVG pieces with an editable center logo, icons, labels, typography, and colors.
* Adds a lift effect for focused, hovered, and selected pieces.

= 0.2.7 =
* Adds an interactive, responsive Service Wheel based on the FilePino lifecycle artwork.

= 0.2.6 =
* Keeps sticky Navigation Bars at the top while scrolling, including when nested in Site Container.
* Opens WordPress submenus on desktop hover and adapts the menu drawer to the space available.

= 0.2.5 =
* Connects Navigation Bar to existing WordPress menus and theme menu locations.
* Applies Elementor navigation typography across desktop links and the mobile drawer.

= 0.2.4 =
* Adds the FilePino Hero Container with editable Elementor content and Omni Buttons.
* Adds the responsive Service Overview Card with Business Formation starter content.

= 0.2.3 =
* Adds shared button colors and the Ghost and Custom variants.
* Adds Service Milestones and more Team Carousel style controls.

= 0.2.2 =
* Adds the Our Team Carousel and the WordPress widget catalog with an HTML demo.
* Updates the brand palette and adds separate Button background and text color controls.

= 0.2.1 =
* Keeps dedicated header sections sticky and preserves active navigation on campaign URLs.
* Restores readable text in light containers nested within blue containers.
* Keeps mobile menus and FAQ groups independent when widgets render separately.

= 0.2.0 =
* Adds the Omni layout, navigation, conversion, card, button, and FAQ widgets.
* Preserves rendering for existing Duran Info Cards.

= 0.1.0 =
* Initial release with the shared widget foundation and Info Card.
