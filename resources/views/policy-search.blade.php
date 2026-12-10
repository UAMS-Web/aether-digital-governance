<div class="space-y-4">
    @if ($phrases === [])
        <p>Add a word or phrase to <code>aether-digital-governance.phrases</code> to start searching.</p>
    @else
        <form method="get" action="{{ cp_route('utilities.content-policy-search') }}">
            <label for="policy-phrase">Word or phrase</label>
            <select id="policy-phrase" name="phrase" required>
                <option value="">Select a phrase</option>
                @foreach ($phrases as $option)
                    <option value="{{ $option }}" @selected($phrase === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Search</button>
        </form>
    @endif

    @if ($error)
        <p role="alert">{{ $error }}</p>
    @elseif ($results !== null)
        @if ($results === [])
            <p>No matching published entries on this page.</p>
        @else
            <ul>
                @foreach ($results as $row)
                    <li><a href="{{ $row['url'] }}">{{ $row['title'] }}</a></li>
                @endforeach
            </ul>
        @endif
        @if ($more || $page > 1)
            <nav aria-label="Search result pages">
                @if ($page > 1)
                    <a href="{{ cp_route('utilities.content-policy-search', ['phrase' => $phrase, 'page' => $page - 1]) }}">Previous page</a>
                @endif
                @if ($more)
                    <a href="{{ cp_route('utilities.content-policy-search', ['phrase' => $phrase, 'page' => $page + 1]) }}">Next page</a>
                @endif
            </nav>
        @endif
    @endif
</div>
