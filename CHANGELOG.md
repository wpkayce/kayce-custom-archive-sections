# Changelog

All notable changes to Kayce Custom Archive Sections are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).  
Versioning follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.6.1] — 2026-12-27

### Changed

- Display name is now **Kayce Sections: Add Content to Category, Shop & Archive Pages**, with new tags and short description for WordPress.org search. The slug and text domain are unchanged.
- Readme: new FAQ on showing a category description below the products, setup steps list all four positions, dashes removed.

---

## [2.6.0] — 2026-12-27

### Added

- **Section patterns** (`KCAS_Patterns`). Sixteen ready made starting points for section content, registered through WordPress core's own pattern API rather than a bespoke importer, so the inserter UI, previews, search and insertion are all core behaviour and there is no new admin screen to maintain:
  - Headings: `page-heading`, `page-heading-band`, `archive-heading`.
  - Banners: `promo-banner`, `split-banner`, `image-banner`, `page-top-announcement`.
  - Sign ups: `newsletter-form`, `newsletter-signup`.
  - Other: `archive-intro`, `content-notice`, `end-of-feed-cta`, `browse-topics`, `contact-cta`, `about-the-author`, `page-footer-links`.
  - Registered against `postTypes => ['kcas_section']`, which confines them to sections and keeps them out of the inserter for ordinary posts and pages. Verified: a new post offers 12 patterns and none of these.
  - Registered against `blockTypes => ['core/post-content']`, which is what puts them on the "choose a pattern" screen that opens with a new, empty section. That screen is the point of the feature: a blank editor is the step people abandon.
  - Grouped under a `kayce-sections` pattern category.
- The three heading patterns use dynamic core blocks, so one section serves every page it is placed on: `core/post-title` on singular locations, `core/query-title` with `type: archive` on archives, and `core/breadcrumbs` on both. This works from inside a section because `KCAS_Frontend` already injects `postId` and `postType` as block context on singular pages and clears them elsewhere. `core/query-title` reads the main query instead, so it needs no context. Titles sit at heading level 2 deliberately: most themes already print an h1, and the pattern descriptions say so.
- `newsletter-form` carries a real `<form>` with an email field, in a `core/html` block, with the action left as a placeholder and an HTML comment next to it saying to replace it.

### Notes

- Registration runs on `init` unconditionally rather than behind `is_admin()`, because the editor reads patterns over the REST API, where `is_admin()` is false.
- Markup was checked against the save output of current core blocks: `wp-block-heading` on headings, `wp-element-button` on button links, `wp-block-list` with `core/list-item` children, `has-alpha-channel-opacity` on separators, and `is-stacked-on-mobile` with an explicit `grid-template-columns` on media and text. All 16 patterns parse on WordPress 7.2 with zero invalid blocks across 101 blocks.
- `newsletter-form` only keeps its field for users with `unfiltered_html`, normally administrators on a single site install. `wp_kses` strips `form`, `input` and `select` for everyone else, and widening that filter would let lower privileged users publish forms, so the limitation is documented in the pattern description rather than worked around. A server rendered block would remove it.
- Inline styles in that form avoid `currentColor` tricks and `mix-blend-mode`, both of which `safecss_filter_attr` strips, which would have left white text on a white button on dark themes.
- The image banner sets its button colours explicitly. Left to the theme, a dark button on the dark overlay was close to invisible.

## [2.5.0] — 2026-12-21

### Added

- **Between posts** position. A section can sit inside the post list rather than only above or below it, at an offset stored in `_kcas_after_post` (how many posts it sits below, default 3, capped by the `kcas_max_after_post` filter at 100). Implemented twice, once per rendering pipeline, and verified to produce identical ordering in both:
  - Classic themes hook `the_post`, where `WP_Query::current_post` is both the index of the post about to render and the count of posts already rendered, making it the boundary between two posts. A re-entrancy flag is required because rendering a section calls `setup_postdata()`, which fires `the_post` on the main query again.
  - Block themes post-process the rendered `core/post-template` (and `woocommerce/product-template`) and insert before the opening tag of the following post item, which avoids having to pair `</li>` tags against nested lists inside post content. Each section is wrapped in its own `<li>` so the list markup stays valid.
