<?php

namespace App\Jobs;

use App\Services\CheckService;
use App\Models\Target;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunChecksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public ?int $targetId = null) {}

    public function handle(CheckService $service): void
    {
        if ($this->targetId) {
            $target = Target::find($this->targetId);
            if ($target && $target->is_active) {
                $service->check($target);
            }
            return;
        }

        $service->checkAllActive();
    }
}