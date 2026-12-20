<?php

namespace App\Services;

use App\Enums\AttachmentKind;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class AttachmentService
{
    public function store(
        UploadedFile $file,
        Model $attachable,
        AttachmentKind $kind,
        ?User $by = null,
        int $maxWidth = 1600,
    ): Attachment {
        $manager = new ImageManager(Driver::class);
        $encoded = $manager->decodePath($file->getRealPath())
            ->scaleDown(width: $maxWidth)
            ->encode(new JpegEncoder(quality: 75));

        $path = 'attachments/'.now()->format('Y/m').'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $encoded->toString());

        return Attachment::create([
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'path' => $path,
            'kind' => $kind->value,
            'uploaded_by' => $by?->id,
        ]);
    }

    public function purgeExpired(?int $months = null): int
    {
        $months ??= (int) setting('photo_retention_months', 2);

        $expired = Attachment::query()
            ->where('created_at', '<', now()->subMonths($months))
            ->get();

        $deleted = 0;

        foreach ($expired as $attachment) {
            Storage::disk('local')->delete($attachment->path);
            $attachment->delete();
            $deleted++;
        }

        return $deleted;
    }
}
