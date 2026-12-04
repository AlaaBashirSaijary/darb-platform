<?php

namespace App\Models\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Readable URLs: /trainings/12-laravel-basics. The id stays the source of truth (so renames never break links);
 * the slug only decorates it and wrong/missing slugs are redirected (301) to the canonical form.
 */
trait HasSlugRoute
{
    abstract protected function slugSource(): string;

    public function slug(): string
    {
        $s = (string) Str::of($this->slugSource())->lower()->replaceMatches('/[^\p{L}\p{N}\p{M}]+/u', '-')->trim('-');
        $s = rtrim(mb_substr($s, 0, 60), '-');

        return $s;
    }

    public function getRouteKey(): string
    {
        $slug = $this->slug();

        return $this->getKey().($slug !== '' ? '-'.$slug : '');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }
        if (! preg_match('/^(\d+)(?:-|$)/', (string) $value, $m)) {
            return null;
        }

        return $this->newQuery()->whereKey((int) $m[1])->first();
    }

    /** 301 to the canonical slugged URL when the requested one differs (or has no slug). */
    public function canonicalRedirect(Request $request, string $routeName, string $param): ?RedirectResponse
    {
        $given = (string) $request->route()->originalParameter($param);
        if ($given === $this->getRouteKey() || $request->isMethodSafe() === false) {
            return null;
        }

        return redirect()->to(route($routeName, [$param => $this]).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
    }
}
