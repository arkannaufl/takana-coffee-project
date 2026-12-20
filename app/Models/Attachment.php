<?php

namespace App\Models;

use App\Enums\AttachmentKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Attachment extends Model
{
    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'path',
        'kind',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => AttachmentKind::class,
        ];
    }

    public function url(): string
    {
        return URL::temporarySignedRoute(
            'files.show',
            now()->addMinutes(10),
            ['attachment' => $this->id]
        );
    }
}
