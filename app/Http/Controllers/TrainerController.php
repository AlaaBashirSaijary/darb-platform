<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrainingRequest;
use App\Http\Requests\UpdateTrainingRequest;
use App\Models\Image;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $all = $user->trainings()->withCount(['holders as attendees_count', 'registrations as pending_count' => fn ($q) => $q->where('status', 'pending')])->orderBy('starts_at')->get();
        $upcoming = $all->filter(fn ($t) => ! $t->hasEnded())->values();

        return view('trainer.index', [
            'upcoming' => $upcoming,
            'past' => $all->filter(fn ($t) => $t->hasEnded())->sortByDesc('starts_at')->values(),
            'next' => $upcoming->first(),
            'stats' => [
                'sessions' => $all->count(),
                'upcoming' => $upcoming->count(),
                'registrants' => (int) $all->sum('attendees_count'),
                'courses' => $user->courses()->count(),
                'students' => (int) $user->courses()->withCount('students')->get()->sum('students_count'),
            ],
        ]);
    }

    public function create(Request $request)
    {
        return view('trainer.create', ['preTrack' => $request->user()->tracks()->whereKey((int) $request->query('track'))->value('id')]);
    }

    public function store(StoreTrainingRequest $request): RedirectResponse
    {
        $training = $request->user()->trainings()->create(
            collect($request->validated())->except(['cover', 'remove_cover'])->all() + Image::coverChanges($request, $request->user())
        );
        $training->track?->grantSession($training);

        return redirect()->route('trainer.index')->with('status', __('تم نشر التدريب.'));
    }

    public function destroy(Request $request, Training $training): RedirectResponse
    {
        abort_unless($training->isOwnedBy($request->user()), 403, __('هذا التدريب ليس من تدريباتك.'));
        Image::forget($training->cover_key);
        $training->delete();

        return back()->with('status', __('تم حذف التدريب.'));
    }

    public function edit(Request $request, Training $training)
    {
        $this->authorizeOwner($request, $training);

        return view('trainer.edit', ['training' => $training]);
    }

    public function update(UpdateTrainingRequest $request, Training $training): RedirectResponse
    {
        $this->authorizeOwner($request, $training);
        $oldTrack = $training->track;
        $training->update(
            collect($request->validated())->except(['cover', 'remove_cover'])->all() + Image::coverChanges($request, $request->user(), $training->cover_key)
        );
        if ((int) ($oldTrack?->id) !== (int) $training->track_id) {
            $oldTrack?->revokeSession($training);
            $training->refresh()->track?->grantSession($training);
        }

        return redirect()->route('trainer.index')->with('status', __('تم تحديث التدريب.'));
    }

    public function attendees(Request $request, Training $training)
    {
        $this->authorizeOwner($request, $training);

        return view('trainer.attendees', [
            'training' => $training,
            'attendees' => $training->attendees()->withPivot('id', 'amount', 'currency')->orderBy('registrations.created_at')->get(),
            'pending' => $training->registrations()->with('user')->where('status', 'pending')->orderBy('created_at')->get(),
        ]);
    }

    public function attendeesCsv(Request $request, Training $training)
    {
        $this->authorizeOwner($request, $training);
        $rows = $training->attendees()->orderBy('registrations.created_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic correctly
            fputcsv($out, [__('الاسم'), __('البريد'), __('تاريخ التسجيل')]);
            foreach ($rows as $u) {
                // Neutralise spreadsheet formulas in user-controlled cells.
                $safe = fn (string $v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
                fputcsv($out, [$safe($u->name), $safe($u->email), $u->pivot->created_at]);
            }
            fclose($out);
        }, 'attendees-'.$training->id.'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function authorizeOwner(Request $request, Training $training): void
    {
        abort_unless($training->isOwnedBy($request->user()), 403, __('هذا التدريب ليس من تدريباتك.'));
    }
}
