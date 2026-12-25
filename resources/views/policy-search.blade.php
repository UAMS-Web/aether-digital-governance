<div class="space-y-6">
    <ui-header title="Content Policy Search" icon="magnifying-glass">
        <ui-description>Find published entries containing a configured word or phrase.</ui-description>
    </ui-header>

    @if ($phrases === [])
        <ui-card-panel heading="No phrases to search for yet" data-state="not-configured">
            <ui-description>
                This tool searches for the words and phrases an administrator has configured, and none are configured.
                Ask a developer or site administrator to add them to the <code>phrases</code> list in
                <code>config/aether-digital-governance.php</code> (the <code>aether-digital-governance.phrases</code> setting),
                then rebuild the policy index.
            </ui-description>
        </ui-card-panel>
    @else
        <ui-card-panel heading="Search" data-state="ready">
            <form method="get" action="{{ cp_route('utilities.content-policy-search') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 grow">
                    <label for="policy-phrase" class="mb-1 block text-sm font-medium text-gray-800 dark:text-gray-200">Word or phrase</label>
                    <select id="policy-phrase" name="phrase" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                        <option value="">Select a phrase</option>
                        @foreach ($phrases as $option)
                            <option value="{{ $option }}" @selected($phrase === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <ui-button type="submit" variant="primary" text="Search"></ui-button>
            </form>
        </ui-card-panel>
    @endif

    @if ($error)
        <ui-alert variant="error" role="alert" data-state="index-error">{{ $error }}</ui-alert>
    @elseif ($results !== null)
        @if ($results === [])
            <ui-card-panel heading="No matches" data-state="no-matches">
                <ui-description>
                    No published entries you can view contain &ldquo;{{ $phrase }}&rdquo;
                    @if ($page > 1)
                        on this page. Go back to the previous page to see earlier matches.
                    @else
                        in the policy index. If entries changed recently, rebuild the index with <code>php please search:update aether_policy</code> and search again.
                    @endif
                </ui-description>
            </ui-card-panel>
        @else
            <ui-card-panel heading="Results for &ldquo;{{ $phrase }}&rdquo;" data-state="results">
                <p class="mb-3 text-sm text-gray-700 dark:text-gray-300" data-result-count>
                    Showing {{ count($results) }} {{ count($results) === 1 ? 'entry' : 'entries' }}
                    @if ($page > 1 || $more)
                        on page {{ $page }}
                    @endif
                </p>
                <table class="w-full text-start text-sm">
                    <caption class="sr-only">Published entries containing &ldquo;{{ $phrase }}&rdquo;</caption>
                    <thead>
                        <tr class="border-b border-gray-300 text-start dark:border-gray-700">
                            <th scope="col" class="py-2 pe-3 text-start font-medium">Title</th>
                            <th scope="col" class="py-2 pe-3 text-start font-medium">Collection</th>
                            <th scope="col" class="py-2 text-start font-medium">Site</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $row)
                            <tr class="border-b border-gray-200 dark:border-gray-800">
                                <td class="py-2 pe-3"><a href="{{ $row['url'] }}" class="font-medium text-blue-700 underline dark:text-blue-400">{{ $row['title'] }}</a></td>
                                <td class="py-2 pe-3">{{ $row['collection'] }}</td>
                                <td class="py-2">{{ $row['site'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </ui-card-panel>
        @endif
        @if ($more || $page > 1)
            <nav aria-label="Search result pages" class="flex items-center gap-3">
                @if ($page > 1)
                    <ui-button href="{{ cp_route('utilities.content-policy-search', ['phrase' => $phrase, 'page' => $page - 1]) }}" text="Previous page"></ui-button>
                @endif
                <span class="text-sm text-gray-700 dark:text-gray-300">Page {{ $page }}</span>
                @if ($more)
                    <ui-button href="{{ cp_route('utilities.content-policy-search', ['phrase' => $phrase, 'page' => $page + 1]) }}" text="Next page"></ui-button>
                @endif
            </nav>
        @endif
    @endif
</div>
