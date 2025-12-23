$(function() {
  const $form = $('#appForm');
  const $resultArea = $('#resultArea');
  const $submit = $('#submitBtn');

  $('#clearBtn').on('click', function(){ $form[0].reset(); $resultArea.html('<p class="muted">Form cleared. Submit again to see a new result.</p>'); });

  $form.on('submit', function(e){
    e.preventDefault();

    // basic client-side validation
    const full = $.trim($('[name=fullname]').val());
    const mail = $.trim($('[name=email]').val());
    if (!full) { alert('Full name required'); $('[name=fullname]').focus(); return; }
    if (!mail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) { alert('Valid email required'); $('[name=email]').focus(); return; }

    // disable submit to prevent duplicates
    $submit.prop('disabled', true).text('Submitting...');

    // use FormData for files
    const fd = new FormData(this);

    $.ajax({
      url: $form.attr('action'),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(resp){
        if (resp && resp.success) {
          $resultArea.html(resp.html);
          // show download link for raw HTML
          $('#downloadPDF').attr('href', 'data:text/html;charset=utf-8,' + encodeURIComponent(resp.html)).show();
        } else {
          $resultArea.html('<p class="muted">Unexpected response from server.</p>');
        }
      },
      error: function(xhr){
        let html = '<div class="error-box"><strong>Submission error</strong><ul>';
        try {
          const data = JSON.parse(xhr.responseText);
          if (data.errors) data.errors.forEach(e => html += '<li>'+ e +'</li>');
          else html += '<li>Server returned an error.</li>';
        } catch (err) {
          html += '<li>Server returned an error.</li>';
        }
        html += '</ul></div>';
        $resultArea.html(html);
      },
      complete: function(){ $submit.prop('disabled', false).text('Submit Application'); }
    });

  });

  $('#printBtn').on('click', function(){ window.print(); });
});
