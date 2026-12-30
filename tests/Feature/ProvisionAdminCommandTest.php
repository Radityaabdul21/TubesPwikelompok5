<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Tests\TestCase;

class ProvisionAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_admin_user_with_normalized_email_without_printing_secret_or_hash(): void
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $password = 'Very-Strong-Admin-Pass-2026!';

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', '  Admin Cranial  ')
            ->expectsQuestion('Email administrator', '  Admin@Cranial.Test  ')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', $password)
            ->expectsQuestion('Konfirmasi kata sandi administrator', $password)
            ->expectsOutputToContain('Akun administrator admin@cranial.test berhasil dibuat.')
            ->doesntExpectOutputToContain($password)
            ->doesntExpectOutputToContain('$2y$')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
        $user = User::query()->where('email', 'admin@cranial.test')->firstOrFail();
        $this->assertSame('Admin Cranial', $user->name);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNotSame($password, $user->password);
    }

    public function test_it_updates_existing_user_by_normalized_email_without_creating_duplicate(): void
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        User::factory()->create([
            'name' => 'Old Name',
            'email' => 'admin@cranial.test',
            'password' => Hash::make('Old-Strong-Password-123!'),
        ]);

        $newPassword = 'New-Strong-Admin-Pass-2026!';

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', 'Updated Admin')
            ->expectsQuestion('Email administrator', 'ADMIN@CRANIAL.TEST')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', $newPassword)
            ->expectsQuestion('Konfirmasi kata sandi administrator', $newPassword)
            ->expectsOutputToContain('Akun administrator admin@cranial.test berhasil diperbarui.')
            ->doesntExpectOutputToContain($newPassword)
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
        $user = User::query()->where('email', 'admin@cranial.test')->firstOrFail();
        $this->assertSame('Updated Admin', $user->name);
        $this->assertTrue(Hash::check($newPassword, $user->password));
    }

    public function test_it_warns_when_email_is_not_in_allowlist_without_modifying_config(): void
    {
        config(['cranial_game.admin_emails' => []]);
        $password = 'Another-Strong-Pass-2026!';

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', 'Pending Admin')
            ->expectsQuestion('Email administrator', 'pending@cranial.test')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', $password)
            ->expectsQuestion('Konfirmasi kata sandi administrator', $password)
            ->expectsOutputToContain('PERINGATAN: Email ini belum terdaftar di CRANIAL_ADMIN_EMAILS.')
            ->assertExitCode(0);

        $this->assertSame([], config('cranial_game.admin_emails'));
        $this->assertDatabaseHas('users', ['email' => 'pending@cranial.test']);
    }

    public function test_it_rejects_short_password_and_mismatched_confirmation(): void
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', 'Admin')
            ->expectsQuestion('Email administrator', 'admin@cranial.test')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', '7-chars')
            ->expectsOutputToContain('Kata sandi minimal 8 karakter.')
            ->assertExitCode(1);

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', 'Admin')
            ->expectsQuestion('Email administrator', 'admin@cranial.test')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', 'Valid-Strong-Password-1')
            ->expectsQuestion('Konfirmasi kata sandi administrator', 'Valid-Strong-Password-2')
            ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);

        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', 'Admin')
            ->expectsQuestion('Email administrator', 'admin@cranial.test')
            ->expectsQuestion('Kata sandi administrator (minimal 8 karakter)', '8-chars!')
            ->expectsQuestion('Konfirmasi kata sandi administrator', '8-chars!')
            ->expectsOutputToContain('Akun administrator admin@cranial.test berhasil dibuat.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_rejects_invalid_name_or_email(): void
    {
        $this->artisan('cranial:provision-admin')
            ->expectsQuestion('Nama administrator', '   ')
            ->expectsQuestion('Email administrator', 'not-an-email')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_does_not_accept_password_cli_option(): void
    {
        $this->expectException(InvalidOptionException::class);
        $this->expectExceptionMessage('The "--password" option does not exist.');

        $this->artisan('cranial:provision-admin', ['--password' => 'leaked-secret']);
    }
}
