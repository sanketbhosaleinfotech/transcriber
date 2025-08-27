<?php

namespace App\Http\Controllers;

use App\Models\Transcription;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PharIo\Manifest\Url;
use Yajra\DataTables\Facades\DataTables;

class TranscriptionController extends Controller
{
    // Blade view
    public function index()
    {
        try {
            $pageConfigs = ['myLayout' => 'blank'];
            return view('transcriptions.index', ['pageConfigs' => $pageConfigs]); // your blade file
        } catch (\Throwable $e) {
            Log::error('Error loading transcriptions: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            abort(500, 'Error loading transcriptions.');
        }
    }
    public function getData(Request $request)
    {
        // dd($request->all());
        try {
            if ($request->ajax()) {
                $query = Transcription::select(['id', 'project_id', 'audio_file_name', 'audio_file_path', 'srt_file_name', 'srt_file_path', 'processed', 'failure_reason', 'created_at', 'processing_started_at', "modified_at", 'summary_text']);

                return DataTables::of($query)
                    ->addColumn('processed', function ($row) {
                        $statusStyles = [
                            0 => ['label' => 'Pending',    'bg' => '#f1f3f5', 'color' => '#6c757d'],
                            1 => ['label' => 'Processing', 'bg' => '#fff3cd', 'color' => '#856404'],
                            2 => ['label' => 'Success',    'bg' => '#d4edda', 'color' => '#155724'],
                            3 => ['label' => 'Failed',     'bg' => '#f8d7da', 'color' => '#721c24'],
                        ];

                        $status = $statusStyles[$row->processed] ?? ['label' => 'Unknown', 'bg' => '#e2e3e5', 'color' => '#383d41'];

                        $html = '<span class="badge border rounded-pill px-3 py-2" 
                style="background-color:' . $status['bg'] . '; color:' . $status['color'] . '">'
                            . $status['label'] . '</span>';

                        if ($row->processed == \App\Models\Transcription::STATUS_FAILED && $row->failure_reason) {
                            $b64 = base64_encode($row->failure_reason);
                            $html = '<span class="badge border rounded-pill px-3 py-2 show-failure-reason"
                    style="cursor:pointer; background-color:' . $status['bg'] . '; color:' . $status['color'] . ';
                           transition: all 0.2s ease-in-out;"
                    data-bs-toggle="tooltip"
                    title="See why failed"
                    aria-label="See why failed"
                    data-failure-b64="' . $b64 . '">' . $status['label'] . '</span>';
                        }

                        return $html;
                    })


                    ->addColumn('processing_started_at', function ($row) {
                        return $row->processing_started_at
                            ? date('Y-m-d H:i:s.v', $row->processing_started_at / 1000)
                            : '---';
                    })
                    ->addColumn('wait_time', function ($row) {
                        if ($row->processing_started_at && $row->created_at) {
                            $start = $row->created_at;
                            $processingStart = $row->processing_started_at;

                            $diff  = floor(($processingStart - $start) / 1000);

                            if ($diff < 60) return "{$diff}s";
                            if ($diff < 3600) return floor($diff / 60) . "m " . ($diff % 60) . "s";
                            return floor($diff / 3600) . "h " . floor(($diff % 3600) / 60) . "m " . ($diff % 60) . "s";
                        }
                        return '---';
                    })
                    ->addColumn('finished_at', function ($row) {
                        if ($row->processed == 2 && $row->modified_at) {
                            return date('Y-m-d H:i:s.v', $row->modified_at / 1000);
                        }
                        return '---';
                    })
                    ->addColumn('duration', function ($row) {
                        if ($row->processed == 2) {
                            $start = $row->processing_started_at;
                            $end   = $row->modified_at;
                            $diff  = floor(($end - $start) / 1000);

                            if ($diff < 60) return "{$diff}s";
                            if ($diff < 3600) return floor($diff / 60) . "m " . ($diff % 60) . "s";
                            return floor($diff / 3600) . "h " . floor(($diff % 3600) / 60) . "m " . ($diff % 60) . "s";
                        }
                        return '---';
                    })
                    ->addColumn('actions', function ($row) {
                        if ($row->processed == \App\Models\Transcription::STATUS_DONE) { // processed == 2
                            $previewUrl = url('transcriptions/preview', $row->id);
                            return '<a href="' . $previewUrl . '" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center" data-bs-toggle="tooltip" title="Preview transcription" aria-label="Preview"><i class="icon-base ti tabler-eye"></i> Preview</a>';
                        }
                        return '';
                    })


                    ->rawColumns(['project_id', 'processed', 'processing_started_at', 'wait_time', 'finished_at', 'duration', 'actions'])
                    ->order(function ($query) {
                        $query->orderBy('created_at', 'desc');
                    })
                    ->make(true);
            }
            return view('transcriptions.index'); // Return the view if not an AJAX request
        } catch (\Throwable $e) {
            Log::error('Error loading transcription list: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            abort(500, 'An error occurred while loading transcriptions.');
        }
    }
    public function preview($id)
    {
        try {
            $transcription = Transcription::findOrFail($id);
            $audioUrl = route('transcriptions.audio', ['id' => $transcription->id]);

            $subtitles = [];
            $srtContent = ''; // Add this line
            $srtPath = storage_path('app/private/' . $transcription->srt_file_path);

            if ($srtPath && file_exists($srtPath)) {
                $srtContent = file_get_contents($srtPath); // Store the full content

                // ... (Your existing code to parse subtitles for the synchronised view) ...
                preg_match_all('/(\d+)\s+(\d{2}:\d{2}:\d{2},\d{3}) --> (\d{2}:\d{2}:\d{2},\d{3})\s+([\s\S]*?)(?=\r?\n\r?\n|\Z)/', $srtContent, $matches, PREG_SET_ORDER);

                foreach ($matches as $match) {
                    $subtitles[] = [
                        'index' => $match[1],
                        'start' => $this->timeToSeconds($match[2]),
                        'end'   => $this->timeToSeconds($match[3]),
                        'text'  => trim($match[4]),
                    ];
                }
            }

            // Pass both the parsed subtitles and the full SRT content to the view
            return view('transcriptions.preview', compact('transcription', 'audioUrl', 'subtitles', 'srtContent'));
        } catch (\Exception $e) {
            Log::error('Error loading transcription preview: ' . $e->getMessage());
            abort(500, 'Error loading transcription preview.');
        }
    }
    public function updateSubtitles(Request $request, $id)
    {
        try {
            $transcription = Transcription::findOrFail($id);
            $srtPath = storage_path('app/private/' . $transcription->srt_file_path);

            // Case 1: Inline editing (array of subtitles)
            if ($request->has('subtitles')) {
                $subtitles = $request->input('subtitles');

                // Rebuild SRT content
                $srtContent = '';
                foreach ($subtitles as $i => $line) {
                    $start = $this->secondsToTime($line['start']);
                    $end   = $this->secondsToTime($line['end']);
                    $text  = trim($line['text']);

                    $srtContent .= ($i + 1) . "\n";
                    $srtContent .= $start . " --> " . $end . "\n";
                    $srtContent .= $text . "\n\n";
                }
            }

            // Case 2: Raw SRT editing
            elseif ($request->has('srt_raw')) {
                $srtContent = $request->input('srt_raw');
            }

            // Write back to file
            if (!empty($srtContent)) {
                file_put_contents($srtPath, $srtContent);
            }

            return response()->json(['status' => 'success', 'message' => 'Transcript updated successfully.']);
        } catch (\Exception $e) {
            Log::error('Error updating subtitles: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Error updating subtitles.'], 500);
        }
    }
    private function timeToSeconds($time)
    {
        // Convert "00:00:05,160" to seconds
        sscanf($time, "%d:%d:%d,%d", $h, $m, $s, $ms);
        return $h * 3600 + $m * 60 + $s + $ms / 1000;
    }
    private function secondsToTime($seconds)
    {
        $hours   = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs    = floor($seconds % 60);
        $millis  = ($seconds - floor($seconds)) * 1000;

        return sprintf('%02d:%02d:%02d,%03d', $hours, $minutes, $secs, $millis);
    }

    // in TranscriptionController
    public function getAudio($id)
    {
        $transcription = Transcription::findOrFail($id);

        $path = storage_path('app/private/' . $transcription->audio_file_path);

        if (!file_exists($path)) {
            abort(404);
        }

        return response()->file($path);
    }

    public function downloadSrt($id)
    {
        $transcription = Transcription::findOrFail($id);
        $srtPath = storage_path('app/private/' . $transcription->srt_file_path);

        if (!file_exists($srtPath)) {
            abort(404, 'SRT file not found.');
        }

        return response()->download($srtPath, basename($srtPath), [
            'Content-Type' => 'text/plain',
        ]);
    }


    /**
     * Handle the audio file upload and create transcription records.
     */
    public function upload(Request $request)
    {
        // dd($request->all());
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

            // If single file sent, convert it into an array
            if (!is_array($files)) {
                $files = [$files];
            }

            $transcriptions = [];

            foreach ($files as $file) {
                // $file = $request->file('audio_file');
                $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());

                $folder = "project_data/{$request->project_id}";
                $path = $file->storeAs($folder, $filename);

                $transcriptions[] = Transcription::create([
                    'audio_file_name' => $filename,
                    'audio_file_path' => $path,
                    'project_id'       => $request->project_id,
                    'user_id'          => 1,
                    'processed'        => 0,
                    'created_at'       => now()
                ]);
            }

            $message = count($files) . ' audio file' . (count($files) > 1 ? 's' : '') . ' uploaded successfully.';
            return redirect()->back()->with('success', $message);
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
