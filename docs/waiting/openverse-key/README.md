# Set aside: Openverse's key

**Not planned any more (31/12/2026).** Openverse's block on some hosting networks refuses
requests with a key too, and a search from the editor's browser
([temecms/teme#2049](https://github.com/temecms/teme/issues/2049)) needs none.

A free key lifts Openverse's limit of about 10 searches a day. It gives an access
token that must be kept encrypted and renewed, and Teme's store for that can't be
asked for yet: [temecms/teme#1316](https://github.com/temecms/teme/issues/1316).

The issue is closed, so this can go into the next version.

These files are the finished code, never run, saved as text so Teme doesn't read
them. To bring it back:

1. Move `OpenverseToken.php.txt` to `src/` and `RefreshOpenverseToken.php.txt` to `src/Jobs/`.
2. Bring back from the other copies the parts that `src/ImgVerse.php`,
   `src/Services/OpenverseApi.php`, `teme-plugin.json` and `tests/JobsTest.php` lost.
3. Raise `requires.teme` to the version with the fix, and run the tests.
