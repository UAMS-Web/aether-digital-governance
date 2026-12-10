<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Statamic\Entries\Entry;
use Statamic\Facades\Collection;
use Statamic\Facades\Stache;
use Statamic\Stache\Stores\Store;
use UAMSWeb\Aether\DigitalGovernance\PolicySearch;

it('offers only distinct nonempty configured phrases before a search', function (): void {
    Config::set('aether-digital-governance.phrases', [' A phrase ', '', 'A phrase', '0', false, []]);

    $state = (new PolicySearch)(Request::create('/'));

    expect($state['phrases'])->toBe(['A phrase', '0'])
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

    $state = (new PolicySearch)(Request::create('/', 'GET', ['phrase' => '0']));

    expect($state['error'])->toContain('unavailable')
        ->and($state['results'])->toBeNull();
});

it('checks live publication and access for every match before paging the local index', function (): void {
    $directory = sys_get_temp_dir().'/policy-index-'.Str::uuid();
    try {
        File::ensureDirectoryExists($directory.'/collections');
        foreach (['collections', 'entries'] as $handle) {
            $store = Stache::store($handle);
            $this->assertInstanceOf(Store::class, $store);
            $store->directory($directory.'/collections');
        }
        Config::set('statamic.search.drivers.local.path', $directory);
        Config::set('aether-digital-governance.phrases', ['old office']);

        $collection = Collection::make('policy_articles');
        $collection->saveQuietly();
        $fields = ['body' => 'Old <b>office</b>'];
        $documents = ['asset::image' => $fields, 'entry::removed' => $fields];
        $expectedTitles = [];

        // Start with withheld entries so an early page limit or a missing authorization check fails.
        foreach (range(0, 56) as $number) {
            $entry = new Entry;
            $id = (string) Str::uuid();
            $entry->id($id);
            $entry->collection($collection);
            $entry->slug('article-'.$number);
            $entry->data(['title' => 'Article '.$number]);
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
            if ($number >= 6) {
                $expectedTitles[] = 'Article '.$number;
            }
        }
        Gate::before(static function (?Authenticatable $user, string $ability, array $arguments): bool {
            $entry = $arguments[0] ?? null;

            return $ability === 'view' && $entry instanceof Entry && $entry->value('title') !== 'Article 1';
        });
        File::put($directory.'/default.json', json_encode($documents, JSON_THROW_ON_ERROR));

        $search = new PolicySearch;
        $first = $search(Request::create('/', 'GET', ['phrase' => 'old office']));
        $last = $search(Request::create('/', 'GET', ['phrase' => 'old office', 'page' => 2]));

        expect($first['error'])->toBeNull()
            ->and($last['error'])->toBeNull()
            ->and($first['more'])->toBeTrue()
            ->and($last['more'])->toBeFalse()
            ->and(array_column($first['results'] ?? [], 'title'))->toBe(array_slice($expectedTitles, 0, 50))
            ->and(array_column($last['results'] ?? [], 'title'))->toBe(['Article 56']);
    } finally {
        File::deleteDirectory($directory);
    }
});
