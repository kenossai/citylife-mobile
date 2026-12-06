@props(['title', 'back', 'kicker' => null, 'subtitle' => null])

{{-- The one header for screens without a hero picture. Anything in the slot (a search box, say) sits under the title. --}}
<header {{ $attributes->class(['app-header']) }}>
    <div class="app-header-row">
        <x-back-button :href="$back" />
        <div class="app-header-titles">
            @if ($kicker)<span class="app-header-kicker">{{ $kicker }}</span>@endif
            <h1>{{ $title }}</h1>
        </div>
    </div>
    @if ($subtitle)<p class="app-header-subtitle">{{ $subtitle }}</p>@endif
    {{ $slot }}
</header>
