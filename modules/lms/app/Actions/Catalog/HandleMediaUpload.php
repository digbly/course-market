<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Models\MediaItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Lms\Models\MediaAsset;
use RuntimeException;

/**
 * Stores uploaded files either in the core media library (MediaItem, used for
 * public images) or in the LMS media table (MediaAsset, used by lessons and the
 * instructor media library).
 */
class HandleMediaUpload
{
    /**
     * @return array<string, list<string>>
     */
    public static function allowedExtensions(): array
    {
        return [
            MediaAsset::TYPE_VIDEO => ['mp4', 'mov', 'webm', 'mkv', 'avi', 'm4v'],
            MediaAsset::TYPE_AUDIO => ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'flac'],
            MediaAsset::TYPE_PDF => ['pdf'],
            MediaAsset::TYPE_IMAGE => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'],
            MediaAsset::TYPE_SUBTITLE => ['srt', 'vtt', 'ass', 'ssa'],
        ];
    }

    /**
     * Detect the LMS media type from a file's extension or MIME type.
     */
    public function detectType(UploadedFile $file): ?string
    {
        $extension = Str::lower((string) $file->getClientOriginalExtension());
        $mime = Str::lower((string) ($file->getClientMimeType() ?: $file->getMimeType()));

        foreach (self::allowedExtensions() as $type => $extensions) {
            if ($extension !== '' && in_array($extension, $extensions, true)) {
                return $type;
            }
        }

        return match (true) {
            str_starts_with($mime, 'video/') => MediaAsset::TYPE_VIDEO,
            str_starts_with($mime, 'audio/') => MediaAsset::TYPE_AUDIO,
            $mime === 'application/pdf' => MediaAsset::TYPE_PDF,
            str_starts_with($mime, 'image/') => MediaAsset::TYPE_IMAGE,
            in_array($mime, ['text/vtt', 'application/x-subrip', 'text/srt'], true) => MediaAsset::TYPE_SUBTITLE,
            default => null,
        };
    }

    public function maxSizeMb(string $type): int
    {
        return match ($type) {
            MediaAsset::TYPE_VIDEO => (int) config('lms.media.max_video_mb', 2048),
            MediaAsset::TYPE_AUDIO => (int) config('lms.media.max_audio_mb', 512),
            MediaAsset::TYPE_IMAGE, MediaAsset::TYPE_SUBTITLE => (int) config('lms.media.max_image_mb', 20),
            default => (int) config('lms.media.max_document_mb', 100),
        };
    }

    public function maxSizeKb(string $type): int
    {
        return $this->maxSizeMb($type) * 1024;
    }

    public function maxSizeBytes(string $type): int
    {
        return $this->maxSizeMb($type) * 1024 * 1024;
    }

    /**
     * Store a file in the LMS media table under lms/media/{owner}/...
     */
    public function storeLms(
        UploadedFile $file,
        string $ownerId,
        ?string $title = null,
        ?string $type = null,
        string $disk = 'local'
    ): MediaAsset {
        $type ??= $this->detectType($file);

        if ($type === null) {
            throw new RuntimeException('unsupported');
        }

        $size = (int) ($file->getSize() ?: 0);

        if ($size > $this->maxSizeBytes($type)) {
            throw new RuntimeException('too_large');
        }

        $directory = 'lms/media/'.$ownerId;
        $path = $file->store($directory, $disk);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('upload_failed');
        }

        $url = null;

        try {
            $url = Storage::disk($disk)->url($path);
        } catch (\Throwable) {
            $url = null;
        }

        $originalName = (string) $file->getClientOriginalName();
        $mime = $file->getClientMimeType() ?: $file->getMimeType();

        return MediaAsset::query()->create([
            'owner_id' => $ownerId,
            'type' => $type,
            'title' => filled($title) ? (string) $title : pathinfo($originalName, PATHINFO_FILENAME),
            'original_name' => $originalName,
            'path' => $path,
            'disk' => $disk,
            'url' => $url,
            'mime_type' => $mime,
            'size' => $size,
            'status' => MediaAsset::STATUS_READY,
        ]);
    }

    /**
     * Store an image in the core media library and return the MediaItem id.
     */
    public function storeCore(UploadedFile $file, string $title, ?string $uploaderId = null): MediaItem
    {
        $item = MediaItem::query()->create([
            'title' => $title,
            'uploaded_by' => $uploaderId,
        ]);

        $item->addMedia($file)->toMediaCollection('default');

        return $item->refresh();
    }
}
