# krafty-sprouts/imgverse

IMGVerse for Teme: two tabs in the media picker, Stock photos (Unsplash,
Pexels and Pixabay) and Openverse. A chosen picture is stored with its credit and licence.

## Manifest

- Capabilities: `media.sources`, `http`, `jobs`. No hooks.
- Table: `imgverse_searches`. One job, every hour.

## Rules

- `requires.teme` is the developer kit's version (1.x), never Teme's own.

- **No workarounds.** Where a Teme gap limits the code, put a comment there with
  the issue's link, file it on temecms/teme, and list it in `FINDINGS.md`.
- Unsplash is included by the maintainer's decision (`DECISIONS.md`, D-03). Keep
  the report of each download, and never send its key to any host but its API.
- Every file host is named in `teme-plugin.json`. A new Openverse collection
  needs its host there and in `OpenverseApi::SOURCES`, and one real download first.

## Where things are

| Path | What |
|---|---|
| `src/ImgVerse.php` | The plugin class: tabs, jobs, the hook |
| `src/Sources/PhotoTab.php` | A tab: asks its services together within 3 seconds, mixes and keeps the answers |
| `src/Sources/Trouble.php` | The sentences an editor reads when a service refuses |
| `src/Services/` | One class per outside service: writes the request, reads the answer into `Photo` values |
| `src/Jobs/` | Clearing old searches |
| `docs/waiting/` | Finished code that waits on Teme |
| `src/SearchCache.php` | The only class that uses the database |
| `docs/superpowers/` | The design and the plan |

## Tests

They need a Teme checkout, 2.8 or later, with a test database. Never run them
against a site's own database:

```sh
vendor/bin/pest <path to this folder>/tests
```

## Read

- [Media sources](https://github.com/temecms/teme/blob/main/docs/guides/developers/plugins/media-sources.md)

The WordPress version is a separate plugin, in its own repository.
