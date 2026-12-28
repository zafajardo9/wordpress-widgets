=== Omni Fonts ===
Contributors: omniwidgetpack
Tags: fonts, typography, elementor
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later

Use locally hosted fonts in WordPress and Elementor.

== Installation ==

1. From the repository root, run python build.py omni-fonts.
2. In Plugins > Add New Plugin > Upload Plugin, install dist/omni-fonts.zip and activate it.
3. As an administrator, open Appearance > Omni Fonts. Upload a font or choose one from the Media Library.
4. Enter a family name, weight and style. Click Add font. Repeat for other variants using the same family name.
5. Choose optional body and heading defaults or select the family under Typography in supported blocks and Elementor widgets. Reload an open editor to refresh its font list.

== Description ==

Supports WOFF2, WOFF, TTF and OTF. WordPress manages the attachments and generates the font-face CSS. Use only webfonts you have permission to serve. Registration requires a locally readable file. Removing a registration leaves the file in Media Library. Deleting the attachment removes the registration. Elementor is optional.

== Changelog ==

= 1.0.2 =
* Apply uploaded families selected in Elementor Heading widgets to the preview and saved page, including linked headings. Load font files even if a theme suppresses WordPress font output.

= 1.0.1 =
* Load uploaded fonts directly in the Elementor editor and preview. Restore font declarations on sites that disable the WordPress font output hook.

= 1.0.0 =
* Add Media Library font selection, previews, font variants, editor integration and optional site defaults.
