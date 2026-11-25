<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\UserSubscriptionRepositoryInterface;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Points d'entrée pour un cron externe (cron-job.org…). Protégés par le secret
 * CRON_SECRET, transmis en en-tête `Authorization: Bearer …` ou en `?token=`.
 */
class CronController extends Controller
{
    public function expireSubscriptions(Request $request, UserSubscriptionRepositoryInterface $subscriptions): JsonResponse
    {
        if (! $this->authorizeCron($request)) {
            return $this->unauthorizedCronResponse($request);
        }

        return response()->json(['expired' => $subscriptions->expireOverdue()]);
    }

    /**
     * Traite la file d'attente IA (AnalyzeCvJob, AssessCandidateJob…) — pas de
     * worker permanent possible sur cet hébergement mutualisé, donc un cron
     * externe (cron-job.org, toutes les minutes) déclenche `queue:work` via
     * HTTP, borné à 50s pour rester sous les timeouts habituels d'un webcron
     * et de la requête PHP elle-même.
     */
    public function processQueue(Request $request, ConsoleKernel $artisan): JsonResponse
    {
        if (! $this->authorizeCron($request)) {
            return $this->unauthorizedCronResponse($request);
        }

        $exitCode = $artisan->call('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 50,
            '--tries' => 3,
        ]);

        return response()->json(['exitCode' => $exitCode]);
    }

    private function authorizeCron(Request $request): bool
    {
        $secret = (string) config('services.cron.secret');
        $given = (string) ($request->bearerToken() ?? $request->query('token', ''));

        return $secret !== '' && hash_equals($secret, trim($given));
    }

    private function unauthorizedCronResponse(Request $request): JsonResponse
    {
        if ((string) config('services.cron.secret') === '') {
            return response()->json(['message' => 'CRON_SECRET non configuré sur le serveur'], 401);
        }

        return response()->json(['message' => 'Token invalide'], 401);
    }
}
