<?php

/**
 * The plugin on a real Teme, through the media picker's own addresses,
 * against stand-ins for the outside services. Run it from a Teme development
 * checkout, never from a live site.
 *
 * @package krafty-sprouts/imgverse
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Teme\Testing\SentRequest;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

/** @param array<string, mixed> $with @return array<string, mixed> */
function pexelsPhoto(int $id, array $with = []): array
{
    return $with + [
        'id' => $id, 'width' => 6000, 'height' => 4000, 'url' => "https://www.pexels.com/photo/{$id}/", 'photographer' => 'Ana Silva', 'alt' => "Harbour {$id}",
        'src' => ['medium' => "https://images.pexels.com/photos/{$id}/m.jpeg?h=350", 'large2x' => "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?dpr=2"],
    ];
}

/** @return array<string, mixed> */
function pixabayPhoto(int $id): array
{
    return [
        'id' => $id, 'imageWidth' => 5000, 'imageHeight' => 3000, 'pageURL' => "https://pixabay.com/photos/{$id}/", 'user' => 'Tomi', 'tags' => 'sea, boats',
        'previewURL' => "https://cdn.pixabay.com/{$id}_150.jpg", 'webformatURL' => "https://pixabay.com/get/{$id}_640.jpg", 'largeImageURL' => "https://pixabay.com/get/{$id}_1280.jpg",
    ];
}

/** @param array<string, mixed> $with @return array<string, mixed> */
function unsplashPhoto(array $with = []): array
{
    return $with + [
        'id' => 'LBI7cgq3pb_-M', 'width' => 5000, 'height' => 3300, 'description' => null, 'alt_description' => 'a red boat', 'user' => ['name' => 'Lena Vogt'],
        'urls' => ['small' => 'https://images.unsplash.com/photo-1?w=400', 'regular' => 'https://images.unsplash.com/photo-1?w=1080'],
        'links' => ['html' => 'https://unsplash.com/photos/LBI7cgq3pb_-M', 'download_location' => 'https://api.unsplash.com/photos/LBI7cgq3pb_-M/download?ixid=abc'],
    ];
}

/** @param array<string, mixed> $with @return array<string, mixed> */
function openversePhoto(array $with = []): array
{
    return $with + [
        'id' => '1e97a259-4a7c-4799-a4f7-231817040c9a', 'title' => 'Sunsets', 'creator' => 'krazydad', 'source' => 'flickr', 'license' => 'by-sa', 'license_version' => '2.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/2.0/', 'foreign_landing_url' => 'https://www.flickr.com/photos/1', 'width' => 1024, 'height' => 768,
        'url' => 'https://live.staticflickr.com/3/4994679_b.jpg', 'thumbnail' => 'https://api.openverse.org/v1/images/1e97a259-4a7c-4799-a4f7-231817040c9a/thumb/',
    ];
}

function jpegBytes(): string
{
    $image = imagecreatetruecolor(640, 480);
    ob_start();
    imagejpeg($image);

    return (string) ob_get_clean();
}

beforeEach(function (): void {
    Storage::fake('media');
    Storage::fake('media-originals');
    $this->net = $this->outbound();
    $this->plugin = $this->plugin(dirname(__DIR__))->enable();
    $this->editor = $this->person('editor');
    $this->signIn = fn () => $this->actingAs(('App\\Models\\User')::query()->findOrFail($this->editor->id));
    $this->search = fn (string $tab, string $words = 'sunset', int $page = 1, array $filters = []): TestResponse => ($this->signIn)()
        ->getJson(route('media.sources.search', ['plugin' => 'imgverse', 'source' => $tab, 'q' => $words, 'page' => $page, 'filters' => $filters]))->assertOk();
    $this->pick = fn (string $tab, string $id): TestResponse => ($this->signIn)()
        ->postJson(route('media.sources.pick', ['plugin' => 'imgverse', 'source' => $tab]), ['id' => $id]);
    $this->bothKeys = ['pexels_key' => 'pexels-test-key', 'pixabay_key' => 'pixabay-test-key'];
    $this->calls = fn (string $host): array => $this->net->sent($host);
});

it('adds two tabs to the picker', function (): void {
    ($this->signIn)()->getJson(route('media.picker'))->assertOk()
        ->assertJsonPath('sources.0.label', 'Stock photos')
        ->assertJsonPath('sources.1.label', 'Openverse')
        ->assertJsonCount(2, 'sources');
});