- An offset past the end of a short archive falls through to after the last post rather than not rendering, in both pipelines.
- **Shop page** location for WooCommerce, resolved through `is_shop()` ahead of `is_post_type_archive()` and `is_page()`. The branch also returns `cpt_archives`/`product` and the page locations so sections that already targeted the shop page either way keep working.
- One-time review request (`KCAS_Review`), gated on the plugin's own screens, a fortnight since first admin load, at least one published section, and `edit_posts`. "Not now" snoozes for 30 days; the review link and "Don't ask again" both end it. Filter: `kcas_show_review_request`.
- Filter `kcas_post_item_classes` for the class tokens that mark one post in a rendered list.

### Changed

- `KCAS_Frontend::get_sections_data()` split out of `get_sections_html()` so the between-posts renderer can read each section's offset without rendering. The allowed location and position lists moved to the `LOCATIONS` and `POSITIONS` class constants.
- `get_sections_html()` takes a fourth `$after_post` argument, used only for the `between` position.
- `render_block` filter now receives the `WP_Block` instance, so the post-template path can check `query.inherit` from block context.
- Quick Edit gained the offset field. A save without the field present keeps the stored offset rather than resetting it.

## [2.4.0] — 2026-12-02

### Added

- Front-end preview of a single section, from both the Archive Sections list (new **Preview** row action) and the section editor. The link carries the section ID and a nonce; for a user who passes `edit_post` on that section it renders even when the section is a draft, inactive, outside its schedule, or limited to other devices or roles, outlines it and scrolls to it. Everyone else gets an ordinary page view, and preview requests are `noindex`.
- Filter `kcas_sections_data( $sections_data, $location, $position, $extra )`, applied after the cache is written so additions are never cached. An item may carry `'force' => true` to bypass the published and visibility gates.

### Changed

- The editor's preview control is always present. It used to disappear with no explanation when no target page could be resolved; it now says why.
- `KCAS_Admin::get_preview_url()` takes an explicit `$post_id` instead of depending on the `$post` global, so the list table can resolve a URL per row.

## [2.3.1] — 2026-11-03

### Fixed

- Sections never appeared on WooCommerce shop and product category archives in block themes. Those templates use `woocommerce/product-collection` rather than `core/query`, and the render_block injection path only recognised the latter. It now accepts both.

### Changed

- Readme FAQs and guide links.

## [2.3.0] — 2026-10-31

### Changed

- Display name is now **Kayce Sections – Add Content to Category & Archive Pages**. The slug and text domain are unchanged.
- Publishing a section needs `edit_others_posts`, so Authors can no longer publish content that shows site-wide.
- Front-end CSS and JS load only once a section is published; block themes skip `frontend.js`.

### Security

- Reorder and duplicate check `edit_post` for each section instead of the general `edit_posts`.
- The activation notice is limited to users who can create sections.

### Fixed

- Bulk activate and deactivate now clear the cache, so a deactivated section stops showing straight away.
- Changing a section's location clears the old location's cache.
- Duplicate copies `_kcas_taxonomy` and `_kcas_terms`.
- Uninstall removes `kcas_cache_expiry_hours`, cached transients and trashed sections.

### Added

- Documentation and Support links on the Plugins screen and Settings page.

## [2.2.1] — 2026-10-24

### Fixed

- **CPT singles** location never matched. `resolve_locations()` tested `is_single()` before the CPT-singles branch, and `is_single()` is true for every post type except pages and attachments, so custom post type singles always resolved to `single_post`. The check is now `is_singular('post')`, so CPT singles reach `cpt_singles` and `single_post` covers blog posts only. Applies to both the classic and block-theme pipelines, which share `resolve_locations()`.

## [2.2.0] — 2026-10-13

### Added

- **Specific terms** location. Targets individual terms within any public custom taxonomy, completing the pair started in 2.1.0 — `taxonomy_archives` covers a whole taxonomy, `specific_terms` covers chosen terms inside it. Mirrors how `specific_categories` relates to `category_archives`.
- Searchable term picker in the meta box. All term lists render up front and are switched client-side, so changing taxonomy costs no request.
- `kcas_terms_picker_limit` filter for sites whose taxonomies exceed the default 500-term cap.

### Changed

- `resolve_locations()` now returns both `taxonomy_archives` and `specific_terms` on `is_tax()` pages, with the term ID as the cache suffix for the latter.
- Submitted term IDs are validated against the section's saved taxonomy on save, and the taxonomy is re-checked on display, so switching taxonomy cannot leave a section matching terms from the previous one.

## [2.1.0] — 2026-10-13

### Added

