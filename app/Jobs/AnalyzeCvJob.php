<?php

namespace App\Jobs;

use App\Contracts\AiAnalysisServiceInterface;
use App\Enums\CVStatus;
use App\Models\CvAnalysis;
use App\Repositories\Contracts\CvAnalysisRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Analyse IA d'un CV en arrière-plan (voir ProcessPitchVideoJob pour le même
 * principe) — pour ne pas bloquer la requête HTTP de création le temps que
 * Claude réponde. Le fichier a déjà été stocké par CvAnalysisService::create()
 * sous `cv-analysis/{uuid}.{ext}` ; l'extension d'origine suffit à l'extraction
 * de texte (le nom de fichier original n'est de toute façon jamais persisté).
 */
class AnalyzeCvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly string $cvAnalysisId) {}

    public function handle(AiAnalysisServiceInterface $aiAnalysisService, CvAnalysisRepositoryInterface $cvAnalysisRepository): void
    {
        $cv = CvAnalysis::find($this->cvAnalysisId);

        if (! $cv) {
            return;
        }

        $relativePath = 'cv-analysis/'.basename($cv->filename);

        try {
            $binary = Storage::disk('public')->get($relativePath);
            $mimeType = Storage::disk('public')->mimeType($relativePath);

            if ($binary === null) {
                throw new \RuntimeException("CV file not found at {$relativePath}");
            }

            $result = $aiAnalysisService->analyzeCV($binary, (string) $mimeType, basename($relativePath));

            $cvAnalysisRepository->update($cv, [
                'analysis_score' => $result['score'],
                'recommendations' => $result['recommendations'],
                'status' => CVStatus::COMPLETED,
            ]);
        } catch (Throwable $e) {
            Log::error('CV analysis failed: '.$e->getMessage());
            $cvAnalysisRepository->update($cv, ['status' => CVStatus::FAILED]);
        }
    }
}
