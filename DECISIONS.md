# Decisions

## D-02 Two tabs (23/12/2026)

Stock photos and Openverse. Openverse has mixed Creative Commons licences, and is
the slowest to answer, so it stays apart. Since 1.1.0 the services in a tab are asked
at the same time and get 2 seconds, inside Teme's 3 for a search.

## D-03 Unsplash is included, and its pictures are copied (23/12/2026)

Its API guidelines ask that pictures load from its own addresses, and Teme copies a
chosen picture. The plugin was first planned without it. The maintainer decided to
include it, as the WordPress version does, knowing that Unsplash could end a site's
API access. Each site uses its own key, and each chosen picture is reported to
Unsplash as a download.

## D-04 What an editor is told

A missing or refused key, a used-up limit and a picture that is gone are expected,
so the source throws `MediaSourceUnavailable` with one sentence. Anything else is
thrown as it is: Teme says the source didn't answer, and keeps a record. When
several services are searched, one that fails is left out.

## D-05 The picture is asked for again when chosen

The browser sends back only an ID. The file's address comes from the service, so
nobody can make the site fetch an address of their choosing.

## D-06 Searches are kept for 24 hours

Pixabay's rules require it. The words are kept only inside a hash.

## D-07 Filters replaced two settings (1.1.0)

Shape and collection depend on the picture being looked for, so they are chosen in
the tab. The licence setting is the site's rule: the licence filter only narrows it.

## D-01 Foundation only until media-picker tabs exist (superseded)

0.1.0 was empty because Teme had no tabs for plugins. [temecms/teme#116](https://github.com/temecms/teme/issues/116) added them.
