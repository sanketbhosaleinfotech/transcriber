<?php

namespace App\Jobs;

use App\Models\Transcription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckAndDispatchTranscriptions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    /**
     * The number of attempts for this job.
     * @var int
     */
    public $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */

    public function handle(): void
    {
        try {
            // Start DB transaction for concurrency safety
            DB::beginTransaction();

            // Count currently processing
            $currentlyProcessing = Transcription::where('processed', 1)->count();
            $slotsAvailable = 4 - $currentlyProcessing;

            if ($slotsAvailable <= 0) {
                Log::info('Max concurrency reached, skipping this run.');
                DB::commit();
                return;
            }

            // Pick pending transcriptions
            $transcriptions = Transcription::where('processed', 0)
                ->take($slotsAvailable)
                ->lockForUpdate()
                ->get();

            if ($transcriptions->isEmpty()) {
                Log::info('No pending transcriptions found.');
                DB::commit();
                return;
            }
            try {
                foreach ($transcriptions as $t) {
                    $t->processed = \App\Models\Transcription::STATUS_PROCESSING;
                    $nowMs = round(microtime(true) * 1000); // ✅ get current time in ms
                    $t->modified_at = $nowMs;
                    $t->processing_started_at = $nowMs;
                    $t->save();
                    Log::info("Marked transcription ID {$t->id} as processing.");
                }
            } catch (\Throwable $th) {
                Log::info("check and dispatch {$t} ");
                log::error("Failed to mark transcription ID {$t->id} as processing: " . $th->getMessage());
            }

            // Mark as processing


            DB::commit();

            // Dispatch as batch
            $jobs = $transcriptions->map(fn($t) => new ProcessTranscription($t->id))->all();

            Bus::batch($jobs)
                ->then(function ($batch) {
                    Log::info("Batch {$batch->id} completed successfully.");
                })
                ->catch(function ($batch, $e) {
                    Log::error("Batch {$batch->id} failed: {$e->getMessage()}");
                })
                ->finally(function ($batch) {
                    Log::info("Batch {$batch->id} finished (success or failure).");
                })
                ->dispatch();

            Log::info("Dispatched batch of " . count($jobs) . " ProcessTranscription jobs.");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Failed in CheckAndDispatchTranscriptions: " . $e->getMessage());
        }
    }
}
