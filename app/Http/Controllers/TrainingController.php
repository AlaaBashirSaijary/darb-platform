<?php

namespace App\Http\Controllers;

use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainingController extends Controller
{
    public function show(Request $request, Training $training)
    {
        $training->load(['trainer', 'resources']);
        $user = $request->user();

        return view('trainings.show', [
            'training' => $training,
            'canSeeLink' => $training->canSeeMeetingUrl($user),
            'registered' => $user ? $training->attendees()->whereKey($user->id)->exists() : false,
        ]);
    }

    public function register(Request $request, Training $training): RedirectResponse
    {
        $training->attendees()->syncWithoutDetaching([$request->user()->id]);

        return back()->with('status', 'تم حجز مقعدك. رابط الانضمام ظاهر لك الآن.');
    }

    public function cancel(Request $request, Training $training): RedirectResponse
    {
        $training->attendees()->detach($request->user()->id);

        return back()->with('status', 'تم إلغاء الحجز.');
    }

    public function mine(Request $request)
    {
        return view('trainings.mine', [
            'trainings' => $request->user()->registeredTrainings()->with('trainer')->orderBy('starts_at')->get(),
        ]);
    }
}
