<?php

namespace App\Services;

use App\Contracts\AiAnalysisServiceInterface;
use App\Enums\CandidateAssessmentStatus;
use App\Jobs\AssessCandidateJob;
use App\Models\Candidature;
use App\Models\CandidateAssessment;

/**
 * Orchestration de l'évaluation IA approfondie d'un candidat — un appel
 * AiAnalysisServiceInterface::assessCandidate() sur le dossier réel assemblé
 * par CandidatureCompatibilityService (voir AssessCandidateJob, qui exécute
 * cet appel en arrière-plan).
 */
class CandidateAssessmentService
{
    public function __construct(
        private readonly AiAnalysisServiceInterface $aiAnalysisService,
    ) {}

    public function find(string $candidatureId): ?CandidateAssessment
    {
        return CandidateAssessment::where('candidature_id', $candidatureId)->first();
    }

    /**
     * Régénère l'évaluation si elle existe déjà (une évaluation par
     * candidature — voir la contrainte unique sur candidature_id).
     */
    public function create(Candidature $candidature, ?string $exchangeNotes = null): CandidateAssessment
    {
        $assessment = CandidateAssessment::updateOrCreate(
            ['candidature_id' => $candidature->id],
            ['status' => CandidateAssessmentStatus::PENDING],
        );

        // Appel Claude déporté en file d'attente : la réponse HTTP ne doit pas
        // attendre l'évaluation (voir AssessCandidateJob, qui notifie
        // l'entreprise par webhook une fois le résultat disponible). Le client
        // suit la progression via `status` sur GET /candidatures/{id}/assessment.
        AssessCandidateJob::dispatch($assessment->id, $candidature->id, $exchangeNotes);

        return $assessment->fresh();
    }

    /**
     * Classe tous les candidats évalués pour une même offre — au moins 2
     * évaluations complètes requises, sinon comparaison sans objet.
     *
     * @return array<int, array{name: string, rank: int, reason: string}>
     */
    public function compareForJobOffer(string $jobOfferId): array
    {
        $assessed = Candidature::where('job_offer_id', $jobOfferId)
            ->whereHas('assessment', fn ($query) => $query->where('status', CandidateAssessmentStatus::COMPLETED))
            ->with('assessment')
            ->get();

        if ($assessed->count() < 2) {
            return [];
        }

        $candidates = $assessed
            ->map(fn (Candidature $c) => ['name' => $c->candidate_name, 'overallScore' => $c->assessment->overall_score])
            ->all();

        return $this->aiAnalysisService->compareCandidates($candidates)['ranking'];
    }
}
