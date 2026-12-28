<?php

namespace App\Services;

use App\Models\CvProfile;
use App\Models\StudioDocument;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Studio de création (Portfolio, Présentation IA, Pitch). Les brouillons sont
 * amorcés avec ce que l'on sait réellement du candidat : jamais d'exemples
 * fictifs, ils finiraient partagés sous son nom.
 */
class StudioService
{
    /** @return array<string, StudioDocument> indexés par format */
    public function documentsFor(User $user): array
    {
        $documents = [];
        foreach (StudioDocument::FORMATS as $format) {
            $documents[$format] = $this->documentFor($user, $format);
        }

        return $documents;
    }

    public function documentFor(User $user, string $format): StudioDocument
    {
        $existing = StudioDocument::where('user_id', $user->id)->where('format', $format)->first();

        return $existing ?? StudioDocument::createOrFirst(
            ['user_id' => $user->id, 'format' => $format],
            $this->defaults($user, $format),
        );
    }

    /** @return array<string, mixed> profil extrait du CV, vide s'il n'existe pas */
    private function cv(User $user): array
    {
        return CvProfile::firstWhere('user_id', $user->id)?->data ?? [];
    }

    /** @return list<string> */
    public function skills(User $user): array
    {
        return collect($this->cv($user)['skills'] ?? [])
            ->map(fn ($skill) => is_array($skill) ? ($skill['name'] ?? '') : (string) $skill)
            ->filter()
            ->values()
            ->take(12)
            ->all();
    }

    /** Faits connus sur le candidat, transmis à l'assistant. */
    public function facts(User $user): array
    {
        $cv = $this->cv($user);

        return [
            'name' => $user->name,
            'title' => $user->title ?: ($cv['title'] ?? null),
            'location' => $user->location,
            'bio' => $user->bio,
            'skills' => $this->skills($user),
            'experiences' => array_slice($cv['experiences'] ?? [], 0, 5),
            'educations' => array_slice($cv['educations'] ?? [], 0, 3),
        ];
    }

    /** @param array<string, mixed> $data champs validés par UpdateStudioDocumentRequest */
    public function update(StudioDocument $document, array $data): StudioDocument
    {
        $attributes = [];
        foreach (['headline', 'story'] as $field) {
            if (array_key_exists($field, $data)) {
                // ConvertEmptyStringsToNull : un champ vidé arrive à null.
                $attributes[$field] = (string) $data[$field];
            }
        }
        if (isset($data['theme'])) {
            $attributes['theme'] = $data['theme'];
        }
        if (array_key_exists('items', $data)) {
            $attributes['items'] = array_map(fn (array $item) => $this->item($item), array_values($data['items'] ?? []));
        }

        $document->update($attributes);

        return $document;
    }

    public function share(StudioDocument $document): StudioDocument
    {
        if (! $document->share_token) {
            $document->update(['share_token' => Str::random(40)]);
        }

        return $document;
    }

    public function unshare(StudioDocument $document): StudioDocument
    {
        $document->update(['share_token' => null]);

        return $document;
    }

    public function findShared(string $token): ?StudioDocument
    {
        return StudioDocument::with('user')->where('share_token', $token)->first();
    }

    /** @param array<string, mixed> $item */
    public function item(array $item): array
    {
        return [
            'id' => (string) ($item['id'] ?? '') ?: (string) Str::uuid(),
            'title' => (string) ($item['title'] ?? ''),
            'context' => (string) ($item['context'] ?? ''),
            'result' => (string) ($item['result'] ?? ''),
            'resultLabel' => (string) ($item['resultLabel'] ?? ''),
        ];
    }

    private function defaults(User $user, string $format): array
    {
        $cv = $this->cv($user);
        $title = (string) ($user->title ?: ($cv['title'] ?? ''));
        $bio = (string) $user->bio;
        $item = fn (string $title, string $context = '') => $this->item(['title' => $title, 'context' => $context]);

        [$headline, $items] = match ($format) {
            'portfolio' => [
                $title,
                collect($cv['experiences'] ?? [])->take(3)->map(fn (array $e) => $item(
                    Str::limit((string) ($e['position'] ?? ''), 77),
                    Str::limit(implode(' · ', array_filter([$e['company'] ?? '', $e['date'] ?? ''])), 197),
                ))->all(),
            ],
            'presentation' => [
                $title,
                [$item('En quelques mots'), $item('Ce que je sais faire'), $item('Là où j’ai eu de l’impact'), $item('Ce que je cherche')],
            ],
            default => [
                'Premier échange avec un recruteur',
                [
                    $item('Accroche', 'Bonjour, moi c’est '.Str::before(trim($user->name).' ', ' ').'.'),
                    $item('Preuve'),
                    $item('Ouverture', 'Et vous, quel défi aimeriez-vous relever ?'),
                ],
            ],
        };

        return [
            'headline' => Str::limit($headline, 67),
            'story' => Str::limit($bio, 1997),
            'theme' => 'goriya',
            'items' => $items,
        ];
    }
}
