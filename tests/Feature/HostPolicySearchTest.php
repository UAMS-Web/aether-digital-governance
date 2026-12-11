<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\DigitalGovernance\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Role;
use Statamic\Facades\Search;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Tests\TestCase;
use UAMSWeb\Aether\DigitalGovernance\PolicySearch;
use UAMSWeb\Aether\DigitalGovernance\ServiceProvider;

/** Runs the installed add-on's utility in the host with an isolated content store and local index. */
final class HostPolicySearchTest extends TestCase
{
    public function test_only_published_matching_entries_appear_in_the_utility(): void
    {
        $directory = sys_get_temp_dir().'/policy-search-'.Str::uuid();
        $phrase = 'Old OFFICE';
        try {
            File::ensureDirectoryExists($directory.'/collections');
            Stache::store('collections')->directory($directory.'/collections');
            Stache::store('entries')->directory($directory.'/collections');
            config([
                'aether-digital-governance.phrases' => [$phrase],
                'statamic.search.drivers.local.path' => $directory.'/index',
                'statamic.search.indexes.default' => ['driver' => 'null', 'fields' => ['title'], 'searchables' => ['collection:policy_articles']],
                'queue.default' => 'sync',
            ]);
            new ServiceProvider($this->app)->bootAddon();

            $collection = Collection::make('policy_articles');
            $collection->saveQuietly();
            $entries = [
                ['Published match', ['text' => 'Call the old office today.'], true],
                ['Formatted text', ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Old '], ['type' => 'text', 'text' => 'Office', 'marks' => [['type' => 'bold']]]]], true],
                ['Bard set', ['type' => 'set', 'attrs' => ['values' => ['body' => 'old office']]], true],
                ['Hidden Bard set', ['type' => 'set', 'attrs' => ['enabled' => false, 'values' => ['body' => 'old office']]], true],
                ['Private draft', 'old office', false],
                ['Near miss', 'old main office', true],
                ['Metadata only', ['type' => 'old office'], true],
                ['Disabled text', ['enabled' => false, 'text' => 'old office'], true],
            ];
            foreach ($entries as [$title, $description, $published]) {
                Entry::make()->collection($collection)->slug(Str::slug($title))->data(['title' => $title, 'description' => $description])->published($published)->saveQuietly();
            }

            $privateCollection = Collection::make('other_articles');
            $privateCollection->saveQuietly();
            Entry::make()->collection($privateCollection)->slug('other')->data(['title' => 'Other collection', 'description' => 'old office'])->published(true)->saveQuietly();
            Entry::make()->collection($collection)->slug('seo-only')
                ->data(['title' => 'SEO only', 'seo_description' => 'old office'])->published(true)->saveQuietly();
            Search::index(PolicySearch::INDEX)->update();

            Role::path($directory.'/roles.yaml');
            Role::make()->handle('policy_reviewer')->title('Policy reviewer')
                ->addPermission(['access cp', 'access content-policy-search utility', 'view policy_articles entries', 'access default site'])->save();
            $user = User::make()->id((string) Str::uuid())->email('reviewer@example.test')->assignRole('policy_reviewer');
            $this->assertTrue($user->can('access content-policy-search utility'));
            $this->actingAs($user)->get(cp_route('utilities.content-policy-search', ['phrase' => $phrase]))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                    ->component('utilities/Show', false)
                    ->where('html', fn (string $html): bool => str_contains($html, '>Published match</a>')
                        && str_contains($html, '>Formatted text</a>')
                        && str_contains($html, '>Bard set</a>')
                        && ! str_contains($html, 'Hidden Bard set')
                        && ! str_contains($html, 'Private draft')
                        && ! str_contains($html, 'Near miss')
                        && ! str_contains($html, 'Other collection')
                        && ! str_contains($html, 'Metadata only')
                        && ! str_contains($html, 'Disabled text')
                        && ! str_contains($html, 'SEO only')));

            // The first page fills at 50. The next three authorized matches must remain reachable.
            for ($number = 1; $number <= 50; $number++) {
                Entry::make()->collection($collection)->slug('extra-'.$number)->data(['title' => 'Old office '.$number])->published(true)->saveQuietly();
            }
            Search::index(PolicySearch::INDEX)->update();

            $this->get(cp_route('utilities.content-policy-search', ['phrase' => $phrase]))->assertOk()
                ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                    ->where('html', fn (string $html): bool => substr_count($html, '<li><a ') === 50 && str_contains($html, '>Next page</a>')));
            $this->get(cp_route('utilities.content-policy-search', ['phrase' => $phrase, 'page' => 2]))->assertOk()
                ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                    ->where('html', fn (string $html): bool => substr_count($html, '<li><a ') === 3 && str_contains($html, '>Previous page</a>') && ! str_contains($html, '>Next page</a>')));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_the_utility_requires_its_own_permission(): void
    {
        $directory = sys_get_temp_dir().'/policy-search-role-'.Str::uuid();
        try {
            File::ensureDirectoryExists($directory);
            Role::path($directory.'/roles.yaml');
            Role::make()->handle('cp_reader')->title('CP reader')->addPermission('access cp')->save();
            $user = User::make()->id((string) Str::uuid())->email('reader@example.test')->assignRole('cp_reader');
            $this->assertTrue($user->can('access cp'));
            $this->assertFalse($user->can('access content-policy-search utility'));

            $this->actingAs($user)->getJson(cp_route('utilities.content-policy-search'))->assertForbidden();
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
