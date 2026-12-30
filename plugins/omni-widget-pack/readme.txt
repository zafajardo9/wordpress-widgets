=== Omni Widget Pack for Elementor ===
Contributors: omniwidgetpack
Tags: elementor, elementor addon, widgets, components, page builder
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 0.2.71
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
* Content Panel with an editable heading tag (H1–H6) in a tinted header bar and a rich-text body.
* Service Overview Card with a service summary, thumbnail, and consultation button.
* Service Wheel with interactive puzzle pieces and rich-text service details.
* Partners and Accreditations with editable logos, responsive row settings, and registration seals.
* Number Counter that counts up to a crawler-readable final value.
* Accordion / FAQ with optional structured data and a standalone Button with seven variants.
* Category FAQ with optional tab images, numbered accordion questions and spreadsheet import.
* Vertical Tabs with drag-and-drop panels, shareable anchors, and page links.
* Omni Icon & Text Groups with an icon grid, process arrows, logo dividers and service cards.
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

= How do I import a Category FAQ? =

Add Category FAQ in Elementor. Download the CSV template in Content or use your
own sheet with Category, Question and Answer headers in any order. Repeat the
category on each row. Use plain text, with one question and answer per row.

In Google Sheets use File > Download. Choose Microsoft Excel (.xlsx) for the
first worksheet or CSV/TSV for the current sheet. Excel users can also save as
UTF-8 CSV. Choose a file up to 5 MB. Append adds rows, including duplicates.
Replace resets the lists in sheet order and retains matching category images
and display names. The browser reads the file locally. There is no live sync.

Edit Questions & answers directly. In Categories & images, reorder tabs,
change their display names, or choose or remove a media library image.
A category without a matching tab appears after the configured tabs.
Save the Elementor page to publish your changes.

= Does this work without Elementor? =

No. The plugin requires Elementor 3.5 or newer and stays inactive otherwise, showing an
administrator notice. Site Container and Hero Container require Elementor 3.16
or newer with Flexbox Containers and Nested Elements enabled.

= Will my widgets survive a theme change? =

Yes. Widgets are provided by this plugin, not by a theme, so switching themes keeps them
available.

= How do I create a different banner and content layout for each tab? =

Drag Omni Vertical Tabs Container from Omni Widget Pack into a full-width parent.
In Elementor Structure, expand each tab. Drop your banner widget or custom layout
into Hero / Banner and your headings, service cards or other widgets into Tab Content.
Duplicate a tab to reuse both containers. Each tab can have its own design.
Choose Tab menu position to place navigation beside, above or below the content.
Side menus stack above the content on phones. Select Hero / Banner in Structure
and choose Style > Background > Image. New banners have an editable white fade
under Style > Background Overlay. Add headings, text, buttons or nested containers
inside the banner. Use Layout to control spacing, alignment and height.

For an existing Vertical Tabs widget, group the content of each tab in a container
and insert a separate hero container before it. Choose Content > FilePino Layout >
Appearance > Hero + Vertical Tabs. Keep both containers directly inside the tab.

= How do I link to a Vertical Tabs panel? =

Under Content > FilePino Layout > URL mode, choose Hash anchor (default) or Clean URL.
Set the panel's Tab slug / anchor / CSS ID to page-1 on the Services page for
/services/#page-1 or /services/page-1. Publish the page. Clean URLs follow the
site's trailing slash setting. Existing hash links still work in clean mode.

Use pretty permalinks and place the widget directly in the page's Elementor document.
Use unique, nonnumeric slugs and avoid WordPress endpoints and child page names.
Unsupported paths fall back to anchors. Open a page links keep their own URLs.

= How do I add a clean tab link to a navigation menu? =

Set When clicked to Show tab content and URL mode to Clean URL. Use a slug such as
business-formation, /business-formation/ or /services/business-formation/ on the
Services page. Publish, then right-click the tab on the public page and copy its
link address. Paste the entire URL into a Custom Link in your WordPress menu.
If it contains #, check for duplicate slugs, existing child pages or plain permalinks.