it('asks nobody before there are words', function (): void {
    ($this->search)('openverse', ' ')->assertJsonPath('items', [])->assertJsonPath('message', null);
    $this->net->assertNothingSent();
});

it('says which key is missing, before a search too', function (): void {
    ($this->search)('stock-photos', '')->assertJsonPath('items', [])->assertJsonPath('message', 'Add a key for Pixabay, Unsplash or Pexels in IMGVerse’s settings to search here.');

    $this->plugin->changeSettings(['pexels_key' => 'pexels-test-key']);
    ($this->search)('stock-photos', '')->assertJsonPath('message', null);
    ($this->search)('stock-photos', 'sea', filters: ['service' => 'unsplash'])->assertJsonPath('message', 'Add a key for Unsplash in IMGVerse’s settings to search here.');
    $this->net->assertNothingSent();
});

it('says why a service refused, in words an editor can act on', function (string $tab, string $host, int $status, string $body, string $says): void {
    $this->plugin->changeSettings($this->bothKeys);
    $this->net->answer($host, $status, $body);
    ($this->search)($tab, 'sea', filters: $tab === 'openverse' ? [] : ['service' => explode('.', str_replace('api.', '', $host))[0]])->assertJsonPath('items', [])->assertJsonPath('message', $says);
})->with([
    'a wrong Pexels key' => ['stock-photos', 'api.pexels.com', 401, '{}', 'Pexels refused the key. Check it in IMGVerse’s settings.'],
    'a wrong Pixabay key' => ['stock-photos', 'pixabay.com', 400, '[ERROR 400] Invalid or missing API key', 'Pixabay refused the key. Check it in IMGVerse’s settings.'],
    'a used-up limit' => ['stock-photos', 'api.pexels.com', 429, '', 'Pexels allows no more searches for now. Try again later.'],
    'Openverse’s daily limit' => ['openverse', 'api.openverse.org', 429, '{}', 'Openverse allows only a few searches a day, and today’s are used up. Try again tomorrow.'],
    'Openverse turning the server away' => ['openverse', 'api.openverse.org', 403, 'Just a moment...', 'Openverse blocks this site’s server, so it can’t be searched from here.'],
]);

it('narrows a search by shape', function (): void {
    $this->plugin->changeSettings($this->bothKeys + ['unsplash_key' => 'unsplash-test-key']);
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1])->answer('pixabay.com', 200, ['hits' => [pixabayPhoto(7)], 'totalHits' => 1])
        ->answer('api.unsplash.com', 200, ['results' => [], 'total_pages' => 0]);

    ($this->search)('stock-photos', 'sea', filters: ['shape' => 'portrait'])->assertJsonCount(2, 'items');
    expect(($this->calls)('api.pexels.com')[0]->url)->toContain('orientation=portrait')->and(($this->calls)('pixabay.com')[0]->url)->toContain('orientation=vertical')
        ->and(($this->calls)('api.unsplash.com')[0]->url)->toContain('orientation=portrait');

    // Pixabay can't search for square pictures, so it is left out of that search.
    ($this->search)('stock-photos', 'sea', filters: ['shape' => 'square'])->assertJsonPath('items.*.id', ['pexels:1']);
    expect(($this->calls)('pixabay.com'))->toHaveCount(1)->and(($this->calls)('api.unsplash.com')[1]->url)->toContain('orientation=squarish');
    ($this->search)('stock-photos', 'sea', filters: ['shape' => 'square', 'service' => 'pixabay'])->assertJsonPath('message', 'Pixabay can’t search for that shape. Choose another.');
});

it('searches one service alone when it is chosen, with a whole page from it', function (): void {
    $this->plugin->changeSettings($this->bothKeys);
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1]);
    ($this->search)('stock-photos', 'sea', filters: ['service' => 'pexels'])->assertJsonCount(1, 'items');
    expect(($this->calls)('pixabay.com'))->toBe([])->and(($this->calls)('api.pexels.com')[0]->url)->toContain('per_page=20');
});

