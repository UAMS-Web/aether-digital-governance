<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use Statamic\CP\Utilities\Utility as ControlPanelUtility;
use Statamic\Entries\Collection as EntryCollection;
use Statamic\Entries\Entry;
use Statamic\Facades\Collection;
use Statamic\Facades\Stache;
use Statamic\Facades\Utility;
use Statamic\Stache\Stores\Store;
use UAMSWeb\Aether\DigitalGovernance\PolicySearch;
use UAMSWeb\Aether\DigitalGovernance\ServiceProvider;

it('offers only distinct nonempty configured phrases before a search', function (): void {
    Config::set('aether-digital-governance.phrases', [' A phrase ', '', 'A phrase', '0', false, []]);

    $state = (new PolicySearch)(Request::create('/'));

    expect($state['error'])->toBeNull()
        ->and($state['phrases'])->toBe(['A phrase', '0'])
        ->and($state['results'])->toBeNull();
});

it('does not search for unconfigured or malformed input', function (mixed $input): void {
    Config::set('aether-digital-governance.phrases', ['old office']);

    $state = (new PolicySearch)(Request::create('/', 'GET', ['phrase' => $input]));

    expect($state['phrase'])->toBe('')
        ->and($state['results'])->toBeNull();
})->with(['other', [['old office']]]);

it('reports an unavailable index rather than an empty result', function (): void {
    Config::set('aether-digital-governance.phrases', ['0']);
    Config::set('statamic.search.drivers.local.path', sys_get_temp_dir().'/'.uniqid('missing-index-', true));
    new ServiceProvider(app())->bootAddon();

    $state = (new PolicySearch)(Request::create('/', 'GET', ['phrase' => '0']));

    expect($state['error'])->toContain('unavailable')
        ->toContain('php please search:update aether_policy')
        ->and($state['results'])->toBeNull();
});

it('configures a separate local index when policy phrases are set', function (): void {
    $policyConfig = 'statamic.search.indexes.aether_policy';
    expect(Config::get($policyConfig))->toBeNull();

    $publicConfig = ['driver' => 'null', 'fields' => ['title'], 'searchables' => ['collection:pages']];
    Config::set('statamic.search.indexes.default', $publicConfig);
    Config::set('aether-digital-governance.phrases', ['old office']);
    Config::set('aether-digital-governance.search_fields', ['title', 'about']);
    new ServiceProvider(app())->bootAddon();

    expect(Config::get($policyConfig))->toBe([
        'driver' => 'local',
        'fields' => ['title', 'about'],
        'searchables' => ['collection:*'],
    ])->and(Config::get('statamic.search.indexes.default'))->toBe($publicConfig);
});

/**
 * Run a search against a private collection and index in the test's temporary directory.
 *
 * @param  Closure(string, EntryCollection): void  $check  Assertions for that index.
 */
function withPolicySearchStore(Closure $check): void
{
    $directory = sys_get_temp_dir().'/policy-index-'.Str::uuid();
    try {
        File::ensureDirectoryExists($directory.'/collections');
        foreach (['collections', 'entries'] as $handle) {
            $store = Stache::store($handle);
            Assert::assertInstanceOf(Store::class, $store);
            $store->directory($directory.'/collections');
        }
        Config::set('statamic.search.drivers.local.path', $directory);
        Config::set('aether-digital-governance.phrases', ['old office']);
        new ServiceProvider(app())->bootAddon();

        $collection = Collection::make('policy_articles');
        $collection->saveQuietly();
        $check($directory, $collection);
    } finally {
        File::deleteDirectory($directory);
    }
}

it('checks live publication and access for every match before paging the local index', function (): void {
    withPolicySearchStore(function (string $directory, EntryCollection $collection): void {
        $fields = ['body' => 'Old <b>office</b>'];
        $documents = [0 => $fields, 'entry::removed' => $fields];
        $expectedTitles = [];

        // Start with withheld entries so an early page limit or a missing authorization check fails.
        foreach (range(-1, 56) as $number) {
            $entry = new Entry;
            $id = (string) Str::uuid();
            $entry->id($id);
            $entry->collection($collection);
            $entry->slug('article-'.$number);
            $entry->data($number < 0 ? [] : ['title' => 'Article '.$number]);
            $entry->published($number !== 0);
            $entry->saveQuietly();
            $documents['entry::'.$id] = match ($number) {
                2 => ['body' => ['enabled' => false, 'text' => 'old office']],
                3 => ['body' => ['type' => 'old office']],
                4 => ['body' => 'old branch office'],
                5 => ['body' => ['type' => 'set', 'attrs' => ['enabled' => false, 'values' => $fields]]],
                6 => ['body' => ['type' => 'set', 'attrs' => ['values' => $fields]]],
                7 => ['body' => ['type' => 'paragraph', 'content' => [['text' => 'Old '], ['text' => 'office']]]],
                default => $fields,
            };
            if ($number === 6) {
                // An asset can carry the same identifier as an entry.
                $documents['asset::'.$id] = $fields;
            }
            if ($number >= 6) {
                $expectedTitles[] = 'Article '.$number;
            }
        }
        Gate::before(static function (?Authenticatable $user, string $ability, array $arguments): bool {
            $entry = $arguments[0] ?? null;

            return $ability === 'view' && $entry instanceof Entry && $entry->value('title') !== 'Article 1';
        });
        File::put($directory.'/aether_policy.json', json_encode($documents, JSON_THROW_ON_ERROR));

        $search = new PolicySearch;
        $first = $search(Request::create('/', 'GET', ['phrase' => 'old office']));
        $invalidPage = $search(Request::create('/', 'GET', ['phrase' => 'old office', 'page' => -1]));
        $last = $search(Request::create('/', 'GET', ['phrase' => 'old office', 'page' => 2]));

        expect($invalidPage)->toBe($first)
            ->and($first['page'])->toBe(1)
            ->and($first['error'])->toBeNull()
            ->and($last['error'])->toBeNull()
            ->and($first['more'])->toBeTrue()
            ->and($last['more'])->toBeFalse()
            ->and($last['results'][0]['url'] ?? null)->toBe($entry->editUrl())
            ->and($last['results'][0]['collection'] ?? null)->toBe($collection->title())
            ->and($last['results'][0]['site'] ?? null)->toBeString()->not->toBeEmpty()
            ->and(array_column($first['results'] ?? [], 'title'))->toBe(array_slice($expectedTitles, 0, 50))
            ->and(array_column($last['results'] ?? [], 'title'))->toBe(['Article 56']);
    });
});

