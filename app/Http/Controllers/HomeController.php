<?php

namespace App\Http\Controllers;

use App\Models\Training;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category');

        $trainings = Training::query()
            ->with('trainer')
            ->upcoming()
            ->when(
                array_key_exists((string) $category, Training::CATEGORIES),
                fn ($q) => $q->where('category', $category)
            )
            ->limit(24)
            ->get();

        return view('home', [
            'trainings' => $trainings,
            'category' => $category,
        ]);
    }
}
