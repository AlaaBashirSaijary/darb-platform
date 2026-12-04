<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\TrainingResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Post-session materials: recording, slides, files and a written summary,
 * visible only to the trainer and registered attendees.
 */
class TrainerMaterialsController extends Controller
{
    public function edit(Request $request, Training $training)
    {
        $this->authorizeOwner($request, $training);

        return view('trainer.materials', [
            'training' => $training->load('resources'),
            'attendeesCount' => $training->attendees()->count(),
        ]);
    }

    public function updateSummary(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);

        $data = $request->validate(['summary' => ['nullable', 'string', 'max:5000']]);
        $training->update(['summary' => $data['summary'] ?? null]);

        return back()->with('status', __('تم حفظ الملخص.'));
    }

    public function storeResource(Request $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(TrainingResource::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['required', 'url:https', 'max:500'],
        ], [
            'url.url' => __('أدخل رابطاً صحيحاً يبدأ بـ https://'),
        ]);

        $training->resources()->create($data);

        return back()->with('status', __('تمت إضافة المادة.'));
    }

    public function destroyResource(Request $request, Training $training, TrainingResource $resource): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        abort_unless((int) $resource->training_id === (int) $training->id, 404);

        $resource->delete();

        return back()->with('status', __('تم حذف المادة.'));
    }

    private function authorizeOwner(Request $request, Training $training): void
    {
        abort_unless($training->isOwnedBy($request->user()), 403, __('هذا التدريب ليس من تدريباتك.'));
    }
}
