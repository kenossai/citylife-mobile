<?php

namespace App\Livewire;

use App\Support\ContentApi;
use App\Support\EventData;
use App\Support\MemberSession;
use App\Support\NotificationData;
use App\Support\SermonMedia;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.main')]
class Home extends Component
{
    public string $name = 'Tommy Jason';

    public bool $isLive = true;

    public string $liveTitle = 'Sunday Service';

    public string $liveSubtitle = 'Join us in worship';

    public ?int $liveId = null;

    public ?string $liveVideo = null;

    public int $notifications = 0;

    public int $sermonCount = 0;

    /** @var array<int, array{id: int, title: string, image: ?string, video_url: ?string}> */
    public array $latestSermons = [];

    /** @var array{title: string, days: int, next: int, started: bool}|null */
    public ?array $plan = null;

    public array $events = [];

    /** @var array{text: string, reference: string} */
    public array $verse = [
        'text' => 'For where two or three gather in my name, there am I with them.',
        'reference' => 'Matthew 18:20',
    ];

    public function mount(): void
    {
        if (ContentApi::isConfigured()) {
            $this->name = MemberSession::member()['first_name'] ?? 'Friend';
        }

        $home = ContentApi::get('home');

        if ($home === null && ContentApi::isConfigured()) {
            $this->isLive = false;
        }

        if ($home !== null) {
            $live = $home['live'] ?? null;
            $this->isLive = filled($live);
            $this->liveTitle = $live['title'] ?? $this->liveTitle;
            $this->liveSubtitle = filled($live['speaker'] ?? null) ? 'with '.$live['speaker'] : $this->liveSubtitle;
            $this->liveId = isset($live['id']) ? (int) $live['id'] : null;
            $this->liveVideo = $live['video_url'] ?? null;
        }

        $verse = $home['verse'] ?? null;

        if (filled($verse['text'] ?? null) && filled($verse['reference'] ?? null)) {
            $this->verse = ['text' => $verse['text'], 'reference' => $verse['reference']];
        }

        if (ContentApi::isConfigured()) {
            $this->events = array_map(EventData::fromApi(...), array_slice($home['events'] ?? [], 0, 2));
        } else {
            $this->events = array_slice(array_values(EventData::all()), 0, 2);
        }
        $this->notifications = NotificationData::unreadCount(session('citylife.read_notifications', []));
        $this->loadSermons();
        $this->loadReadingPlan();
    }

    /**
     * Open a random sermon, the same way tapping it in a list would.
     */
    public function playSomething(): void
    {
        $playable = array_values(array_filter(ContentApi::get('sermons') ?? [], fn (array $sermon) => filled($sermon['video_url'] ?? null)));

        if ($playable === []) {
            return;
        }

        $pick = $playable[array_rand($playable)];
        $target = SermonMedia::watchTarget($pick['id'], $pick['video_url']);

        $this->redirect($target['url'], navigate: ! $target['native']);
    }

    private function loadSermons(): void
    {
        $sermons = ContentApi::get('sermons') ?? [];

        $this->sermonCount = count($sermons);
        $this->latestSermons = array_map(fn (array $sermon): array => [
            'id' => $sermon['id'],
            'title' => $sermon['title'],
            'image' => $sermon['thumbnail_url'] ?? null,
            'video_url' => $sermon['video_url'] ?? null,
        ], array_slice($sermons, 0, 6));
    }

    private function loadReadingPlan(): void
    {
        $plan = ContentApi::get('reading-plan');

        if (blank($plan['days'] ?? null)) {
            return;
        }

        $days = array_column($plan['days'], 'day');
        $completed = array_intersect(session("citylife.reading_progress.{$plan['id']}", []), $days);
        $remaining = array_values(array_diff($days, $completed));

        $this->plan = [
            'title' => $plan['title'],
            'days' => count($days),
            'next' => $remaining[0] ?? $days[0],
            'started' => $completed !== [],
        ];
    }

    public function greeting(): string
    {
        $hour = (int) now()->format('G');

        return match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    /**
     * Where the Watch button on the live card goes. On the phone a YouTube stream opens the native player, because the web screens
     * cannot embed YouTube (the app shell sends it to the browser); anywhere else it opens the sermon page, and with no playable
     * video it falls back to the sermon list.
     *
     * @return array{url: string, native: bool}
     */
    public function watchTarget(): array
    {
        $media = SermonMedia::from($this->liveVideo);

        if (! $this->liveId || ! $media) {
            return ['url' => route('sermons'), 'native' => false];
        }

        return SermonMedia::watchTarget($this->liveId, $this->liveVideo);
    }

    public function render()
    {
        return view('livewire.home', ['watch' => $this->isLive ? $this->watchTarget() : null]);
    }
}
