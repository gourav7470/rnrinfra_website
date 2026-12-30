<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Property;
use App\Models\User;
use Tests\TestCase;

class RnrPortalTest extends TestCase
{
    public function test_public_pages_render_successfully(): void
    {
        $urls = [
            '/',
            '/properties',
            '/commercial',
            '/residential',
            '/studio-apartments',
            '/city/noida',
            '/city/gurugram',
            '/commercial-property-for-sale-gurgaon',
            '/residential-property-for-sale-noida',
            '/property/elan-town-centre-sector-67-gurugram',
            '/property/m3m-the-line-sector-72-noida',
            '/our-story',
            '/due-diligence-process',
            '/why-commercial-real-estate',
            '/knowledge-centre',
            '/privacy-policy',
            '/terms-and-conditions',
            '/careers',
            '/blog',
            '/contact-us',
            '/admin/login',
        ];

        foreach ($urls as $url) {
            $resp = $this->get($url);
            $resp->assertStatus(200);
        }

        // Legal shortcut redirects and content assertions
        $this->get('/privacy')->assertRedirect('/privacy-policy');
        $this->get('/terms')->assertRedirect('/terms-and-conditions');
        $this->get('/privacy-policy')->assertStatus(200)->assertSee('Privacy Policy');
        $this->get('/terms-and-conditions')->assertStatus(200)->assertSee('Terms &amp; Conditions', false);

        // Legacy redirects work cleanly
        $this->get('/sector-67-gurugram')->assertRedirect('/property/elan-town-centre-sector-67-gurugram');
        $this->get('/sector-72-noida-2')->assertRedirect('/property/m3m-the-line-sector-72-noida');

        $this->get('/')->assertStatus(200)
            ->assertSee('FIND THE BEST PROPERTIES HERE!')
            ->assertSee('Your Trusted Real Estate Partner')
            ->assertSee(route('page.privacy'), false)
            ->assertSee(route('page.terms'), false)
            ->assertDontSee('FIND VERIFIED COMMERCIAL & LUXURY PROPERTIES')
            ->assertDontSee('RERA-Verified Direct Developer Desk')
            ->assertDontSee('RERA Verified');
    }

    public function test_search_filters_and_autocomplete_api(): void
    {
        $this->get('/properties?city=noida&category=commercial')
            ->assertStatus(200)
            ->assertSee('M3M The Line Sector 72');

        $this->get('/properties?city=gurugram&builder=Elan')
            ->assertStatus(200)
            ->assertSee('Elan Town Centre');

        // Keyword + Type multi-token search
        $this->get('/properties?keyword=noida+commercial')
            ->assertStatus(200)
            ->assertSee('M3M The Line Sector 72');

        $this->get('/properties?category=commercial&keyword=retail')
            ->assertStatus(200)
            ->assertSee('Sikka Mall of Noida Sector 98');

        // Tight filter renders friendly empty-state message without unrelated alternative projects
        $this->get('/properties?city=noida&category=commercial&min_price=90000000')
            ->assertStatus(200)
            ->assertSee('No Properties Match Your Selected Filters')
            ->assertDontSee('Recommended Alternative Projects');

        $this->getJson('/api/search-suggestions?q=Elan&category=commercial')
            ->assertStatus(200)
            ->assertJsonFragment(['city' => 'Gurugram']);

        $this->getJson('/api/search-suggestions?q=commercial')
            ->assertStatus(200)
            ->assertJsonFragment(['category' => 'Commercial']);

        // Instant filter-only autocomplete (no keyword needed)
        $this->getJson('/api/search-suggestions?city=noida&category=commercial')
            ->assertStatus(200)
            ->assertJsonFragment(['city' => 'Noida']);

        $this->getJson('/api/search-suggestions')
            ->assertStatus(200)
            ->assertExactJson([]);

        // Live auto-filter wiring present on public listings
        $this->get('/properties')
            ->assertStatus(200)
            ->assertSee('propertiesFilterForm')
            ->assertSee('rnrBindAutoFilter');
    }

