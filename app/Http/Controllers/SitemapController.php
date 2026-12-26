<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\PlacementTest;
use Illuminate\Http\Response;

/**
 * Serves the SEO discovery endpoints: an XML sitemap of the publicly indexable
 * pages, and a robots.txt whose Sitemap directive resolves to an absolute URL
 * for the current environment (a static file cannot do that).
 */
class SitemapController extends Controller
{
    /** Keep in step with the "Ostatnia aktualizacja" date in regulamin.blade.php. */
    private const TERMS_UPDATED = '2026-12-26';

    /**
     * XML sitemap covering the public pages plus every course detail page.
     */
    public function index(): Response
    {
        $courses = Course::all();
        /* The home page and the list change whenever a course does; the terms
           carry the date printed on the page itself. */
        $catalogueUpdated = optional($courses->max('updated_at'))->toAtomString();

        $urls = [
            [
                'loc' => route('home'),
                'changefreq' => 'weekly',
                'priority' => '1.0',
                'lastmod' => $catalogueUpdated,
            ],
            [
                'loc' => route('courses.index'),
                'changefreq' => 'daily',
                'priority' => '0.9',
                'lastmod' => $catalogueUpdated,
            ],
            ...array_map(fn (string $page) => [
                'loc' => route($page),
                'changefreq' => 'monthly',
                'priority' => '0.6',
                'lastmod' => $catalogueUpdated,
            ], ['placement.index', 'levels', 'teachers', 'phrases', 'credits']),
            ...array_map(fn (string $slug) => [
                'loc' => route('placement.show', $slug),
                'changefreq' => 'yearly',
                'priority' => '0.5',
                'lastmod' => $catalogueUpdated,
            ], array_keys(PlacementTest::languages())),
            [
                'loc' => route('regulamin'),
                'changefreq' => 'yearly',
                'priority' => '0.3',
                'lastmod' => self::TERMS_UPDATED,
            ],
        ];

        foreach ($courses as $course) {
            $urls[] = [
                'loc' => route('courses.show', ['id' => $course->id]),
                'changefreq' => 'weekly',
                'priority' => '0.8',
                'lastmod' => optional($course->updated_at)->toAtomString(),
            ];
        }

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * robots.txt with an absolute Sitemap URL.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            '# Private and transactional areas carry no search value.',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /profile',
            'Disallow: /user/',
            'Disallow: /auth/',
            'Disallow: /register',
            '',
            'Sitemap: ' . route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
