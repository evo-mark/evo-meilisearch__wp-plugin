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

= 1.3.0 =

* Added the `meilisearch()` function, for searching your indexes from a theme or another plugin
* Added the `meilisearch_config()` function, for searching from the browser

= 1.2.0 =

* Changes that can't be sent to Meilisearch are now tried again every 5 minutes, and an admin notice is shown until they succeed
* Password-protected posts are no longer indexed. Sync your indexes after updating to remove any that already are
* Added relevance settings for each index: searchable fields and their order, sorting, synonyms and typo tolerance
* Custom fields and taxonomies can now be indexed
* Posts can now be excluded from search on their edit screen, and posts hidden from search engines by an SEO plugin can be left out
* Indexes are now synced in the background, with their progress shown on the settings page
* Added a status panel, with a connection test and a button to send failed changes again
* Added WP-CLI commands: `wp meilisearch sync`, `wp meilisearch status` and `wp meilisearch retry`
* Added the `evo-meilisearch_should-index` filter, to decide whether a post is indexed
* Fixed content after a "More" tag or page break not being indexed
* Fixed shortcodes and blocks using the wrong post while indexing
* Media can now be indexed, unless it was uploaded to a post that isn't public
* Syncing, rebuilding, deleting and changing settings now wait for Meilisearch to confirm that it worked
* Deleting an index now asks for confirmation
* Indexes that don't match the index prefix can no longer be viewed, changed or deleted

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
