{{-- CSS --}}
<style>
  .transcript-line {
    padding: 4px;
    transition: background-color 0.3s;
    display: flex;
    gap: 10px;
    align-items: center;
  }

  .transcript-line.highlight {
    background-color: #fff9c4;
    /* soft yellow */
    box-shadow: 0 0 6px rgba(0, 0, 0, 0.08);
  }

  .timestamp {
    font-size: 0.75rem;
    color: #b7b0b0;
    flex-shrink: 0;
    min-width: 150px;
  }

  .transcript-container {
    flex: 1;
    max-height: 80vh;
    overflow-y: auto;
    border: 1px solid #ddd;
    padding: 10px;
  }

  .layout-flex {
    display: flex;
    gap: 20px;
  }

  .audio-section {
    flex: 1;
    text-align: center;
  }
</style>

<div class="container layout-flex">

  <div id="transcriptContainer" class="transcript-container">
    @foreach ($subtitles as $i => $line)
      <div id="line-{{ $i }}">
        <div class="transcript-line d-flex align-items-start mb-2" data-index="{{ $i }}"
          data-start="{{ $line['start'] }}" data-end="{{ $line['end'] }}">
          <span class="timestamp me-2 text-muted">
            {{ \Carbon\CarbonInterval::seconds($line['start'])->cascade()->forHumans(['short' => true]) }}
            - {{ \Carbon\CarbonInterval::seconds($line['end'])->cascade()->forHumans(['short' => true]) }}
          </span>
          <span class="editable flex-grow-1 p-1 border rounded" contenteditable="true">
            {{ $line['text'] }}
          </span>

        </div>
      </div>
    @endforeach
  </div>

  <!-- Raw Editor Modal -->
  <div class="modal fade" id="rawEditorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Full SRT</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <textarea id="rawSrtEditor" class="form-control" rows="20">{{ $srtContent }}</textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" id="saveRawSrt" class="btn btn-primary">Save Raw SRT</button>
        </div>
      </div>
    </div>
  </div>

  <div class="audio-section">
    <audio id="audioPlayer" class="w-100" controls>
      <source src="{{ $audioUrl }}" type="audio/mp3">
      Your browser does not support the audio element.
    </audio>
    <div id="currentTime">00:00 / 00:00</div>

    <div class="d-flex gap-2 mt-3">
      <!-- Save Changes -->
      <button id="saveTranscript" class="btn btn-primary">
        <i class="ti tabler-device-floppy me-1"></i> Save Changes
      </button>

      <!-- Edit Full SRT -->
      <button id="openRawEditor" class="btn btn-secondary">
        <i class="ti tabler-edit me-1"></i> Edit Full SRT
      </button>

      <!-- Download SRT -->
      <a href="{{ route('transcriptions.srt', $transcription->id) }}" class="btn btn-success">
        <i class="ti tabler-download me-1"></i> Download SRT
      </a>
    </div>
  </div>
</div>

{{-- JS --}}
<script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const transcriptionId = "{{ $transcription->id }}";
    const player = new Plyr('#audioPlayer');
    const transcriptContainer = document.getElementById('transcriptContainer');
    const lines = document.querySelectorAll('.transcript-line');

    // Highlight transcript line while playing
    player.on('timeupdate', () => {
      const currentTime = player.currentTime;
      const duration = player.duration;

      // Update time display
      const formatTime = (time) => {
        if (!time || isNaN(time)) return "00:00";
        const minutes = Math.floor(time / 60);
        const seconds = Math.floor(time % 60);
        return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
      };

      document.getElementById('currentTime').innerText =
        `${formatTime(currentTime)} / ${formatTime(duration)}`;

      lines.forEach(line => {
        const start = parseFloat(line.dataset.start);
        const end = parseFloat(line.dataset.end);

        if (currentTime >= start && currentTime <= end) {
          if (!line.classList.contains('highlight')) {
            document.querySelectorAll('.transcript-line').forEach(l => l.classList.remove('highlight'));
            line.classList.add('highlight');

            // Auto-scroll to keep highlighted line in view
            const containerTop = transcriptContainer.scrollTop;
            const containerBottom = containerTop + transcriptContainer.clientHeight;
            const lineTop = line.offsetTop;
            const lineBottom = lineTop + line.clientHeight;

            if (lineTop < containerTop || lineBottom > containerBottom) {
              transcriptContainer.scrollTop = lineTop - transcriptContainer.clientHeight / 2;
            }
          }
        }
      });
    });

    // Inline save
    document.getElementById('saveTranscript').addEventListener('click', () => {
      let subtitles = [];
      lines.forEach((line, i) => {
        subtitles.push({
          index: i + 1,
          start: parseFloat(line.dataset.start),
          end: parseFloat(line.dataset.end),
          text: line.querySelector('.editable').innerText.replace(/</g, "&lt;").replace(/>/g, "&gt;")
            .trim()
        });
      });

      fetch(`/transcriptions/${transcriptionId}/update-subtitles`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            subtitles
          })
        })
        .then(r => r.json())
        .then(res => alert(res.message))
        .catch(err => alert('Error saving transcript.'));
    });

    // Open raw editor
    document.getElementById('openRawEditor').addEventListener('click', () => {
      new bootstrap.Modal(document.getElementById('rawEditorModal')).show();
    });

    // Save raw editor
    document.getElementById('saveRawSrt').addEventListener('click', () => {
      const rawContent = document.getElementById('rawSrtEditor').value;

      fetch(`/transcriptions/${transcriptionId}/update-subtitles`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            srt_raw: rawContent
          })
        })
        .then(r => r.json())
        .then(res => {
          alert(res.message);
          location.reload();
        })
        .catch(err => alert('Error saving raw SRT.'));
    });
  });
</script>
