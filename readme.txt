=== Kayce Sections: Add Content to Category, Shop & Archive Pages ===
Contributors: wpkayce
Tags: category page, archive page, category description, woocommerce category, shop page
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.6.1
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a category description, banner, sign-up form or any content before, between or after posts on category, blog, shop and archive pages.

== Description ==

[Documentation](https://wpkayce.io/docs/kayce-custom-archive-sections/) | [Plugin page](https://wpkayce.io/plugins/kayce-custom-archive-sections/) | [Guides](https://wpkayce.io/category/wordpress-guides/) | [Support](https://wpkayce.io/support/?plugin=kayce-custom-archive-sections)

Your theme decides what your blog index, category archives, tag pages and search results look like, and usually gives you nowhere to put your own content on them. Adding a newsletter sign-up beneath your blog feed, a disclaimer at the top of one particular category, or a seasonal banner that retires itself on a set date normally means editing theme files, and losing that work the next time the theme updates.

**Kayce Sections** adds content to category pages, archive pages and the WooCommerce shop page without theme edits. It turns each piece of content into an ordinary WordPress post. Write it, publish it once, and tell it which pages it belongs on. Nothing is hard-coded into your theme, so nothing breaks when your theme changes.

Because each section is a regular post, you design it with the **block editor (Gutenberg)** or **Elementor**. There is no shortcode syntax to learn and no page-builder lock-in. You choose where it appears, whether it sits above, between or below the posts, and who gets to see it.

It works with both **classic PHP themes** and modern **Full Site Editing (FSE) / block themes** like Twenty Twenty-Five, out of the box, with no extra configuration.

**Archive locations supported:**

* Blog index (Posts page)
* Front page (static front page)
* All category archives
* Specific category archives, so you can target individual categories with a built-in category picker
* Tag archives
* Author archives
* Search results pages
* Date archives
* CPT archives: target the archive page of any custom post type
* CPT singles: target individual posts of any custom post type
* Custom taxonomy archives: target every term archive of any public custom taxonomy, including WooCommerce product categories and tags
* Specific terms: target individual terms within any custom taxonomy, with a searchable term picker
* WooCommerce Shop page, as a location of its own, so you do not have to know that the shop is really a product archive

**Singular locations supported:**

* Single posts
* All pages
* Specific pages: target individual pages with a built-in page picker

**Display controls:**

* **Four positions** per section: after the header, before the posts, between the posts, or after the posts
* **Between posts placement**: choose the post number the section sits below, for example after the third post in the list
* **Active / Inactive toggle**: publish a section without displaying it yet
* **Visibility by login state**: show to everyone, logged-in users only, or logged-out visitors only
* **Display scheduling**: optional From / To date pickers; sections outside their date range are automatically hidden
* **Device visibility**: show on Desktop, Tablet, Mobile, or any combination; implemented in CSS, works with all caching setups
* **User role targeting**: restrict a section to specific WordPress user roles (e.g. Subscriber, Editor, Administrator)

**Admin experience:**

* **Sixteen ready made patterns** offered the moment you create a section, so you start from a working heading, banner, sign up form or notice instead of an empty editor. The heading patterns fill in the page or archive title themselves. They are in the block inserter too, under Kayce Sections.
* At-a-glance list table with Active, Location, Position, and Visibility columns
* **Drag-drop reordering**: drag the ☰ handle to reorder sections; order saves instantly with no page reload
* One-click **Duplicate** action to clone any section as a draft
* **Preview link** in the meta box that jumps straight to the relevant archive page
* Display order controlled via drag-drop or the standard **Order** field (Page Attributes)

**Embedding a section manually:**

* **Archive Section block**: pick a section from a dropdown and drop it anywhere, including Full Site Editing templates; the content is rendered on page load, so it always reflects the section as it is now
* `[kcas_section id="X"]`: the same thing as a shortcode, for classic editor and page builder content

Both respect every display control (scheduling, roles, devices, login state).

**Performance & security:**

* **Transient caching**: sections are cached per location, position, and login state; cache is busted automatically when a section is saved or the plugin is deactivated
* Admin CSS and JavaScript load **only on the Archive Sections screens**; front-end CSS and JavaScript load only once you have published a section, and block themes need no script at all
* All inputs validated against whitelists; category IDs cast with `absint()`; nonces verified with `sanitize_key()`
* Works with all standard caching plugins

**For developers:**

* `kcas_query_args`: filter the WP_Query args before sections are fetched
* `kcas_section_html`: filter the HTML of an individual section
* `kcas_sections_html`: filter the complete output wrapper HTML
* `kcas_before_sections`: action fires before the sections wrapper is output
* `kcas_after_sections`: action fires after the sections wrapper is output
* Sections are wrapped in `<section class="kcas-archive-section" id="kcas-section-{ID}">` and `<div class="kcas-archive-sections kcas-archive-sections--{before|after}">` for easy CSS targeting

**Perfect for:**

* Hero banners or intro text above your blog feed
* Promotional blocks, CTA banners, or newsletter sign-ups below posts
* Category-specific messaging (e.g. a disclaimer on a legal advice category)
* Showing different content to logged-in members vs. public visitors
* Search results page enhancements

== Installation ==

**From the WordPress Plugin Directory**

1. Go to **Plugins → Add New** in your WordPress admin.
2. Search for **Kayce Sections**.
3. Click **Install Now**, then **Activate**.

**Manual Installation**

1. Download the plugin ZIP file.
2. Go to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP and click **Install Now**, then **Activate**.

**Getting Started**

1. After activation, go to **Archive Sections → Add New** in the admin menu.
2. Write or design your section content using the block editor or Elementor.
3. In the **Archive Section Settings** meta box on the right, configure:
   * **Location**: choose which archive page(s) to target. Selecting *Specific Categories* reveals a category picker.
   * **Position**: after the header, before the posts, between the posts or after the posts.
   * **Active**: tick to enable the section immediately.
   * **Visibility**: show to everyone, logged-in users only, or logged-out visitors only.
4. Click **Publish**.
5. Visit the matching archive page. Your section will appear automatically.

**Tip:** Use the **Order** field (Page Attributes panel) to control display order when multiple sections share the same location and position. Lower numbers appear first.

== Frequently Asked Questions ==

= Can I add text, an FAQ or a banner to WooCommerce category pages? =

Yes. Choose **Custom taxonomy archives** and the product category taxonomy to show a section on every product category page, or **Specific terms** to pick individual categories. Set the position to show it above or below the products. See [how to add content to WooCommerce category pages](https://wpkayce.io/add-content-woocommerce-category-pages/).

= How do I add a description below the products on a category page? =

Choose **Specific terms**, pick the product category, and set the position to **After posts**. Long text then sits under the products, so shoppers see the products first. You can use headings, images and FAQs, which the built-in category description box has no editor for. See [how to put a category description below the products](https://wpkayce.io/woocommerce-category-description-below-products/).

= Can I put a section in the middle of my posts? =

Yes. Set the position to **Between posts** and choose the post number it sits below. Set it to 3 and the section appears between the third and fourth post in the list. If that page is showing fewer posts than the number you chose, the section appears after the last post rather than not showing at all.

This works on classic themes and on block themes. In a grid layout the section spans the full width of the row, so it reads as a break in the list rather than as one more post card. See [how to insert content between posts](https://wpkayce.io/insert-content-between-posts-wordpress/).

= Can I add a section to the WooCommerce shop page? =

Yes. Choose the **Shop page** location, which appears once WooCommerce is active. It covers the shop page whether your theme treats it as a product archive or as an ordinary page. See [how to add content to the shop page](https://wpkayce.io/add-content-woocommerce-shop-page/).

If you already target the shop page by choosing CPT archives and the product post type, that still works and nothing needs changing.

= Can I add a newsletter sign-up to my blog page? =

Yes. Choose **Blog index** or **All categories** as the location, add your newsletter plugin's block to the section, and set the visibility to logged-out visitors if you like. See [how to add a banner or sign-up form](https://wpkayce.io/wordpress-category-page-banner/).

= Does this work with any theme? =

Yes, including Full Site Editing (block) themes like Twenty Twenty-Five. The plugin automatically detects whether your active theme is a classic or block theme and uses the correct rendering pipeline for each.

= Can I use Elementor to design my sections? =

Yes. The Archive Section custom post type has `show_in_rest` enabled, making it fully compatible with the block editor. Elementor also supports editing custom post types, so you can build sections visually with Elementor as well.

= Can I target a specific category page? =

Yes. Set the location to **Specific Categories**, then tick the categories you want in the category picker that appears below. The section will only display on those category archives.

= Can I show different content to logged-in and logged-out users? =

Yes. Each section has a **Visibility** setting: *Everyone*, *Logged-in users only*, or *Logged-out visitors only*.

= How do I temporarily disable a section without deleting it? =

Uncheck the **Active** checkbox in the meta box and update the post. The section will be saved but will no longer display on the front end.

= How do I control the order of multiple sections? =

Set the **Order** value in the Page Attributes panel (lower numbers appear first). Sections with the same order value are sorted alphabetically by title.

= Will the sections appear on the front end straight away? =

Yes. As soon as you publish an active section with a location and position set, it will appear on the matching archive page. The transient cache is cleared automatically on save.

= Does the plugin add any database tables? =

No. The plugin uses WordPress's standard `wp_posts`, `wp_postmeta`, and `wp_options` tables only.

= Will it slow down my site? =

No. Sections are cached in transients after the first load, so subsequent page views skip the database query entirely. The cache is split by location, position, and login state to ensure visitors always see the correct content. Admin assets (CSS/JS) are only loaded on the Archive Sections edit screen.

= What happens when I delete the plugin? =

The included `uninstall.php` permanently deletes all Archive Section posts and their meta data when the plugin is removed from **Plugins → Installed Plugins → Delete**.

== Screenshots ==

1. A section displayed above the post list on the blog index. Sections are ordinary block editor posts, so they inherit your theme's own styling.
2. Every section at a glance: where each one appears, where it sits in relation to the posts, and who can see it. Drag the handle to reorder them.
3. Editing a section. The Archive Section Settings panel sits beside your content, so you pick the target pages without leaving the editor.
4. The full set of display controls: position, visibility by login state, a date range to show within, device targeting, and user roles.

== Changelog ==

= 2.6.1 =
* Clearer plugin name and description, so it's easier to find when you search for category page, shop page or category description content. The plugin works the same, and your sections are unchanged.
* New FAQ about showing a category description below the products, and corrected setup steps that listed only two of the four positions.

= 2.6.0 =
**New**

* **Ready made patterns.** Creating a section now offers a set of starting points instead of a blank editor. There are sixteen, grouped into headings, banners, sign ups and the rest.
* **Headings that fill themselves in.** Page heading with breadcrumbs, page heading band, and archive heading. The archive one prints the real title of whatever archive it lands on, for example Category: News, and the page ones print the page title, so a single section covers every page you point it at. Both can show breadcrumbs.
* **Banners.** A promotional banner, a split banner with the message beside the button, an image banner ready for a background picture, and a slim announcement bar for the top of a page.
* **Sign ups.** A newsletter box with a button, and a newsletter form with a real email field. Point the form at your mailing list provider before you publish it. The field needs an administrator account, because WordPress strips form markup when anyone without the unfiltered_html capability saves a post.
* **The rest.** Archive introduction, notice or disclosure, end of feed call to action, browse by topic, contact prompt, author biography, and a footer link band.
* The same patterns appear in the block inserter under "Kayce Sections" whenever you are editing a section, so you can add another to a section you have already built.
* They are built from core blocks only, ship no images and set no brand colours, so they pick up your theme's fonts and spacing instead of fighting them. Image blocks are left empty on purpose, ready for your own picture.
* Patterns are limited to sections, so they never appear while you are editing an ordinary post or page.

= 2.5.0 =
**New**

* **Between posts.** A section can now sit inside the list of posts instead of only above or below it. Pick the post number it goes under, for example after the third post, and the section appears in that gap. Useful for a newsletter box or a promo that people reach while they are reading, rather than one they scroll past.
* If the page shows fewer posts than the number you picked, the section appears after the last post instead of disappearing.
* Works the same way on classic themes and on block themes, including grid layouts, where the section spans the full width rather than becoming another card in the grid.
* **WooCommerce Shop page** is now a location of its own. Before this you had to choose CPT archives and then the product post type, which worked but was not something anyone would guess. Existing sections set up that way are unchanged and keep working.
* A one-time review request appears on the plugin's own screens after a fortnight of use. "Not now" hides it for a month, "Don't ask again" hides it for good, and the `kcas_show_review_request` filter switches it off entirely.

**For developers**

* New filter `kcas_post_item_classes` controls which CSS classes mark one post in a rendered list, for themes that build their post lists differently.
* New filter `kcas_max_after_post` caps the between-posts offset, which defaults to 100.

= 2.4.0 =
**New**

* **Preview a section before anyone else sees it.** A Preview link now sits on each row of the Archive Sections list, and the editor's Preview button opens the same thing. It loads a page the section targets, outlines the section and scrolls to it.
* The preview works on drafts and on sections that are switched off, outside their schedule, or limited to devices or roles you are not using. That is usually the moment you want to look at it. Only users who can edit the section see the preview; to everyone else the page looks normal, and preview pages are never indexed.
* The editor now explains when a section cannot be previewed, instead of quietly hiding the button.

**For developers**

* New filter `kcas_sections_data` runs after the cache is written, so anything added through it is never cached. Items may carry `'force' => true` to skip the published and visibility checks.

= 2.3.1 =
* Fix: sections now appear on WooCommerce shop and product category pages with block themes such as Twenty Twenty-Five, which list products with the Product Collection block.
* New FAQs about WooCommerce category pages and newsletter sign-ups, with links to step-by-step guides.

= 2.3.0 =
**Renamed**

* The plugin is now called **Kayce Sections**. Its address, settings and your sections are unchanged. In your menu it is still **Archive Sections**.

**Security**

* Reordering and duplicating sections now check that you may edit that section, not just any post.
* Publishing a section now needs Editor rights, because one section can appear on many pages. Authors can still write sections and submit them for review.
* The welcome notice shows only to users who can create sections.

**Fixes**

* Deactivating or activating sections with a bulk action now takes effect straight away, instead of waiting for the cache to expire.
* Moving a section to another location now removes it from the old location straight away.
* Duplicating a section now keeps its taxonomy and specific-term settings.

**Performance**

* Front-end CSS and JavaScript no longer load until you have published a section.
* Block themes no longer load the repositioning script, which only classic themes need.
* Uninstalling now also removes the cache setting, cached section lists and trashed sections.

**Other**

* Added Documentation and Support links on the Plugins screen and the Settings page.
* Updated the translation template.
* Tested with WordPress 7.1 on PHP 8.1 to 8.4.

= 2.2.1 =
**Fix**

* Sections set to **CPT singles** now appear on single pages of custom post types (for example WooCommerce products or portfolio items). Those pages were being treated as ordinary single posts, so CPT-singles sections never showed. Sections set to **Single posts** now appear on blog posts only, as the setting describes.

= 2.2.0 =
**New**

* **Specific terms** — a new location that targets individual terms inside any public custom taxonomy, the way Specific categories already works for categories. Choose a taxonomy, then tick the terms the section should appear on. The picker has a search filter, so it stays usable on sites with long term lists.

**Notes**

* Terms are checked against the section's saved taxonomy when saving and again when displaying, so switching taxonomy cannot leave a section matching terms that belong to the old one.
* Very long term lists are capped in the picker; when that happens the UI says so and suggests Taxonomy archives instead of silently omitting terms. Developers can raise the limit with the `kcas_terms_picker_limit` filter.

= 2.1.0 =
**New**

* **Custom taxonomy archives** — a new location that targets every term archive of any public custom taxonomy. This covers WooCommerce product categories and tags, and any taxonomy registered by a theme or plugin. Previously only the built-in Category and Tag archives could be targeted.
* **Archive Section block** — embed a section from the block inserter instead of typing a shortcode. Works in Full Site Editing templates, where a shortcode cannot go. Sections are rendered on page load, so an embedded section always shows its current content.

**Notes**

* The block renders through the same code path as `[kcas_section]`, so both honour the active toggle, login-state visibility, scheduling, device targeting and user roles identically.
* Tested against WordPress 7.1.

= 2.0.0 =
**New locations**

* Added **Front page** location — targets the static front page independently from the blog index.
* Added **All pages** location — displays on every WordPress page.
* Added **Specific pages** location — searchable page picker; section only displays on selected pages.
* Added **CPT archives** location — targets the archive listing of a specific custom post type.
* Added **CPT singles** location — targets individual posts of a specific custom post type.

**Display controls**

* **Display scheduling** — optional From / To date pickers. Sections outside their date range are hidden automatically. Dates respect the WordPress site timezone.
* **Device visibility** — Desktop / Tablet / Mobile toggle checkboxes. Implemented in CSS `@media` queries — works with all caching setups and CDNs.
* **User role targeting** — restrict a section to specific WordPress user roles. Leave all unchecked for no restriction.

**Shortcode**

* `[kcas_section id="X"]` — embed any section anywhere in WordPress content. All display controls (scheduling, roles, devices) are respected.

**Admin UI**

* Location grid reorganised into four labelled groups: General, Archives, Singular, and Custom Post Types.
* Searchable **page picker** for Specific pages; **post type dropdown** for CPT locations.
* **Drag-drop reordering** — drag the ☰ handle in the list table to reorder sections instantly via AJAX.
* Default list table sort is now `menu_order ASC` so drag-drop order is immediately visible.
* Duplicate action copies all new meta (pages, CPT, scheduling, devices, roles) to the cloned post.

= 1.1.1 =
**Bug fixes**

* Fixed sections with the Single Post location not appearing on FSE / block themes — the render_block filter now targets `core/post-content` in addition to `core/query`.
* Fixed After Header and Before Posts positions on FSE singular pages injecting between the featured image and post body. Both positions now inject after the header template part, before the post title and featured image.
* Fixed section design breaking on every other page load. WordPress generates dynamic layout class names (`wp-container-*-is-layout-N`) that increment globally; caching rendered HTML caused class/CSS mismatches on subsequent requests. The cache now stores raw section data and blocks are rendered fresh on each request.
* Fixed post content disappearing after sections were rendered — missing `wp_reset_postdata()` call after the section rendering loop.
* Fixed stale section output after switching themes — cache is now busted automatically on `switch_theme`.
* Fixed After Header sections on classic themes with a sidebar (e.g. ColorMag) remaining inside the primary content column. The JS repositioner now loops until stable, correctly lifting the section to full-width outside the columns row.

= 1.1.0 =
**New positions**

* Added **After header** (`before_content`) position — injects the section between the site header and the page content area, outside the posts grid.
* Theme-specific hook cascade fires in the structurally correct location for Astra, Genesis Framework, OceanWP, Kadence, Neve, WooCommerce Storefront, Hestia, ColorMag, Blocksy, Hello Elementor, Divi, and Enfold.
* JavaScript safety net automatically repositions sections that land inside a posts-loop container on unsupported classic themes (detects `article` siblings, moves section before the grid with no page reload).
* Position field in the meta box is now hidden when Location is set to Disabled — no confusing options for inactive sections.
* Visibility options now display one option per row for full readability in the narrow sidebar meta box.

**New features**

* **Quick Edit** — update Active, Position, and Visibility directly from the list table without opening the edit screen.
* **Bulk actions** — activate or deactivate multiple sections at once from the list table.
* **Sortable columns** — Active, Location, Position, and Visibility column headers are all sortable.
* **Settings page** (Archive Sections → Settings) — configure transient cache expiry (0–168 hours); set to 0 to disable caching entirely.
* **Activation welcome notice** — a one-time admin notice appears after activation with a direct link to create the first section.
* **Single post support** — sections can now target individual post pages (`is_single()`), not just archive pages.

**Admin UI redesign**

* Archive Section Settings meta box fully redesigned: CSS toggle switch for Active state, two-column Dashicon card grid for Location, segmented button groups for Position and Visibility, styled category search with a leading icon, and a full-width Preview button.
* Category list items show a post-count badge; checked items are highlighted in blue.
* Friendly empty-state card with a Create CTA shown when no sections exist yet.

**Dynamic block context fixes**

* On single posts and static pages: dynamic blocks (`core/post-title`, `core/post-excerpt`, `core/post-featured-image`, etc.) now correctly resolve against the viewed post rather than the section post itself.
* On archive pages (category, tag, author, search, date): post-specific blocks return empty rather than showing the section's own data; archive-aware blocks (`core/archive-title`, `core/term-description`) are unaffected.
* Cache for the `single_post` location now includes the viewed post ID in the cache key, so each post gets its own cached copy.

**Bug fixes**

* FSE / block themes: fixed duplicate section injection on pages that render multiple Query Loop blocks with `inherit: true`.
* Cache: `single_post` was missing from the locations list used during cache bust and `uninstall.php` cleanup.
* Frontend assets now enqueued only on archive and singular pages — zero overhead on all other pages.

**Developer / i18n**

* All user-facing strings wrapped in the `kayce-custom-archive-sections` text domain.
* Added `languages/kayce-custom-archive-sections.pot` template for translators.
* Full CPT label set: `archives`, `attributes`, `items_list`, `items_list_navigation`, `filter_items_list`, and more.
* New frontend script (`frontend.js`) enqueued only on relevant pages; sections expose `kcas-archive-sections--before_content` class for custom CSS targeting.

= 1.0.0 =
* Initial release.
* Custom post type (`kcas_section`) for creating reusable archive sections.
* Display sections before or after posts on the **blog index** and **category archive** pages.
* Support for **specific category targeting** with a scrollable category picker.
* Additional archive locations: **tag archives**, **author archives**, **search results**, **date archives**.
* Per-section **Active / Inactive toggle**.
* Per-section **login-state visibility** control (everyone / logged-in / logged-out).
* Admin list table columns: Active, Location, Position, Visibility.
* **Duplicate / Clone** row action with nonce and capability checks.
* **Preview link** in the meta box resolving the real archive URL per location type.
* **Transient caching** with version-stamped keys; login state included in cache key; targeted per-location cache busting on save.
* Admin CSS and JS enqueued only on the Archive Section edit screen (zero front-end overhead).
* Full compatibility with **classic themes** (loop_start / loop_end pipeline) and **FSE / block themes** (render_block filter pipeline).
* Fully compatible with **Gutenberg** and **Elementor**.
* Developer hooks: `kcas_query_args`, `kcas_section_html`, `kcas_sections_html`, `kcas_before_sections`, `kcas_after_sections`.
* `uninstall.php` for clean removal.

== Upgrade Notice ==

= 2.5.0 =
Adds a Between posts position, so a section can sit inside the list of posts rather than only above or below it, and a WooCommerce Shop page location. Existing sections are unaffected and no migration is needed.

= 2.4.0 =
Adds a Preview link to the Archive Sections list and the section editor. It shows the section on a page it targets, including while it is still a draft or switched off. Nothing else changes and no migration is needed.

= 2.3.1 =
Fixes sections not showing on WooCommerce shop and product category pages with block themes.

= 2.3.0 =
Renamed to Kayce Sections, with security and cache fixes. Publishing a section now needs Editor rights; Authors can submit sections for review. Your sections and settings are unchanged.

= 2.2.1 =
Fixes sections set to CPT singles never appearing on custom post type pages. If you had a Single posts section showing on custom post type pages, it now shows on blog posts only — use CPT singles for those pages.

= 2.2.0 =
Adds a Specific terms location, so a section can target individual terms inside a custom taxonomy rather than the whole taxonomy. Optional; existing sections are unaffected and no migration is required.

= 2.1.0 =
Adds a Custom taxonomy archives location, so sections can now target WooCommerce product categories and any other custom taxonomy, plus an Archive Section block for embedding a section without a shortcode. Both additions are optional; existing sections are unaffected and no migration is required.

= 2.0.0 =
Major feature update: five new locations, display scheduling, device visibility, user role targeting, the `[kcas_section]` shortcode and drag-drop reordering. New fields are optional, and no data migration is needed.

= 1.1.1 =
Bug fix release: resolves display issues on block themes, post content disappearing after sections render, stale output after a theme switch, and After Header sections staying inside the sidebar on some themes.

= 1.1.0 =
Major feature update: After Header position, Quick Edit, bulk actions, sortable columns, a Settings page, single-post support and a redesigned meta box. No data migration or manual steps required.

= 1.0.0 =
Initial release — no upgrade steps required.
