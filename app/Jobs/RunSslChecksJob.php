<?php

namespace App\Jobs;

use App\Services\SslService;
use App\Models\Target;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunSslChecksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(SslService $service): void
    {
        Target::where('is_active', true)
            ->where('url', 'like', 'https://%')
            ->chunkById(50, function ($targets) use ($service) {
                foreach ($targets as $target) {
                    $service->check($target);
                }
            });
    }
}