<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\DigitalGovernance;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use JsonException;
use Statamic\Entries\Collection as EntryCollection;
use Statamic\Entries\Entry as StatamicEntry;
use Statamic\Facades\Entry;
use Statamic\Facades\Search;
use Statamic\Search\Comb\Index;
use Statamic\Search\IndexNotFoundException;
use Statamic\Sites\Site;

/** Builds the results for the content policy utility from its dedicated local index. */
final class PolicySearch
{
    public const string INDEX = 'aether_policy';

    /**
     * Read only the configured phrases and entries the signed-in editor may view.
     *
     * @return array{phrases: list<string>, phrase: string, error: ?string, results: ?list<array{title: string, url: string, collection: string, site: string}>, page: int, more: bool}
     */
    public function __invoke(Request $request): array
    {
        $configured = Config::array('aether-digital-governance.phrases', []);
        $phrases = array_values(array_unique(array_filter(array_map(
            fn (mixed $value): string => is_string($value) ? trim($value) : '',
            $configured,
        ), fn (string $value): bool => $value !== '')));
        $selected = $request->query->all()['phrase'] ?? null;
        $phrase = is_string($selected) && in_array($selected, $phrases, true) ? $selected : '';

        $page = max(1, $request->integer('page'));
        $state = ['phrases' => $phrases, 'phrase' => $phrase, 'error' => null, 'results' => null, 'page' => $page, 'more' => false];
        if ($phrase === '') {
            return $state;
        }

        try {
            $index = Search::index(self::INDEX);
            if (! $index instanceof Index) {
                return array_merge($state, ['error' => 'Policy search requires the local driver for the aether_policy index.']);
            }

            $json = $index->raw();
            $documents = is_string($json) ? json_decode($json, true, flags: JSON_THROW_ON_ERROR) : null;
            if (! is_array($documents)) {
                return array_merge($state, ['error' => 'The policy search index could not be read. Rebuild the aether_policy index and try again.']);
            }
        } catch (IndexNotFoundException|InvalidArgumentException|JsonException) {
            return array_merge($state, ['error' => 'The policy search index is unavailable. Run php please search:update aether_policy and try again.']);
        }

        $perPage = 50;
        $skip = ($page - 1) * $perPage;
        $rows = [];

        foreach ($documents as $reference => $fields) {
            if (! is_string($reference) || ! str_starts_with($reference, 'entry::') || ! $this->matches($fields, $phrase)) {
                continue;
            }

            $entry = Entry::find(substr($reference, strlen('entry::')));
            if (! $entry instanceof StatamicEntry || $entry->status() !== 'published' || Gate::denies('view', $entry)) {
                continue;
            }

            $title = $entry->value('title');
            $url = $entry->editUrl();
            if (! is_string($title) || ! is_string($url)) {
                continue;
            }

            if ($skip > 0) {
                $skip--;

                continue;
            }

            if (count($rows) === $perPage) {
                $state['more'] = true;
                $state['results'] = $rows;

                return $state;
            }

            /** @var EntryCollection $collection Statamic leaves the return types of `collection()` and `site()` open. */
            $collection = $entry->collection();
            /** @var Site $site */
            $site = $entry->site();
            /** @var string $collectionTitle */
            $collectionTitle = $collection->title();
            /** @var string $siteName */
            $siteName = $site->name();
            $rows[] = ['title' => $title, 'url' => $url, 'collection' => $collectionTitle, 'site' => $siteName];
        }

        $state['results'] = $rows;

        return $state;
    }

    /** Search indexed values, ignoring disabled Bard and Replicator sets and their structural keys. */
    private function matches(mixed $value, string $phrase): bool
    {
        if (is_string($value)) {
            return mb_stripos(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $phrase) !== false;
        }

        if (! is_array($value) || ($value['enabled'] ?? true) === false) {
            return false;
        }

        if (($value['type'] ?? null) === 'set' && is_array($value['attrs'] ?? null)) {
            $attributes = $value['attrs'];

            return ($attributes['enabled'] ?? true) !== false && $this->matches($attributes['values'] ?? null, $phrase);
        }

        // Bard can split a visible sentence into several inline text nodes when a word is formatted.
        if (in_array($value['type'] ?? null, ['paragraph', 'heading'], true) && is_array($value['content'] ?? null)) {
            $pieces = array_map(
                fn (mixed $node): string => is_array($node) && is_string($node['text'] ?? null) ? $node['text'] : ' ',
                $value['content'],
            );

            return mb_stripos(implode('', $pieces), $phrase) !== false;
        }

        return array_any($value, fn ($child, $key): bool => ! in_array($key, ['attrs', 'marks', 'type', 'id', 'enabled'], true) && $this->matches($child, $phrase));
    }
}
