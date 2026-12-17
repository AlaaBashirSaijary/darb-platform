<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SeoHeaders;
use App\Models\Course;
use App\Models\Post;
use App\Models\Training;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function robots()
    {
        $lines = ['User-agent: *', 'Allow: /'];
        foreach (SeoHeaders::PRIVATE_PATHS as $p) {
            // Google honours "*" inside a rule; only the trailing one is redundant.
            // (Stripping every "*" used to turn courses/*/lessons/* into /courses/, hiding every course page.)
            $lines[] = 'Disallow: /'.rtrim($p, '*');
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", array_unique($lines))."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml.v2.'.md5(url('/')), 3600, function () {
            $entries = [];
            $before = app()->getLocale();
            $add = function (string $name, $param, $mod, string $freq, string $prio) use (&$entries) {
                $urls = [];
                foreach (['ar', 'en'] as $code) {
                    app()->setLocale($code);
                    $urls[$code] = $param === null ? route($name) : route($name, $param);
                }
                $entries[] = [$urls, $mod, $freq, $prio];
            };
            $add('home', null, null, 'daily', '1.0');
            $add('courses.index', null, null, 'daily', '0.8');
            $add('cafe.index', null, null, 'daily', '0.7');
            $add('people.index', null, null, 'weekly', '0.5');
            $add('for-trainers', null, null, 'monthly', '0.8');
            $add('blog.index', null, null, 'daily', '0.8');
            $add('tracks.index', null, null, 'daily', '0.8');
            $add('guide', null, null, 'monthly', '0.8');
            $add('faq', null, null, 'monthly', '0.8');
            foreach (['terms', 'privacy', 'refunds'] as $legal) {
                $add($legal, null, null, 'yearly', '0.3');
            }
            Training::where('starts_at', '>=', now()->subDays(30))->orderByDesc('starts_at')->limit(2000)->get()->each(fn ($t) => $add('trainings.show', $t, $t->updated_at, 'daily', '0.9'));
            \App\Models\Track::where('is_published', true)->has('sessions')->limit(2000)->get()->each(fn ($k) => $add('tracks.show', $k, $k->updated_at, 'weekly', '0.8'));
            Course::where('is_published', true)->limit(2000)->get()->each(fn ($c) => $add('courses.show', $c, $c->updated_at, 'weekly', '0.8'));
            Post::visible()->latest()->limit(2000)->get()->each(fn ($p) => $add('cafe.show', $p, $p->updated_at, 'weekly', '0.4'));
            User::where('is_public', true)->limit(2000)->get()->each(fn ($u) => $add('people.show', $u, $u->updated_at, 'weekly', '0.4'));

            app()->setLocale($before);

            $singles = [];
            \App\Models\Article::published()->orderByDesc('published_at')->limit(2000)->get()->each(function ($a) use (&$singles) {
                app()->setLocale($a->locale);
                $singles[] = [route('blog.show', $a), $a->updated_at];
            });
            app()->setLocale($before);

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
            foreach ($entries as [$urls, $mod, $freq, $prio]) {
                foreach ($urls as $code => $loc) {
                    $out .= '  <url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '').'<changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority>';
                    foreach ($urls as $c2 => $l2) {
                        $out .= '<xhtml:link rel="alternate" hreflang="'.$c2.'" href="'.e($l2).'"/>';
                    }
                    $out .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.e($urls['ar']).'"/></url>'."\n";
                }
            }

            foreach ($singles as [$loc, $mod]) {
                $out .= '  <url><loc>'.e($loc).'</loc><lastmod>'.$mod->toAtomString().'</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>'."\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function guide()
    {
        return view('pages.guide', ['sections' => \App\Support\Content::guide()]);
    }

    public function legal(string $page)
    {
        $content = \App\Support\Content::legal()[$page] ?? abort(404);

        return view('pages.legal', ['page' => $page, 'c' => $content]);
    }

    public function faq()
    {
        return view('pages.faq', ['groups' => \App\Support\Content::faq()]);
    }

    public function forTrainers()
    {
        return view('for-trainers');
    }
}
