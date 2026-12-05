<?php

namespace App\Livewire;

use App\Support\ContentApi;
use App\Support\SeriesData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Component;

#[Layout('components.layouts.main')]
class Sermons extends Component
{
    public const TABS = ['all' => 'All', 'recent' => 'Recent', 'jim' => 'Rev Jim', 'series' => 'Series', 'popular' => 'Popular'];

    private const RECENT_LIMIT = 10;

    /** Remembered, so going back from a series or book returns to the tab it was opened from. */
    #[Session]
    public string $tab = 'all';

    public string $search = '';

    /** @var array<int, array{id: int, title: string, pastor: string, date: string, series: string, minutes: int, views: int, color: string}> */
    public array $sermons = [
        ['id' => 1, 'title' => 'Walking in Faith', 'pastor' => 'Pastor John Smith', 'date' => '2025-12-29', 'series' => 'Faith Journey', 'minutes' => 45, 'views' => 1240, 'color' => '#1f2937'],
        ['id' => 2, 'title' => 'The Power of Prayer', 'pastor' => 'Pastor Sarah Johnson', 'date' => '2025-12-22', 'series' => 'Prayer Life', 'minutes' => 38, 'views' => 2310, 'color' => '#9a6b5a'],
        ['id' => 3, 'title' => 'Living with Purpose', 'pastor' => 'Pastor John Smith', 'date' => '2025-12-15', 'series' => 'Faith Journey', 'minutes' => 42, 'views' => 980, 'color' => '#111827'],
        ['id' => 4, 'title' => 'Grace That Restores', 'pastor' => 'Pastor Sarah Johnson', 'date' => '2025-12-08', 'series' => 'Prayer Life', 'minutes' => 40, 'views' => 1675, 'color' => '#4b5563'],
    ];

    public bool $usesWebsite = false;

    public function mount(): void
    {
        $this->usesWebsite = ContentApi::isConfigured();

        if (! $this->usesWebsite) {
            return;
        }

        $this->sermons = array_map(fn (array $sermon): array => [
            'id' => $sermon['id'],
            'title' => $sermon['title'],
            'pastor' => $sermon['speaker'] ?: 'City Life Church',
            'date' => $sermon['preached_at'] ?? '1970-01-01',
            'series' => $sermon['series']['title'] ?? '',
            'minutes' => SeriesData::minutes($sermon['duration'] ?? null),
            'views' => $sermon['views'] ?? 0,
            'color' => $sermon['series']['color'] ?? '#292929',
            'image' => $sermon['thumbnail_url'] ?? null,
            'video_url' => $sermon['video_url'] ?? null,
        ], ContentApi::get('sermons') ?? []);
    }

    public function showTab(string $tab): void
    {
        if (array_key_exists($tab, self::TABS)) {
            $this->tab = $tab;
        }
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function results(): array
    {
        $term = mb_strtolower(trim($this->search));

        $sermons = array_filter($this->sermons, fn (array $sermon) => $term === ''
            || str_contains(mb_strtolower($sermon['title'].' '.$sermon['pastor'].' '.$sermon['series']), $term));

        $newestFirst = collect($sermons)->sortByDesc('date');

        return match ($this->tab) {
            'popular' => collect($sermons)->sortByDesc('views')->values()->all(),
            'recent' => $newestFirst->take(self::RECENT_LIMIT)->values()->all(),
            'jim' => $newestFirst->filter(self::isByRevJim(...))->values()->all(),
            default => $newestFirst->values()->all(),
        };
    }

    /**
     * Sermons imported from YouTube carry the preacher's name in the title rather than as the speaker, so both are checked.
     *
     * @param  array<string, mixed>  $sermon
     */
    private static function isByRevJim(array $sermon): bool
    {
        return preg_match('/\bjim\s+master\b/i', $sermon['title'].' | '.$sermon['pastor']) === 1;
    }

    /** @return array<int, array{name: string, slug: string, description: string, color: string, messages: array<int, array<string, mixed>>}> */
    #[Computed]
    public function seriesList(): array
    {
        $term = mb_strtolower(trim($this->search));

        return array_values(array_filter(SeriesData::all(), fn (array $series) => $term === ''
            || str_contains(mb_strtolower($series['name'].' '.$series['description']), $term)));
    }

    public function render()
    {
        return view('livewire.sermons');
    }
}
