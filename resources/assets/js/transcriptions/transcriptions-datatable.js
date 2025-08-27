import $ from 'jquery';
import 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
window.$ = $; // Make jQuery global
window.jQuery = $;

$(document).ready(function () {
  let table = $('#transcriptionsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: $('#transcriptionsTable').data('url'),
    columns: [
      { data: 'id', name: 'id' },
      // { data: 'project_id', name: 'project_id' },
      { data: 'audio_file_name', name: 'audio_file_name' },
      { data: 'created_at', name: 'created_at' }, // Uploaded At
      { data: 'processing_started_at', name: 'processing_started_at' }, // Started At
      { data: 'wait_time', name: 'wait_time', orderable: false, searchable: false }, // Wait Time
      { data: 'finished_at', name: 'finished_at' }, // Finished At
      { data: 'processed', name: 'status', className: 'text-center', orderable: true, searchable: false },
      { data: 'duration', name: 'duration', orderable: false, searchable: false }, // Time Taken
      { data: 'actions', searchable: false, className: 'text-center' }
    ],
    drawCallback: function () {
      $('[data-bs-toggle="tooltip"]').tooltip({
        container: '#transcriptionsTable'
      });
    }
  });
});

// When clicking the Reason button, decode base64 and show modal
$(document).on('click', '.show-failure-reason', function () {
  var b64 = $(this).data('failure-b64') || '';
  var decoded = 'No failure reason available';
  try {
    decoded = atob(b64);
  } catch (e) {
    decoded = 'Could not decode failure reason';
  }
  $('#failureReasonText').text(decoded);

  // Bootstrsap 5 modal show (vanilla)
  var modalEl = document.getElementById('failureReasonModal');
  var modal = new bootstrap.Modal(modalEl);
  modal.show();
});
