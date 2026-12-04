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
            $lines[] = 'Disallow: /'.str_replace('*', '', $p === 'courses/*/lessons/*' ? 'courses/' : $p);
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", array_unique($lines))."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml.'.md5(url('/')), 3600, function () {
            $urls = [
                [url('/'), null, 'daily', '1.0'],
                [route('courses.index'), null, 'daily', '0.8'],
                [route('cafe.index'), null, 'daily', '0.7'],
                [route('people.index'), null, 'weekly', '0.5'],
                [route('for-trainers'), null, 'monthly', '0.8'],
            ];
            Training::where('starts_at', '>=', now()->subDays(30))->orderByDesc('starts_at')->limit(2000)->get(['id', 'updated_at'])
                ->each(function ($t) use (&$urls) { $urls[] = [route('trainings.show', $t), $t->updated_at, 'daily', '0.9']; });
            Course::where('is_published', true)->limit(2000)->get(['id', 'updated_at'])
                ->each(function ($c) use (&$urls) { $urls[] = [route('courses.show', $c), $c->updated_at, 'weekly', '0.8']; });
            Post::visible()->latest()->limit(2000)->get(['id', 'updated_at'])
                ->each(function ($p) use (&$urls) { $urls[] = [route('cafe.show', $p), $p->updated_at, 'weekly', '0.4']; });
            User::where('is_public', true)->limit(2000)->get(['id', 'updated_at'])
                ->each(function ($u) use (&$urls) { $urls[] = [route('people.show', $u), $u->updated_at, 'weekly', '0.4']; });

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as [$loc, $mod, $freq, $prio]) {
                $out .= '  <url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '').'<changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority></url>'."\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function forTrainers()
    {
        return view('for-trainers');
    }
}
