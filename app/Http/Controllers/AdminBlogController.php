<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Image;
use App\Rules\CoverImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminBlogController extends Controller
{
    public function index()
    {
        return view('admin.blog.index', ['articles' => Article::orderByDesc('id')->get()]);
    }

    public function create()
    {
        return view('admin.blog.form', ['article' => new Article(['locale' => 'ar']), 'action' => route('admin.blog.store')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = new Article($this->attributes($data));
        $article->author_id = $request->user()->id;
        $article->fill(Image::coverChanges($request, $request->user()));
        $article->save();

        return redirect()->route('admin.blog.edit', $article)->with('status', __('تم حفظ المقال.'));
    }

    public function edit(Article $article)
    {
        return view('admin.blog.form', ['article' => $article, 'action' => route('admin.blog.update', $article)]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $this->validated($request);
        $article->fill($this->attributes($data, $article));
        $article->fill(Image::coverChanges($request, $request->user(), $article->cover_key));
        $article->save();

        return back()->with('status', __('تم حفظ المقال.'));
    }

    public function destroy(Article $article): RedirectResponse
    {
        Image::forget($article->cover_key);
        $article->delete();

        return redirect()->route('admin.blog.index')->with('status', __('تم حذف المقال.'));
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
