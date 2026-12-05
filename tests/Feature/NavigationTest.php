<?php

namespace Tests\Feature;

use App\Livewire\Library;
use App\Livewire\More;
use App\Livewire\Sermons;
use Livewire\Livewire;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    public function test_every_more_menu_item_links_to_an_existing_page(): void
    {
        $component = Livewire::test(More::class);

        foreach (collect($component->get('sections'))->flatten(1) as [$label, , , $route]) {
            $component->assertSee(route($route), false);
            $this->get(route($route))->assertOk();
        }
    }

    public function test_home_bell_links_to_notifications(): void
    {
        $this->get(route('home'))->assertSee(route('notifications'), false);
    }

    public function test_home_does_not_duplicate_bottom_navigation_shortcuts(): void
    {
        $this->get(route('home'))
            ->assertDontSee('class="card quick"')
            ->assertSee(route('events'), false)
            ->assertSee(route('sermons'), false)
            ->assertSee(route('give'), false);
    }

    public function test_back_links_are_marked_for_history_aware_navigation(): void
    {
        $this->get(route('events.show', 1))->assertSee('data-app-back', false);
        $this->get(route('sermons.series', 'faith-journey'))->assertSee('data-app-back', false);
        $this->get(route('course'))->assertSee('data-app-back', false);
        $this->get(route('prayer-requests'))->assertSee('data-app-back', false);
        $this->get(route('events'))->assertSee('data-app-back', false);
        $this->get(route('sermons'))->assertSee('data-app-back', false);
        $this->get(route('give'))->assertSee('data-app-back', false);
    }

    public function test_more_menu_links_preserve_the_menu_as_a_back_destination(): void
    {
        Livewire::test(More::class)
            ->assertSee('data-app-more-navigation', false);
    }

    public function test_home_shows_the_verse_without_the_shortcut_or_series_blocks(): void
    {
        $this->get(route('home'))
            ->assertSee('Matthew 18:20')
            ->assertDontSee('class="home-shortcuts"', false)
            ->assertDontSee('Latest Series');
    }

    public function test_the_welcome_screen_embeds_the_church_photo_in_the_page(): void
    {
        $photo = base64_encode(file_get_contents(public_path('images/splash-bg.jpg')));

        $this->get(route('splash'))->assertOk()->assertSee('data:image/jpeg;base64,'.$photo, false);
    }

    public function test_a_page_that_does_not_exist_offers_a_way_out(): void
    {
        $this->get('/events/999999')->assertNotFound()->assertSee('Go to Home')->assertSee(route('home'), false)->assertSee('Go back');
    }

    public function test_the_chosen_tab_is_remembered_when_coming_back(): void
    {
        Livewire::test(Sermons::class)->call('showTab', 'series');
        Livewire::test(Sermons::class)->assertSet('tab', 'series');

        Livewire::test(Library::class)->call('showTab', 'books');
        Livewire::test(Library::class)->assertSet('tab', 'books');
    }
}
