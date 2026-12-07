<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

/** Trainers write and publish their own blog articles; admins can still edit or unpublish any article. */
class TrainerArticleController extends AdminBlogController
{
    protected string $prefix = 'trainer.articles';

    protected function scope(Request $request)
    {
        return Article::where('author_id', $request->user()->id);
    }

    protected function owned(Request $request, Article $article): Article
    {
        abort_unless((int) $article->author_id === (int) $request->user()->id, 403, __('هذا المقال ليس من مقالاتك.'));

        return $article;
    }
}