- **Custom taxonomy archives** location. Targets every term archive of any public custom taxonomy, including WooCommerce product categories and tags. Until now only the built-in Category and Tag archives could be targeted — `is_tax()` was not handled anywhere, so custom taxonomy archives fell through the archive guard entirely.
- **Archive Section block** (`kayce/archive-section`). Embeds a section from the block inserter, including inside Full Site Editing templates where a shortcode cannot be used. Server-rendered from a stored section ID, so an embedded section always reflects its current content.

### Changed

- `KCAS_Frontend::resolve_locations()` now returns a `taxonomy_archives` location on `is_tax()` pages, with the taxonomy slug as the cache-key suffix so two taxonomies never share cached output.
- The block renders through `KCAS_Frontend::render_shortcode()` rather than duplicating it, so block and shortcode embeds cannot diverge in how they apply the active flag, login-state visibility, scheduling, device targeting and role checks.

## [2.0.0] — 2026-05-23

### Added

**New locations**
- **Front page** — targets the static front page (`is_front_page() && !is_home()`). Distinct from the blog index so each can have independent sections.
- **All pages** — targets every static WordPress page (`is_page()`).
- **Specific pages** — targets individual pages selected from a searchable page picker in the meta box. Saved as `_kcas_pages` (array of page IDs).
- **CPT archives** — targets the archive listing page of a specific custom post type. A post-type dropdown appears in the meta box when this location is chosen. Saved as `_kcas_cpt` (CPT slug string).
- **CPT singles** — targets individual posts of a specific custom post type. Uses the same post-type dropdown as CPT archives.

**Display scheduling**
- New **Schedule** fields in the meta box: optional **From** and **To** date pickers (YYYY-MM-DD, HTML5 `<input type="date">`).
- Sections outside their date range are silently skipped on the frontend — no code changes needed in themes.
- Dates are compared against the site's configured WordPress timezone (`current_time('Y-m-d')`), so the admin's notion of "today" always matches the site.
- Both fields are optional; set only one for open-ended scheduling (e.g. "starts on date X, never expires").
- Stored as `_kcas_date_from` / `_kcas_date_to` post meta. Validated server-side with `date_create_from_format('Y-m-d')` before saving.

**Device visibility**
- New **Devices** section in the meta box: three toggle-style checkboxes — **Desktop** (≥ 1025 px), **Tablet** (768–1024 px), **Mobile** (≤ 767 px). All three checked by default (no restriction).
- Implemented entirely in CSS — deselected devices add `kcas-hide-desktop`, `kcas-hide-tablet`, or `kcas-hide-mobile` classes to the `<section>` element; `frontend.css` hides them via `@media` queries.
- No server-side user-agent detection — works with page caching, CDNs, and Vary-free setups.
- Stored as `_kcas_devices` (array of active device slugs).

**User role targeting**
- New **User roles** section in the meta box: scrollable checklist of all registered WordPress roles, sorted alphabetically.
- Leave all unchecked for no restriction (existing behaviour preserved). Tick one or more roles to restrict visibility to those roles only.
- Combines with the existing Visibility setting — a section set to "Logged in" + "Administrator" only shows to logged-in administrators.
- The roles row is automatically hidden in the meta box when Visibility is set to "Logged-out visitors only" (role checks are irrelevant for logged-out users).
- Stored as `_kcas_roles` (array of role slugs). Validated against `wp_roles()->roles` before saving.

**Shortcode — `[kcas_section id="X"]`**
- Render any published, active section anywhere in WordPress content: posts, pages, widgets, Classic Editor, Gutenberg custom HTML blocks, or any plugin that executes shortcodes.
- Accepts a single required attribute: `id` — the post ID of the section to render.
- All display controls are respected: login-state visibility, date scheduling, user role targeting, and device CSS classes are applied exactly as in automatic archive injection.
- Block context is set correctly: on singular pages, dynamic blocks (`core/post-title`, `core/post-featured-image`, etc.) resolve against the viewed post; on archive/other pages, post-specific blocks return empty rather than leaking section metadata.
- Output is never cached — the shortcode already runs inside the page's own cached HTML; caching section output separately would cause stale double-caching.
- The `kcas_section_html` filter fires on shortcode output (position = `'shortcode'`), so developer customisations apply consistently everywhere.