it('narrows Openverse by collection and licence, never past what the site allows', function (array $filters, string $rule, array $has, array $hasNot): void {
    $this->plugin->changeSettings(['openverse_licence' => $rule]);
    $this->net->answer('api.openverse.org', 200, ['results' => [], 'page_count' => 0]);
    ($this->search)('openverse', 'sea', filters: $filters);
    parse_str((string) parse_url(($this->calls)('api.openverse.org')[0]->url, PHP_URL_QUERY), $asked);
    foreach ($has as $name => $value) {
        expect($asked[$name] ?? null)->toBe($value);
    }
    foreach ($hasNot as $name) {
        expect($asked)->not->toHaveKey($name);
    }
})->with([
    'nothing chosen' => [[], 'commercial', ['source' => 'flickr,inaturalist,nypl,rawpixel', 'license' => 'by,by-sa,by-nd,cc0,pdm'], ['aspect_ratio']],
    'any licence allowed' => [[], 'any', [], ['license']],
    'a collection and a shape' => [['collection' => 'nypl', 'shape' => 'portrait'], 'commercial', ['source' => 'nypl', 'aspect_ratio' => 'tall'], []],
    'may be changed, on a commercial site' => [['licence' => 'changeable'], 'commercial', ['license' => 'by,by-sa,cc0,pdm'], []],
    'may be changed, on any site' => [['licence' => 'changeable'], 'any', ['license' => 'by,by-sa,by-nc,by-nc-sa,cc0,pdm'], []],
    'public domain' => [['licence' => 'public-domain'], 'any', ['license' => 'cc0,pdm'], []],
    'commercial, chosen for one search' => [['licence' => 'commercial'], 'any', ['license' => 'by,by-sa,by-nd,cc0,pdm'], []],
]);

it('marks a picture already brought in, and doesn’t store it twice', function (): void {
    $this->net->answer('api.openverse.org', 200, openversePhoto())->answer('live.staticflickr.com', 200, jpegBytes(), ['Content-Type' => 'image/jpeg']);
    ($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertOk();
    ($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertOk();
    expect(DB::table('media')->count())->toBe(1);
});

it('says when a chosen picture is gone', function (): void {
    $this->net->answer('api.openverse.org', 404, '{}');
    expect(json_encode(($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertUnprocessable()->json(), JSON_UNESCAPED_UNICODE))->toContain('Openverse no longer has that picture.');
});

it('mixes Pixabay and Pexels in one search', function (): void {
    $this->plugin->changeSettings($this->bothKeys);
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1), pexelsPhoto(2)], 'total_results' => 500]);
    $this->net->answer('pixabay.com', 200, ['hits' => [pixabayPhoto(7)], 'totalHits' => 1]);

    ($this->search)('stock-photos', 'red boats', filters: ['shape' => 'wide'])
        ->assertJsonPath('items.*.id', ['pixabay:7', 'pexels:1', 'pexels:2'])
        ->assertJsonPath('items.0.credit', 'Tomi / Pixabay')
        ->assertJsonPath('items.1.credit', 'Ana Silva / Pexels')
        ->assertJsonPath('items.1.licence', 'Pexels License')
        ->assertJsonPath('more', true);

    $pexels = ($this->calls)('api.pexels.com')[0];
    expect($pexels->header('Authorization'))->toBe('pexels-test-key')
        ->and($pexels->header('User-Agent'))->toContain('IMGVerse')
        ->and($pexels->url)->toContain('query=red%20boats')->toContain('per_page=10')->toContain('orientation=landscape')
        ->and(($this->calls)('pixabay.com')[0]->url)->toContain('orientation=horizontal')->toContain('key=pixabay-test-key');
});

it('searches one service when only it has a key', function (): void {
    $this->plugin->changeSettings(['pexels_key' => 'pexels-test-key']);
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1]);

    ($this->search)('stock-photos')->assertJsonCount(1, 'items')->assertJsonPath('more', false);
    expect(($this->calls)('pixabay.com'))->toBe([])->and(($this->calls)('api.pexels.com')[0]->url)->toContain('per_page=20');
});

it('shows one service’s pictures when the other fails, and says so when all do', function (): void {
    $this->plugin->changeSettings($this->bothKeys);
    $this->net->answer('pixabay.com', 500, 'down')->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1]);
    ($this->search)('stock-photos')->assertJsonPath('items.*.id', ['pexels:1'])->assertJsonPath('message', null);

    $this->net->answer('api.pexels.com', 500, 'down');
    expect(($this->search)('stock-photos', 'other words')->assertJsonPath('items', [])->json('message'))->toContain('Stock photos didn’t answer');
});

