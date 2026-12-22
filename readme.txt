=== WP Meilisearch ===
Requires at least: 6.0
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Index your WordPress content on a Meilisearch server.

== Description ==

Keeps your posts, pages and other public post types indexed on a Meilisearch server, and lets you manage the indexes from the WordPress admin.

== Changelog ==

= 1.1.0 =

* Renamed from SCW Meilisearch to WP Meilisearch. Deactivate and delete the old plugin before activating this one, your settings will be kept
* Added automatic updates
* Unpublished posts are now removed from their indexes
* Category and tag changes are now indexed
* Syncing an index no longer empties it if the upload fails
* Rebuilding indexes now deletes this site's indexes for unselected post types, if an index prefix is set
* Saving index settings no longer clears synonyms
* Fixed settings being lost when changed in quick succession
* Connection problems now show an error message
* Now licensed under the GPL v3 or later

= 1.0.0 =

* Initial version
