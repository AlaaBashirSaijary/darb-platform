<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        $articles = Article::published()->where('locale', app()->getLocale())->with('author')->orderByDesc('published_at')->paginate(9);

        return view('blog.index', ['articles' => $articles]);
    }

    public function show(Request $request, Article $article)
    {
        abort_unless($article->isPublished() || $request->user()?->isAdmin() || ($request->user() && (int) $article->author_id === (int) $request->user()->id), 404);
        // Each article lives in its own language space.
        if ($article->locale !== app()->getLocale()) {
            \Illuminate\Support\Facades\App::setLocale($article->locale);

            return redirect()->to(route('blog.show', $article), 301);
        }
        if ($redirect = $article->canonicalRedirect($request, 'blog.show', 'article')) {
            return $redirect;
        }
        $related = Article::published()->where('locale', $article->locale)->whereKeyNot($article->id)->orderByDesc('published_at')->limit(3)->get();

        return view('blog.show', ['article' => $article->load('author'), 'related' => $related]);
    }
}
