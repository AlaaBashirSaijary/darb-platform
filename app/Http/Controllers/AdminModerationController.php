<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Reply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminModerationController extends Controller
{
    public function index()
    {
        $posts = Post::query()->where('reports_count', '>', 0)->with('user')->withCount('replies')
            ->orderByDesc('reports_count')->latest()->limit(100)->get();

        return view('admin.moderation', [
            'posts' => $posts,
            'hiddenCount' => $posts->where('reports_count', '>=', Post::HIDE_AT_REPORTS)->count(),
            'recentReplies' => Reply::query()->with(['user', 'post'])->latest()->limit(15)->get(),
        ]);
    }

    /** Reports were unfounded: clear them so the post is visible again. */
    public function dismiss(Post $post): RedirectResponse
    {
        DB::transaction(function () use ($post) {
            DB::table('post_reports')->where('post_id', $post->id)->delete();
            $post->forceFill(['reports_count' => 0])->save();
        });

        return back()->with('status', __('تم تجاهل البلاغات وإعادة المشاركة.'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return back()->with('status', __('تم حذف المشاركة.'));
    }

    public function destroyReply(Reply $reply): RedirectResponse
    {
        $reply->delete();

        return back()->with('status', __('تم حذف الرد.'));
    }
}
