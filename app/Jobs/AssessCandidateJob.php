<?php

namespace App\Jobs;

use App\Contracts\AiAnalysisServiceInterface;
use App\Enums\CandidateAssessmentStatus;
use App\Models\CandidateAssessment;
use App\Models\Candidature;
use App\Services\CandidatureCompatibilityService;
use App\Services\WebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Évaluation IA approfondie d'un candidat en arrière-plan (voir
 * ProcessPitchVideoJob) — c'est l'appel Claude le plus coûteux et le plus
 * fréquent du module recrutement (un par candidature, sans cache, contrairement
 * à AnthropicService::compareCandidates qui en a un de 72h), d'où la priorité
 * sur ce job plutôt que sur l'endpoint de comparaison lui-même.
 */
class AssessCandidateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $assessmentId,
        public readonly string $candidatureId,
        public readonly ?string $exchangeNotes = null,
    ) {}

    public function handle(
        AiAnalysisServiceInterface $aiAnalysisService,
        WebhookService $webhookService,
        CandidatureCompatibilityService $compatibilityService,
    ): void {
        $assessment = CandidateAssessment::find($this->assessmentId);

        if (! $assessment) {
            return;
        }

        $candidature = Candidature::with('jobOffer')->find($this->candidatureId);

        if (! $candidature) {
            $assessment->update(['status' => CandidateAssessmentStatus::FAILED]);

            return;
        }

        try {
            $job = $compatibilityService->jobData($candidature);
            $result = $job
                ? $aiAnalysisService->assessCandidate(
                    $compatibilityService->candidateData($candidature),
                    $job,
                    $this->exchangeNotes ?? '',
                )
                : null;

            // IA indisponible : échec assumé plutôt que des scores inventés.
            if ($result === null) {
                $assessment->update(['status' => CandidateAssessmentStatus::FAILED]);

                return;
            }

            $technicalScore = $result['technicalScore'];
            $culturalFitScore = $result['culturalFitScore'];
            $softSkillsScore = $result['softSkillsScore'];
            $overallScore = (int) round(($technicalScore + $culturalFitScore + $softSkillsScore) / 3);

            $assessment->update([
                'technical_score' => $technicalScore,
                'cultural_fit_score' => $culturalFitScore,
                'soft_skills_score' => $softSkillsScore,
                'overall_score' => $overallScore,
                'skills_test' => $result['questions'],
                'soft_skills_feedback' => $result['feedback'],
                'status' => CandidateAssessmentStatus::COMPLETED,
            ]);

            if ($companyId = $candidature->jobOffer?->company_id) {
                $webhookService->dispatch($companyId, 'candidate_assessment.completed', [
                    'candidatureId' => $candidature->id,
                    'assessmentId' => $assessment->id,
                    'overallScore' => $overallScore,
                    'technicalScore' => $technicalScore,
                    'culturalFitScore' => $culturalFitScore,
                    'softSkillsScore' => $softSkillsScore,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('Candidate assessment failed: '.$e->getMessage());
            $assessment->update(['status' => CandidateAssessmentStatus::FAILED]);
        }
    }
}
