<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;

/**
 * Render the utility view for one state of the page.
 *
 * @param  array<array-key, mixed>  $state  Values that replace the defaults of a configured page before any search.
 */
function renderPolicySearchView(array $state): string
{
    $defaults = ['phrases' => ['old office', 'legacy form'], 'phrase' => '', 'error' => null, 'results' => null, 'page' => 1, 'more' => false];

    /** @var view-string $view */
    $view = 'aether-digital-governance::policy-search';

    $html = app(ViewFactory::class)->make($view, array_merge($defaults, $state))->render();

    // A browser collapses runs of whitespace, so compare the text the way it is read.
    return (string) preg_replace('/\s+/', ' ', $html);
}

it('opens every state with a header naming the utility', function (array $state): void {
    expect(renderPolicySearchView($state))
        ->toContain('<ui-header title="Content Policy Search" icon="magnifying-glass">')
        ->toContain('Find published entries containing a configured word or phrase.');
})->with([
    'not configured' => [['phrases' => []]],
    'ready' => [[]],
    'results' => [['phrase' => 'old office', 'results' => [['title' => 'A', 'url' => '/a', 'collection' => 'Pages', 'site' => 'Main']]]],
    'no matches' => [['phrase' => 'old office', 'results' => []]],
    'index error' => [['phrase' => 'old office', 'error' => 'The index is unavailable.']],
]);

it('says what an empty configuration means and who can change it', function (): void {
    $html = renderPolicySearchView(['phrases' => []]);

    expect($html)->toContain('data-state="not-configured"')
        ->toContain('No phrases to search for yet')
        ->toContain('Ask a developer or site administrator')
        ->toContain('config/aether-digital-governance.php')
        ->toContain('aether-digital-governance.phrases')
        ->not->toContain('<form')
        ->not->toContain('role="alert"');
});

it('shows a labeled selector and a search button when phrases are configured', function (): void {
    $html = renderPolicySearchView(['phrase' => 'legacy form']);

    expect($html)->toContain('data-state="ready"')
        ->toContain('<label for="policy-phrase"')
        ->toContain('id="policy-phrase" name="phrase" required')
        ->toContain('<option value="old office" >old office</option>')
        ->toContain('<option value="legacy form" selected>legacy form</option>')
        ->toContain('<ui-button type="submit" variant="primary" text="Search">')
        ->not->toContain('data-state="results"')
        ->not->toContain('data-state="no-matches"')
        ->not->toContain('data-state="index-error"');
});

it('lists results in a table with title, collection and site and a count', function (): void {
    $html = renderPolicySearchView([
        'phrase' => 'old office',
        'results' => [
            ['title' => 'First <b>entry</b>', 'url' => '/cp/entries/1', 'collection' => 'Pages', 'site' => 'Main'],
            ['title' => 'Second entry', 'url' => '/cp/entries/2', 'collection' => 'Articles', 'site' => 'Espanol'],
        ],
    ]);

    expect($html)->toContain('data-state="results"')
        ->toContain('Results for &ldquo;old office&rdquo;')
        ->toContain('Showing 2 entries')
        ->not->toContain('on page')
        ->toContain('<th scope="col" class="py-2 pe-3 text-start font-medium">Title</th>')
        ->toContain('>Collection</th>')
        ->toContain('>Site</th>')
        ->toContain('<a href="/cp/entries/1"')
        ->toContain('First &lt;b&gt;entry&lt;/b&gt;')
        ->toContain('<td class="py-2 pe-3">Pages</td>')
        ->toContain('<td class="py-2">Espanol</td>')
        ->not->toContain('<nav');
});

it('counts a single result in the singular', function (): void {
    $html = renderPolicySearchView(['phrase' => 'old office', 'results' => [['title' => 'Only', 'url' => '/a', 'collection' => 'Pages', 'site' => 'Main']]]);

    expect($html)->toContain('Showing 1 entry');
});

it('pages through results with labeled previous and next links', function (): void {
    $row = ['title' => 'A', 'url' => '/a', 'collection' => 'Pages', 'site' => 'Main'];
    $first = renderPolicySearchView(['phrase' => 'old office', 'results' => [$row], 'page' => 1, 'more' => true]);
    $middle = renderPolicySearchView(['phrase' => 'old office', 'results' => [$row], 'page' => 2, 'more' => true]);
    $last = renderPolicySearchView(['phrase' => 'old office', 'results' => [$row], 'page' => 3, 'more' => false]);

    expect($first)->toContain('aria-label="Search result pages"')
        ->toContain('Showing 1 entry on page 1')
        ->toContain('text="Next page"')
        ->not->toContain('text="Previous page"')
        ->and($middle)->toContain('page=1')->toContain('page=3')
        ->toContain('text="Previous page"')->toContain('text="Next page"')
        ->and($last)->toContain('Showing 1 entry on page 3')
        ->toContain('text="Previous page"')
        ->not->toContain('text="Next page"');
});

it('tells the editor what to do when nothing matches', function (): void {
    $first = renderPolicySearchView(['phrase' => 'old office', 'results' => []]);
    $later = renderPolicySearchView(['phrase' => 'old office', 'results' => [], 'page' => 2]);

    expect($first)->toContain('data-state="no-matches"')
        ->toContain('No matches')
        ->toContain('in the policy index')
        ->toContain('php please search:update aether_policy')
        ->not->toContain('<nav')
        ->and($later)->toContain('on this page. Go back to the previous page')
        ->toContain('text="Previous page"')
        ->not->toContain('php please search:update');
});

it('shows an index problem as an alert, apart from the no-matches state', function (): void {
    $html = renderPolicySearchView(['phrase' => 'old office', 'error' => 'Rebuild the aether_policy index and try again.']);

    expect($html)->toContain('<ui-alert variant="error" role="alert" data-state="index-error">Rebuild the aether_policy index and try again.</ui-alert>')
        ->not->toContain('data-state="no-matches"')
        ->not->toContain('data-state="results"');
});
