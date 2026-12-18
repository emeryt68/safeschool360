<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use PragmaRX\Google2FA\Google2FA;

/** Tylko środowisko demonstracyjne: bieżący kod TOTP wspólnego sekretu kont demo. */
class DemoTotp extends Command
{
    protected $signature = 'demo:totp';

    protected $description = 'Pokazuje bieżący kod MFA kont demonstracyjnych';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Niedostępne w produkcji.');

            return self::FAILURE;
        }
        $this->info((new Google2FA)->getCurrentOtp(DemoSeeder::MFA_SECRET));

        return self::SUCCESS;
    }
}
