<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects automated submissions to the public forms before they are stored or
 * any email is sent. Pairs with the <x-spam-guard /> Blade component, which
 * renders the honeypot and the encrypted timestamp this checks.
 *
 * - Honeypot: a hidden field people never see; bots fill it.
 * - Timestamp: missing (posted without loading the form), forged, too fast
 *   (bots submit within a second) or stale.
 */
class BlockFormSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('spam.enabled')) {
            return $next($request);
        }

        $reason = $this->detect($request);

        if ($reason === null) {
            return $next($request);
        }

        Log::info('Blocked form spam', [
            'reason' => $reason,
            'path'   => $request->path(),
            'ip'     => $request->ip(),
        ]);

        return back()
            ->withInput($request->except([config('spam.honeypot_field'), config('spam.timestamp_field')]))
            ->withErrors(['form' => 'We could not accept this submission. Please wait a few seconds and submit the form again.']);
    }

    private function detect(Request $request): ?string
    {
        if (filled($request->input(config('spam.honeypot_field')))) {
            return 'honeypot';
        }

        $token = $request->input(config('spam.timestamp_field'));
        if (! is_string($token) || $token === '') {
            return 'missing-timestamp';
        }

        try {
            $renderedAt = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return 'invalid-timestamp';
        }

        $elapsed = time() - $renderedAt;

        if ($elapsed < (int) config('spam.min_seconds')) {
            return 'too-fast';
        }
        if ($elapsed > (int) config('spam.max_seconds')) {
            return 'expired';
        }

        return null;
    }
}
