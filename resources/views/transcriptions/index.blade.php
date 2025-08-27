@php
  $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Transcriptions')

{{-- Vendor Scripts --}}
@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.js', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js'])
@endsection


{{-- Page Style --}}
@section('page-style')
  <style>
    .modal .modal-header {
      padding: 0.7rem !important;
    }
  </style>

@endsection

{{-- Page Script --}}
@section('page-script')
  @vite('resources/assets/js/transcriptions/transcriptions-datatable.js')
@endsection

@section('content')

  <!-- Upload Button -->


  <!-- Transcriptions Table -->
  <div class="card">
    <div class="card-head">
      <div class="d-flex justify-content-end mb-3">
        <a href="javascript:void(0);" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bulkUploadModal">
          <i class="icon-base ti tabler-plus icon-sm me-1"></i>
          <span>Upload Audio</span>
        </a>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table id="transcriptionsTable" class="table table-striped align-middle"
          data-url="{{ route('transcriptions.data') }}">
          <thead class="table-light text-center fw-normal">
            <tr>
              <th>ID</th>
              {{-- <th>Group ID</th> --}}
              <th>Audio File</th>
              <th>Upload At</th>
              <th>Start At</th>
              <th>Wait Time</th>
              <th>Finish At</th>
              <th>Status</th>
              <th>Time Taken</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>

        </table>
      </div>
    </div>
  </div>

  <!-- Bulk Upload Modal -->
  <div class="modal fade" id="bulkUploadModal" tabindex="-1" aria-labelledby="bulkUploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">

        <!-- Header -->
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="bulkUploadModalLabel">Upload Audio Files</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <div class="alert alert-info">
            <h6 class="alert-heading">Instructions:</h6>
            <ul class="mb-0">
              <li>Upload one or more audio files (.wav, .mp3)</li>
              <li>Maximum file size per file: 100MB</li>
            </ul>
          </div>

          <form id="audioUpload" action="{{ route('transcriptions.upload') }}" method="post"
            enctype="multipart/form-data">
            @csrf

            <!-- Project ID -->
            <div class="mb-3">
              <label for="project_id" class="form-label">Project ID</label>
              <input type="number" class="form-control" id="project_id" name="project_id" placeholder="Enter Project ID"
                required>
            </div>

            <!-- File Input -->
            <div class="mb-3">
              <label for="audio_file" class="form-label">Select Audio Files</label>
              <input type="file" class="form-control" id="audio_file" name="audio_file[]" accept=".wav,.mp3" multiple
                required>
              <div class="form-text">You can select multiple files (.mp3, .wav)</div>
            </div>
          </form>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" form="audioUpload" class="btn btn-primary">Upload Audio Files</button>
        </div>

      </div>
    </div>
  </div>

  <!-- Failure Reason Modal -->
  <div class="modal fade" id="failureReasonModal" tabindex="-1" aria-labelledby="failureReasonModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="failureReasonModalLabel">Failure reason</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <pre id="failureReasonText" class="mb-0" style="white-space:pre-wrap;word-break:break-word;"></pre>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

@endsection
