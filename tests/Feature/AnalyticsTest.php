<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AnalyticsController;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Support\AnalyticsReport;
use App\Support\GoogleAnalyticsReports;
use App\Support\SpreadsheetExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    private function event(array $extra = []): array
    {
        return array_merge(['event_id' => (string) Str::uuid(), 'name' => 'page_view', 'page' => '/properties?email=private@example.com'], $extra);
    }

    public function test_consent_required_and_duplicate_events_are_ignored(): void
    {
        config(['analytics.enabled' => true]);
        $payload = ['events' => [$this->event()]];
        $this->postJson('/api/analytics/events', $payload)->assertForbidden();
        $this->postJson('/api/analytics/consent', ['accepted' => true])->assertOk();
        $this->postJson('/api/analytics/events', $payload)->assertNoContent();
        $this->postJson('/api/analytics/events', $payload)->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 1);
        $this->assertDatabaseHas('analytics_events', ['page' => '/properties']);
        $this->deleteJson('/api/analytics/data')->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_bot_admin_and_false_conversions_are_rejected(): void
    {
        config(['analytics.enabled' => true]);
        $this->withSession(['analytics_consent' => true])->postJson('/api/analytics/events', ['events' => [$this->event(['name' => 'generate_lead'])]])->assertUnprocessable();
        $this->withHeader('User-Agent', 'Googlebot')->postJson('/api/analytics/events', ['events' => [$this->event()]])->assertForbidden();
        $this->actingAs(User::where('is_admin', true)->first())->postJson('/api/analytics/events', ['events' => [$this->event()]])->assertForbidden();
    }

    public function test_location_filters_and_recommendations_use_real_active_records(): void
    {
        config(['analytics.location_enabled' => true, 'analytics.recommendations_enabled' => true]);
        $p = Property::where('is_active', true)->first();
        $p->update(['sector' => 'Test sector', 'latitude' => 28.6, 'longitude' => 77.2]);
        $this->getJson('/api/properties/filter?sector=Test%20sector')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/properties/nearby?latitude=28.6&longitude=77.2')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/properties/nearby?latitude=100&longitude=77')->assertUnprocessable();
        $this->getJson('/api/properties/recommended?city='.$p->city->slug)->assertOk()->assertJsonCount(8, 'data');
    }

    public function test_reports_require_permission_and_export_requires_extra_permission(): void
    {
        $this->getJson('/api/admin/analytics/overview')->assertUnauthorized();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true, 'is_admin' => false, 'permissions' => []]);
        $this->actingAs($staff)->getJson('/api/admin/analytics/overview')->assertForbidden();
        $staff->update(['permissions' => ['analytics']]);
        $this->actingAs($staff)->getJson('/api/admin/analytics/overview')->assertOk()->assertJsonPath('kpis.sessions', 0);
        $this->getJson('/api/admin/analytics/export?report=overview')->assertForbidden();
        $this->get('/admin/analytics/settings')->assertForbidden();
        $admin = User::where('is_admin', true)->first();
        $this->actingAs($admin);
        foreach (AnalyticsController::SECTIONS as $section) {
            $this->get('/admin/analytics/'.$section)->assertOk();
        }
        $this->get('/api/admin/analytics/export?report=properties')->assertOk()->assertDownload('analytics-properties.csv');
        $this->getJson('/api/admin/analytics/overview?from=2026-12-29&to=2026-01-01')->assertUnprocessable();
        $this->getJson('/api/admin/analytics/google/ga4')->assertStatus(503);
    }

    public function test_lead_attribution_is_confirmed_and_deduplicated(): void
    {
        config(['analytics.enabled' => true]);
        $p = Property::first();
        $this->withSession(['analytics_consent' => true]);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/analytics/events', ['events' => [$this->event(['name' => 'whatsapp_click', 'property_id' => $p->id])]])->assertNoContent();
        }
        $lead = ['name' => 'Test Visitor', 'phone' => '9000012345', 'email' => 'test@example.test', 'property_id' => $p->id];
        $this->postJson('/inquiries', $lead)->assertOk();
        $this->postJson('/inquiries', $lead)->assertOk();
        $this->assertSame(1, Inquiry::where('phone', '9000012345')->count());
        $this->assertDatabaseCount('analytics_lead_attribution', 1);
        $this->assertDatabaseHas('analytics_lead_attribution', ['score' => 40]);
        $this->postJson('/api/analytics/consent', ['accepted' => false])->assertOk();
        $this->postJson('/api/analytics/events', ['events' => [$this->event()]])->assertForbidden();
    }

    public function test_retention_leaves_crm_and_current_sessions_intact(): void
    {
        config(['analytics.enabled' => true]);
        $this->withSession(['analytics_consent' => true])->postJson('/api/analytics/events', ['events' => [$this->event()]])->assertNoContent();
        DB::table('analytics_sessions')->update(['last_activity_at' => now()->subDays(100)]);
        $before = Inquiry::count();
        $this->artisan('analytics:prune --dry-run')->assertSuccessful();
        $this->assertDatabaseCount('analytics_sessions', 1);
        $this->artisan('analytics:prune')->assertSuccessful();
        $this->assertDatabaseCount('analytics_sessions', 0);
        $this->assertDatabaseCount('analytics_events', 0);
        $this->assertSame($before, Inquiry::count());
    }

    public function test_settings_and_public_privacy_render_without_secrets(): void
    {
        config(['analytics.enabled' => true, 'analytics.location_enabled' => true, 'analytics.google_credentials' => 'private-service-account-path']);
        $this->get('/')->assertOk()->assertSee('rnr-analytics-config')->assertDontSee('private-service-account-path');
        $this->get('/analytics-privacy')->assertOk();
        $this->actingAs(User::where('is_admin', true)->first())->put('/admin/analytics/settings', [
            'enabled' => 1, 'location_enabled' => 1, 'recommendations_enabled' => 1, 'clarity_enabled' => 0, 'retention_days' => 60, 'ga4_id' => 'G-TEST1234',
        ])->assertRedirect();
        $this->assertDatabaseHas('analytics_settings', ['key' => 'retention_days', 'value' => '60']);
    }

    public function test_xlsx_export_uses_literal_cells_and_valid_xml(): void
    {
        $path = SpreadsheetExport::create([(object) ['name' => '=HYPERLINK("https://example.test")', 'count' => 3]]);
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertNotFalse(simplexml_load_string($xml));
            $this->assertStringNotContainsString('<f>', $xml);
            $this->assertStringContainsString('inlineStr', $xml);
            $zip->close();
        } finally {
            unlink($path);
        }
    }

    public function test_google_reports_use_official_endpoint_and_dimension_validation(): void
    {
        config(['analytics.ga4_property_id' => '123456']);
        $this->app->instance(GoogleAnalyticsReports::class, new class extends GoogleAnalyticsReports
        {
            protected function token(): string
            {
                return 'test-only-token';
            }
        });
        Http::preventStrayRequests();
        Http::fake(['https://analyticsdata.googleapis.com/*' => Http::response(['rows' => []])]);
        $this->actingAs(User::where('is_admin', true)->first())->getJson('/api/admin/analytics/google/ga4?dimension=country')->assertOk()->assertJsonPath('rows', []);
        Http::assertSent(fn ($r) => $r->url() === 'https://analyticsdata.googleapis.com/v1beta/properties/123456:runReport' && $r['dimensions'][0]['name'] === 'country');
        $this->getJson('/api/admin/analytics/google/ga4?dimension=customer_email')->assertUnprocessable();
        $this->getJson('/api/admin/analytics/google/inspection?url=https://unrelated.test/private')->assertUnprocessable();
    }

    public function test_heartbeat_is_bounded_and_does_not_double_count(): void
    {
        config(['analytics.enabled' => true]);
        $this->withSession(['analytics_consent' => true])->postJson('/api/analytics/events', ['events' => [$this->event()]])->assertNoContent();
        $this->travel(30)->seconds();
        $this->postJson('/api/analytics/heartbeat', ['page' => '/properties'])->assertNoContent();
        $this->postJson('/api/analytics/heartbeat', ['page' => '/properties'])->assertNoContent();
        $this->assertSame(30, (int) DB::table('analytics_sessions')->value('engagement_seconds'));
        $this->travelBack();
    }

    public function test_sequential_journey_and_property_engagement_are_measured(): void
    {
        config(['analytics.enabled' => true]);
        $p = Property::first();
        $this->withSession(['analytics_consent' => true]);
        foreach (['page_view', 'property_search', 'property_view', 'call_click'] as $name) {
            $this->postJson('/api/analytics/events', ['events' => [$this->event(['name' => $name, 'property_id' => $p->id])]])->assertNoContent();
            $this->travel(1)->seconds();
        }
        $this->travel(30)->seconds();
        $this->postJson('/api/analytics/heartbeat', ['page' => '/properties', 'property_id' => $p->id])->assertNoContent();
        $this->postJson('/inquiries', ['name' => 'Test', 'phone' => '9012345678', 'property_id' => $p->id])->assertOk();
        $this->assertDatabaseHas('analytics_events', ['name' => 'generate_lead', 'property_id' => $p->id]);
        $this->assertDatabaseHas('analytics_events', ['name' => 'property_view', 'engagement_seconds' => 30]);
        $funnel = AnalyticsReport::funnel(now()->startOfDay(), now()->endOfDay());
        $this->assertSame(1, $funnel[4]->value);
        $this->assertSame(0, $funnel[5]->value);
        $this->travelBack();
    }

    public function test_collection_privacy_and_listing_page_has_no_false_property_view(): void
    {
        config(['analytics.enabled' => true, 'analytics.recommendations_enabled' => true]);
        $p = Property::first();
        $this->getJson('/api/properties/collections?recent[]='.$p->id)->assertOk()->assertJsonCount(0, 'Recently Viewed Properties');
        $this->withSession(['analytics_consent' => true])->getJson('/api/properties/collections?recent[]='.$p->id)->assertOk()->assertJsonCount(1, 'Recently Viewed Properties');
        $this->get('/properties')->assertOk()->assertSee('"propertyId":null', false);
    }

    public function test_anti_spam_blocks_html_urls_and_honeypot_in_inquiries_and_renders_crm_score(): void
    {
        // Reject raw HTML / scam links in Full Name & Message / Specific Project
        $this->postJson('/inquiries', [
            'name' => '* * * <a href="https://myxa.cc/">SCAM SERVICE 24/7</a> * * *',
            'phone' => '9029270862',
            'message' => 'Test inquiry',
        ])->assertUnprocessable();

        $this->postJson('/inquiries', [
            'name' => 'Brian WRIGHT Eng.',
            'phone' => '7209248652',
            'message' => 'You can order this report at https://wexxstudio.com',
        ])->assertUnprocessable();

        // Reject honeypot bot traps
        $this->postJson('/inquiries', [
            'name' => 'Bot Tester',
            'phone' => '9876543210',
            '_hp_website' => 'https://spam-bot.invalid',
        ])->assertUnprocessable();

        $this->postJson('/subscribe', [
            'email' => 'bot@example.com',
            '_hp_website' => 'https://spam-bot.invalid',
        ])->assertUnprocessable();

        $this->assertSame(0, Inquiry::where('phone', '9029270862')->count());

        // Legitimate buyer inquiry saves cleanly, displays lead score & assignee selector in Admin CRM
        config(['analytics.enabled' => true]);
        $p = Property::first();
        $this->withSession(['analytics_consent' => true]);
        $this->postJson('/api/analytics/events', ['events' => [$this->event(['name' => 'property_view', 'property_id' => $p->id])]])->assertNoContent();
        $this->postJson('/inquiries', [
            'name' => 'Priya Sharma',
            'phone' => '+91 98111 22334',
            'email' => 'priya.buyer@example.com',
            'city' => 'Gurugram',
            'message' => 'Interested in 3 BHK floor plan for Elan Sector 67',
            'property_id' => $p->id,
        ])->assertOk()->assertJsonPath('ok', true);

        $inq = Inquiry::where('phone', '+91 98111 22334')->firstOrFail();
        $admin = User::where('is_admin', true)->firstOrFail();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true, 'is_admin' => false, 'permissions' => ['inquiries', 'analytics']]);

        $this->actingAs($admin)->get('/admin/inquiries')
            ->assertOk()
            ->assertSee('Priya Sharma')
            ->assertSee('30/100')
            ->assertSee('assigned_user_id');

        $this->actingAs($admin)->patch("/admin/inquiries/{$inq->id}/status", [
            'status' => 'negotiation',
            'assigned_user_id' => $staff->id,
            'admin_notes' => 'Follow up scheduled',
        ])->assertRedirect();

        $this->assertSame('negotiation', $inq->fresh()->status);
        $this->assertSame($staff->id, (int) $inq->fresh()->assigned_user_id);

        // Staff with analytics permission sees nested Analytics submenu
        $this->actingAs($staff)->get('/admin/analytics/overview')
            ->assertOk()
            ->assertSee('Live Visitors')
            ->assertSee('Lead Scoring')
            ->assertSee('Export Reports');
    }

    public function test_homepage_top_nearby_slot_and_latest_city_collections(): void
    {
        config(['analytics.location_enabled' => true, 'analytics.recommendations_enabled' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="rnrNearbyTopSlot"', false)
            ->assertSee('id="rnrRecommendationsBottomSlot"', false);

        $city = \App\Models\City::where('slug', 'gurugram')->firstOrFail();
        $this->assertNotNull($city->latitude);

        $res = $this->getJson('/api/properties/collections?city=gurugram')
            ->assertOk()
            ->json();

        $this->assertArrayHasKey('Properties Near You', $res);
        $ids = array_column($res['Properties Near You'], 'id');
        $sorted = $ids;
        rsort($sorted);
        $this->assertSame($sorted, $ids);

        // Partial sector / locality filter works cleanly
        $prop = Property::where('city_id', $city->id)->where('is_active', true)->firstOrFail();
        $prop->update(['sector' => 'Sector 67 Golf Ext']);
        $this->getJson('/api/properties/filter?sector=Sector%2067')
            ->assertOk()
            ->assertJsonFragment(['id' => $prop->id]);
    }
}
