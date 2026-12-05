<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/** Helpers for the Arabic (/) and English (/en) URL spaces. */
class LocaleLinks
{
    /** Public pages that exist in both languages (route names without the "en." prefix). */
    public const LOCALIZED = ['home', 'for-trainers', 'courses.index', 'courses.show', 'cafe.index', 'cafe.show', 'people.index', 'people.show', 'trainings.show', 'tracks.index', 'tracks.show', 'guide', 'faq', 'terms', 'privacy', 'refunds', 'blog.index', 'blog.show'];

    public static function isLocalizedName(?string $name): bool
    {
        return $name !== null && in_array(preg_replace('/^en\./', '', $name), self::LOCALIZED, true);
    }

    /** Called by the URL generator: add /en to localized routes while English is active. */
    public static function formatPath(string $path, ?Route $route): string
    {
        if (app()->getLocale() !== 'en' || ! $route || ! self::isLocalizedName($route->getName()) || str_starts_with($route->getName(), 'en.')) {
            return $path;
        }

        return '/en'.($path === '/' ? '' : $path);
    }

    /** Alternate URLs of the current page, or null when the page isn't localized (private/utility pages). */
    public static function alternates(): ?array
    {
        $route = request()->route();
        if (! $route instanceof Route || ! self::isLocalizedName($route->getName())) {
            return null;
        }
        $name = preg_replace('/^en\./', '', $route->getName());
        if ($name === 'blog.show') {
            return null; // an article exists in a single language
        }
        $params = $route->parameters();
        $current = app()->getLocale();
        $out = [];
        foreach (['ar', 'en'] as $code) {
            app()->setLocale($code);
            $out[$code] = route($name, $params);
        }
        app()->setLocale($current);

        return $out;
    }

    /** Where to go after switching language: the same page in the other language when it has one. */
    public static function translatePrevious(Request $request, string $locale): string
    {
        $prev = url()->previous(fallback: url('/'));
        $parts = parse_url($prev) ?: [];
        $host = $parts['host'] ?? null;
        if ($host !== null && $host !== $request->getHost()) {
            return url('/');
        }
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $bare = preg_replace('#^/en(?=/|$)#', '', $path) ?: '/';
        try {
            $matched = RouteFacade::getRoutes()->match(Request::create($bare, 'GET'));
        } catch (\Throwable) {
            return $prev;
        }
        if (! self::isLocalizedName($matched->getName())) {
            return $prev;
        }

        return url($locale === 'en' ? '/en'.($bare === '/' ? '' : $bare) : $bare).$query;
    }
}
