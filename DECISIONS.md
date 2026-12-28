# Decisions

## D-02 Two tabs (23/12/2026)

Stock photos and Openverse. One tab for everything is too slow: Teme gives a
search 3 seconds and requests go one at a time ([temecms/teme#1292](https://github.com/temecms/teme/issues/1292)). Openverse has mixed
Creative Commons licences, so it stays apart.

## D-03 Unsplash is included, and its pictures are copied (23/12/2026)

Its API guidelines ask that pictures load from its own addresses, and Teme copies a
chosen picture. The plugin was first planned without it. The maintainer decided to
include it, as the WordPress version does, knowing that Unsplash could end a site's
API access. Each site uses its own key, and each chosen picture is reported to
Unsplash as a download.

## D-04 A failed service says so; a missing key can't

When every service with a key fails, the source throws, and Teme says it didn't
answer. With no key it answers an empty page, because a source has no way to say
why ([temecms/teme#1290](https://github.com/temecms/teme/issues/1290)).

## D-05 The picture is asked for again when chosen

The browser sends back only an ID. The file's address comes from the service, so
nobody can make the site fetch an address of their choosing.

## D-06 Searches are kept for 24 hours

Pixabay's rules require it. The words are kept only inside a hash.

## D-01 Foundation only until media-picker tabs exist (superseded)

0.1.0 was empty because Teme had no tabs for plugins. [temecms/teme#116](https://github.com/temecms/teme/issues/116) added them.
