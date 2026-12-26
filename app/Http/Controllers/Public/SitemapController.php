<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\HelicopterPackage;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SitemapController extends Controller
{
    /**
     * Serve the dynamic XML sitemap for all indexable public pages.
     */
    public function xml(): Response
    {
        $packages = collect();

        try {
            if (Schema::hasTable('helicopter_packages')) {
                $packages = HelicopterPackage::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get(['slug', 'updated_at']);
            }
        } catch (Throwable) {
            $packages = collect();
        }

        $latestPackageUpdate = $packages->max('updated_at');
        $todayIso = Carbon::now()->toAtomString();

        $urls = [
            [
                'loc' => url('/'),
                'lastmod' => $todayIso,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('packages.index'),
                'lastmod' => $latestPackageUpdate ? Carbon::parse($latestPackageUpdate)->toAtomString() : $todayIso,
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
            [
                'loc' => route('flights.create'),
                'lastmod' => $todayIso,
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
            [
                'loc' => route('about'),
                'lastmod' => $todayIso,
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ],
            [
                'loc' => route('terms'),
                'lastmod' => $todayIso,
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ],
            [
                'loc' => route('privacy'),
                'lastmod' => $todayIso,
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ],
        ];

        foreach (ServiceLandingController::routeMap() as $routeName) {
            $urls[] = [
                'loc' => route($routeName),
                'lastmod' => $todayIso,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        foreach ($packages as $package) {
            $urls[] = [
                'loc' => route('packages.show', $package->slug),
                'lastmod' => $package->updated_at?->toAtomString() ?? $todayIso,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        $xml = $this->renderXml($urls);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve robots.txt pointing search crawlers to the dynamic sitemap.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /dashboard',
            'Disallow: /operator/',
            'Disallow: /customer/',
            'Disallow: /my-flight-requests',
            'Disallow: /flight-quotation/',
            'Disallow: /packages/booking/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * @param  list<array{loc: string, lastmod: string, changefreq: string, priority: string}>  $urls
     */
    private function renderXml(array $urls): string
    {
        $entries = [];

        foreach ($urls as $url) {
            $loc = htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $changefreq = htmlspecialchars($url['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = htmlspecialchars($url['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $entries[] = "    <url>\n"
                ."        <loc>{$loc}</loc>\n"
                ."        <lastmod>{$lastmod}</lastmod>\n"
                ."        <changefreq>{$changefreq}</changefreq>\n"
                ."        <priority>{$priority}</priority>\n"
                .'    </url>';
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .implode("\n", $entries)."\n"
            ."</urlset>\n";
    }
}