= How do I build the Category Panel dropdown? =

In the Navigation Bar widget, set Desktop Submenu to Category Panel. Then go to
Appearance > Menus and nest the items in three levels:

* Services (menu item)
* -- Business Formation (category, left column)
* ---- SEC Registration (link, right column)

Categories can link to a page, or use # as the URL of a Custom Link if they should only
open their links. Menu items with only two levels show a single list. Colors, width and
corner radius are under Style > Category Panel.

== Changelog ==

= 0.2.71 =
* Hero Container and FilePino Hero use full-size framed photos and notify Omni Image Quality when desktop, mobile or framed PNGs need lossless copies.

= 0.2.70 =
* Hero Container and FilePino Hero now use the full WordPress attachment for desktop and mobile backgrounds on public pages. The desktop preload follows the displayed image when no mobile override is set.

= 0.2.69 =
* Navigation Bar: new Category Panel option for Desktop Submenu. Categories are listed on the left and hovering one shows its links on the right. Uses a three-level WordPress menu; phones and tablets keep the drawer.
* Navigation Bar: style controls for the Category Panel colors, width and corner radius, and a separate Desktop Submenu typography setting.

= 0.2.68 =
* Smaller download: unused draft hero images are no longer included in the package.

= 0.2.67 =
* Right-sized images: widgets now offer every size of an uploaded image and tell the browser how large it really appears. Category FAQ photos no longer load too small on wide screens, and Contact Details icons are no longer cropped to a square.
* Faster images: Partners, Icon & Text Groups, Image Deck and Navbar logos no longer download the full-size upload. Hidden team portraits load only when needed, and the hero background starts loading earlier.
* Bundled default photos now ship as much smaller WebP files.

= 0.2.66 =
* Improved consistency between Elementor preview and public pages for rich text, card descriptions and link colors. Content Panel now loads its default Poppins font independently.
* Matched Site Container font handling to the preview when custom typography is turned off.

= 0.2.65 =
* Added Category FAQ with image tabs, spreadsheet import and editable Elementor rows.

= 0.2.64 =
* Added the Content Panel widget: an editable heading (H1–H6 or paragraph) in a tinted header bar above a rich-text body, with style controls for the panel, header, text, links, bullets, spacing, and alignment.

= 0.2.63 =
* Fixed the Hero + Vertical Tabs layout collapsing on live sites that minify CSS (LiteSpeed Cache and similar). The banner again spans the full width above the menu and content.

= 0.2.62 =
* Fixed clean Vertical Tabs URLs redirecting back to the main page on sites using Permalink Manager. The tab URL now stays in the address bar and opens the matching tab.

= 0.2.61 =
* Fixed typing a clean tab URL such as /services/business-formation/ redirecting to an image with the same name. Media no longer blocks a tab's URL; a real child page still does.

= 0.2.60 =
* Fixed clean Vertical Tabs URLs (/services/business-formation/) opening an image or other item that shares the slug. The tab route now takes priority. Menu links to a tab of the current page switch the tab without reloading.

= 0.2.59 =
* Fixed Vertical Tabs breaking on the published page when its script is delayed or optimized: inactive panels are now hidden in the page markup, the Hero layout CSS no longer uses nesting that minifiers can strip, and the stylesheet loads even when Elementor's nested tabs style handle is absent.

= 0.2.58 =
* Fixed Site Container overriding the font family selected on individual Elementor Heading widgets in the editor preview and on the page. Headings without a custom family keep the container default.

= 0.2.57 =
* Accept slash-prefixed tab slugs and matching page paths. Open the requested clean tab on the server and preserve the configured default when returning to the base page.

= 0.2.56 =
* Enable hover spotlight by default in Omni Icon & Text Groups. Hovering a card enlarges it by 3% and blurs the other items in its group. Adjust or disable the effect under Style > Hover spotlight.

