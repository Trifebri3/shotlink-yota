<?php

namespace Tests\Feature;

use App\Models\LinkUser;
use App\Models\ShortLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortLinkServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_short_link_redirects_and_records_click_analytics(): void
    {
        $link = ShortLink::where('slug', 'magang')->firstOrFail();
        $this->assertSame(0, $link->clicks_count);

        $resp = $this->get('/magang');
        $resp->assertRedirect('https://form.siyota.or.id/f/magang-siyota-2027?utm_campaign=magang2027');

        $this->assertSame(1, $link->fresh()->clicks_count);
        $this->assertDatabaseCount('link_clicks', 1);
    }

    public function test_service_api_creates_short_link_with_valid_token(): void
    {
        $this->postJson('/api/v1/links', ['target_url' => 'https://form.siyota.or.id/f/test'])
            ->assertStatus(401);

        $this->withHeader('X-SIYOTA-SERVICE-KEY', config('yota.service_token'))
            ->postJson('/api/v1/links', [
                'target_url' => 'https://form.siyota.or.id/f/volunteer-2027',
                'slug' => 'vol2027',
                'workspace_type' => 'campaign',
            ])
            ->assertCreated()
            ->assertJsonPath('slug', 'vol2027');
    }

    public function test_authenticated_user_can_create_and_bulk_create_links(): void
    {
        $user = LinkUser::firstOrFail();

        $this->actingAs($user)->post('/links', [
            'target_url' => 'https://siyota.or.id',
            'slug' => 'beranda-yota',
            'workspace_type' => 'organization',
        ])->assertRedirect();

        $this->assertDatabaseHas('short_links', ['slug' => 'beranda-yota']);
    }
}