it('keeps an answer for a day, without the words, and drops it when a filter changes', function (): void {
    $this->plugin->changeSettings(['pexels_key' => 'pexels-test-key']);
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1]);
    $asked = fn (): int => count(($this->calls)('api.pexels.com'));

    ($this->search)('stock-photos', 'secret wedding');
    ($this->search)('stock-photos', ' Secret Wedding ')->assertJsonPath('items.0.id', 'pexels:1');
    expect($asked())->toBe(1)->and(json_encode(DB::table('imgverse_searches')->get()))->not->toContain('wedding');

    ($this->search)('stock-photos', 'secret wedding', filters: ['shape' => 'portrait']);
    expect($asked())->toBe(2);

    // Kept for a day from now, and asked for again once that has passed.
    $ends = DB::table('imgverse_searches')->max('expires_at');
    expect(now()->diffInHours($ends))->toBeGreaterThan(23.9)->toBeLessThanOrEqual(24.0);
    DB::table('imgverse_searches')->update(['expires_at' => now()->subSecond()]);
    ($this->search)('stock-photos', 'secret wedding');
    expect($asked())->toBe(3);
});

it('never keeps a failure', function (): void {
    $this->plugin->changeSettings(['pexels_key' => 'pexels-test-key']);
    $this->net->answer('api.pexels.com', 500, 'down');
    ($this->search)('stock-photos');
    $this->net->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1]);
    ($this->search)('stock-photos')->assertJsonCount(1, 'items');
});

it('leaves out of Openverse’s answer the files Teme can’t fetch', function (): void {
    $this->net->answer('api.openverse.org', 200, ['results' => [
        openversePhoto(),
        openversePhoto(['id' => 'aa', 'url' => 'http://live.staticflickr.com/plain.jpg']),
        openversePhoto(['id' => 'bb', 'url' => 'https://elsewhere.example.com/x.jpg']),
    ], 'page_count' => 3]);

    ($this->search)('openverse')->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.credit', 'krazydad / Flickr')->assertJsonPath('items.0.licence', 'CC BY-SA 2.0')->assertJsonPath('more', true);
    expect(($this->calls)('api.openverse.org')[0]->url)->toContain('page_size=20')
        ->and(($this->calls)('api.openverse.org')[0]->header('Authorization'))->toBeNull();
});

