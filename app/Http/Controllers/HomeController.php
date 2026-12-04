<?php

namespace App\Http\Controllers;

use App\Models\Training;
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
            ->withCount('attendees')
            ->upcoming()
            ->search($q)
            ->when(is_string($category) && array_key_exists($category, Training::CATEGORIES), fn ($query) => $query->where('category', $category))
            ->when(is_string($platform) && array_key_exists($platform, Training::PLATFORMS), fn ($query) => $query->where('platform', $platform))
            ->limit(24)
            ->get();

        return view('home', [
            'trainings' => $trainings,
            'category' => $category,
            'platform' => $platform,
            'q' => $q,
        ]);
    }
}
