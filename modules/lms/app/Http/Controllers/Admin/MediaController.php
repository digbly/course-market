<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Services\AuditLogger;

class MediaController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));
        $owner = trim((string) $request->query('owner', ''));

        $types = [
            MediaAsset::TYPE_VIDEO,
            MediaAsset::TYPE_AUDIO,
            MediaAsset::TYPE_PDF,
            MediaAsset::TYPE_IMAGE,
            MediaAsset::TYPE_SUBTITLE,
        ];

        $statuses = [
            MediaAsset::STATUS_UPLOADED,
            MediaAsset::STATUS_QUEUED,
            MediaAsset::STATUS_PROCESSING,
            MediaAsset::STATUS_READY,
            MediaAsset::STATUS_FAILED,
            MediaAsset::STATUS_DELETED,
        ];

        $media = MediaAsset::query()
            ->with('owner')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('original_name', 'like', "%{$search}%");
                });
            })
            ->when($type !== '' && in_array($type, $types, true), fn (Builder $query) => $query->where('type', $type))
            ->when($status !== '' && in_array($status, $statuses, true), fn (Builder $query) => $query->where('status', $status))
            ->when($owner !== '', fn (Builder $query) => $query->whereHas(
                'owner',
                fn (Builder $ownerQuery) => $ownerQuery
                    ->where('name', 'like', "%{$owner}%")
                    ->orWhere('email', 'like', "%{$owner}%")
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('lms::admin.media.index', [
            'title' => __('lms_catalog.admin.media.title'),
            'media' => $media,
            'types' => $types,
            'statuses' => $statuses,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'owner' => $owner,
            ],
            'abilities' => [
                'delete' => $this->allows($request, Permission::MediaDelete->value),
            ],
        ]);
    }

    public function destroy(Request $request, MediaAsset $media): RedirectResponse
    {
        $force = $request->boolean('force');

        $media->status = MediaAsset::STATUS_DELETED;
        $media->save();

        if ($force && filled($media->path)) {
            try {
                Storage::disk($media->disk ?: 'local')->delete((string) $media->path);
            } catch (\Throwable) {
                // Keep the row marked as deleted even when the physical file cannot be removed.
            }
        }

        app(AuditLogger::class)->log(
            'media.deleted',
            $media,
            null,
            ['force' => $force, 'path' => $media->path],
            (string) ($request->user()?->getKey() ?? '')
        );

        return back()->with(
            'success',
            __($force ? 'lms_catalog.admin.media.deleted_force_notice' : 'lms_catalog.admin.media.deleted_notice')
        );
    }
}
