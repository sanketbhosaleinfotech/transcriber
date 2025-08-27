<?php

namespace App\Jobs;

use App\Models\Transcription;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;


class ProcessTranscription implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;
    /**
     * The Transcription model instance.
     *
     * @var \App\Models\Transcription
     */
    public $transcriptionId;

    //public $transcription;

    public function __construct(int $transcriptionId)
    {
        $this->transcriptionId = $transcriptionId;
    }

    public function handle(): void
    {
        $transcription = Transcription::find($this->transcriptionId);

        if (!$transcription) {
            Log::error('Transcription record not found', [
                'transcription_id' => $this->transcriptionId
            ]);
            return;
        }

        // Build safe paths
        $audioPath = storage_path('app/private/' . $transcription->audio_file_path);
        if (!file_exists($audioPath)) {
            Log::error('Audio file not found', [
                'transcription_id' => $transcription->id,
                'path' => $audioPath
            ]);
            $transcription->processed = Transcription::STATUS_FAILED;
            $transcription->modified_at = now();
            $transcription->save();
            return;
        }

        // Whisper binary and model
        $whisperBinary = base_path('whisper.cpp/bin/Release/whisper-cli.exe');
        $modelPath     = base_path('whisper.cpp/models/ggml-base.en.bin');

        $outputFileName = pathinfo($transcription->audio_file_name, PATHINFO_FILENAME);

        // Get the audio directory inside storage
        $audioDir = dirname($audioPath);

        // Direct output path in same location as audio
        $outputFilePath = $audioDir . DIRECTORY_SEPARATOR . $outputFileName . '.srt';

        try {
            Log::info('Starting transcription', [
                'transcription_id' => $transcription->id,
                'audio_path'       => $audioPath,
            ]);

            // Build whisper command
            $command = [
                $whisperBinary,
                '-f',
                $audioPath,
                '-m',
                $modelPath,
                '-t',
                '4',
                '--output-srt', //output-txt
                '-of',
                $audioDir . DIRECTORY_SEPARATOR . $outputFileName,
                '--language',
                'en'
            ];

            $result = Process::timeout(0)->run($command);

            if ($result->failed()) {
                throw new \Exception("Whisper.cpp failed: " . $result->errorOutput());
            }

            Log::info('Whisper.cpp completed', [
                'transcription_id' => $transcription->id,
                'stdout'           => $result->output()
            ]);

            if (!file_exists($outputFilePath)) {
                throw new \Exception("Transcription file not found: {$outputFilePath}");
            }
            // Match how audio_file_path is stored
            $relativePath = 'project_data/' . $transcription->project_id . '/' . basename($outputFilePath);
            $transcription->srt_file_name = basename($outputFilePath);
            $transcription->srt_file_path = $relativePath;
            $transcription->processed     = Transcription::STATUS_DONE;
            $transcription->modified_at = round(microtime(true) * 1000);

            $transcription->save();


            Log::info('File saved in audio folder', [
                'transcription_id' => $transcription->id,
                'destination'      => $relativePath
            ]);
        } catch (\Exception $e) {
            // Log full exception as before
            Log::error('Transcription failed', [
                'transcription_id' => $transcription->id,
                'exception'        => $e->getMessage(),
            ]);

            // Persist failure reason to DB (limit length so DB doesn't choke)
            $transcription->processed = Transcription::STATUS_FAILED;
            $transcription->failure_reason = Str::limit($e->getMessage(), 4000);
            // store modified_at as milliseconds (important if column is integer ms)
            $transcription->modified_at = round(microtime(true) * 1000);
            $transcription->save();
            throw $e;

            // Log::error('Transcription failed', [
            //     'transcription_id' => $transcription->id,
            //     'exception'        => $e->getMessage()
            // ]);
            // $transcription->processed = Transcription::STATUS_FAILED;
            // $transcription->modified_at = now();
            // $transcription->save();
            // throw $e;
        }
    }
}