**Drag-drop reordering**
- A drag-handle column (☰) appears as the first column in the Archive Sections list table.
- Handles are revealed only once jQuery UI Sortable is initialised — invisible on screens where sorting is not active (e.g. when a column header sort is applied).
- Drag-drop is automatically disabled when the list is sorted by a column header (`?orderby=…`); reorder by dragging is only meaningful in the default `menu_order` view.
- Dropping a row saves the new order instantly via AJAX (`wp_ajax_kcas_reorder_sections`) — no page reload required. Each section's `menu_order` is updated to its 0-based visual position.
- Default list table sort order changed to `menu_order ASC, title ASC` (was WordPress default). This makes the drag-drop order immediately visible without any URL parameter.
- AJAX handler validates a dedicated nonce (`kcas_reorder`) and `edit_posts` capability; non-KCAS post IDs in the payload are silently skipped.

**Admin UI**
- Location grid reorganised into four labelled groups: **General** (Disabled, Blog index, Front page), **Archives** (All categories, Specific categories, Tags, Authors, Search, Date), **Singular** (Single posts, All pages, Specific pages), **Custom Post Types** (CPT archives, CPT singles — only shown when public non-built-in CPTs are registered).
- **Specific Pages picker** — scrollable, searchable checklist (`kcas_pages[]`); shown/hidden via JS when "Specific pages" is selected; mirrors the existing category picker UI.
- **Post type dropdown** (`kcas_cpt`) — shown/hidden via JS when "CPT archives" or "CPT singles" is selected; lists all public non-built-in CPTs with their singular label and slug.
- Scheduling, Devices, and User roles sections appear below Visibility in the meta box, separated by dividers, with hint text explaining default/no-restriction behaviour.
- Duplicate action copies all new meta keys (`_kcas_pages`, `_kcas_cpt`, `_kcas_date_from`, `_kcas_date_to`, `_kcas_devices`, `_kcas_roles`) to the cloned post.
- List table Location column shows hints (page titles, CPT name) for all picker-based locations.
- Preview button resolves a relevant URL for every new location type.

**Cache / uninstall**
- Five new location slugs added to `KCAS_Cache::LOCATIONS`, version-option busting, and `uninstall.php` cleanup.

---

## [1.1.1] — 2026-05-22

### Fixed

- **FSE / block themes — single post sections not appearing**: sections with the `single_post` location were silently skipped on FSE themes because the `render_block` filter only targeted `core/query` (archive templates). Extended to also target `core/post-content` so sections inject correctly on single post and page templates.
- **FSE / block themes — "After Header" on singular pages**: position was injecting before `core/post-content`, which landed the section between the featured image and the post body. Fixed by targeting the header `core/template-part` block instead — section now appears between the site header and the post title/featured image.
- **FSE / block themes — "Before Posts" on singular pages**: now also injects at the header template part level (same as After Header), so it appears before the title and featured image rather than mid-post.
- **All themes — section design breaking on every other page load**: WordPress generates dynamic layout class names (e.g. `wp-container-*-is-layout-N`) whose counter increments globally across blocks on the page. Caching the rendered HTML meant the class names in cache never matched the CSS output to `wp_footer` on the next request. Fixed by caching only the raw section data (post IDs + block markup) and always rendering blocks fresh per request, so class names and CSS are always in sync.
- **All themes — post content disappearing after sections rendered**: missing `wp_reset_postdata()` after the section rendering loop left `$GLOBALS['post']` pointing at the last `kcas_section` post; the theme then read the wrong post for its own output. Reset call restored.
- **Theme switch — stale section output**: switching the active theme left transient-cached section HTML rendered under the old theme's block styles. Cache is now busted automatically on `switch_theme`.
- **Classic themes with sidebar (e.g. ColorMag) — "After Header" inside column**: the JS repositioner ran a single pass, moving the section from inside the posts loop to `#cm-primary` but stopping there — still inside the column layout. Repositioner now loops until the section stops moving, correctly lifting it outside the columns row to full-width.

---

## [1.1.0] — 2026-05-22

### Added

**Positions**
- New **After Header** (`before_content`) position — injects section between the site header and page content area, outside the posts grid
- Theme-hook cascade for classic themes: Astra (`astra_header_after`), Genesis (`genesis_after_header`), OceanWP (`ocean_after_header`), Kadence (`kadence_after_header`), Neve (`neve_after_header_wrapper`), Storefront (`storefront_after_header`), Hestia (`hestia_after_header`), ColorMag (`colormag_before_primary_content`), Blocksy (`blocksy:header:after`), Hello Elementor (`hello_elementor_after_header`), Divi (`divi_after_header`), Enfold (`enfold_after_header`)
- `assets/js/frontend.js` — JavaScript safety net that auto-repositions `before_content` sections on unknown classic themes by detecting `article` siblings and moving the section before the posts container

