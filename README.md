# IMGVerse for Teme

Find a free picture without leaving Teme. IMGVerse adds two tabs to the media picker:

- **Stock photos** searches Unsplash, Pexels and Pixabay together.
- **Openverse** searches Creative Commons and public domain pictures from Flickr, iNaturalist, the New York Public Library and Rawpixel.

Narrow a search by shape, by service or collection, and on Openverse by licence. Choose a picture and it is copied into your library with its credit and licence.

## Requirements

Teme 2.8 or later (developer kit 1.30), and PHP 8.4. Teme 2.2 to 2.7 can use version 1.0.0.

## Set up

1. Enable IMGVerse in **Plugins**, as an administrator. From the command line, name one:

   ```sh
   php artisan teme:plugins:enable krafty-sprouts/imgverse --agree --as=admin@example.com
   ```

2. Add your keys in its settings. All are free.

   | Service | Where to get a key |
   |---|---|
   | Unsplash | https://unsplash.com/developers |
   | Pexels | https://www.pexels.com/api/ |
   | Pixabay | https://pixabay.com/api/docs/, when signed in |

Stock photos searches each service that has a key. A service that is slow to answer is left out of that search. Openverse needs none, and allows about 10 searches a day.

## Settings

Pictures per page, which licences Openverse may show, the caption's wording, and how files are named. By default Openverse shows only pictures that allow commercial use, and a filter never goes past that.

A licence can ask for more than credit. Check it before you publish.

## Unsplash

Unsplash’s API guidelines ask that pictures load from its own addresses. IMGVerse copies a chosen picture into your library, as Teme does with every picture, so check that this suits your agreement with Unsplash before you add a key. Use this site’s own key. IMGVerse tells Unsplash of a download each time a picture is chosen, as its guidelines ask.

## What leaves your site

The words you search for go to the services you search, from your server. Search results are kept for 24 hours in the plugin's own table, without the words. Nothing is sent to Krafty Sprouts Media.

## When Openverse blocks your server

Openverse refuses requests from some hosting networks, and a key doesn't change that. The Openverse tab then says so. Stock photos isn't affected.

Searching from the editor's browser avoids it. That is planned for Teme 5.1 ([temecms/teme#2049](https://github.com/temecms/teme/issues/2049)), and IMGVerse is to use it after that.

## Not in this version

- **Wikimedia Commons, The Met and the Smithsonian** in the Openverse tab. They are planned for the next version.

## License

GPL-2.0-or-later.
