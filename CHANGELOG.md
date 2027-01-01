# Changelog

All notable changes to this package are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.2] - 01/01/2027

### Changed

- Ready for Teme 5. It works on earlier versions as before.

## [1.1.1] - 31/12/2026

### Changed

- When Openverse blocks a site's server, the message says so instead of suggesting to try again.

## [1.1.0] - 28/12/2026

### Added

- Filters beside the search box. Stock photos: service and shape. Openverse: collection, shape and licence.
- Messages that say what to do: which key is missing, a key the service refused, a search limit that is used up, or a picture that is gone.
- An icon.

### Changed

- Stock photos asks its services at the same time, so a search takes about as long as the slowest one.
- Pixabay is left out of a search for square pictures, which it can't do, instead of showing other shapes.
- Needs Teme 2.8 or later (developer kit 1.30).

### Removed

- The Shape and Openverse collections settings, now chosen for each search in the tab. The Openverse licences setting stays, and a search never goes past it.

## [1.0.0] - 28/12/2026

### Added

- A Stock photos tab in the media picker, which searches Unsplash, Pexels and Pixabay together.
- An Openverse tab, for Flickr, iNaturalist, the New York Public Library and Rawpixel.
- A chosen picture is stored with its title, alt text, caption, credit, licence and file name.
- Settings for keys, pictures per page, shape, Openverse's collections and licences, captions and file names.
- Searches are kept for 24 hours.

## [0.1.0] - 25/11/2026

### Added

- Foundation for the Teme port of WordPress IMGVerse: package shell and an
  inventory of the WordPress plugin's features.
