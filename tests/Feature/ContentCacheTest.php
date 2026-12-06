<?php

namespace Tests\Feature;

use App\Support\ContentApi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContentCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.citylife.url' => 'https://site.test']);
        Http::fake(['site.test/api/v1/events' => Http::sequence()->push(['data' => ['first']])->push(['data' => ['second']])->push(['data' => ['third']])]);
    }

    public function test_an_older_copy_is_shown_at_once_and_replaced_afterwards(): void
    {
        $this->assertSame(['first'], ContentApi::get('events'));
        $this->assertFalse(ContentApi::hasPending());

        $this->travel(10)->minutes();

        $this->assertSame(['first'], ContentApi::get('events'));
        $this->assertTrue(ContentApi::hasPending());
        Http::assertSentCount(1);

        $this->get(route('app.revalidate'))->assertNoContent();

        Http::assertSentCount(2);
        $this->assertFalse(ContentApi::hasPending());
        $this->assertSame(['second'], ContentApi::get('events'));
    }

    public function test_pull_to_refresh_waits_for_the_website_instead_of_showing_the_old_copy(): void
    {
        ContentApi::get('events');

        ContentApi::refresh();

        $this->assertSame(['second'], ContentApi::get('events'));
    }

    public function test_a_change_made_in_the_app_waits_for_the_website(): void
    {
        ContentApi::get('events');

        ContentApi::forget('events');

        $this->assertSame(['second'], ContentApi::get('events'));
    }

    public function test_a_copy_more_than_a_day_old_is_not_shown_without_asking_first(): void
    {
        ContentApi::get('events');

        $this->travel(25)->hours();

        $this->assertSame(['second'], ContentApi::get('events'));
    }

    public function test_a_page_given_an_older_copy_asks_to_be_brought_up_to_date(): void
    {
        ContentApi::get('events');

        $this->get(route('app-settings'))->assertOk()->assertDontSee('data-revalidate="', false);

        $this->travel(10)->minutes();
        ContentApi::get('events');

        $this->get(route('app-settings'))->assertSee('data-revalidate="/app/revalidate"', false);
    }
}
