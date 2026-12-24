<?php

namespace App\Http\Controllers;

use App\Models\CancellationRequest;
use Illuminate\Support\Facades\Storage;

class RefundProofController extends Controller
{
    public function show(CancellationRequest $cancellation)
    {
        $cancellation->loadMissing('order');
        abort_unless($cancellation->order && $cancellation->refund_proof_path, 404);
        $this->authorize('view', $cancellation->order);

        $path = ltrim((string) $cancellation->refund_proof_path, '/');
        abort_if(
            preg_match('/^https?:\/\//i', $path) === 1
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || ! str_starts_with($path, 'refunds/'),
            404
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'X-Download-Options' => 'noopen',
        ]);
    }
}
