# SEO Digital Marketing (seo-digitalmarketing.com)

WordPress blog on cPanel: SEO, AI search (GEO), local SEO, technical SEO and traffic-growth guides.
Theme: `wp-content/themes/twentytwentyfive` (customised "Aurora" design).

## What lives where

| Path | What it is |
|---|---|
| `wp-content/themes/twentytwentyfive/assets/css/sdm-premium.css` | Design system + animations |
| `wp-content/themes/twentytwentyfive/assets/js/sdm-app.js` | Scroll reveal, rotating hero words, counters, TOC, share, search overlay |
| `wp-content/themes/twentytwentyfive/inc/sdm-engine.php` | SEO meta, JSON-LD (BlogPosting, FAQPage, Breadcrumb), shortcodes, IndexNow, security |
| `sdm-tools/content/posts/*.html` | Post sources (JSON meta block + HTML body) |
| `sdm-tools/content/images/*.jpg` | Unique featured images (made by `generate-images.php`) |
| `sdm-tools/publish-posts.php` | Server-side publisher (posts, pages, categories, images, IndexNow) |

`sdm-tools/` is blocked from the web by its own `.htaccess`; scripts only run from the CLI.

## Deploy on cPanel (Terminal)

```bash
# 1. Go to the site's document root (addon domains usually live in ~/seo-digitalmarketing.com,
#    the main domain in ~/public_html). Check with: ls ~
cd ~/seo-digitalmarketing.com

# 2. Pull the latest code
git pull origin main

# 3. Publish new posts/pages + images and ping IndexNow (safe to run again; existing posts are skipped)
php sdm-tools/publish-posts.php
```

Options: `--update` (overwrite existing posts with the file content), `--email=you@domain.com`
(contact address on the Contact page; default `contact@seo-digitalmarketing.com`), `--no-ping`.

**Do not re-import `seo_digitalmarketing_live_database.sql` on the live site** — it replaces the whole
database and would delete every post published by the script.

## Adding a new post

1. Add `sdm-tools/content/posts/<slug>.html` (copy an existing one for the meta format).
2. Locally: `php sdm-tools/generate-images.php` (needs Windows fonts or `SDM_FONT_DIR`).
3. Commit + push, then run the 3 deploy commands above.
