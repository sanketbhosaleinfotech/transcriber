@php
  $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Preview')

{{-- Vendor scripts if you need anything extra; keeping it lean to match Vuexy --}}
@section('vendor-script')
  @vite([
      // Add only if you later wire any extra vendor libs
  ])
@endsection

@section('page-script')
  @vite('resources/assets/js/transcriptions/preview.js')
@endsection

@section('content')
  {{-- Page header + actions --}}
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">


    <div class="d-flex align-items-center gap-2">
      <a href="{{ url()->previous() }}"
        class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center">
        <i class="icon-base ti tabler-arrow-left me-1"></i>
        <span class="ms-1">Back</span>
      </a>


    </div>
    <div class="d-flex align-items-center">
      {{-- Manual Purge --}}
      <button id="btnPurge" type="button" class="btn btn-outline-danger">
        <i class="icon-base ti tabler-trash-x me-1"></i>
        <span class="ms-1">Delete</span>
      </button>
    </div>
  </div>
  <div class="card">
    <div class="card-header border-bottom-0 pb-0">
      <ul class="nav nav-pills flex-column flex-sm-row gap-2" id="previewTabs" role="tablist">
        <li class="nav-item">
          <a class="nav-link active d-flex align-items-center" id="tab-media" data-bs-toggle="tab" href="#pane-media"
            role="tab">
            <i class="icon-base ti tabler-player-play me-1"></i> Media Player
          </a>
        </li>
        {{-- <li class="nav-item">
          <a class="nav-link d-flex align-items-center" id="tab-transcription" data-bs-toggle="tab"
            href="#pane-transcription" role="tab">
            <i class="icon-base ti tabler-microphone me-1"></i> Transcription
          </a>
        </li> --}}
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center" id="tab-details" data-bs-toggle="tab" href="#pane-details"
            role="tab">
            <i class="icon-base ti tabler-file-text me-1"></i> File Details
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center" id="tab-info" data-bs-toggle="tab" href="#pane-info"
            role="tab">
            <i class="icon-base ti tabler-wave-sine me-1"></i> Transcription Info
          </a>
        </li>
      </ul>
    </div>

    <div class="card-body pt-3">
      <div class="tab-content" id="previewTabsContent" {{-- data-update-url="{{ route('transcriptions.updateSrt', $transcription->id) }}" --}}
        data-purge-url="{{ route('transcriptions.purge', $transcription->id) }}" data-csrf="{{ csrf_token() }}"
        data-initial-text="{{ e($transcription->summary_text ?? '') }}">

        {{-- Tab 1: Media --}}
        <div class="tab-pane fade show active" id="pane-media" role="tabpanel" aria-labelledby="tab-media">
          @include('transcriptions.tabs.media', ['transcription' => $transcription])
        </div>

        {{-- Tab 2: Transcription --}}
        {{-- <div class="tab-pane fade" id="pane-transcription" role="tabpanel" aria-labelledby="tab-transcription">
          @include('transcriptions.tabs.transcription', ['transcription' => $transcription])
        </div> --}}

        {{-- Tab 3: File Details --}}
        <div class="tab-pane fade" id="pane-details" role="tabpanel" aria-labelledby="tab-details">
          @include('transcriptions.tabs.details', ['transcription' => $transcription])
        </div>

        {{-- Tab 4: Info --}}
        <div class="tab-pane fade" id="pane-info" role="tabpanel" aria-labelledby="tab-info">
          @include('transcriptions.tabs.info', ['transcription' => $transcription])
        </div>
      </div>
    </div>
  </div>


  {{-- Purge confirm modal --}}
  <div class="modal fade" id="purgeConfirmModal" tabindex="-1" aria-labelledby="purgeConfirmLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h6 class="modal-title" id="purgeConfirmLabel">Delete</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          This will delete generated artifacts for this transcription. Continue?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
          <button id="btnConfirmPurge" type="button" class="btn btn-danger">
            <i class="ti ti-trash"></i><span class="ms-1">Delete</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  {{-- Inline toast (Bootstrap) --}}
  <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080">
    <div id="liveToast" class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body" id="toastBody">Saved</div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  </div>
@endsection
