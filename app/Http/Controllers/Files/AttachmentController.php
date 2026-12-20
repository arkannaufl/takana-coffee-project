<?php

namespace App\Http\Controllers\Files;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = $request->user();

        abort_unless($user !== null && $this->canView($user, $attachment), 403);

        return Storage::disk('local')->download($attachment->path);
    }

    private function canView($user, Attachment $attachment): bool
    {
        if ($user->id === $attachment->uploaded_by) {
            return true;
        }

        if ($user->role === 'admin') {
            return true;
        }

        return $user->role === 'manager' && $user->division === 'operasional';
    }
}
