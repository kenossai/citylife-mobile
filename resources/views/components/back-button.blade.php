@props(['href'])

<a href="{{ $href }}" wire:navigate.hover data-app-back {{ $attributes->class(['app-back']) }} aria-label="Back">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
</a>
