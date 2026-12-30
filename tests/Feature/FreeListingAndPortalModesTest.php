<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Support\PortalCache;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FreeListingAndPortalModesTest extends TestCase
{
    public function test_navbar_has_buy_rent_pg_list_free_sign_in_join_free_without_blog_story_research(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<nav id="desktopMainNav"[^>]*>.*?\bHome\b.*?\bCommercial\b.*?\bResidential\b.*?\bBuy\b.*?\bRent\b.*?\bPG\b.*?\bProjects\b.*?\bCareers\b.*?<\/nav>/s', $html);

        preg_match('/<nav id="desktopMainNav".*?<\/nav>/s', $html, $desktopNav);
        $this->assertNotEmpty($desktopNav);
        $this->assertStringNotContainsString('Our Story', $desktopNav[0]);
        $this->assertStringNotContainsString('Blog', $desktopNav[0]);
        $this->assertStringNotContainsString('Research', $desktopNav[0]);

        preg_match('/<main\b.*?<\/main>/s', $html, $mainArea);
        $this->assertNotEmpty($mainArea);
        $this->assertStringNotContainsString('Knowledge Centre', $mainArea[0]);
        $this->assertStringNotContainsString('Latest Real Estate Insights', $mainArea[0]);
        $this->assertStringNotContainsString('rnr-hero-ptab', $mainArea[0]);

        preg_match('/<header\b.*?<\/header>/s', $html, $headerArea);
        $this->assertNotEmpty($headerArea);
        $this->assertStringNotContainsString('Sign In', $headerArea[0]);
        $this->assertStringContainsString('Join Free', $headerArea[0]);
        $this->assertStringContainsString('rnr-nav-brand', $headerArea[0]);
        $this->assertStringNotContainsString('Contact Us', $headerArea[0]);
        $this->assertStringNotContainsString('Admin Login', $headerArea[0]);
        $this->assertStringNotContainsString('Staff Login', $headerArea[0]);
        $this->assertStringNotContainsString('topLoginBtn', $headerArea[0]);

        $this->get('/')
            ->assertSee('Post Property')
            ->assertSee('FREE')
            ->assertSee('Join Free')
            ->assertSee('PG / Co-living')
            ->assertDontSee('topLoginBtn')
            ->assertDontSee('mobileLoginBtn')
            ->assertDontSee('Office:');

        // Direct /admin and /staff URLs open Admin & Staff login modes respectively
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/staff')->assertRedirect('/admin/login?type=staff');
        $this->get('/staff/login')->assertRedirect('/admin/login?type=staff');
        $this->get('/admin/login?type=staff')->assertOk()->assertSee('Sign In as Staff');

        // Join Free uses rnr-nav-auth-group CSS (not missing md:inline-flex) and remains visible when admin visits /
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('rnr-nav-auth-group')
            ->assertSee('Join Free');

        // /properties active All pill has explicit solid contrast styling
        $this->get('/properties')
            ->assertOk()
            ->assertSee('background: #fbbf24; color: #09121d;', false);

        // Footer shows RNRSOFTWARE link, no Top button, and zero duplicate legal/support links
        preg_match('/<footer\b.*?<\/footer>/s', $html, $footerArea);
        $this->assertNotEmpty($footerArea);
        $this->assertStringContainsString('RNRSOFTWARE', $footerArea[0]);
        $this->assertStringContainsString('https://rnrsoftware.com/', $footerArea[0]);
        $this->assertStringNotContainsString('Built with Laravel', $footerArea[0]);
        $this->assertStringNotContainsString('&uarr; Top', $footerArea[0]);
        $this->assertSame(1, substr_count($footerArea[0], 'Privacy Policy'));
        $this->assertSame(1, substr_count($footerArea[0], 'Terms &amp; Conditions'));
        $this->assertSame(1, substr_count($footerArea[0], 'Due Diligence'));

        // Pre-chat gate widget renders Name, Mobile, Location inputs and consent banner excludes Delete Data
        $this->assertStringContainsString('id="rnrChatPreForm"', $html);
        $this->assertStringContainsString('id="chatGateName"', $html);
        $this->assertStringContainsString('id="chatGatePhone"', $html);
        $this->assertStringContainsString('id="chatGateLocation"', $html);

        if (preg_match('/<div id="rnr-consent".*?<\/div>\s*<\/div>/s', $html, $consentCard)) {
            $this->assertStringNotContainsString('Delete my analytics data', $consentCard[0]);
        }
        $this->get('/analytics-privacy')->assertOk()->assertSee('Delete my analytics data');
    }

    public function test_chat_pre_form_saves_lead_and_ip_location_detection_handles_local_and_public_ips(): void
    {
        config(['analytics.location_enabled' => true]);

        $this->postJson('/inquiries', [
            'name' => 'Aman Verma',
            'phone' => '9810011223',
            'city' => 'Noida Sector 62',
            'message' => 'Website Live Chat Started (Noida Sector 62)',
            'source' => 'website_chat',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('inquiries', [
            'name' => 'Aman Verma',
            'city' => 'Noida Sector 62',
            'source' => 'website_chat',
        ]);

        $this->getJson('/api/locations/detect-ip')->assertOk()->assertJsonPath('ok', false);

        Http::fake([
            'https://ipwho.is/*' => Http::response([
                'success' => true,
                'latitude' => 28.5355,
                'longitude' => 77.3910,
                'city' => 'Noida',
            ]),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '49.36.0.1'])
            ->getJson('/api/locations/detect-ip')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('method', 'ip')
            ->assertJsonPath('city.slug', 'noida');
    }

    public function test_member_can_join_free_list_rent_and_pg_properties_and_filter_them(): void
    {
        // Guest visiting /list-property goes cleanly to Join Free with ?next=/list-property
        $this->get('/list-property')
            ->assertRedirect(route('member.register', ['next' => '/list-property']));

        // Join Free creates a non-admin member user and logs them in
        $this->post('/join-free', [
            'name' => 'Karan Malhotra',
            'phone' => '9811223344',
            'email' => 'karan.owner@example.com',
            'password' => 'OwnerPass123',
            'account_type' => 'Owner',
            'next' => '/list-property',
        ])->assertRedirect('/list-property');

        $owner = User::where('email', 'karan.owner@example.com')->firstOrFail();
        $this->assertSame('user', $owner->role);
        $this->assertFalse($owner->canAccessAdminPanel());
        $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/login');

        $noida = City::where('slug', 'noida')->firstOrFail();

        // Publish a Rental flat for FREE
        $this->actingAs($owner)->post('/list-property', [
            'listing_status' => 'for_rent',
            'category' => 'residential',
            'listed_by' => 'owner',
            'title' => '2 BHK Semi-Furnished Flat Rent Sector 62 Noida',
            'city_id' => $noida->id,
            'locality' => 'Sector 62, Noida',
            'price_numeric' => '22000',
            'furnishing' => 'Semi-Furnished',
            'area_display' => '1150 Sq.Ft.',
            'contact_name' => 'Karan Malhotra',
            'contact_phone' => '9811223344',
            'amenities' => ['24x7 Security & CCTV', 'Power Backup'],
        ])->assertRedirect(route('member.properties.index'));

        // Publish a PG listing for FREE
        $this->actingAs($owner)->post('/list-property', [
            'listing_status' => 'pg',
            'category' => 'pg',
            'listed_by' => 'owner',
            'title' => 'Luxury Single Room PG Near Botanical Garden Metro',
            'city_id' => $noida->id,
            'locality' => 'Sector 37, Noida',
            'price_numeric' => '11500',
            'furnishing' => 'Fully Furnished',
            'contact_name' => 'Karan Malhotra',
            'contact_phone' => '9811223344',
        ])->assertRedirect(route('member.properties.index'));

        PortalCache::flushPublic();

        // Check /rent and /pg pages filter accurately
        $this->get('/rent')
            ->assertOk()
            ->assertSee('2 BHK Semi-Furnished Flat Rent Sector 62 Noida')
            ->assertDontSee('Luxury Single Room PG Near Botanical Garden Metro');

        $this->get('/pg')
            ->assertOk()
            ->assertSee('Luxury Single Room PG Near Botanical Garden Metro')
            ->assertDontSee('2 BHK Semi-Furnished Flat Rent Sector 62 Noida');

        $this->get('/buy')
            ->assertOk()
            ->assertDontSee('2 BHK Semi-Furnished Flat Rent Sector 62 Noida')
            ->assertDontSee('Luxury Single Room PG Near Botanical Garden Metro');

        // Member dashboard shows own listings and another member gets 403 on edit/delete
        $this->actingAs($owner)->get('/my-properties')
            ->assertOk()
            ->assertSee('2 BHK Semi-Furnished Flat Rent Sector 62 Noida')
            ->assertSee('₹22,000 / month');

        $rentProp = Property::where('title', '2 BHK Semi-Furnished Flat Rent Sector 62 Noida')->firstOrFail();

        $otherMember = User::factory()->create(['role' => 'user', 'is_admin' => false]);
        $this->actingAs($otherMember)->get(route('member.properties.edit', $rentProp))->assertForbidden();
        $this->actingAs($otherMember)->delete(route('member.properties.destroy', $rentProp))->assertForbidden();

        // Owner can pause and sign out, then sign in via mobile number
        $this->actingAs($owner)->post(route('member.properties.toggle', $rentProp))->assertRedirect();
        $this->assertFalse((bool) $rentProp->fresh()->is_active);

        $this->post('/account/logout')->assertRedirect('/');
        $this->post('/sign-in', [
            'login' => '9811223344',
            'password' => 'OwnerPass123',
        ])->assertRedirect('/my-properties');
        $this->assertAuthenticatedAs($owner);

        // Admin sees signed-up member in Registered Members and owner free listings in All Properties
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)->get('/admin/members')
            ->assertOk()
            ->assertSee('Karan Malhotra')
            ->assertSee('9811223344')
            ->assertSee('2 Listings');

        $this->actingAs($admin)->get('/admin/properties?listed_by=owner')
            ->assertOk()
            ->assertSee('2 BHK Semi-Furnished Flat Rent Sector 62 Noida')
            ->assertSee('Customer Free')
            ->assertDontSee('M3M The Line Sector 72');
    }

    public function test_owner_select_all_amenities_webp_upload_and_customer_enquiries_inbox(): void
    {
        $owner = User::factory()->create([
            'name' => 'Amit Verma',
            'email' => 'amit.owner@example.com',
            'phone' => '9899887766',
            'role' => User::ROLE_USER,
            'is_admin' => false,
            'is_active' => true,
        ]);
        $noida = City::where('slug', 'noida')->firstOrFail();

        // Owner listing form includes Facilities & Amenities + Select All toggle
        $this->actingAs($owner)->get('/list-property')
            ->assertOk()
            ->assertSee('id="selectAllOwnerAmenities"', false)
            ->assertSee('Select All')
            ->assertSee('24x7 Security &amp; CCTV', false)
            ->assertSee('Gated Society');

        // Upload a PNG image -> converted & stored automatically as .webp when GD WebP is available
        $fakePng = UploadedFile::fake()->image('owner-flat-photo.png', 1200, 800);
        $this->actingAs($owner)->post('/list-property', [
            'listing_status' => 'for_rent',
            'category' => 'residential',
            'listed_by' => 'owner',
            'title' => '3 BHK Corner Flat Rent Sector 78 Noida',
            'city_id' => $noida->id,
            'locality' => 'Sector 78, Noida',
            'price_numeric' => '32000',
            'furnishing' => 'Semi-Furnished',
            'contact_name' => 'Amit Verma',
            'contact_phone' => '9899887766',
            'featured_image_file' => $fakePng,
            'amenities' => ['24x7 Security & CCTV', 'Gated Society'],
        ])->assertRedirect(route('member.properties.index'));

        $prop = Property::where('title', '3 BHK Corner Flat Rent Sector 78 Noida')->firstOrFail();
        if (function_exists('imagewebp')) {
            $this->assertStringEndsWith('.webp', (string) $prop->featured_image);
        }
        $savedPath = public_path((string) $prop->featured_image);
        $this->assertFileExists($savedPath);

        // Customer submits an enquiry on this owner's property
        Mail::fake();
        $this->post('/inquiries', [
            'property_id' => $prop->id,
            'name' => 'Priya Nair',
            'phone' => '9810998877',
            'email' => 'priya.buyer@example.com',
            'city' => 'Noida',
            'message' => 'Looking to shift next month, please share visit timing.',
            'source' => 'property_detail',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $prop->id,
            'name' => 'Priya Nair',
            'phone' => '9810998877',
        ]);

        // Owner sees customer enquiry live inside /my-properties compact inbox with Call & WhatsApp buttons, without displaying phone number text
        $dashboardHtml = $this->actingAs($owner)->get('/my-properties')
            ->assertOk()
            ->assertSee('Enquiries Received')
            ->assertSee('Customer Enquiries Received (1)')
            ->assertSee('Priya Nair')
            ->assertSee('Looking to shift next month, please share visit timing.')
            ->assertSee('href="tel:+919810998877"', false)
            ->assertSee('Call Customer')
            ->assertSee('https://wa.me/919810998877', false)
            ->assertSee('WhatsApp &rarr;', false)
            ->getContent();

        $visibleCardText = trim(preg_replace('/\s+/', ' ', strip_tags($dashboardHtml)));
        $this->assertStringNotContainsString('9810998877', $visibleCardText);

        // Another member cannot see Amit's customer enquiry even if passing ?property_id=
        $otherMember = User::factory()->create(['role' => 'user', 'is_admin' => false]);
        $this->actingAs($otherMember)->get('/my-properties?property_id='.$prop->id)
            ->assertOk()
            ->assertDontSee('Priya Nair')
            ->assertDontSee('9810998877');

        // Admin receives & stores full customer enquiry details (name, number, location) + owner enquiry count across CRM, Properties & Members
        $admin = User::where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)->get('/admin/inquiries?lead_type=owner_property')
            ->assertOk()
            ->assertSee('Owner Property Enquiries')
            ->assertSee('Priya Nair')
            ->assertSee('9810998877')
            ->assertSee('Sector 78, Noida')
            ->assertSee('Amit Verma')
            ->assertSee('Owner Property');

        $this->actingAs($admin)->get('/admin/properties?listed_by=owner')
            ->assertOk()
            ->assertSee('3 BHK Corner Flat Rent Sector 78 Noida')
            ->assertSee('Enquiries: 1');

        $this->actingAs($admin)->get('/admin/members')
            ->assertOk()
            ->assertSee('Amit Verma')
            ->assertSee('1 Enquiry');

        if (is_file($savedPath)) {
            @unlink($savedPath);
        }
    }
}
