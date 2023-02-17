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
