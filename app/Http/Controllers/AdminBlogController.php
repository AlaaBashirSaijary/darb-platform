<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Image;
use App\Rules\CoverImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminBlogController extends Controller
{
    /** Route-name prefix; the trainer controller overrides it. */
    protected string $prefix = 'admin.blog';
    protected string $indexView = 'admin.blog.index';

    protected function scope(Request $request)
    {
        return Article::query();
    }

    protected function owned(Request $request, Article $article): Article
    {
        return $article;
    }

    public function index(Request $request)
    {
        return view('admin.blog.index', ['articles' => $this->scope($request)->orderByDesc('id')->get(), 'prefix' => $this->prefix]);
    }

    public function create()
    {
        return view('admin.blog.form', ['article' => new Article(['locale' => 'ar']), 'action' => route($this->prefix.'.store'), 'prefix' => $this->prefix]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = new Article($this->attributes($data));
        $article->author_id = $request->user()->id;
        $article->fill(Image::coverChanges($request, $request->user()));
        $article->save();

        return redirect()->route($this->prefix.'.edit', $article)->with('status', __('تم حفظ المقال.'));
    }

    public function edit(Request $request, Article $article)
    {
        $this->owned($request, $article);

        return view('admin.blog.form', ['article' => $article, 'action' => route($this->prefix.'.update', $article), 'prefix' => $this->prefix]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->owned($request, $article);
        $data = $this->validated($request);
        $article->fill($this->attributes($data, $article));
        $article->fill(Image::coverChanges($request, $request->user(), $article->cover_key));
        $article->save();

        return back()->with('status', __('تم حفظ المقال.'));
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->owned($request, $article);
        Image::forget($article->cover_key);
        $article->delete();

        return redirect()->route($this->prefix.'.index')->with('status', __('تم حذف المقال.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'locale' => ['required', 'in:'.implode(',', array_keys(config('app.locales')))],
            'title' => ['required', 'string', 'max:150'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:60000'],
            'cover' => ['nullable', new CoverImage],
            'remove_cover' => ['sometimes', 'boolean'],
            'published' => ['sometimes', 'boolean'],
        ]);
    }

    private function attributes(array $data, ?Article $existing = null): array
    {
        $publish = (bool) ($data['published'] ?? false);

        return [
            'locale' => $data['locale'], 'title' => $data['title'], 'excerpt' => $data['excerpt'] ?? null, 'body' => $data['body'],
            'published_at' => $publish ? ($existing?->published_at ?? now()) : null,
        ];
    }
}
