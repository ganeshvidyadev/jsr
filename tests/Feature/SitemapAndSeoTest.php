<?php

namespace Tests\Feature;

use App\Models\HelicopterPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_lists_public_pages_and_only_active_packages(): void
    {
        $activePackage = HelicopterPackage::query()->create([
            'name' => 'Char Dham Yatra Helicopter Tour',
            'slug' => 'char-dham-yatra-tour',
            'package_type' => 'chardham_yatra',
            'description' => 'All-inclusive Char Dham helicopter pilgrimage.',
            'hourly_price' => 150000,
            'total_flight_hours' => 10,
            'total_price' => 1500000,
            'pricing_model' => 'fixed',
            'is_active' => true,
        ]);

        $inactivePackage = HelicopterPackage::query()->create([
            'name' => 'Seasonal Inactive Package',
            'slug' => 'seasonal-inactive-package',
            'package_type' => 'custom',
            'description' => 'Hidden package.',
            'hourly_price' => 100000,
            'total_flight_hours' => 2,
            'total_price' => 200000,
            'pricing_model' => 'fixed',
            'is_active' => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $this->assertContains(url('/'), $locs);
        $this->assertContains(route('packages.index'), $locs);
        $this->assertContains(route('flights.create'), $locs);
        $this->assertContains(route('terms'), $locs);
        $this->assertContains(route('privacy'), $locs);
        $this->assertContains(route('packages.show', $activePackage->slug), $locs);
        $this->assertNotContains(route('packages.show', $inactivePackage->slug), $locs);
    }

    public function test_legal_terms_and_privacy_pages_render_properly(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Terms & Conditions')
            ->assertSee('JSR Aviation Private Limited')
            ->assertSee('info@jsraviation.co.in')
            ->assertSee('https://wa.me/918595941674');

        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('1. Information We Collect')
            ->assertSee('9. Contact Us & Grievance Officer')
            ->assertSee('info@jsraviation.co.in')
            ->assertSee('https://wa.me/918595941674');

        $this->get('/')
            ->assertOk()
            ->assertSee('info@jsraviation.co.in')
            ->assertSee('https://wa.me/918595941674')
            ->assertDontSee('jsraviation85@gmail.com');
    }

    public function test_robots_txt_references_dynamic_sitemap_and_disallows_private_paths(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Disallow: /admin/', false);
        $response->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_public_pages_render_seo_head_tags_structured_data_and_header_seo_content(): void
    {
        $package = HelicopterPackage::query()->create([
            'name' => 'Royal Wedding Helicopter Entry',
            'slug' => 'royal-wedding-entry',
            'package_type' => 'wedding_entry',
            'description' => 'Grand wedding flower shower and royal couple arrival by helicopter.',
            'hourly_price' => 125000,
            'total_flight_hours' => 2,
            'total_price' => 250000,
            'pricing_model' => 'per_hour',
            'is_active' => true,
        ]);

        foreach ([
            url('/'),
            route('packages.index'),
            route('packages.show', $package->slug),
            route('flights.create'),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('rel="canonical"', false);
            $response->assertSee('rel="sitemap"', false);
            $response->assertSee('property="og:title"', false);
            $response->assertSee('property="og:description"', false);
            $response->assertSee('name="twitter:card"', false);
            $response->assertSee('name="keywords"', false);
            $response->assertSee('index, follow', false);
            $response->assertDontSee('DGCA-Approved NSOP Helicopter &amp; Private Charter Network in India', false);
        }

        $homeResponse = $this->get('/');
        $homeResponse->assertSee('application/ld+json', false);
        $homeResponse->assertSee(route('sitemap'), false);
        $homeResponse->assertDontSee('>XML Sitemap<', false);

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('content="noindex, nofollow"', false);
    }
}
