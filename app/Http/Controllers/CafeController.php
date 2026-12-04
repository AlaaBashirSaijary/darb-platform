<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CafeController extends Controller
{
    public function index(Request $request)
    {
        $kind = $request->query('kind');
        $category = $request->query('category');
        $posts = Post::query()->visible()->with('user')->withCount('replies')
            ->when(is_string($kind) && isset(Post::KINDS[$kind]), fn ($q) => $q->where('kind', $kind))
            ->when(is_string($category) && isset(Training::CATEGORIES[$category]), fn ($q) => $q->where('category', $category))
            ->latest()->limit(40)->get();

        return view('cafe.index', ['posts' => $posts, 'kind' => $kind, 'category' => $category]);
    }

    public function show(Request $request, Post $post)
    {
        if ($redirect = $post->canonicalRedirect($request, 'cafe.show', 'post')) {
            return $redirect;
        }
        abort_unless($post->reports_count < Post::HIDE_AT_REPORTS || auth()->user()?->isAdmin(), 404);
        $post->load('user', 'replies.user');

        return view('cafe.show', ['post' => $post]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Post::KINDS))],
            'category' => ['required', Rule::in(array_keys(Training::CATEGORIES))],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
        ]);
        $post = $request->user()->posts()->create($data);

        return redirect()->route('cafe.show', $post)->with('status', __('تم نشر مشاركتك في المقهى.'));
    }

    public function reply(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->reports_count < Post::HIDE_AT_REPORTS, 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $reply = $post->replies()->make($data);
        $reply->user_id = $request->user()->id;
        $reply->save();

        return redirect()->route('cafe.show', $post)->with('status', __('تمت إضافة ردك.'));
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless((int) $post->user_id === (int) $request->user()->id, 403);
        $post->delete();

        return redirect()->route('cafe.index')->with('status', __('تم حذف المشاركة.'));
    }

    public function destroyReply(Request $request, Post $post, \App\Models\Reply $reply): RedirectResponse
    {
        abort_unless((int) $reply->post_id === (int) $post->id, 404);
        $me = (int) $request->user()->id;
        abort_unless($me === (int) $reply->user_id || $me === (int) $post->user_id, 403);
        $reply->delete();

        return back()->with('status', __('تم حذف الرد.'));
    }

    public function report(Request $request, Post $post): RedirectResponse
    {
        DB::transaction(function () use ($request, $post) {
            $inserted = DB::table('post_reports')->insertOrIgnore([
                'post_id' => $post->id, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($inserted) {
                Post::whereKey($post->id)->increment('reports_count');
            }
        });

        return back()->with('status', __('شكراً، وصل بلاغك. تُخفى المشاركة تلقائياً عند تكرار البلاغات.'));
    }
}