= 0.2.55 =
* Fix Active Tab preview styling when Elementor also generates its own nested tab colors, borders or typography. Existing Active Tab settings are retained.

= 0.2.54 =
* Open Content > Tabs and enable Set as default active tab on one item. Direct tab URLs take priority. The numbered Active item still works when no switch is on.
* Style > Active Tab now groups the saved active colors with typography, border, radius, padding, shadow and an optional indicator on any edge.

= 0.2.53 =
* Add Omni Icon & Text Groups. Choose a layout under Content > Items, then add icons, images or text, descriptions and optional links. Style each item or the whole group, and optionally enable Hover spotlight.

= 0.2.52 =
* Center the menu and editable content below a full-width banner in Hero + Vertical Tabs. Adjust Banner width and Menu and content width separately in FilePino Layout.
* Use compact menu items and a gold active state. Keep ungrouped tab widgets together beside the menu.

= 0.2.51 =
* Support responsive tab menu placement in Hero + Vertical Tabs and add an editable gradient overlay to new banners.

= 0.2.50 =
* Add Omni Vertical Tabs Container with editable hero and content containers per tab and a shared navigation menu.
* Add the Hero + Vertical Tabs appearance to existing Vertical Tabs.

= 0.2.49 =
* Choose hash anchors or clean paths per Vertical Tabs widget, including direct visits and browser history.

= 0.2.48 =
* Vertical Tabs now lets you choose the active panel or page link under Content > FilePino Layout > Active item. Count from 1 at the top. A panel URL anchor takes priority.
* Adjust menu padding, corner radius, and icon spacing under Style > Left navigation.

= 0.2.47 =
* Match the FilePino tab designs with an Image Deck layout, editable colors, and interactive gallery examples.

= 0.2.46 =
* Add Vertical Tabs with nested Elementor content, shareable hash links, and per-tab page links.

= 0.2.45 =
* Refresh the release build so WordPress and browsers load the current plugin assets. No functional changes since 0.2.44.

= 0.2.44 =
* Refresh the release build. No functional changes since 0.2.43.

= 0.2.43 =
* Service Card: button style section with icon after text, normal and hover colors, border, border radius, padding, and alignment.

= 0.2.42 =
* Service Card: add border type, width, and color controls for the Text Category badge.

= 0.2.41 =
* Add the Number Counter widget: counts from a Starting Number to an Ending Number when scrolled into view, with prefix, suffix, decimals, thousands separator, label, duration, delay, and style settings. The final number is always in the page HTML so search engines read it.
* Number Counter: raised suffix (default) for a small superscript-style + beside the number, with size, vertical offset, and spacing settings, or an inline suffix.

= 0.2.40 =
* Navigation Bar: Logo Fit replaces Keep Navbar Height. Fill (default) keeps the navbar height and lets the logo span it edge to edge with no padding, capped at the bar height; menu links and the button keep their padding. Padded lets the bar grow with the logo.
* Navigation Bar: responsive Navbar Height setting for the Fill layout.

= 0.2.39 =
* Navigation Bar: Logo style section with responsive Logo Height, Logo Max Width, and Logo Height When Scrolled. The logo now loads at full resolution so larger sizes stay sharp.
* Navigation Bar: Keep Navbar Height (on by default) lets a bigger logo use the bar's vertical padding, and hang below the bar if taller, without making the navbar taller.

= 0.2.38 =
* Refresh the release build so WordPress and browsers load the current Form Section, Hero Container, Service Card, and Animated Highlight Text styles.

= 0.2.37 =
* Fix the Animated Highlight Text circle and preserve alignment on pasted headings.

= 0.2.36 =
* Form Section: top-to-bottom background fade (default #ffc000 to white) with Top Color, Bottom Color, Fade Starts At, Fade Ends At, and Direction settings.
* Form Section: corner shapes are now optional and off by default.
* Navigation Bar: optional Scrolled Logo that replaces the Brand Logo while the page is scrolled.
* Hero Container: Hero Border style section with border type, per-side width, color, responsive border radius, and box shadow.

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
