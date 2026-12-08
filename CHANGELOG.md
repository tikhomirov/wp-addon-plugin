# Changelog

All notable changes to this project are documented in this file.

## [Unreleased]

### Added

- New WP Tweaker toggle (`wptweaker_setting_49`): blocks the available translations API requests to `api.wordpress.org`. WordPress 7.0 requests that list on every login form render, so sites without external network access waited for the transport timeout on each login.

## [1.6.1] — 2026-11-16

### Changed

- Expanded PHPStan coverage (`src/` and modern `functions/` modules); legacy procedural tweaks remain excluded until typed.
- Removed deprecated `version` field from `composer.json` so `composer validate --strict` passes in CI.

### Fixed

- PHPStan and Pint fixes in backup restore, redirect rules, front output, and maintenance mode (`wp_doing_ajax()`).

## [1.6.0] — 2026-11-16

### Added

- Redirects admin: compact one-field rules, dedicated CSV import (file and textarea), comment-aware parsing, improved repeater layout.
- Database backup section in plugin settings (create, download, upload, restore) with English admin copy and localized JS.
- Configurable site status notice banner for the active theme.
- Heavier comment spam scoring: every link beyond the first (costs 1, capped at 3), an author name or email local part repeating a linked domain (`RusFiner` ↔ `rus-finer.ru`, costs 2), loan/casino/adult/pharmacy vocabulary (costs 1–2), and bulk-registered TLDs like `.fun` or `.xyz` (costs 1). Coherent promo spam that previously passed with a score of 1 now scores 7.
- Moderation hold (`antispam_hold_score`, default 2): comments scoring between the hold score and the threshold are stored unapproved instead of being published, so borderline spam can never auto-publish. Optional `antispam_hold_first_time` switcher holds every comment without author cookies.
- Automatic CodeStar Framework provisioning (`src/Core/CodeStarInstaller.php`): the settings UI now resolves `CSF` from a standalone `codestar-framework` sibling plugin or from `lib/codestar-framework/`, and downloads the pinned 2.3.1 release from GitHub into `lib/` when neither exists (throttled to once per hour, requires the `install_plugins` capability).
- One-click **Install CodeStar Framework now** button and an admin notice that reports the real download/filesystem error when provisioning fails.
- Documentation of the CodeStar Framework requirement and resolution order in `README.md` (EN and RU).

### Changed

- Admin-facing strings use English msgids in source; Russian UI comes from `languages/` (`.po`, `.mo`, `.l10n.php`).

### Fixed

- Restored the missing-framework admin notice that was lost with the `admin_notices` hook registered from the activation redirect; the notice is now registered on every admin request.
- Backup download URLs and upload error handling in settings.

## [1.5.3] — 2026-09-26

### Fixed

- Fixed DOM positioning: moved editor switcher and Markdown editor below title and subtitle fields (priority 9999 and DOM insertion before `#postdivrich`).
- Converted Markdown help reference into collapsible `<details>` element to prevent pushing post fields down.

## [1.5.2] — 2026-09-26

### Fixed

- Polished builder switcher toolbar styling with guaranteed inline rendering to prevent unstyled button rendering and browser cache issues.
- Replaced clunky SVG Markdown icon with clean official vector icon.
- Replaced default button styling with sleek modern segmented pill tabs.
- Added automatic stylesheet cache busting via `filemtime`.

## [1.5.1] — 2026-09-26

### Added

- Builder-style editor switcher tabs ("Classic Editor" / "Markdown Editor") modeled after WPBakery / YOOtheme / Divi.
- Separate post editing mode storage via `_wp_addon_editor_mode` post meta.
- Verbatim raw Markdown storage in `_markdown_content` post meta to prevent lossy re-conversions.
- Bidirectional on-demand conversion buttons and AJAX endpoint (`markdown_convert`).

### Fixed

- Fixed bug where clearing Markdown and typing HTML prevented post content from being saved.
- Fixed bug where saving HTML caused Markdown editor to falsely restore/re-convert content on next load.
- Preserved existing HTML posts without forcing automatic Markdown conversion.

## [1.5.0] — 2026-09-26

### Added

