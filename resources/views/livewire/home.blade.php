<div class="home-page">
    <header class="verse-hero">
        <div class="verse-hero-row">
            <div class="avatar">CITY LIFE</div>
            <a href="{{ route('notifications') }}" wire:navigate.hover class="bell" aria-label="Notifications">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/></svg>
                @if ($notifications)<i>{{ $notifications }}</i>@endif
            </a>
        </div>

        <div class="verse-hero-body">
            <p class="verse-greeting">{{ $this->greeting() }}, {{ $name }}</p>
            <blockquote @class(['long' => mb_strlen($verse['text']) > 160])>{{ $verse['text'] }}</blockquote>
            <cite>{{ $verse['reference'] }}</cite>
        </div>
    </header>

    <div class="home-sheet">
        @if ($isLive)
            <section class="live">
                <div>
                    <div class="tag">LIVE NOW</div>
                    <h2>{{ $liveTitle }}</h2>
                    <p>{{ $liveSubtitle }}</p>
                </div>
                <a href="{{ $watch['url'] }}" @unless ($watch['native']) wire:navigate.hover @endunless class="watch">Watch</a>
            </section>
        @endif

        @if ($latestSermons)
            <section class="home-daily">
                <h2>Take a few minutes in the Word today ✨</h2>
                <p>Receive a fresh word from {{ $sermonCount }} City Life {{ \Illuminate\Support\Str::plural('sermon', $sermonCount) }}.</p>
                <button type="button" wire:click="playSomething">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4l13 8-13 8z"/></svg>
                    Play Me Something Good
                </button>
                <a href="{{ route('sermons') }}" wire:navigate.hover>Browse all sermons</a>
            </section>
        @endif

        <div class="home-slate">
            @if ($plan)
                <a href="{{ route('bible-reading-plan') }}" wire:navigate.hover class="home-feature">
                    <span>{{ $plan['started'] ? 'CONTINUE · DAY '.$plan['next'] : 'NEW' }}</span>
                    <div>
                        <small>{{ $plan['days'] }}-DAY PLAN</small>
                        <strong>{{ $plan['title'] }}</strong>
                    </div>
                    <i aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></i>
                </a>
            @endif

            @if ($latestSermons)
                <div class="section-head">
                    <h3>More Content</h3>
                    <a href="{{ route('sermons') }}" wire:navigate.hover>View All</a>
                </div>

                <div class="home-content-row">
                    @foreach ($latestSermons as $sermon)
                        @php($target = \App\Support\SermonMedia::watchTarget($sermon['id'], $sermon['video_url']))
                        <a href="{{ $target['url'] }}" @unless ($target['native']) wire:navigate.hover @endunless wire:key="home-sermon-{{ $sermon['id'] }}">
                            <div @if ($sermon['image']) style="background-image: url('{{ $sermon['image'] }}')" @endif></div>
                            <strong>{{ $sermon['title'] }}</strong>
                        </a>
                    @endforeach
                </div>
            @endif

        <div class="section-head">
            <h3>Upcoming Events</h3>
            <a href="{{ route('events') }}" wire:navigate.hover>View All</a>
        </div>

        @forelse ($events as $event)
            <a href="{{ route('events.show', $event['id']) }}" wire:navigate.hover class="card event">
                <div class="date"><small>{{ $event['month'] }}</small><b>{{ $event['day'] }}</b></div>
                <div>
                    <h4>{{ $event['title'] }}</h4>
                    <p>{{ $event['time'] }} &nbsp;•&nbsp; {{ $event['place'] }}</p>
                </div>
            </a>
        @empty
            <p class="home-empty">No upcoming events right now. Check back soon.</p>
        @endforelse
        </div>
    </div>
</div>