    public function test_lead_inquiry_and_footer_subscription_save_to_mysql(): void
    {
        $this->postJson('/inquiries', [
            'name' => 'Test Buyer',
            'phone' => '+91 9876500001',
            'city' => 'Noida',
            'budget' => '₹1 Cr - ₹3 Cr',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('inquiries', ['name' => 'Test Buyer', 'phone' => '+91 9876500001']);

        $this->postJson('/subscribe', [
            'email' => 'test_vip@example.com',
            'phone' => '9876543210',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('subscribers', ['email' => 'test_vip@example.com']);
    }

    public function test_admin_authentication_crud_and_settings(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $admin = User::where('email', 'admin@rnrinfra.in')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('RNR Infra Dashboard Overview');
        $this->actingAs($admin)->get('/admin/properties')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/properties/create')
            ->assertStatus(200)
            ->assertSee('Save & Publish Property')
            ->assertDontSee('Save & Add Another Property')
            ->assertDontSee('Update & Add New Property');
        $this->actingAs($admin)->get('/admin/inquiries')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/subscribers')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/posts')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/pages')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/cities')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/settings')->assertStatus(200);

        $noida = City::where('slug', 'noida')->firstOrFail();
        $createResp = $this->actingAs($admin)->post('/admin/properties', [
            'title' => 'Test M3M New Tower Sector 128',
            'city_id' => $noida->id,
            'category' => 'commercial',
            'listing_status' => 'new_launch',
            'price_display' => '₹90 Lakh*',
            'price_numeric' => '90,00,000',
            'builder_name' => 'M3M India',
            'is_active' => 1,
        ]);

        $created = Property::where('title', 'Test M3M New Tower Sector 128')->firstOrFail();
        $createResp->assertRedirect(route('admin.properties.edit', $created))
            ->assertSessionHas('success', 'New property "Test M3M New Tower Sector 128" submitted and published successfully!');

        $this->actingAs($admin)->get(route('admin.properties.edit', $created))
            ->assertStatus(200)
            ->assertSee('Update Property Changes')
            ->assertDontSee('Update & Add New Property');

        $this->assertSame(9000000, $created->price_numeric);

        $this->actingAs($admin)->put(route('admin.properties.update', $created), [
            'title' => 'Test M3M New Tower Sector 128 Updated',
            'city_id' => $noida->id,
            'category' => 'commercial',
            'listing_status' => 'ready_to_move',
            'price_display' => '₹95 Lakh*',
            'price_numeric' => '9500000',
            'is_active' => 1,
        ])->assertRedirect(route('admin.properties.edit', $created))
            ->assertSessionHas('success', 'Property "Test M3M New Tower Sector 128 Updated" details updated successfully!');

        $this->actingAs($admin)->post(route('admin.properties.toggle-active', $created))
            ->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);
    }

    public function test_admin_and_staff_role_permissions_enforcement(): void
    {
        $admin = User::where('email', 'admin@rnrinfra.in')->firstOrFail();

        // Admin can open Team & Permissions section
        $this->actingAs($admin)->get('/admin/staff')
            ->assertStatus(200)
            ->assertSee('Admin & Staff Permissions');

        $this->actingAs($admin)->get('/admin/staff/create')
            ->assertStatus(200)
            ->assertSee('Section & Action Permissions');

        // Create a Staff account with only Inquiries & Properties access (no Settings, no Staff, no Delete, no Export)
        $this->actingAs($admin)->post('/admin/staff', [
            'name' => 'Riya Sales',
            'email' => 'riya.staff@rnrinfra.in',
            'phone' => '9999000111',
            'designation' => 'Sales Executive',
            'role' => 'staff',
            'is_active' => 1,
            'permissions' => ['inquiries', 'properties'],
            'password' => 'StaffPass@123',
            'password_confirmation' => 'StaffPass@123',
        ])->assertRedirect('/admin/staff')
            ->assertSessionHas('success');

        $staff = User::where('email', 'riya.staff@rnrinfra.in')->firstOrFail();
        $this->assertFalse((bool) $staff->is_admin);
        $this->assertSame('staff', $staff->role);
        $this->assertSame(['inquiries', 'properties'], $staff->permissions);

        // Staff can sign in via /admin/login
        $this->post('/admin/login', [
            'email' => 'riya.staff@rnrinfra.in',
            'password' => 'StaffPass@123',
        ])->assertRedirect('/admin');

        // Allowed routes succeed and disallowed nav links stay hidden
        $this->actingAs($staff)->get('/admin')
            ->assertStatus(200)
            ->assertSee('Riya Sales')
            ->assertDontSee('Site Settings (WA/Addr)')
            ->assertDontSee('Admin & Staff');
        $this->actingAs($staff)->get('/admin/properties')->assertStatus(200);
        $this->actingAs($staff)->get('/admin/inquiries')->assertStatus(200);

        // Restricted modules & sensitive actions return 403 Forbidden
        $this->actingAs($staff)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($staff)->get('/admin/staff')->assertStatus(403);
        $this->actingAs($staff)->get('/admin/inquiries/export/csv')->assertStatus(403);

        $sampleProperty = Property::firstOrFail();
        $this->actingAs($staff)->delete(route('admin.properties.destroy', $sampleProperty))
            ->assertStatus(403);

        // Admin grants Export CSV permission and updates role/designation
        $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
            'name' => 'Riya Senior Sales',
            'email' => 'riya.staff@rnrinfra.in',
            'designation' => 'Senior Advisor',
            'role' => 'staff',
            'is_active' => 1,
            'permissions' => ['inquiries', 'properties', 'can_export'],
        ])->assertRedirect('/admin/staff')
            ->assertSessionHas('success');

        $this->assertTrue($staff->fresh()->hasPermission('can_export'));

        // Admin disables staff account -> staff session is rejected back to login
        $this->actingAs($admin)->post(route('admin.staff.toggle-status', $staff))
            ->assertRedirect();
        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($staff->fresh())->get('/admin')->assertRedirect('/admin/login');

        // Admin cannot disable or delete themselves
        $this->actingAs($admin)->post(route('admin.staff.toggle-status', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.staff.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Regular non-admin/non-staff user cannot enter admin panel
        $regularUser = User::factory()->create(['is_admin' => false, 'role' => 'user']);
        $this->actingAs($regularUser)->get('/admin')->assertRedirect('/admin/login');
    }
}
