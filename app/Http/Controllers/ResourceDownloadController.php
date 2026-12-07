<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\TrainingResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Serves uploaded materials only to the trainer and the registered attendees. */
class ResourceDownloadController extends Controller
{
    public function __invoke(Request $request, Training $training, TrainingResource $resource)
    {
        abort_unless((int) $resource->training_id === (int) $training->id && $resource->isFile(), 404);
        abort_unless($training->canSeeMeetingUrl($request->user()), 403);

        $disk = Storage::disk(TrainingResource::disk());
        abort_unless($disk->exists($resource->path), 404);

        $name = $resource->original_name ?: basename($resource->path);
        $inline = $resource->isPlayable() && $request->boolean('play');

        if (config('filesystems.disks.'.TrainingResource::disk().'.driver') !== 'local') {
            return redirect()->away($disk->temporaryUrl($resource->path, now()->addMinutes(30), [
                'ResponseContentDisposition' => ($inline ? 'inline' : 'attachment').'; filename*=UTF-8\'\''.rawurlencode($name),
                'ResponseContentType' => $resource->mime ?: 'application/octet-stream',
            ]));
        }

        // BinaryFileResponse supports Range requests, so videos can seek.
        return response()->file($disk->path($resource->path), [
            'Content-Type' => $resource->mime ?: 'application/octet-stream',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename*=UTF-8\'\''.rawurlencode($name),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
