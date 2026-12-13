# JT Header/Footer

Lightweight Elementor Header & Footer templates for WordPress with per-page display conditions and 1-click starter templates. Drop-in replacement for *Lightweight Elementor Header Footer* (keeps existing `ehf_template` posts and `_ehf_*` metadata intact).

## Highlights

- **1-Click Starter Templates** (*JT Header/Footer → Vorlagen laden*): 3 Header layouts and 3 Footer layouts built with modern Elementor Flexbox Containers.
- **Standard Kit Styling:** Every starter template and the built-in `[jthf_menu]` responsive navigation shortcode pull 100% of their fonts, colours and button styles from Elementor's active Standard Kit (`__globals__` & `--e-global-*` variables).
- **Automatic Site-Settings Logo:** In every starter template, the logo is a native Elementor `image` widget linked to the home page (`home_url('/')`), pulling the logo automatically from WordPress / Elementor Site Settings. If no logo is set yet, an empty `image` widget (with no chosen image) and the home link is inserted cleanly.
- **Hardened & Fast:** Sitemap exclusion (Core, Yoast, Rank Math), 404 protection against direct anonymous browsing of raw template URLs, authenticated-only preview checks, and request-level query memoization.
