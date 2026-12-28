<?php

namespace Tests\Feature;

use App\Contracts\StudioAiServiceInterface;
use App\Models\CvProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\GivesActiveSubscription;
use Tests\TestCase;

/**
 * Studio de création : brouillons amorcés depuis le profil réel, partage par
 * lien et assistant IA réservé aux forfaits qui l'incluent.
 */
class StudioTest extends TestCase
{
    use GivesActiveSubscription, RefreshDatabase;

    private function member(string $name, ?string $title = null): User
    {
        return User::create([
            'name' => $name,
            'email' => Str::slug($name).'@example.ci',
            'password' => 'motdepasse-solide',
            'role' => 'USER',
            'status' => 'ACTIVE',
            'title' => $title,
        ]);
    }

    public function test_le_studio_exige_une_connexion(): void
    {
        $this->getJson('/me/studio')->assertUnauthorized();
    }

    public function test_les_brouillons_sont_amorces_depuis_le_profil_sans_exemples_fictifs(): void
    {
        $awa = $this->member('Awa Kone', 'Développeuse');
        CvProfile::create(['user_id' => $awa->id, 'data' => [
            'skills' => ['React'],
            'experiences' => [['position' => 'Intégratrice', 'company' => 'Acme', 'date' => '2025']],
        ]]);

        $data = $this->actingAs($awa, 'api')->getJson('/me/studio')->assertOk()->json();

        $this->assertSame(['React'], $data['skills']);
        $this->assertSame('Développeuse', $data['documents']['portfolio']['headline']);
        $this->assertSame('Intégratrice', $data['documents']['portfolio']['items'][0]['title']);
        $this->assertSame('', $data['documents']['portfolio']['items'][0]['result']);
        $this->assertCount(4, $data['documents']['presentation']['items']);
        $this->assertSame('Bonjour, moi c’est Awa.', $data['documents']['pitch']['items'][0]['context']);

        $this->actingAs($awa, 'api')->getJson('/me/studio')->assertOk();
        $this->assertDatabaseCount('studio_documents', 3);
    }

    public function test_un_brouillon_est_enregistre_valide_et_isole_par_utilisateur(): void
    {
        $awa = $this->member('Awa Kone');
        $bob = $this->member('Bob Traore');

        $this->actingAs($awa, 'api')->putJson('/me/studio/portfolio', [
            'headline' => 'Cheffe de projet',
            'story' => '',
            'theme' => 'dark',
            'items' => [['title' => 'Refonte', 'context' => 'Web · 2026', 'result' => '+10%', 'resultLabel' => 'trafic']],
        ])->assertOk()->assertJsonPath('items.0.title', 'Refonte')->assertJsonPath('story', '');

        $this->actingAs($bob, 'api')->getJson('/me/studio')
            ->assertJsonPath('documents.portfolio.headline', '')
            ->assertJsonPath('documents.portfolio.items', []);

        $this->actingAs($awa, 'api')->putJson('/me/studio/portfolio', ['theme' => 'rose'])->assertStatus(400);
        $this->actingAs($awa, 'api')->putJson('/me/studio/pitch', ['items' => array_fill(0, 4, ['title' => 'x'])])->assertStatus(400);
        $this->actingAs($awa, 'api')->putJson('/me/studio/autre', [])->assertNotFound();
    }

    public function test_le_lien_de_partage_expose_le_contenu_puis_se_revoque(): void
    {
        $awa = $this->member('Awa Kone', 'Développeuse');

        $token = $this->actingAs($awa, 'api')->postJson('/me/studio/portfolio/share')->assertOk()->json('shareToken');
        $this->assertSame(40, strlen($token));
        // Partager à nouveau ne casse pas le lien déjà diffusé.
        $this->actingAs($awa, 'api')->postJson('/me/studio/portfolio/share')->assertJsonPath('shareToken', $token);

        $this->app['auth']->forgetGuards();
        $public = $this->getJson("/studio/shared/{$token}")->assertOk()->json();
        $this->assertSame('Awa Kone', $public['ownerName']);
        $this->assertArrayNotHasKey('shareToken', $public['document']);
        $this->assertStringNotContainsString($awa->email, json_encode($public));

        $this->actingAs($awa, 'api')->deleteJson('/me/studio/portfolio/share')->assertOk();
        $this->getJson("/studio/shared/{$token}")->assertNotFound();
    }

    public function test_l_assistant_est_reserve_aux_forfaits_qui_l_incluent_et_n_enregistre_rien(): void
    {
        $this->seedSubscriptionPlans();
        $awa = $this->member('Awa Kone');

        $this->mock(StudioAiServiceInterface::class)->shouldReceive('suggest')->once()->andReturn([
            'headline' => 'Proposition',
            'story' => 'Texte',
            'items' => [['title' => 'Accroche', 'context' => 'Bonjour', 'result' => '', 'resultLabel' => '']],
        ]);

        $this->actingAs($awa, 'api')->postJson('/me/studio/pitch/assist')->assertForbidden();

        $this->giveActiveSubscription($awa, 'Premium');
        $this->actingAs($awa, 'api')->postJson('/me/studio/pitch/assist')
            ->assertOk()
            ->assertJsonPath('headline', 'Proposition');

        $this->assertDatabaseMissing('studio_documents', ['headline' => 'Proposition']);
    }

    public function test_un_assistant_muet_repond_503(): void
    {
        $this->seedSubscriptionPlans();
        $awa = $this->member('Awa Kone');
        $this->giveActiveSubscription($awa, 'Premium');
        $this->mock(StudioAiServiceInterface::class)->shouldReceive('suggest')->andReturnNull();

        $this->actingAs($awa, 'api')->postJson('/me/studio/portfolio/assist')->assertStatus(503);
    }
}
