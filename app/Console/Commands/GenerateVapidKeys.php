<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeys extends Command
{
    protected $signature = 'webpush:vapid';

    protected $description = 'Generuje parę kluczy VAPID do Web Push (wpisz do .env)';

    public function handle(): int
    {
        $k = VAPID::createVapidKeys();
        $this->line('VAPID_PUBLIC_KEY='.$k['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$k['privateKey']);

        return self::SUCCESS;
    }
}
