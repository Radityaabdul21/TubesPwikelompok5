<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Intentionally defines no --password option to prevent secret exposure
     * in shell history or process listings.
     *
     * @var string
     */
    protected $signature = 'cranial:provision-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision atau perbarui akun administrator secara interaktif tanpa eksposur kata sandi di CLI.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama administrator'));
        $email = mb_strtolower(trim((string) $this->ask('Email administrator')));

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi administrator (minimal 8 karakter)');
        if (mb_strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Konfirmasi kata sandi administrator');
        if (! hash_equals($password, $confirmation)) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
            ],
        );

        $action = $user->wasRecentlyCreated ? 'dibuat' : 'diperbarui';
        $this->info("Akun administrator {$email} berhasil {$action}.");

        $allowedEmails = config('cranial_game.admin_emails', []);
        $normalizedAllowlist = is_array($allowedEmails)
            ? array_map(static fn (mixed $value): string => mb_strtolower(trim((string) $value)), $allowedEmails)
            : [];

        if (! in_array($email, $normalizedAllowlist, true)) {
            $this->warn('PERINGATAN: Email ini belum terdaftar di CRANIAL_ADMIN_EMAILS.');
            $this->warn('Akun tersimpan di tabel users, tetapi belum memiliki akses /admin atau /api/admin/cards.');
            $this->warn('Tambahkan email tersebut ke CRANIAL_ADMIN_EMAILS pada .env/environment host lalu jalankan php artisan config:clear.');
        }

        return self::SUCCESS;
    }
}
