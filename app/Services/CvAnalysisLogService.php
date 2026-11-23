<?php

namespace App\Services;

use App\Enums\CVStatus;
use App\Models\CvAnalysis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Journal des analyses de CV réellement effectuées. L'analyse elle-même
 * tourne côté standard (route Next /api/analyse-cv) et ne passe par le
 * backend que pour consommer le quota : sans cette trace, la table
 * `cv_analysis` restait vide et les tableaux de bord admin (CV analysés,
 * évolution, activité mensuelle) n'avaient rien de réel à compter.
 */
class CvAnalysisLogService
{
    public const FEATURE_KEY = 'cv_analysis';

    /**
     * À appeler quand une tentative `cv_analysis` vient d'être consommée :
     * le quota n'est débité qu'après une analyse réussie.
     */
    public function record(
        mixed $filename,
        mixed $score,
        mixed $recommendations = null,
        array $meta = [],
    ): CvAnalysis {
        $name = is_string($filename) ? trim($filename) : '';
        $profile = is_array($meta['profile'] ?? null) ? $meta['profile'] : null;

        return CvAnalysis::create([
            'filename' => $name !== '' ? mb_substr($name, 0, 255) : 'CV',
            'analysis_score' => is_numeric($score) ? max(0, min(100, (int) $score)) : 0,
            // Jamais null : le backoffice lit `recommendations.length`.
            'recommendations' => collect(is_array($recommendations) ? $recommendations : [])
                ->filter(fn ($r) => is_string($r) && trim($r) !== '')
                ->map(fn (string $r) => mb_substr(trim($r), 0, 500))
                ->take(10)->values()->all(),
            'upload_date' => now(),
            'status' => CVStatus::COMPLETED,
            'source' => ($meta['source'] ?? 'member') === 'visitor' ? 'visitor' : 'member',
            'device_id' => isset($meta['device_id']) ? mb_substr((string) $meta['device_id'], 0, 255) : null,
            'user_id' => isset($meta['user_id']) ? (string) $meta['user_id'] : null,
            'stored_file' => $this->storeFile($name, $meta['file'] ?? null),
            'profile' => $profile,
            'candidate_name' => $this->text($profile['fullName'] ?? null),
            'candidate_email' => $this->text($profile['email'] ?? null),
            'candidate_phone' => $this->text($profile['phone'] ?? null),
        ]);
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? mb_substr($value, 0, 255) : null;
    }

    /** Fichier d'origine (base64) conservé sur le disque privé, lisible seulement via l'endpoint admin. */
    private function storeFile(string $name, mixed $base64): ?string
    {
        if (! is_string($base64) || $base64 === '') {
            return null;
        }
        $binary = base64_decode($base64, true);
        if ($binary === false || strlen($binary) > 8 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $ext = in_array($ext, ['pdf', 'docx'], true) ? $ext : 'pdf';
        $path = 'cv-analysis/'.Str::uuid().'.'.$ext;
        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
