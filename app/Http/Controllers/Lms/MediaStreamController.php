<?php

namespace App\Http\Controllers\Lms;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\MediaAsset;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Streams lesson media (video, audio, PDF and attachments) after verifying the
 * caller may access it. Raw storage paths are never exposed in lesson views.
 */
class MediaStreamController extends Controller
{
    public function show(Request $request, MediaAsset $media, EnrollmentAccess $access): BinaryFileResponse|Response|RedirectResponse
    {
        if ($media->status === MediaAsset::STATUS_DELETED) {
            abort(404);
        }

        $user = $request->user();

        $lessons = Lesson::query()
            ->with('course')
            ->where('is_published', true)
            ->where(function ($query) use ($media): void {
                $query->where('media_id', $media->getKey());

                try {
                    $query->orWhereJsonContains('attachment_media_ids', $media->getKey());
                } catch (Throwable) {
                    // JSON query support depends on the SQLite build; media_id
                    // remains the authoritative relation for lesson content.
                }
            })
            ->get();

        $allowed = false;

        if ($user !== null) {
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                $allowed = true;
            }

            if ((string) $media->owner_id === (string) $user->getKey()) {
                $allowed = true;
            }

            if (! $allowed) {
                foreach ($lessons as $lesson) {
                    $course = $lesson->course;

                    if ($course === null) {
                        continue;
                    }

                    if ((string) $course->instructor_id === (string) $user->getKey()
                        || $course->coInstructors()->whereKey($user->getKey())->exists()
                        || $access->hasAccess((string) $user->getKey(), (string) $course->getKey())) {
                        $allowed = true;
                        break;
                    }
                }
            }
        }

        if (! $allowed) {
            foreach ($lessons as $lesson) {
                if ($lesson->is_free_preview && $lesson->course?->isPublic()) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            abort(403);
        }

        $disk = Storage::disk($media->disk ?: 'local');

        try {
            $exists = $disk->exists((string) $media->path);
        } catch (Throwable) {
            $exists = false;
        }

        if (! $exists) {
            if (filled($media->url)) {
                return redirect()->away((string) $media->url);
            }

            abort(404);
        }

        $filename = $media->original_name ?: basename((string) $media->path);
        $download = $request->boolean('download') || ($media->type === MediaAsset::TYPE_PDF && $request->boolean('download'));

        $headers = [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=0, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.addslashes($filename).'"',
        ];

        try {
            $path = $disk->path((string) $media->path);

            if (is_file($path)) {
                return response()->file($path, $headers);
            }
        } catch (Throwable) {
            // Remote disks have no local path; fall through to a streamed response.
        }

        return $disk->response((string) $media->path, $filename, $headers);
    }
}
