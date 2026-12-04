<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Post;
use App\Models\Training;
use App\Models\User;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category');
        $platform = $request->query('platform');
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $trainings = Training::query()
            ->with('trainer')
            ->withCount('holders as attendees_count')
            ->upcoming()
            ->search($q)
            ->when(is_string($category) && array_key_exists($category, Training::CATEGORIES), fn ($query) => $query->where('category', $category))
            ->when(is_string($platform) && array_key_exists($platform, Training::PLATFORMS), fn ($query) => $query->where('platform', $platform))
            ->limit(24)
            ->get();

        $counts = Training::query()->upcoming()->reorder()->selectRaw('category, count(*) as c')->groupBy('category')->pluck('c', 'category');

        return view('home', [
            'stats' => [
                'trainings' => $counts->sum(),
                'members' => User::count(),
                'courses' => Course::where('is_published', true)->count(),
                'posts' => Post::visible()->count(),
            ],
            'counts' => $counts,
            'latestPosts' => Post::visible()->with('user')->latest()->limit(3)->get(),
            'trainings' => $trainings,
            'category' => $category,
            'platform' => $platform,
            'q' => $q,
        ]);
    }
}
