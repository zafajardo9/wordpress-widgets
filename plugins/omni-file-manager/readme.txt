=== Omni File Manager ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.1.2

Browse, preview, export, and manage approved files from the WordPress dashboard.

== Installation ==

Upload omni-file-manager.zip under Plugins > Add New Plugin and activate it.
Open File Manager in the main admin sidebar. Multisite super admins can also use Settings >
File Manager in Network Admin. Elementor is optional.

== Use ==

* Browse wp-content with the folder tree. Use the column headings to sort and
  the page controls to move through folders with more than 25 entries.
* Download a folder as a ZIP, including its nested folders and empty directories.
  Exports require PHP's ZIP extension, a private writable system temporary directory,
  and enough disk space for the archive. Each export is capped at 5,000 visited
  entries and 256 MiB of input. The ZIP comment records the number of omitted entries.
* Select Set up writable folder to create wp-content/omni-file-manager-files.
  Inside it, create and rename folders, and create or edit TXT, Markdown, JSON,
  CSV, and YAML. The text limit is 128 KiB. Writes require the direct WordPress
  filesystem method. The underlying filesystem must support hard links for
  publishing new files without replacing existing ones.
* The writable folder is under wp-content. Whether those files can be fetched
  directly over HTTP depends on the web server. Store public content there or
  configure the server to deny access to that folder.

== Access ==

Browsing, previewing, and exporting require manage_options by default. The
ofm_capability filter changes the browsing capability. Writes still require
manage_options. Multisite also requires super-admin access for every operation.

Set DISALLOW_FILE_MODS or DISALLOW_FILE_EDIT to disable writes. Browsing,
previews, and downloads remain available. The wp_is_file_mod_allowed filter
is checked with the omni_file_manager context.

Downloads and previews skip hidden and executable files. ZIP exports also skip
symlinks, unreadable items, and filenames unsuitable for portable ZIP archives.
Exports are selective file collections. Use a site backup for restoration.

The plugin creates no database tables, options, or cron entries. The writable folder and its user files stay
on disk after deactivation or deletion. HTTP byte ranges are unsupported.

== Changelog ==

= 0.1.2 =
* Redesign the file browser with a folder tree, icon actions, and numbered pagination.

= 0.1.1 =
* Move File Manager to the main WordPress admin sidebar.

= 0.1.0 =
* Add file browsing, bounded previews, individual and ZIP downloads, text-file
  creation and editing, and folder creation and renaming.
