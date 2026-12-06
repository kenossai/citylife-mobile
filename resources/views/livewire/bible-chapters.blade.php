<div class="feature-page">
    <x-app-header :back="route('bible')" :kicker="$versions[0]['abbreviation'] ?? 'BIBLE'" :title="$info['title']" />

    <section class="feature-section">
        <p class="feature-footnote">Choose a chapter</p>
        <div class="bible-chapters">
            @foreach (range(1, $info['chapters']) as $chapter)
                <a href="{{ route('bible.read', [$info['id'], $chapter]) }}" wire:navigate.hover wire:key="chapter-{{ $chapter }}">{{ $chapter }}</a>
            @endforeach
        </div>
    </section>
</div>
