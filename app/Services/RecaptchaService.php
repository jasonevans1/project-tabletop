<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaService
{
    private const SITE_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public function verify(string $token, string $action = 'submit'): bool
    {
        // Skip in testing environment
        if (app()->environment('testing')) {
            return true;
        }

        // Skip if disabled or not configured
        if (! config('recaptcha.enabled', true) || empty(config('recaptcha.api_secret_key'))) {
            return true;
        }

        // Skip if IP is in skip list
        if (in_array(request()->ip(), config('recaptcha.skip_ip', []))) {
            return true;
        }

        try {
            $result = $this->siteVerify($token);

            if ($result['success'] !== true) {
                Log::warning('reCAPTCHA failed', [
                    'action' => $action,
                    'ip' => request()->ip(),
                    'errors' => $result['errors'],
                ]);

                return false;
            }

            // For v3, check score threshold
            if (config('recaptcha.version') === 'v3') {
                $score = $result['score'];
                $threshold = config('recaptcha.score_threshold', 0.5);

                Log::info('reCAPTCHA verified', [
                    'action' => $action,
                    'score' => $score,
                    'threshold' => $threshold,
                    'ip' => request()->ip(),
                ]);

                return $score >= $threshold;
            }

            return true;
        } catch (\Exception $e) {
            // Fail open: Log error but allow user (prevents blocking due to Google downtime)
            Log::error('reCAPTCHA verification failed', [
                'error' => $e->getMessage(),
                'action' => $action,
                'ip' => request()->ip(),
            ]);

            return true; // Fail open for better UX
        }
    }

    /**
     * Connection errors and non-200 responses count as a failed verification.
     *
     * @return array{success: bool, score: float|null, errors: array<mixed>}
     */
    private function siteVerify(string $token): array
    {
        $failure = fn (string $error): array => ['success' => false, 'score' => null, 'errors' => [$error]];

        if ($token === '') {
            return $failure('missing-input-response');
        }

        try {
            $response = Http::asForm()
                ->withoutRedirecting()
                ->timeout(60)
                ->post(self::SITE_VERIFY_URL, array_filter([
                    'secret' => config('recaptcha.api_secret_key'),
                    'response' => $token,
                    'remoteip' => request()->ip(),
                ]));
        } catch (ConnectionException) {
            return $failure('connection-failed');
        }

        if ($response->status() !== 200) {
            return $failure('bad-response');
        }

        $score = $response->json('score');

        return [
            'success' => $response->json('success') === true,
            'score' => is_numeric($score) ? (float) $score : null,
            'errors' => (array) $response->json('error-codes', []),
        ];
    }
}
