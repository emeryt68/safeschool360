<?php

namespace App\Console\Commands;

use App\Jobs\ProcessOutboxEvent;
use App\Models\Outbox;
use Illuminate\Console\Command;

/** Odtwarza kolejkę po awarii Redis/kolejki: niewysłane zdarzenia starsze niż 2 min (F-15). */
class RelayOutbox extends Command
{
    protected $signature = 'outbox:relay {--age=120}';

    protected $description = 'Ponownie kolejkuje nieprzetworzone zdarzenia outbox';

    public function handle(): int
    {
        $n = 0;
        Outbox::whereNull('processed_at')->whereNull('failed_at')
            ->where('created_at', '<', now()->subSeconds((int) $this->option('age')))
            ->orderBy('id')->limit(500)->pluck('id')
            ->each(function ($id) use (&$n) {
                ProcessOutboxEvent::dispatch($id);
                $n++;
            });
        $this->info("Zakolejkowano: {$n}");

        return self::SUCCESS;
    }
}
