<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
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
