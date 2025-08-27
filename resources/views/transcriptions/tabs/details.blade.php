<div class="row g-4">

  {{-- File Info --}}
  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center">
        <i class="icon-base ti tabler-file-description text-primary me-2"></i>
        <h6 class="card-title mb-0">File Info</h6>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
          <li class="list-group-item d-flex justify-content-between align-items-center hover-bg">
            <span><i class="icon-base ti tabler-file text-muted me-2"></i> File Name</span>
            <span class="fw-bold text-truncate" style="max-width:180px;">{{ $transcription->file_name ?? 'N/A' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center hover-bg">
            <span><i class="icon-base ti tabler-tag text-muted me-2"></i> File Type</span>
            <span class="badge bg-label-primary">{{ $transcription->file_type ?? 'mp3' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center hover-bg">
            <span><i class="icon-base ti tabler-clock text-muted me-2"></i> Duration</span>
            <span>{{ $transcription->duration ?? '00:00 sec' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center hover-bg">
            <span><i class="icon-base ti tabler-database text-muted me-2"></i> Size</span>
            <span>{{ $transcription->file_size ?? 'N/A' }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>

  {{-- Storage --}}
  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center">
        {{-- <i class="ti tabler-hdd text-success me-2"></i> --}}
        <h6 class="card-title mb-0">Storage</h6>
      </div>


      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span><i class="icon-base ti tabler-music text-muted me-2"></i> Audio</span>
          <div class="d-flex gap-1">
            <a href="{{ $transcription->audio_path ?? '#' }}" class="btn btn-sm btn-label-primary" target="_blank">
              <i class="icon-base ti tabler-player-play me-1"></i> Play
            </a>
            <button type="button" class="btn btn-sm btn-icon btn-outline-secondary"
              onclick="navigator.clipboard.writeText('{{ $transcription->audio_path }}')" data-bs-toggle="tooltip"
              title="Copy Path">
              <i class="icon-base ti tabler-copy"></i>
            </button>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center">
          <span><i class="icon-base ti tabler-file-text text-muted me-2"></i> SRT</span>
          <a href="{{ $transcription->srt_path ?? '#' }}" class="btn btn-sm btn-label-info">
            <i class="icon-base ti tabler-download me-1"></i> Download
          </a>
        </div>
      </div>
    </div>
  </div>

  {{-- Status --}}
  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center">
        <i class="icon-base ti tabler-activity text-warning me-2"></i>
        <h6 class="card-title mb-0">Status</h6>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="icon-base ti tabler-calendar-plus text-muted me-2"></i> Uploaded</span>
            <span>{{ $transcription->created_at ?? '-' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="icon-base ti tabler-calendar-stats text-muted me-2"></i> Last Modified</span>
            <span>{{ $transcription->updated_at ?? '-' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="icon-base ti tabler-loader text-muted me-2"></i> Status</span>
            <span>
              @if ($transcription->status === 'completed')
                <span class="badge bg-label-success"><i class="icon-base ti tabler-checks me-1"></i> Completed</span>
              @else
                <span class="badge bg-label-warning"><i class="icon-base ti tabler-hourglass-empty me-1"></i> In
                  Progress</span>
              @endif
            </span>
          </li>
        </ul>
      </div>
    </div>
  </div>

  {{-- Project & User --}}
  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center">
        <i class="icon-base ti tabler-users text-info me-2"></i>
        <h6 class="card-title mb-0">Project & User</h6>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="icon-base ti tabler-folder text-muted me-2"></i> Project</span>
            <span class="fw-bold">#{{ $transcription->project_id ?? '-' }}</span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span><i class="icon-base ti tabler-user text-muted me-2"></i> Uploaded By</span>
            <span>User #{{ $transcription->user_id ?? '-' }} ({{ $transcription->uploader_role ?? 'User' }})</span>
          </li>
        </ul>
      </div>
    </div>
  </div>

  {{-- Actions --}}
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center">
        <i class="icon-base ti tabler-tools text-danger me-2"></i>
        <h6 class="card-title mb-0">Actions</h6>
      </div>
      <div class="card-body d-flex flex-wrap gap-2">
        <a href="{{ $transcription->audio_path ?? '#' }}" class="btn btn-sm btn-primary" download>
          <i class="icon-base ti tabler-download me-1"></i> Audio
        </a>
        <a href="{{ $transcription->srt_path ?? '#' }}" class="btn btn-sm btn-info" download>
          <i class="icon-base ti tabler-file-download me-1"></i> SRT
        </a>
        <button type="button" class="btn btn-sm btn-warning" onclick="showLoader(this)">
          <i class="icon-base ti tabler-refresh me-1"></i> Reprocess
        </button>
        <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete()">
          <i class="icon-base ti tabler-trash me-1"></i> Delete
        </button>
      </div>
    </div>
  </div>

</div>

<script>
  function showLoader(btn) {
    btn.innerHTML = '<i class="icon-base ti tabler-loader ti-spin me-1"></i> Reprocessing...';
    btn.disabled = true;
    setTimeout(() => {
      btn.innerHTML = '<i class="icon-base ti tabler-refresh me-1"></i> Reprocess';
      btn.disabled = false;
    }, 2000);
  }

  function confirmDelete() {
    if (confirm("Are you sure you want to delete this file?")) {
      // fire ajax or form submit here
    }
  }
</script>
