# IMGVerse: features, WordPress to Teme

Source read: WordPress **IMGVerse 2.3.2** by Krafty Sprouts Media, LLC.

Each feature is marked:

- **same in Teme**: behaves the same for the site owner once built.
- **different in Teme**: the same job, done another way; the cell says how.
- **can't yet**: Teme has no socket for it today; the cell names the missing socket.
- **later**: buildable after a blocking socket lands; not in this foundation.

Teme version this was written against: **1.4.x**. Foundation package: **0.1.0**.

**Blocker:** [temecms/teme#116](https://github.com/temecms/teme/issues/116) — plugins as tabs in the media picker. Without it there is nowhere for editors to search. Do not invent a custom admin React UI (plugins never draw admin HTML) or a public SPA.

## Status in 1.1.0

The tables below are the plan as written for Teme 1.4.x, before plugins could add tabs.

| WordPress feature | In 1.1.0 |
|---|---|
| U1, U3 Tab, search, more results | **Yes**: two tabs, drawn by Teme |
| P1 Openverse | **Yes**, for four collections; three more are planned |
| P3, P4 Pixabay, Pexels | **Yes**, in the Stock photos tab |
| P2 Unsplash | **Yes**, in the Stock photos tab (see DECISIONS.md, D-03) |
| P5, P6, P7 Missing-key message, orientation, licence | **Yes**, in the tab |
| I1, I6 Import, file naming | **Yes** |
| A1, A2 Attribution styles and template | **Yes**, in the caption; credit and licence always |
| S2, S4 Results per page, attribution settings | **Yes** |
| S6 Cache | **Yes**, 24 hours, fixed |
| S8 Test Openverse | **Planned**, with Openverse's key |
| U6, S3 Hide imported | **Another way**: Teme marks them “In your library” and never stores one twice |
| I2, I8 Resize, quality | **No**: Teme makes its own sizes |

## Surfaces (editor / media)

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| U1 | Media modal tab: Add Media → IMGVerse (React grid, search, import) | **can't yet** | Media-picker tab socket (#116). Core draws the media library; plugins cannot inject a tab. |
| U2 | Block editor plugin sidebar (same React app; Insert / Set featured) | **can't yet** | No Gutenberg; Teme editor panels are suggestion rails (status + suggestions), not a stock photo grid. Featured image is set through the library after import. |
| U3 | Shared React app: providers, search, Openverse source, orientation, infinite scroll | **later** | Core would draw the tab UI once #116 exists; plugin supplies search/import through contracts, not its own browser bundle in the admin. |
| U4 | REST `imgverse/v1/search` and `/import` (`upload_files`) | **different** | No plugin REST in the admin. Search via `OutboundHttp`; import via `MediaWriter::fromAddress` as the acting person. |
| U5 | Legacy AJAX search/import | **different** | Dropped; Teme has no `admin-ajax`. |
| U6 | Hide already-imported results (`GET …/imported` fingerprints) | **later** | Needs a plugin table of import fingerprints (provider + remote id / URL) once import exists. |

## Providers

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| P1 | Openverse (no API key); source filter (Flickr, Wikimedia, iNaturalist, Met, NYPL, Rawpixel, Smithsonian, all) | **later** | `http` + host `api.openverse.org`; download hosts for chosen image URLs must be listed under `hosts` or `hostsFrom`. |
| P2 | Unsplash (Access Key) | **later** | Secret setting + host `api.unsplash.com` (+ image CDN hosts for `MediaWriter`). |
| P3 | Pixabay (API key) | **later** | Secret + `pixabay.com`. |
| P4 | Pexels (API key) | **later** | Secret + `api.pexels.com`. |
| P5 | Missing-key empty state linking to settings | **later** | Settings screen from the manifest; tab UI shows has-key booleans once #116 exists. |
| P6 | Orientation filter (Any / Wide / Portrait / Square) | **later** | Provider params as in WordPress 2.3.0. |
| P7 | License filter (Openverse) | **later** | Same query params once search exists. |

## Import & media library

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| I1 | Download full/large image into the media library | **later** | `media.write` → `MediaWriter::fromAddress($url, $personId, $alt, $title)`. |
| I2 | Optional max W×H resize before WP sizes | **can't yet** / **different** | Teme generates sizes itself after store; no plugin resize door. Cap by choosing a provider size URL if available. |
| I3 | Attach to post (`post_parent`) when post ID known | **different** | Library items are not WP attachments; linking is by media ID in content / featured image. |
| I4 | Meta: `_imgv_imported`, date, original URL, provider, source, remote id | **can't yet** | No plugin meta on media items. Use the plugin's own table for fingerprints (see U6). |
| I5 | Duplicate handling (rename / skip) | **different** | Core may refuse or return an existing item; confirm behaviour when building. Management API has `allow_duplicate`; `MediaWriter` may not expose it. |
| I6 | File naming from title | **can't yet** | `MediaWriter::fromAddress` names the file from the URL (Writura W-07). |
| I7 | Default insert size (thumbnail / medium / large / full) | **different** | Insert size is the editor/library's choice after import, not a WP size slug at import time. |
| I8 | Image quality slider | **can't yet** | No plugin control of encode quality on store. |

## Attribution

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| A1 | Auto attribution from template (`{title}`, `{creator}`, `{source}`, `{license}`, …) | **different** / **can't yet** | `MediaWriter` accepts `alt` and `title` only. Management API can PATCH `caption` and `credit`; the plugin door cannot. Put attribution in `alt`/`title` where honest, or wait for a media update door. |
| A2 | Placement: caption / description / custom field | **can't yet** | No caption/credit write on `MediaWriter`; no custom media fields for plugins. |
| A3 | Link behaviour (source / creator / license) | **later** | Only if credit/caption HTML is writable. |

## Settings (WordPress `imgv_settings`)

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| S1 | Settings under Media → IMGVerse | **different** | Settings › Plugin settings › IMGVerse (manifest); optional Tools link. |
| S2 | Results per page, infinite scroll, grid columns | **later** / **different** | Defaults for the tab; grid chrome is core's once #116 exists. |
| S3 | Hide imported (default on) | **later** | Boolean setting + fingerprint table. |
| S4 | Attribution toggles and template | **later** | As far as A1–A3 allow. |
| S5 | Max download width/height | **later** | Prefer provider URL size; see I2. |
| S6 | Cache duration / strategy / Redis | **different** | Site cache or a plugin table; no Redis socket for plugins. |
| S7 | Rate limiting, timeouts, concurrent requests | **different** | `OutboundHttp` is 10s / 1 MB; rate limits in plugin code. |
| S8 | Clear cache / Test Openverse buttons | **later** | Manifest `actions` + jobs, or settings actions. |
| S9 | Import stats on settings page | **later** | Plugin area figures, or a settings notice from stored counts. |
| S10 | Uninstall clears data | **different** | `teme:plugins:remove-data` drops plugin tables; settings follow Teme's remove-data rules. |

## Performance & ops

| # | WordPress feature | Mark | In Teme |
|---|---|---|---|
| O1 | Multi-level object-cache / transient search cache | **different** | Plugin table or site `Cache` patterns other plugins use; document in DECISIONS when built. |
| O2 | Background processing for heavy imports | **later** | `jobs` capability + declared job. |
| O3 | Analytics / popular searches | **later** | Optional; off by default if kept. |

## Totals (this inventory)

| Mark | Count (approx.) |
|---|---|
| can't yet | media tab (#116), sidebar as stock UI, media meta, file naming, quality, caption/credit write, resize door |
| different | settings location, REST→doors, sizes, duplicates, cache, attach-to-post |
| later | providers, import, fingerprints, settings, jobs — all after #116 |

## What 0.1.0 ships

Empty plugin shell: enables with no capabilities, no settings, no search. Inventory and walls only.
