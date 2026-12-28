# IMGVerse for Teme: design

Status: approved 23/12/2026; Unsplash was added by the maintainer while building. Written 23/12/2026 against Teme 2.2.0.

## What it is for

Editors find a free picture and put it in their article without leaving Teme: search in the media picker, choose, and the file lands in the library with its credit and licence. It replaces the WordPress plugin IMGVerse 2.3.2 on Teme sites.

**Goals:** reliable search and import; correct credit and licence on every picture; keys kept secret.
**Not in this version:** hiding imported pictures, filters in the tab, resizing, image quality.
**It fails if:** a picture arrives without its credit or licence, or one slow service leaves the whole tab empty.

## Approaches

| Approach | Trade-off |
|---|---|
| **Two tabs (chosen)** | One search covers the stock services; Openverse, with its mixed Creative Commons licences, stays apart |
| Four tabs | Predictable, but the search is retyped in each, and a service without a key still has a tab |
| One tab | Too slow: Teme allows 3 seconds for a search and requests go one at a time |

## Rule: no workarounds

The code does only what Teme supports. Where a Teme gap limits it, a short comment at that spot names the gap and its issue, and the issue is filed on temecms/teme.

## The tabs

**Stock photos** asks each service that has a key, in turn, and mixes the results. Before asking the next service it checks the time left; one that doesn't fit is left out of that page. The credit on each picture names the service.

**Openverse** asks Openverse alone, using the default sources, licence and orientation from settings.

Both: an empty search box asks nobody. A missing key gives an empty page (gap: temecms/teme#1290). When every service with a key fails, Teme's own “didn’t answer” sentence shows. (Changed while building: the first draft showed an empty page for failures too, which would wrongly say nothing matches.)

## Unsplash: included

Unsplash's API guidelines say "all API uses must use the hotlinked image URLs", and Teme copies a chosen picture into the library. The design first left Unsplash out for that reason. The maintainer decided to include it, as the WordPress version does. Each site uses its own key, and choosing a picture calls Unsplash's download-tracking address, which its guidelines require.

## Choosing a picture

The plugin asks the service again for that one picture by its ID, rather than trusting an address from the browser. It hands Teme the file address, title, alt text, caption, credit, licence and file name, each cut to Teme's limits. The caption follows the chosen attribution style; credit and licence are always filled in.

Sizes asked for: Unsplash `regular`, Pexels `large2x`, Pixabay `largeImageURL`, Openverse's own file.

## Settings

| Section | Settings |
|---|---|
| Keys | Unsplash access key, Pexels key, Pixabay key, Openverse client ID and client secret (all secret) |
| Search | Results per page (default 20, 10 to 40), orientation (any, wide, portrait, square) |
| Openverse | Sources (several), licence (default: commercial use allowed; or any) |
| Credit | Caption on or off; style (simple, standard, academic, custom) and template; file name from the title or the original |

## Openverse's key

**Waits on Teme** ([temecms/teme#1316](https://github.com/temecms/teme/issues/1316)): found while testing. What follows is built and kept in `docs/waiting/openverse-key`.

Without a key Openverse allows 10 searches a day per address, so a key is needed in practice. A person registers on Openverse's API, confirms by email, and pastes the client ID and secret into settings. An hourly job, and one queued when the settings are saved, exchanges them for an access token before the old one expires, and keeps it in Teme's encrypted secret store. Without a key the tab still works, within the 10 searches.

The job runs as the administrator who enabled the plugin, so the plugin is enabled by a named administrator.

## Openverse sources

One file from each source was fetched on 23/12/2026.

| Source | First version |
|---|---|
| Flickr, iNaturalist, New York Public Library, Rawpixel | Yes: the file came back directly |
| Wikimedia Commons | Waits on Teme: it refuses downloads that don't name the client ([temecms/teme#1295](https://github.com/temecms/teme/issues/1295)) |
| The Met | Waits on Teme: it redirects to another host ([temecms/teme#1296](https://github.com/temecms/teme/issues/1296)) |
| Smithsonian | Not checked yet: needs an Openverse key |

## Caching

Each service's answer to a search is kept for 24 hours in the plugin's own table, `imgverse_searches`. Pixabay requires this, and repeated searches become instant. The key is a hash, so the words typed aren't stored. An hourly job removes old rows. Failures are never cached.

## Parts

| Part | Job |
|---|---|
| `ImgVerse` | Plugin class: tabs, jobs, listens for saved settings |
| `Sources/PhotoTab` | A tab, given the services it searches |
| `Services/Unsplash`, `Services/Pexels`, `Services/Pixabay`, `Services/OpenverseApi` | Ask one service and turn its answer into `Photo` |
| `Photo`, `Credit`, `FileName` | Plain values and wording, no network |
| `SearchCache` | The only class that touches the table |
| `Jobs/RefreshOpenverseToken`, `Jobs/ClearOldSearches` | Background work |

Asks Teme for: `media.sources`, `http`, `jobs`. Requires the developer kit `^1.25` (Teme 2.2 or later). Hosts are named one by one, with no wildcards.

## Tests

Written first, with Teme's testing kit and its fake network, on a separate, empty test database, never on a site's own. They cover: each service's mapping; mixing; a missing key; a failed and a slow service; caching; the credit styles; limits on text; refused hosts; the token job; an import that stores credit and licence. Real searches are then tried on a site with its own keys.

## Not done without asking

Enabling it on a site, committing, publishing a repository and listing it in Teme's directory.