- Comment Spam module: honeypot field, client-side time trap, additive content
  scoring, optional per-IP rate limits, and pingback/trackback backlink
  verification
- Blocked attempts log with IP, reason, score, user agent, and author details;
  admin statistics with a reason breakdown, top IPs, and the last attempts
- Monthly `wp_addon_antispam_rotate` cron event that prunes the log, plus
  opportunistic pruning every 50 writes
- `CommentAntispam` module, `CommentAntispamScoringService`,
  `CommentAntispamBacklinkService`, `CommentAntispamRateLimitService`, and
  `CommentAntispamLogService`
- New `Comment Spam` settings section and assets
  `assets/js/comment-antispam.js`, `assets/css/comment-antispam.css`
- Unit tests for scoring, backlink verification, rate limits, the log store, and
  the gate itself (`CommentAntispamScoringTest`, `CommentAntispamBacklinkTest`,
  `CommentAntispamRateLimitTest`, `CommentAntispamLogServiceTest`,
  `CommentAntispamModuleTest`)
- `tests/wp-cli/comment-antispam-smoke.php`, a 79-check script for a real
  WordPress, covering the log table, cron scheduling, `comment_form()` markup,
  asset enqueue, the admin panel, and that `wp_new_comment()` writes nothing
  when the gate rejects
- Missing WordPress mocks in `tests/bootstrap.php`: `wp_parse_url`,
  `get_site_option`, `number_format_i18n`, `ARRAY_A`, `wp_safe_remote_get`,
  `wp_remote_get`, `wp_remote_retrieve_body`, `wp_remote_retrieve_response_code`

### Changed

- Spam is now rejected with a `WP_Error` and HTTP 403 instead of being stored
  as `spam`, so no moderation queue entries, emails, or cache purges are
  produced
- REST comment creation is filtered through `rest_pre_insert_comment`, which
  the comments controller uses instead of `pre_comment_approved`

### Fixed

- Rotation schedule now registers the custom `wp_addon_monthly` interval before
  scheduling, so the cron event is actually created
- REST rejections carry a `['status' => 403]` error payload, matching what
  `rest_convert_error_to_response()` expects
- The backlink pattern no longer contains a stray `\\s` in its lookahead, which
  made a host that merely starts with the site host (`rwsite.rus` for
  `rwsite.ru`) count as a valid backlink
- The honeypot is hidden with inline styles as well as CSS, so it stays invisible
  even if the stylesheet fails to load
- Comments whose type is neither `comment`, `pingback` nor `trackback` are left
  alone, and a comment already marked `spam` or `trash` by the disallowed keys
  list keeps its original status
- `CommentAntispam` builds its backlink and rate limit services on first use
  instead of in `init()`, so the gate no longer depends on the initialisation
  order

### Removed

- Kama SpamBlock (`wpackagist-plugin/kama-spamblock`) — its checks are now part
  of the Comment Spam module

## [1.4.0] — 2026-09-17

### Requirements

- **WordPress:** 6.6+ (tested up to 6.8)
- **PHP:** 8.2+ (tested on 8.2, 8.3, 8.4)

### Added

- Redirects service with exact, prefix, and regex rules; import/export
- Cookie Banner module with customizable copy and styling
- Markdown editor mode for posts and pages
- Plugin catalog UI with GitHub metadata and search
- 12 new WP Tweaker toggles (48 total)
- `sanitize_cached_catalog()` to prevent PHP warnings from stale plugin catalog transients

### Changed

- Full tweaks audit: fixed naming, removed dead setting callbacks
- Updated README with accurate system requirements and feature list
- Raised minimum PHP from 7.4 to **8.2**
- Raised minimum WordPress to **6.6**

### Fixed

- Undefined array key `name` warning on Plugins admin page when GitHub catalog cache was corrupted
- Incorrect tweak labels and orphaned callback references after settings refactor

## [1.3.6] — earlier

Previous stable release with 36 WP Tweaker toggles and core admin/SEO modules.

[1.4.0]: https://github.com/rwsite/wp-addon-plugin/compare/1.3.6...1.4.0
[1.3.6]: https://github.com/rwsite/wp-addon-plugin/releases/tag/1.3.6
