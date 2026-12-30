<?php

namespace Tests\Feature;

use App\Models\BrainMaterial;
use App\Models\Card;
use App\Models\Leaderboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'admin@cranial.test', string $password = 'Correct-Horse-123!'): User
    {
        config(['cranial_game.admin_emails' => [mb_strtolower(trim($email))]]);

        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    private function makeRegularUser(string $email = 'user@cranial.test', string $password = 'User-Pass-123!'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    public function test_access_admin_gate_is_fail_closed_and_matches_normalized_allowlist(): void
    {
        $user = $this->makeRegularUser('Admin@Cranial.Test');

        config(['cranial_game.admin_emails' => []]);
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));

        config(['cranial_game.admin_emails' => ['other@cranial.test']]);
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));

        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $this->assertTrue(Gate::forUser($user)->allows('access-admin'));
    }

    public function test_public_registration_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@cranial.test',
            'password' => 'Password-123!',
            'password_confirmation' => 'Password-123!',
        ])->assertNotFound();
    }

    public function test_admin_pages_redirect_guests_forbid_non_admins_and_allow_admins(): void
    {
        $admin = $this->makeAdmin();
        $nonAdmin = $this->makeRegularUser();

        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/admin/questions', [])->assertRedirect(route('admin.login'));
        $this->postJson('/admin/questions', [])->assertUnauthorized();

        $this->actingAs($nonAdmin, 'web')->get('/admin')->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->post('/admin/questions', [])->assertForbidden();

        $this->actingAs($admin, 'web')->get('/admin')->assertOk()->assertSee('Keluar');
    }

    public function test_admin_login_logout_and_non_admin_rejection(): void
    {
        $admin = $this->makeAdmin('Admin@Cranial.Test', 'Strong-Admin-Pass!');
        $nonAdmin = $this->makeRegularUser('player@cranial.test', 'Strong-User-Pass!');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Login Admin')
            ->assertDontSee('Register')
            ->assertDontSee('Daftar akun');

        $this->post('/admin/login', [
            'email' => 'Admin@Cranial.Test',
            'password' => 'wrong-password',
        ])->assertRedirect()->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/admin/login', [
            'email' => $nonAdmin->email,
            'password' => 'Strong-User-Pass!',
        ])->assertRedirect()->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $sessionIdBefore = session()->getId();
        $this->post('/admin/login', [
            'email' => 'Admin@Cranial.Test',
            'password' => 'Strong-Admin-Pass!',
        ])->assertRedirect(route('admin'));
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertNotSame($sessionIdBefore, session()->getId());

        $this->post('/admin/logout')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status', 'Anda telah keluar dari panel admin.');
        $this->assertGuest('web');
    }

    public function test_admin_login_is_rate_limited(): void
    {
        $this->makeAdmin();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', [
                'email' => 'admin@cranial.test',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/admin/login', [
            'email' => 'admin@cranial.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_public_read_endpoints_remain_accessible_without_login(): void
    {
        $this->getJson('/api/materials')->assertOk();
        $this->getJson('/api/cards')->assertOk();
        $this->getJson('/api/leaderboard')->assertOk();
    }

    public function test_api_write_endpoints_require_admin_session_and_reject_non_admins(): void
    {
        $admin = $this->makeAdmin();
        $nonAdmin = $this->makeRegularUser();

        $material = BrainMaterial::create([
            'name' => 'Lobus Frontal',
            'category' => 'Korteks',
            'card_set' => '6 & 12',
            'description' => 'Deskripsi uji.',
        ]);

        $card = Card::create([
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pertanyaan' => 'Pertanyaan uji?',
            'pilihan_a' => 'Olfactory',
            'pilihan_b' => 'Optic',
            'pilihan_c' => 'Facial',
            'pilihan_d' => 'Vagus',
            'jawaban_benar' => 'Olfactory',
            'poin' => 10,
        ]);

        $leaderboard = Leaderboard::create([
            'nama_pemain' => 'Tester',
            'total_poin' => 100,
        ]);

        $this->postJson('/api/materials', ['name' => 'X'])->assertUnauthorized();
        $this->post('/api/materials', ['name' => 'X'])->assertUnauthorized();
        $this->putJson("/api/materials/{$material->id}", ['card_set' => '12'])->assertUnauthorized();
        $this->deleteJson("/api/materials/{$material->id}")->assertUnauthorized();

        $this->postJson('/api/cards', ['kode_saraf' => 'CN I'])->assertUnauthorized();
        $this->putJson("/api/cards/{$card->id}", ['poin' => 20])->assertUnauthorized();
        $this->deleteJson("/api/cards/{$card->id}")->assertUnauthorized();

        $this->postJson('/api/leaderboard', ['nama_pemain' => 'Cheat', 'total_poin' => 999999])->assertUnauthorized();
        $this->deleteJson("/api/leaderboard/{$leaderboard->id}")->assertUnauthorized();

        $this->actingAs($nonAdmin, 'web')->postJson('/api/materials', ['name' => 'X'])->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->putJson("/api/materials/{$material->id}", ['card_set' => '12'])->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->deleteJson("/api/materials/{$material->id}")->assertForbidden();

        $this->actingAs($nonAdmin, 'web')->postJson('/api/cards', ['kode_saraf' => 'CN I'])->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->putJson("/api/cards/{$card->id}", ['poin' => 20])->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->deleteJson("/api/cards/{$card->id}")->assertForbidden();

        $this->actingAs($nonAdmin, 'web')->postJson('/api/leaderboard', ['nama_pemain' => 'Cheat', 'total_poin' => 999999])->assertForbidden();
        $this->actingAs($nonAdmin, 'web')->deleteJson("/api/leaderboard/{$leaderboard->id}")->assertForbidden();

        $this->actingAs($admin, 'web')->putJson("/api/cards/{$card->id}", ['poin' => 25])->assertOk();
        $this->assertDatabaseHas('cards', ['id' => $card->id, 'poin' => 25]);
    }

    public function test_admin_session_does_not_replace_room_member_bearer_token(): void
    {
        $admin = $this->makeAdmin();
        $room = $this->postJson('/api/rooms', ['name' => 'Alpha', 'total_cards' => 6])
            ->assertCreated()
            ->json('data');

        $this->actingAs($admin, 'web')
            ->getJson('/api/rooms/'.$room['room_id'].'/state')
            ->assertUnauthorized();

        $this->withToken($room['access_token'])
            ->getJson('/api/rooms/'.$room['room_id'].'/state')
            ->assertOk();
    }
}
