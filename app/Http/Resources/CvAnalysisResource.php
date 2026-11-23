<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * Mirroir de backend/src/cv-analysis/dto/cv-analysis.vm.ts.
 */
#[OA\Schema(
    schema: 'CvAnalysis',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'fileName', type: 'string'),
        new OA\Property(property: 'analysisScore', type: 'number', nullable: true),
        new OA\Property(property: 'recommendations', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
        new OA\Property(property: 'uploadDate', type: 'string', format: 'date-time'),
        new OA\Property(property: 'status', type: 'string', enum: ['ANALYZING', 'COMPLETED', 'FAILED']),
        new OA\Property(property: 'source', type: 'string', enum: ['visitor', 'member']),
        new OA\Property(property: 'candidateName', type: 'string', nullable: true),
        new OA\Property(property: 'candidateEmail', type: 'string', nullable: true),
        new OA\Property(property: 'candidatePhone', type: 'string', nullable: true),
        new OA\Property(property: 'hasFile', type: 'boolean'),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updatedAt', type: 'string', format: 'date-time'),
    ]
)]
class CvAnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fileName' => $this->filename,
            'analysisScore' => $this->analysis_score,
            'recommendations' => $this->recommendations ?? [],
            'uploadDate' => $this->upload_date,
            'status' => $this->status->value,
            'source' => $this->source ?? 'member',
            'candidateName' => $this->candidate_name,
            'candidateEmail' => $this->candidate_email,
            'candidatePhone' => $this->candidate_phone,
            'profile' => $this->profile,
            'hasFile' => ! empty($this->stored_file),
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}
