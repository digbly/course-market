<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Actions\Catalog\HandleMediaUpload;
use Modules\Lms\Models\MediaAsset;
use RuntimeException;

class MediaController extends Controller
{
    public function __construct(protected HandleMediaUpload $media) {}

    public function index(Request $request): View
    {
        $userId = (string) $request->user()->getKey();
        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));

        $types = [
            MediaAsset::TYPE_VIDEO,
            MediaAsset::TYPE_AUDIO,
            MediaAsset::TYPE_PDF,
            MediaAsset::TYPE_IMAGE,
            MediaAsset::TYPE_SUBTITLE,
        ];

        $assets = MediaAsset::query()
            ->where('owner_id', $userId)
            ->where('status', '!=', MediaAsset::STATUS_DELETED)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('original_name', 'like', "%{$search}%");
                });
            })
            ->when($type !== '' && in_array($type, $types, true), fn ($query) => $query->where('type', $type))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('frontend.instructor.media.index', [
            'title' => __('lms_catalog.instructor.media.title'),
            'assets' => $assets,
            'types' => $types,
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
            'maxSizes' => [
                'video' => $this->media->maxSizeMb(MediaAsset::TYPE_VIDEO),
                'audio' => $this->media->maxSizeMb(MediaAsset::TYPE_AUDIO),
                'document' => $this->media->maxSizeMb(MediaAsset::TYPE_PDF),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $largestKb = max(
            $this->media->maxSizeKb(MediaAsset::TYPE_VIDEO),
            $this->media->maxSizeKb(MediaAsset::TYPE_AUDIO),
            $this->media->maxSizeKb(MediaAsset::TYPE_PDF),
            $this->media->maxSizeKb(MediaAsset::TYPE_IMAGE),
            1
        );

        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.$largestKb],
            'title' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => __('lms_catalog.validation.media_required'),
            'file.max' => __('lms_catalog.instructor.media.errors.too_large', [
                'size' => max(
                    $this->media->maxSizeMb(MediaAsset::TYPE_VIDEO),
                    $this->media->maxSizeMb(MediaAsset::TYPE_AUDIO),
                    $this->media->maxSizeMb(MediaAsset::TYPE_PDF)
                ),
            ]),
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $type = $this->media->detectType($file);

        if ($type === null) {
            throw ValidationException::withMessages([
                'file' => __('lms_catalog.instructor.media.errors.type_unsupported'),
            ]);
        }

        if ((int) $file->getSize() > $this->media->maxSizeBytes($type)) {
            throw ValidationException::withMessages([
                'file' => __('lms_catalog.instructor.media.errors.too_large', [
                    'size' => $this->media->maxSizeMb($type),
                ]),
            ]);
        }

        try {
            $this->media->storeLms(
                $file,
                (string) $request->user()->getKey(),
                filled($data['title'] ?? null) ? (string) $data['title'] : null,
                $type
            );
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'file' => $exception->getMessage() === 'too_large'
                    ? __('lms_catalog.instructor.media.errors.too_large', ['size' => $this->media->maxSizeMb($type)])
                    : __('lms_catalog.instructor.media.errors.type_unsupported'),
            ]);
        }

        return redirect()
            ->to(lms_route('instructor.media.index'))
            ->with('success', __('lms_catalog.instructor.media.notices.uploaded'));
    }

    public function destroy(Request $request, MediaAsset $media): RedirectResponse
    {
        abort_if(
            (string) $media->owner_id !== (string) $request->user()->getKey(),
            403,
            __('lms_catalog.instructor.media.errors.not_owned')
        );

        $media->status = MediaAsset::STATUS_DELETED;
        $media->save();

        if (filled($media->path)) {
            try {
                Storage::disk($media->disk ?: 'local')->delete((string) $media->path);
            } catch (\Throwable) {
                // The row is still marked deleted when the file cannot be removed.
            }
        }

        return redirect()
            ->to(lms_route('instructor.media.index'))
            ->with('success', __('lms_catalog.instructor.media.notices.deleted'));
    }
}
