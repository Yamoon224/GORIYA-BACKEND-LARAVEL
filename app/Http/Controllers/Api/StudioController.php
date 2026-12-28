<?php

namespace App\Http\Controllers\Api;

use App\Contracts\StudioAiServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStudioDocumentRequest;
use App\Models\StudioDocument;
use App\Repositories\Contracts\UserSubscriptionRepositoryInterface;
use App\Services\StudioService;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Studio', description: 'Studio de création : portfolio, présentation et pitch')]
class StudioController extends Controller
{
    /** Fonctionnalité de forfait exigée par l'assistant IA, selon le format. */
    private const PLAN_FEATURES = [
        'portfolio' => 'portfolio',
        'presentation' => 'goriya_docs',
        'pitch' => 'goriya_pitch',
    ];

    public function __construct(private readonly StudioService $studio) {}

    #[OA\Get(path: '/me/studio', tags: ['Studio'], summary: 'Les trois brouillons du studio (créés au premier accès)', security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Brouillons et compétences')])]
    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'documents' => array_map($this->present(...), $this->studio->documentsFor($user)),
            'skills' => $this->studio->skills($user),
        ]);
    }

    #[OA\Put(path: '/me/studio/{format}', tags: ['Studio'], summary: 'Enregistre un brouillon', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'format', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['portfolio', 'presentation', 'pitch']))], responses: [new OA\Response(response: 200, description: 'Brouillon enregistré')])]
    public function update(string $format, UpdateStudioDocumentRequest $request)
    {
        $document = $this->studio->documentFor($request->user(), $format);

        return response()->json($this->present($this->studio->update($document, $request->validated())));
    }

    #[OA\Post(path: '/me/studio/{format}/assist', tags: ['Studio'], summary: 'Proposition de brouillon par IA (non enregistrée)', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'format', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Proposition'), new OA\Response(response: 403, description: 'Forfait insuffisant'), new OA\Response(response: 503, description: 'Assistant indisponible')])]
    public function assist(
        string $format,
        Request $request,
        StudioAiServiceInterface $ai,
        UserSubscriptionRepositoryInterface $subscriptions,
    ) {
        $user = $request->user();
        if (! $subscriptions->findActiveForUser($user->id)?->plan?->hasFeature(self::PLAN_FEATURES[$format])) {
            abort(403, "L'assistant IA de ce format n'est pas inclus dans votre forfait actuel.");
        }

        $document = $this->studio->documentFor($user, $format);
        $suggestion = $ai->suggest($format, $this->studio->facts($user), [
            'headline' => $document->headline,
            'story' => (string) $document->story,
            'items' => $document->items ?? [],
        ]);

        if (! $suggestion) {
            abort(503, "L'assistant est indisponible pour le moment. Réessayez dans un instant.");
        }

        $suggestion['items'] = array_map($this->studio->item(...), $suggestion['items']);

        return response()->json($suggestion);
    }

    #[OA\Post(path: '/me/studio/{format}/share', tags: ['Studio'], summary: 'Active le lien de partage', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'format', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Brouillon avec son jeton')])]
    public function share(string $format, Request $request)
    {
        $document = $this->studio->documentFor($request->user(), $format);

        return response()->json($this->present($this->studio->share($document)));
    }

    #[OA\Delete(path: '/me/studio/{format}/share', tags: ['Studio'], summary: 'Désactive le lien de partage', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'format', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Brouillon sans jeton')])]
    public function unshare(string $format, Request $request)
    {
        $document = $this->studio->documentFor($request->user(), $format);

        return response()->json($this->present($this->studio->unshare($document)));
    }

    #[OA\Get(path: '/studio/shared/{token}', tags: ['Studio'], summary: 'Lecture publique d\'un aperçu partagé', parameters: [new OA\Parameter(name: 'token', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Aperçu'), new OA\Response(response: 404, description: 'Lien inconnu ou désactivé')])]
    public function shared(string $token)
    {
        $document = $this->studio->findShared($token);
        if (! $document) {
            abort(404, 'Ce lien de partage n\'existe plus.');
        }

        // Page publique : nom et contenu rédigé seulement, aucune coordonnée.
        return response()->json([
            'format' => $document->format,
            'ownerName' => $document->user->name,
            'skills' => $this->studio->skills($document->user),
            'document' => array_diff_key($this->present($document), ['shareToken' => 1]),
        ]);
    }

    private function present(StudioDocument $document): array
    {
        return [
            'headline' => $document->headline,
            'story' => (string) $document->story,
            'theme' => $document->theme,
            'items' => $document->items ?? [],
            'shareToken' => $document->share_token,
        ];
    }
}
