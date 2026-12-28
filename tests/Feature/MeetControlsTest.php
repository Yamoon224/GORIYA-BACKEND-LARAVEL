<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** GORIYA Meet : code de réunion, salle d'attente, verrouillage et retrait. */
class MeetControlsTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.lunion_meet.api_key' => 'test-key']);
        $this->host = $this->member('Awa Kone');
        $this->guest = $this->member('Jean Moussa');
        Http::fake([
            '*/sdk/rooms/*/token' => Http::response(['token' => 'jwt', 'url' => 'wss://sfu', 'room' => 'salle', 'identity' => 'x', 'expiresAt' => now()->addHour()->toIso8601String()]),
            '*/sdk/rooms/*/participants/remove' => Http::response([]),
            '*/sdk/rooms/*/participants' => Http::response(['participants' => [['peerId' => 'p1', 'identity' => $this->guest->id, 'name' => 'Jean']]]),
            '*/sdk/rooms' => Http::response(['slug' => 'salle-'.uniqid()]),
        ]);
    }

    private function member(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => Str::slug($name).'@example.ci',
            'password' => 'motdepasse-solide',
            'role' => 'USER',
            'status' => 'ACTIVE',
        ]);
    }

    private function schedule(array $data = []): array
    {
        return $this->actingAs($this->host, 'api')->postJson('/calls', ['title' => 'Suivi', ...$data])->assertStatus(201)->json();
    }

    public function test_une_reunion_se_retrouve_par_son_code_sans_exposer_les_convies(): void
    {
        $call = $this->schedule(['invitees' => ['autre@example.ci']]);
        $this->assertMatchesRegularExpression('/^\d{9}$/', $call['code']);
        $this->assertFalse($call['waitingRoom']);

        $spaced = trim(chunk_split($call['code'], 3, ' '));
        $found = $this->actingAs($this->guest, 'api')->getJson('/calls/lookup?code='.urlencode($spaced))->assertOk()->json();

        $this->assertSame($call['id'], $found['id']);
        $this->assertSame([], $found['attendees']);
        $this->assertSame([], $found['invitees']);
        $this->actingAs($this->guest, 'api')->getJson('/calls/lookup?code=000000000')->assertNotFound();
    }

    public function test_la_salle_d_attente_retient_l_invite_jusqu_a_son_admission(): void
    {
        $id = $this->schedule(['waitingRoom' => true])['id'];

        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join")
            ->assertStatus(202)->assertJsonPath('status', 'waiting')->assertJsonMissingPath('token');
        $this->actingAs($this->guest, 'api')->getJson("/calls/{$id}/room")->assertForbidden();
        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/admissions/{$this->guest->id}", ['admit' => true])->assertForbidden();

        $this->actingAs($this->host, 'api')->getJson("/calls/{$id}/room")->assertJsonPath('waiting.0.name', 'Jean Moussa');
        $this->actingAs($this->host, 'api')->postJson("/calls/{$id}/admissions/{$this->guest->id}", ['admit' => true])->assertOk();

        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join", ['name' => 'Jean M.'])->assertOk()->assertJsonPath('token', 'jwt');
    }

    public function test_le_verrouillage_bloque_les_nouveaux_venus_seulement(): void
    {
        $id = $this->schedule()['id'];
        $late = $this->member('Retard Ataire');
        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join")->assertOk();

        $this->actingAs($this->host, 'api')->patchJson("/calls/{$id}/room", ['locked' => true])->assertJsonPath('locked', true);

        $this->actingAs($late, 'api')->postJson("/calls/{$id}/join")->assertForbidden();
        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join")->assertOk();
        $this->actingAs($this->host, 'api')->postJson("/calls/{$id}/join")->assertOk();
    }

    public function test_un_participant_retire_ne_peut_plus_revenir(): void
    {
        $id = $this->schedule()['id'];
        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join")->assertOk();

        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/remove", ['peerId' => 'p1'])->assertForbidden();
        $this->actingAs($this->host, 'api')->postJson("/calls/{$id}/remove", ['peerId' => 'p1'])->assertOk();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/participants/remove') && $request['identity'] === $this->guest->id);
        $this->actingAs($this->guest, 'api')->postJson("/calls/{$id}/join")->assertForbidden();
    }
}