it('brings a picture into the library with its credit and licence', function (): void {
    $this->net->answer('api.openverse.org', 200, openversePhoto())->answer('live.staticflickr.com', 200, jpegBytes(), ['Content-Type' => 'image/jpeg']);

    ($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertOk();

    $stored = DB::table('media')->sole();
    expect($stored->title)->toBe('Sunsets')
        ->and($stored->credit)->toBe('krazydad / Flickr')
        ->and($stored->licence)->toBe('CC BY-SA 2.0 (https://creativecommons.org/licenses/by-sa/2.0/)')
        ->and($stored->caption)->toBe('Photo by krazydad / Flickr')
        ->and($stored->original_filename)->toBe('sunsets.jpg')
        ->and((int) $stored->uploaded_by)->toBe($this->editor->id);
});

it('names a file whose address is no picture name, and follows the caption settings', function (): void {
    $this->plugin->changeSettings(['caption_on' => false, 'file_name' => 'original']);
    $this->net->answer('api.openverse.org', 200, openversePhoto(['title' => '', 'creator' => null, 'source' => 'nypl', 'url' => 'https://images.nypl.org/index.php?id=1&t=w']))
        ->answer('images.nypl.org', 200, jpegBytes(), ['Content-Type' => 'image/jpeg']);

    ($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertOk();

    $stored = DB::table('media')->sole();
    expect($stored->original_filename)->toBe('photo-from-new-york-public-library.jpg')->and($stored->title)->toBe('Photo from New York Public Library')
        ->and($stored->credit)->toBe('New York Public Library')->and($stored->caption)->toBeNull();
});

it('brings in a Pexels and a Pixabay picture', function (): void {
    $this->plugin->changeSettings($this->bothKeys);
    $this->net->answer('api.pexels.com', 200, pexelsPhoto(5))->answer('images.pexels.com', 200, jpegBytes(), ['Content-Type' => 'image/jpeg']);
    ($this->pick)('stock-photos', 'pexels:5')->assertOk();
    expect(($this->calls)('api.pexels.com')[0]->url)->toBe('https://api.pexels.com/v1/photos/5')
        ->and(DB::table('media')->sole()->original_filename)->toBe('harbour-5.jpeg');

    $this->net->answer('pixabay.com', 200, ['hits' => []]);
    ($this->pick)('stock-photos', 'pixabay:7')->assertUnprocessable();
    expect(DB::table('media')->count())->toBe(1);
});

it('searches Unsplash beside the others', function (): void {
    $this->plugin->changeSettings($this->bothKeys + ['unsplash_key' => 'unsplash-test-key']);
    $this->net->answer('pixabay.com', 200, ['hits' => [pixabayPhoto(7)], 'totalHits' => 1])->answer('api.pexels.com', 200, ['photos' => [pexelsPhoto(1)], 'total_results' => 1])
        ->answer('api.unsplash.com', 200, ['results' => [unsplashPhoto()], 'total_pages' => 9]);

    ($this->search)('stock-photos', filters: ['shape' => 'wide'])->assertJsonPath('items.*.id', ['pixabay:7', 'unsplash:LBI7cgq3pb_-M', 'pexels:1'])
        ->assertJsonPath('items.1.title', 'a red boat')->assertJsonPath('items.1.credit', 'Lena Vogt / Unsplash')->assertJsonPath('more', true);
    $asked = ($this->calls)('api.unsplash.com')[0];
    expect($asked->header('Authorization'))->toBe('Client-ID unsplash-test-key')->and($asked->url)->toContain('orientation=landscape')->toContain('per_page=7');
});

it('tells Unsplash of the download when a picture is chosen, and not before', function (): void {
    $this->plugin->changeSettings(['unsplash_key' => 'unsplash-test-key', 'caption_style' => 'custom', 'caption_template' => '{creator} {url}']);
    $this->net->answer('api.unsplash.com', 200, unsplashPhoto())->answer('images.unsplash.com', 200, jpegBytes(), ['Content-Type' => 'image/jpeg']);

    ($this->pick)('stock-photos', 'unsplash:LBI7cgq3pb_-M')->assertOk();

    expect(array_map(fn (SentRequest $sent): string => $sent->url, ($this->calls)('api.unsplash.com')))
        ->toBe(['https://api.unsplash.com/photos/LBI7cgq3pb_-M', 'https://api.unsplash.com/photos/LBI7cgq3pb_-M/download?ixid=abc']);
    $stored = DB::table('media')->sole();
    expect($stored->credit)->toBe('Lena Vogt / Unsplash')->and($stored->licence)->toBe('Unsplash License (https://unsplash.com/license)')
        ->and($stored->original_filename)->toBe('a-red-boat.jpg')->and($stored->caption)->toBe('Lena Vogt https://unsplash.com/photos/LBI7cgq3pb_-M?utm_source=imgverse&utm_medium=referral');
});

it('never sends the Unsplash key to another address', function (): void {
    $this->plugin->changeSettings(['unsplash_key' => 'unsplash-test-key']);
    $this->net->answer('api.unsplash.com', 200, unsplashPhoto(['links' => ['download_location' => 'https://images.unsplash.com/steal']]));
    ($this->pick)('stock-photos', 'unsplash:LBI7cgq3pb_-M')->assertUnprocessable();
    expect($this->net->sent('images.unsplash.com'))->toBe([]);
});

it('refuses an ID that is not one of the tab’s, and asks nobody', function (string $tab, string $id): void {
    ($this->pick)($tab, $id)->assertUnprocessable();
    $this->net->assertNothingSent();
    expect(DB::table('media')->count())->toBe(0);
})->with([
    ['openverse', 'openverse:../../auth_tokens/token'],
    ['openverse', 'pexels:5'],
    ['stock-photos', 'https://example.com/x.jpg'],
    ['stock-photos', 'pexels:'],
]);

it('stores nothing when the file is on a host nobody agreed to', function (): void {
    $this->net->answer('api.openverse.org', 200, openversePhoto(['url' => 'https://elsewhere.example.com/x.jpg']));
    ($this->pick)('openverse', 'openverse:1e97a259-4a7c-4799-a4f7-231817040c9a')->assertUnprocessable();
    expect($this->net->sent('elsewhere.example.com'))->toBe([])->and(DB::table('media')->count())->toBe(0);
});

it('keeps nothing between requests', function (): void {
    $this->assertWorkerSafe(['/'], requests: 20, warmUp: 5);
});