**Admin features**
- Quick Edit — update Active, Position, and Visibility directly from the list table
- Bulk actions — Activate / Deactivate multiple sections at once
- Sortable columns — Active, Location, Position, Visibility column headers are all sortable
- Settings page (Archive Sections → Settings) — configure cache expiry 0–168 hours; 0 disables caching
- Activation welcome notice with a direct link to create the first section
- Friendly empty-state card in the list table when no sections exist yet

**Locations**
- Single post support — sections can target individual post pages (`is_single()`)

**i18n / developer**
- `languages/kayce-custom-archive-sections.pot` — POT translation template
- Full CPT label set: `archives`, `attributes`, `items_list`, `items_list_navigation`, `filter_items_list`, etc.
- `includes/class-kcas-settings.php` — new Settings class with `KCAS_Settings::get_cache_expiry_seconds()` helper
- `assets/css/frontend.css` — minimal, non-opinionated frontend spacing styles

### Changed

**Admin UI (meta box redesign)**
- Active field: flat checkbox → CSS toggle switch with on/off label and hint text
- Location field: radio list → two-column Dashicon card grid (9 options including Disabled)
- Position field: two inline radios → vertical segmented button group; now includes After Header as third option
- Visibility field: inline radios → vertical segmented button group (one option per row)
- Category picker: added live search input with leading search icon; list items now show post-count badges; checked items highlighted
- Preview button: full-width styled button with external-link Dashicon
- Position section hidden entirely when Location is set to Disabled

**Caching**
- `KCAS_Cache::set()` now reads expiry from `KCAS_Settings::get_cache_expiry_seconds()` if available, falling back to the hardcoded 12-hour constant
- Cache key for `single_post` location now includes the queried post ID — each post gets its own cached copy

**List table**
- Position column now shows "After header" label for `before_content` value
- Quick Edit position `<select>` includes the After Header option

### Fixed

- **Dynamic block context on singular pages**: `core/post-title`, `core/post-excerpt`, and other post-specific dynamic blocks inside sections now resolve against the viewed post/page, not the `kcas_section` post itself. Implemented via `$post` global swap + scoped `render_block_context` filter
- **Dynamic block context on archive pages**: post-specific blocks return empty string rather than showing section data; archive blocks (`core/archive-title`, `core/term-description`) are unaffected
- **FSE/block themes**: fixed duplicate section injection on archive pages that render multiple `core/query` blocks with `inherit: true` — sections now injected at most once per page load
- **Cache bust coverage**: `single_post` location was missing from `KCAS_Cache::LOCATIONS` and `uninstall.php`; busting the cache on deactivation or uninstall now correctly invalidates single-post transients
- **Frontend assets**: `frontend.css` (and now `frontend.js`) enqueued only on archive and singular pages — zero overhead on all other pages

---

## [1.0.0] — 2025-11-01

### Added

- Custom post type `kcas_section` for creating reusable archive sections
- Display sections before or after posts on: blog index, all category archives, specific category archives (with category picker), tag archives, author archives, search results, date archives
- Per-section Active / Inactive toggle
- Per-section login-state visibility: everyone / logged-in only / logged-out only
- Admin list table columns: Active, Location, Position, Visibility
- Duplicate / Clone row action with nonce and capability checks
- Preview link in the meta box — resolves the real archive URL per location type
- Transient caching with version-stamped, login-state-aware keys; targeted per-location cache busting on save
- Admin CSS and JS enqueued only on the Archive Section edit screen
- Full compatibility with classic PHP themes (`loop_start` / `loop_end` pipeline) and FSE / block themes (`render_block` filter pipeline)
- Gutenberg and Elementor compatible
- Developer filters and actions: `kcas_query_args`, `kcas_section_html`, `kcas_sections_html`, `kcas_before_sections`, `kcas_after_sections`
- `uninstall.php` — clean removal of all plugin data

---

[2.5.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.4.0...v2.5.0
[2.4.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.3.1...v2.4.0
[2.3.1]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.3.0...v2.3.1
[2.3.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.2.1...v2.3.0
[2.2.1]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.2.0...v2.2.1
[2.2.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.1.0...v2.2.0
[2.1.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v1.1.1...v2.0.0
[1.1.1]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/wpkayce/kayce-custom-archive-sections/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/wpkayce/kayce-custom-archive-sections/releases/tag/v1.0.0
