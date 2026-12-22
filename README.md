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
