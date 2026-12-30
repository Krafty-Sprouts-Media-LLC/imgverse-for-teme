# FINDINGS

Walls and handbook gaps hit while planning the IMGVerse port. Marks: **wall** =
Teme has no socket; **doc** = handbook unclear or wrong.

## Checked against Teme 2.2.0 (23/12/2026)

[temecms/teme#116](https://github.com/temecms/teme/issues/116) is closed: plugins can add tabs to the media picker
(`contributes.mediaSources`, since 1.20.0), and an import keeps caption, credit,
licence and file name. That settles findings 1, 2, 3 and 5 below; the sections
under this one are kept as they were written for 1.4.x.

**All of these were fixed by Teme 4.9.13 (seen 28/12/2026).** 1.1.0 uses
1289, 1290, 1291 and 1292. The next version is to use 1295, 1296 and 1316. As filed:

| Issue | Kind | Finding | Until it's fixed |
|---|---|---|---|
| [temecms/teme#1289](https://github.com/temecms/teme/issues/1289) | wall | A source's search gets only words and a page: no filters in the tab. | Orientation, source and licence are defaults in settings. |
| [temecms/teme#1290](https://github.com/temecms/teme/issues/1290) | wall | A source can't say why it has no results, such as a missing key or a reached limit. | Return an empty page; explain keys in settings. |
| [temecms/teme#1291](https://github.com/temecms/teme/issues/1291) | wall | A stored file can't be tied to the item it came from, and the same item can be stored twice. | "Hide imported" is left out. |
| [temecms/teme#1292](https://github.com/temecms/teme/issues/1292) | wall | Outbound requests go one at a time, within 3 seconds for a whole search. | Keep the services asked in one search few; cache results. |
| [temecms/teme#1293](https://github.com/temecms/teme/issues/1293) | doc | `code-standards.md` says a plugin's `lang` folder isn't loaded; it is. | Ship `lang` files as the rules page says. |
| [temecms/teme#1295](https://github.com/temecms/teme/issues/1295) | wall | Teme's picture downloads don't name the client, so Wikimedia Commons answers 403. | Wikimedia is left out of the Openverse sources. |
| [temecms/teme#1296](https://github.com/temecms/teme/issues/1296) | wall | A picture's address that redirects isn't followed, even to an agreed host, so The Met's fail. | The Met is left out of the Openverse sources. |
| [temecms/teme#1316](https://github.com/temecms/teme/issues/1316) | bug | A constructor can't ask for `PluginSecretStore`, though the handbook says so. | No Openverse key: about 10 searches a day. The code waits in `docs/waiting/openverse-key`. |

Found in use on a live site (28/12/2026), still open:

| Issue | Finding | Until it's fixed |
|---|---|---|
| [temecms/teme#1935](https://github.com/temecms/teme/issues/1935) | Reaching the end of the grid doesn't load more; it waits for a click. | Teme's button. |
| [temecms/teme#1936](https://github.com/temecms/teme/issues/1936) | Search words don't carry over between the picker's tabs. | Typed again. |
| [temecms/teme#1937](https://github.com/temecms/teme/issues/1937) | A search has 3 seconds; the same Openverse search took 2.7 and 3.0. | Openverse fails when it is slow, and Teme says so. Closed in 4.12.3. |
| [temecms/teme#2049](https://github.com/temecms/teme/issues/2049) | Openverse's Cloudflare guard refuses some hosting networks, seen on a live site. Others report it with verified keys too (WordPress/openverse#5956), so a key isn't a fix. | The tab says the server is blocked. |
| [temecms/teme#1938](https://github.com/temecms/teme/issues/1938) | A picture's file name, title, alt text and caption can't be changed before it is used, as they can in the WordPress version. | The file is named from the picture's title. |

Not Teme's: Openverse without a key allows 10 searches a day per address (seen in
its rate-limit headers), so a registered key is needed in practice.

## Blocking

| # | Kind | Finding | Expected | Did instead |
|---|---|---|---|---|
| 1 | wall | **No media-picker tab for plugins.** WordPress IMGVerse is a tab in the media modal plus an editor sidebar. Teme's media library has no extension point for a stock-photo source. | A declared tab: search UI drawn by core, import through `MediaWriter`. | Foundation only (0.1.0). Tracked as [temecms/teme#116](https://github.com/temecms/teme/issues/116) (*Plugins: sources as tabs in the media picker*, `when/later`). |
| 2 | wall | **Plugins never draw HTML in the admin.** A plugin area is figures, charts, tables and forms that core draws — not a photo grid. Editor panels are suggestion rails, not media browsers. | Custom React search UI as on WordPress. | Do not build a public SPA or inject admin scripts. Wait for #116. |

## Import door (after #116)

| # | Kind | Finding | Expected | Did instead |
|---|---|---|---|---|
| 3 | wall | **`MediaWriter::fromAddress` takes only `alt` and `title`.** WordPress stores caption, credit, license and provider meta. The management API can PATCH `caption` and `credit`; the plugin contract cannot. | Write attribution into caption/credit (and plugin media meta). | Plan: put the best short credit in `title`/`alt` where honest; keep provider fingerprints in a plugin table. File a separate enhancement if caption/credit on `MediaWriter` is needed. |
| 4 | wall | **No plugin meta on media items.** WordPress `_imgv_*` attachment meta has no counterpart. | Per-media keys for provider, remote id, original URL. | Own table for import fingerprints (hide-imported). |
| 5 | wall | **No filename argument on `MediaWriter::fromAddress`.** WordPress can name files from the image title. | Optional filename. | Accept URL-derived names (same as Writura W-07). |
| 6 | doc | **Download hosts vs API hosts.** Search hits `api.openverse.org` / `api.unsplash.com` / …; the file URL is often another host (CDN). `MediaWriter` and `OutboundHttp` both need those hosts agreed. | Clear handbook note that import URLs' hosts must be listed. | List API and known CDN hosts in the manifest when `http` / `media.write` are added; widen if a provider returns a new host. |

## Until #116

Nothing else to build. Re-check #116 before scaffolding settings, providers or jobs.
