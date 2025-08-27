<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transcription extends Model
{
    use HasFactory;
    protected $table = 'transcriptions';


    public const STATUS_UNPROCESSED = 0;
    public const STATUS_PROCESSING  = 1;
    public const STATUS_DONE        = 2;
    public const STATUS_FAILED      = 3;

    protected $fillable = [
        'audio_file_name',
        'audio_file_path',
        'srt_file_name',
        'srt_file_path',
        'processed',
        'project_id',
        'user_id',
        'processing_started_at',
        'failure_reason',
        'modified_at',
        'created_at',
        'summary_text',
    ];

    protected $appends = [
        'createdDateAt',
        'modifiedDateAt',
        'audioUrl',
        'srtUrl',
    ];

    public $timestamps = false; // we’re handling it manually

    // ✅ Automatically format for view
    public function getCreatedDateAtAttribute()
    {
        return $this->created_at
            ? date('Y-m-d H:i:s.v', $this->created_at / 1000)
            : null;
    }

    public function getModifiedDateAtAttribute()
    {
        return $this->modified_at
            ? date('Y-m-d H:i:s.v', $this->modified_at / 1000)
            : null;
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $nowMs = round(microtime(true) * 1000);
            $model->created_at  = $nowMs;
            $model->modified_at = $nowMs;
        });

        static::updating(function ($model) {
            $nowMs = round(microtime(true) * 1000);
            if ($model->isDirty('processed')) {
                $model->modified_at = $nowMs;
            }
        });
    }



    public function getAudioUrlAttribute()
    {
        return $this->audio_file_path
            ? asset('storage/' . $this->audio_file_path)
            : null;
    }

    public function getSrtUrlAttribute()
    {
        return $this->srt_file_path
            ? asset('storage/' . $this->srt_file_path)
            : null;
    }
}
