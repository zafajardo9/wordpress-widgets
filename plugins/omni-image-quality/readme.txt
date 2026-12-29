=== Omni Image Quality ===
Contributors: omniwidgetpack
Tags: images, webp, image quality, performance, elementor
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later

Sharp images that load quickly, across the whole site.

== Installation ==

1. From the repository root, run python build.py omni-image-quality.
2. In Plugins > Add New Plugin > Upload Plugin, install dist/omni-image-quality.zip and activate it.
3. Back up the site, then open Image Quality in the dashboard sidebar and click Optimize images.
4. Clear your page cache or CDN if you use one.

== Description ==

* Rebuilds image sizes from the original upload at higher quality.
* Creates a WebP copy of each JPEG and PNG and shows it only when it is smaller.
* Covers Elementor background images as well as normal images.
* Saves chosen images as separate WebP items for the WordPress and Elementor media pickers.
* Loads a larger file when a theme or widget stretches a small one.
* Shows dimensions, savings and a small-image warning in the Media Library list view.

Images are processed on your own server. The plugin never sends them anywhere.

== Frequently Asked Questions ==

= Can it fix a small or blurry original? =

No. It shows all the detail in your upload but cannot add detail that is not there. For full-width sections upload images at least 2000 pixels wide.

= Do I need separate WebP items? =

Usually not. Your pages already use WebP copies automatically. Create separate items when you want to insert, download or reuse a WebP file yourself. Open Image Quality in the dashboard sidebar, or choose Convert to WebP in the Media Library list. Converting the same image again finds the existing item instead of making a duplicate.

= Who can use it? =

Anyone who can upload and edit an image can convert it. Only administrators can change settings or optimize the whole library.

= Is it reversible? =

Yes. Originals and saved page content are not changed. Deactivating returns to JPEG and PNG straight away. Deleting the plugin removes the automatic WebP copies. Rebuilt sizes and separate WebP items remain, because pages may use them.

= What is skipped? =

GIF, SVG and AVIF files, animated PNGs, CMYK images, images stored only on another server, and Elementor custom crop sizes. Images edited in WordPress keep their edits and existing sizes.

== Changelog ==

= 1.1.1 =
* Image Quality now has its own item in the dashboard sidebar instead of sitting under Media.

= 1.1.0 =
* Convert one or several images into separate WebP items for the media picker, with file sizes and a result for each image.
* Added Convert to WebP to the Media Library list, and an optional setting to do it for every new upload.
* Editors can now convert images they can edit. Settings and full-library optimization stay with administrators.
* New uploads are no longer converted while the WebP setting is off.

= 1.0.0 =
* First release.