it('registers a visible utility with setup instructions when there are no phrases', function (): void {
    Config::set('aether-digital-governance.phrases', []);
    Utility::boot();
    $utility = Utility::findBySlug('content-policy-search');
    $this->assertInstanceOf(ControlPanelUtility::class, $utility);

    expect($utility->title())->toBe('Content Policy Search')
        ->and($utility->description())->toContain('published entries')
        ->and($utility->icon())->toContain('<svg');

    $view = $utility->view();
    $this->assertIsString($view);
    $state = $utility->viewData(Request::create('/'));
    $this->assertIsArray($state);
    $views = app(ViewFactory::class);
    $this->assertTrue($views->exists($view));
    $html = $views->make($view)->with($state)->render();

    expect($html)->toContain('aether-digital-governance.phrases')
        ->and($html)->not->toContain('role="alert"');
});

it('explains when the policy index uses a different driver', function (): void {
    Config::set('aether-digital-governance.phrases', ['old office']);
    Config::set('statamic.search.indexes.aether_policy.driver', 'null');

    $state = (new PolicySearch)(Request::create('/', 'GET', ['phrase' => 'old office']));

    expect($state['error'])->toContain('local driver')
        ->and($state['results'])->toBeNull();
});

it('distinguishes an unreadable index from a valid index with no matches', function (): void {
    withPolicySearchStore(function (string $directory): void {
        $search = new PolicySearch;
        $request = Request::create('/', 'GET', ['phrase' => 'old office']);
        File::put($directory.'/aether_policy.json', 'null');
        $unreadable = $search($request);
        File::put($directory.'/aether_policy.json', '{}');
        $empty = $search($request);

        expect($unreadable['error'])->toContain('Rebuild the aether_policy index')
            ->and($unreadable['results'])->toBeNull()
            ->and($empty['error'])->toBeNull()
            ->and($empty['results'])->toBe([]);
    });
});

it('matches displayed rich text and excludes editor settings and markup', function (): void {
    withPolicySearchStore(function (string $directory, EntryCollection $collection): void {
        $visible = [
            "Editor's desk" => 'Editor&apos;s desk',
            'Contact desk' => ['type' => 'heading', 'content' => [['text' => 'Contact'], ['type' => 'hardBreak'], ['text' => 'desk']]],
            'Application form' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['text' => 'Application form']]]]],
            'Help center' => ['type' => 'text', 'attrs' => ['lang' => 'en'], 'text' => 'Help center'],
        ];
        $hidden = [
            'link attribute' => ['attrs' => ['href' => 'link attribute']],
            'mark option' => ['marks' => [['href' => 'mark option']]],
            'internal-type' => ['type' => 'internal-type'],
            'block-id' => ['id' => 'block-id'],
            'legacy-flag' => ['enabled' => 'legacy-flag'],
            'absent heading' => ['type' => 'heading', 'content' => [['text' => 'A different heading']]],
        ];
        Config::set('aether-digital-governance.phrases', array_keys($visible + $hidden));

        $entry = new Entry;
        $id = (string) Str::uuid();
        $entry->id($id);
        $entry->collection($collection);
        $entry->slug('instructions');
        $entry->data(['title' => 'Instructions']);
        $entry->published(true);
        $entry->saveQuietly();
        Gate::before(static fn (?Authenticatable $user, string $ability): bool => $ability === 'view');
        $search = new PolicySearch;

        foreach ($visible + $hidden as $phrase => $body) {
            File::put($directory.'/aether_policy.json', json_encode(['entry::'.$id => ['body' => $body]], JSON_THROW_ON_ERROR));
            $results = $search(Request::create('/', 'GET', ['phrase' => $phrase]))['results'];

            expect(array_column($results ?? [], 'title'))->toBe(array_key_exists($phrase, $visible) ? ['Instructions'] : [], $phrase);
        }
    });
});
