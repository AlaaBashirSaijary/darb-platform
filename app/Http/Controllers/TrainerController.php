<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrainingRequest;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainerController extends Controller
{
    public function index(Request $request)
    {
        return view('trainer.index', [
            'trainings' => $request->user()->trainings()->withCount('attendees')->orderBy('starts_at')->get(),
        ]);
    }

    public function store(StoreTrainingRequest $request): RedirectResponse
    {
        $request->user()->trainings()->create($request->validated());

        return redirect()->route('trainer.index')->with('status', 'تم نشر التدريب.');
    }

    public function destroy(Request $request, Training $training): RedirectResponse
    {
        abort_unless($training->trainer_id === $request->user()->id, 403);
        $training->delete();

        return back()->with('status', 'تم حذف التدريب.');
    }
}
