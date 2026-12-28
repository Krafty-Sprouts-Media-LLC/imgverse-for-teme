# IMGVerse for Teme

Find a free picture without leaving Teme. IMGVerse adds two tabs to the media picker:

- **Stock photos** searches Unsplash, Pexels and Pixabay together.
- **Openverse** searches Creative Commons and public domain pictures from Flickr, iNaturalist, the New York Public Library and Rawpixel.

Choose a picture and it is copied into your library with its credit and licence.

## Requirements

Teme 2.2 or later (developer kit 1.25), and PHP 8.4.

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

Pictures per page, shape (wide, portrait, square), Openverse's collections and licences, the caption's wording, and how files are named. By default Openverse shows only pictures that allow commercial use.

A licence can ask for more than credit. Check it before you publish.

## Unsplash

Unsplash’s API guidelines ask that pictures load from its own addresses. IMGVerse copies a chosen picture into your library, as Teme does with every picture, so check that this suits your agreement with Unsplash before you add a key. Use this site’s own key. IMGVerse tells Unsplash of a download each time a picture is chosen, as its guidelines ask.

## What leaves your site

The words you search for go to the services you search, from your server. Search results are kept for 24 hours in the plugin's own table, without the words. Nothing is sent to Krafty Sprouts Media.

## Not in this version

- **Choosing a shape, licence or collection in the tab.** They are settings, for the whole site.
- **An Openverse key**, for more than about 10 searches a day.
- **Wikimedia Commons, The Met and the Smithsonian** in the Openverse tab.
- **A message when no key is saved.** Stock photos then says nothing matches.

Teme has added what these need, and they are planned for the next version.

## License

GPL-2.0-or-later.
