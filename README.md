<p align="center">
    <a href="https://evomark.co.uk" target="_blank" alt="Link to evoMark's website">
        <picture>
          <source media="(prefers-color-scheme: dark)" srcset="https://evomark.co.uk/wp-content/uploads/static/evomark-logo--dark.svg">
          <source media="(prefers-color-scheme: light)" srcset="https://evomark.co.uk/wp-content/uploads/static/evomark-logo--light.svg">
          <img alt="evoMark company logo" src="https://evomark.co.uk/wp-content/uploads/static/evomark-logo--light.svg" width="500">
        </picture>
    </a>
</p>

# WP Meilisearch

Keeps your WordPress posts, pages and other public post types indexed on a [Meilisearch](https://www.meilisearch.com) server, and lets you manage the indexes from the WordPress admin.

The plugin doesn't add a search box or replace WordPress's own search. Your theme can show results using the [`meilisearch()` function](#searching).

## Requirements

-   WordPress 6.0 or later
-   PHP 8.2 or later
-   A Meilisearch server that's available over HTTPS, and its master key

## Installation

### From the WordPress admin

1. Download [evo-meilisearch.zip](https://github.com/evo-mark/evo-meilisearch__wp-plugin/releases/latest/download/evo-meilisearch.zip) from the latest release. Don't use GitHub's "Source code" downloads, as they don't include the plugin's dependencies.
2. Go to **Plugins → Add New → Upload Plugin**, choose the ZIP and click **Install Now**.
3. Click **Activate Plugin**.

New versions then appear on the Plugins page like any other update.

### With WP-CLI

```sh
wp plugin install https://github.com/evo-mark/evo-meilisearch__wp-plugin/releases/latest/download/evo-meilisearch.zip --activate
```

### From source

For working on the plugin. You'll need Composer, and pnpm if you're changing the settings page. From your site's root folder:

```sh
cd wp-content/plugins
git clone https://github.com/evo-mark/evo-meilisearch__wp-plugin.git evo-meilisearch
cd evo-meilisearch
composer install
wp plugin activate evo-meilisearch
```

The built assets in `dist` are included. To rebuild them after changing anything in `resources`, run `pnpm install` and then `pnpm run prod`.

## Setup

Go to **Settings → Searching**. Changes on this page are saved automatically.

1. Enter your **Meilisearch URL** at the top, without `https://`, e.g. `search.example.com`.
2. Enter your **Master Key** and click **View API Keys**. The master key isn't saved.
3. Copy the default admin key into **Admin API Key**, and the default search key into **Site API Key**. The Site API Key is for your site's frontend, so it must only allow searching.
4. Click **Test Connection**.
5. If other sites use the same Meilisearch server, enter an **Index Prefix** that's unique to this site, e.g. `example_`.
6. Select the **Post Types to Index**. "All" adds a combined index of the other types you've selected.
7. Optionally, choose any **Custom Fields** and **Taxonomies** to include. Their values may be visible to anyone who can search, so don't add private ones.
8. Click **Rebuild Indexes** to create the indexes, then **Sync All** to send your existing posts.

After that, posts are updated in Meilisearch whenever they change. Click **Sync All** again after changing the custom fields, taxonomies or noindex setting.

Syncs run in the background using WP-Cron. If it's disabled on your site, make sure a system cron job runs it instead.

## Searching

### From PHP

`meilisearch()` searches your indexes using the Site API Key:

```php
if (function_exists('meilisearch')) {
    $results = meilisearch('running shoes', [
        'type' => 'post',
        'page' => 1,
        'limit' => 10,
    ]);

    if (is_wp_error($results)) {
        echo '<p>Search is unavailable at the moment.</p>';
    } else {
        foreach ($results->hits as $hit) {
            printf('<a href="%s">%s</a>', esc_url($hit->pl), esc_html($hit->title));
        }
    }
}
```

| Argument | Default                                                                     |                                                    |
| -------- | --------------------------------------------------------------------------- | -------------------------------------------------- |
| `type`   | `all` if it's selected in the settings, or the only post type that's selected | The post type to search, or `all` for all of them  |
| `page`   | `1`                                                                         | The page of results to get                         |
| `limit`  | `10`                                                                        | The number of results per page                     |

Any other arguments are sent to Meilisearch as [search parameters](https://www.meilisearch.com/docs/reference/api/search), such as `'filter' => 'categories = "Shoes"'` or `'sort' => ['fields._price:asc']`. Fields must be made filterable or sortable in the index's settings first. Don't put visitors' input straight into `filter`.

The result is Meilisearch's response, including `hits`, `totalHits` and `totalPages`, or a `WP_Error` if the search failed.

### From JavaScript

For results that appear as you type, search from the browser instead. `meilisearch_config()` returns the `url`, `key` and `indexes` (index names by post type) that you'll need, or `null` if the plugin isn't set up:

```php
wp_add_inline_script('my-theme-search', 'const searchConfig = ' . wp_json_encode(meilisearch_config()) . ';', 'before');
```

```js
const response = await fetch(`${searchConfig.url}/indexes/${searchConfig.indexes.post}/search`, {
    method: "POST",
    headers: { "Content-Type": "application/json", Authorization: `Bearer ${searchConfig.key}` },
    body: JSON.stringify({ q: "running shoes" }),
});
const { hits } = await response.json();
```

## WP-CLI

| Command                               | What it does                                                    |
| ------------------------------------- | --------------------------------------------------------------- |
| `wp meilisearch sync`                 | Syncs every selected post type                                  |
| `wp meilisearch sync post page`       | Syncs only the post types you name                              |
| `wp meilisearch status`               | Shows the connection and the state of each index                |
| `wp meilisearch retry`                | Sends changes that failed earlier again                         |

## Hooks

### Posts

---

#### post_updated

-   Runs after a post or page is updated. Action function arguments: post or page ID, WP_Post object of the post before the update and after the update.

#### save_post

-   Runs whenever a post or page is created or updated, which could be from an import, post/page edit form, xmlrpc, or post by email. Action function arguments: post ID and post object. Runs after the data is saved to the database. Note that post ID may reference a post revision and not the last saved post. Use wp_is_post_revision() to get the ID of the real post.

#### delete_post

-   Runs when a post or page is about to be deleted. Comments, attachments and metadata are already deleted. Action function arguments: post or page ID.

#### publish_post (not deprecated)

-   Runs when a post is published, or if it is edited and its status is changed to "published". This action hook conforms to the (status)\_(post_type) action hook type. Action function arguments: post ID, $post object. (See also Post Status Transitions.)

#### publish_page

-   Runs when a page is published, or if it is edited and its status is changed to "published". This action hook conforms to the (status)\_(post_type) action hook type. Action function arguments: post ID, $post object. (See also Post Status Transitions.)

### Categories

---

#### create_category

-   Runs when a new category is created. Action function arguments: category ID.

#### edit_category

-   Runs when a category is updated/edited, including when a post or blogroll link is added/deleted or its categories are updated (which causes the count for the category to update). Action function arguments: category ID.

#### delete_category

-   Runs just after a category is deleted from the database and its corresponding links/posts are updated to remove the category. Action function arguments: category ID.

### Taxonomy and Terms

---

#### edited_terms

-   Runs after saving taxonomy/category change in the database.

## Releasing

Pushing to `main` runs the checks. If any commit message since the last tag contains `#major`, `#minor` or `#patch`, it also builds the plugin and publishes it as a GitHub release, where sites will [find the update](https://github.com/YahnisElsts/plugin-update-checker#github-integration).

Add a changelog entry for the new version to `readme.txt` first, or the release will stop. The version number itself is filled in automatically, in the release's tag and ZIP but not on `main`.

Sites check for updates without logging in to GitHub, so this repository has to stay public.

## License

This plugin is free software, licensed under the GNU General Public License v3.0 or later (`GPL-3.0-or-later`). See [LICENSE](LICENSE) for the full text.
