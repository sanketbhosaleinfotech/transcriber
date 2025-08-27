<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\Transcription;
use Exception;

class TranscriptionController extends Controller
{
    public function upload(Request $request)
    {
        try {
            log::info("Log started");

            $validator = Validator::make($request->all(), [
                'project_id' => 'required|integer',
                'audio_file.*' => 'required|file|mimetypes:audio/mp4,audio/mpeg,audio/x-wav,audio/ogg,audio/x-m4a,audio/aac,audio/x-aac,audio/x-hx-aac-adts|max:102400'
            ]);
            // dd($request);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $files = $request->file('audio_file');

            // If single file accidentally sent, convert it into an array
            if (!is_array($files)) {
                $files = [$files];
            }

            $transcriptions = [];

            foreach ($files as $file) {
                // $file = $request->file('audio_file');
                $filename = time() . '_' . $file->getClientOriginalName();

                $folder = "project_data/{$request->project_id}";
                $path = $file->storeAs($folder, $filename);

                $transcriptions[] = Transcription::create([
                    'audio_file_name' => $filename,
                    'audio_file_path' => $path,
                    'project_id'       => $request->project_id,
                    'user_id'          => 1,
                    'processed'        => 0,
                    'created_at'       => round(microtime(true) * 1000) //now()
                ]);
            }

            return response()->json([
                'status' => 'Success',
                'message' => 'Audio uploaded successfully.',
                'data' => collect($transcriptions)->map(function ($row) {
                    // Ensure $row is treated as apweb model
                    return array_merge($row->toArray(), [
                        'request_id' => encrypt($row->id),
                    ]);
                })
            ]);
        } catch (Exception $e) {
            Log::error('Audio upload failed: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Server error during audio upload.'
            ], 500);
        }
    }

    public function getTranscription(Request $request)
    {
        $project_id = $request->query('project_id');
        $encrypted_request_id = $request->query('request_id');
        $request_id = null;

        if (!$project_id) {
            return response()->json([
                'status' => false,
                'message' => 'project_id is required.'
            ], 400);
        }

        try {
            if ($encrypted_request_id) {
                $request_id = decrypt($encrypted_request_id);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid request_id.'
            ], 400);
        }

        $query = Transcription::where('project_id', $project_id);

        if ($request_id) {
            $query->where('id', $request_id);
        }

        $records = $query->get();

        if ($records->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No records found for the given parameters.',
                'project_id' => $project_id,
                'transcriptions' => []
            ], 404);
        }

        $transcriptions = $records->map(function ($row) {
            return [
                'srt_file_name' => $row->srt_file_name ?? null,
                'srt_file_path' => $row->srt_file_path ?? null,
                'summary' => null,
                //'status' => $this->getStatus($row)
            ];
        });

        // Overall project status
        $project_status = 'pending';
        if ($records->every(fn($r) => $r->processed == 2)) {
            $project_status = 'processed';
        } elseif ($records->contains(fn($r) => $r->processed == 1)) {
            $project_status = 'Still in a Queue';
        }

        return response()->json([
            'project_id' => (string) $project_id,
            'status' => $project_status,
            'transcriptions' => $transcriptions
        ]);
    }

    private function getStatus($row): string
    {
        if ($row->processed == 2) {
            return 'completed';
        } elseif ($row->processed == 1) {
            return 'processing';
        } elseif ($row->error_message) {
            return 'error';
        }
        return 'pending';
    }
}
