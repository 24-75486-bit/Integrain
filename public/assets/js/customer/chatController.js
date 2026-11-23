(() => {
  const chat = document.getElementById('chat-box');
  const launcher = document.getElementById('chat-open');
  const form = document.getElementById('chat-form');
  const input = document.getElementById('chat-input');
  const messages = document.getElementById('chat-messages');
  const resumeActions = document.getElementById('resume-actions');
  const resumeDownload = document.getElementById('resume-download');
  const uploadForm = document.getElementById('resume-upload-form');
  if (!chat || !launcher || !form || !input || !messages) return;

  const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const addBubble = (text, kind = 'bot', extraClass = '') => {
    const bubble = document.createElement('div');
    bubble.className = `chat-bubble ${kind} ${extraClass}`.trim();
    bubble.textContent = text;
    messages.append(bubble);
    messages.scrollTop = messages.scrollHeight;
    return bubble;
  };
  const openChat = () => { chat.classList.add('open'); document.body.classList.add('chat-open'); chat.setAttribute('aria-hidden', 'false'); launcher.setAttribute('aria-expanded', 'true'); };
  const closeChat = () => { chat.classList.remove('open'); document.body.classList.remove('chat-open'); chat.setAttribute('aria-hidden', 'true'); launcher.setAttribute('aria-expanded', 'false'); };
  launcher.addEventListener('click', openChat);
  document.querySelector('.footer-chat-open')?.addEventListener('click', openChat);
  document.getElementById('chat-close')?.addEventListener('click', closeChat);

  function sendMessage(text) {
    addBubble(text, 'user');
    const loader = addBubble('Assistant is typing…', 'bot', 'chat-loading');
    input.disabled = true;
    document.getElementById('chat-send').disabled = true;
    $.ajax({
      url: form.dataset.chatUrl,
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      headers: { 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' },
      data: JSON.stringify({ message: text })
    }).done(data => {
      loader.remove();
      addBubble(data.answer || 'I could not prepare a response. Please try again.');
      if (data.resume_ready && data.download_url) {
        resumeDownload.href = data.download_url;
        resumeActions.hidden = false;
        document.getElementById('submit-resume-open').focus({ preventScroll: true });
      }
    }).fail(xhr => {
      loader.remove();
      const message = xhr.responseJSON?.message || 'Unable to connect to the assistant. Please try again.';
      addBubble(message, 'bot', 'chat-error');
    }).always(() => {
      input.disabled = false;
      document.getElementById('chat-send').disabled = false;
      input.focus();
    });
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    const text = input.value.trim();
    if (!text || input.disabled) return;
    input.value = '';
    sendMessage(text);
  });
  messages.addEventListener('click', event => {
    const quick = event.target.closest('.quick-question');
    if (!quick) return;
    event.preventDefault();
    const text = quick.hasAttribute('data-apply-start') ? 'Do you have any confirmed job openings?' : quick.textContent.trim();
    quick.remove();
    sendMessage(text);
  });

  const fileInput = document.getElementById('resume-file');
  const fileName = document.getElementById('resume-filename');
  const removeFile = document.getElementById('resume-file-remove');
  const submitMessage = document.getElementById('resume-submit-message');
  const submitButton = document.getElementById('resume-submit-button');
  const maxBytes = 5 * 1024 * 1024;
  fileInput.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    fileName.textContent = file ? file.name : '';
    removeFile.hidden = !file;
    submitMessage.textContent = '';
    if (file && (file.size > maxBytes || !/\.(docx|pdf)$/i.test(file.name))) {
      submitMessage.className = 'mt-3 text-danger';
      submitMessage.textContent = file.size > maxBytes ? 'The file must be 5 MB or smaller.' : 'Select a DOCX or PDF file.';
      fileInput.value = '';
      fileName.textContent = '';
      removeFile.hidden = true;
    }
  });
  removeFile.addEventListener('click', () => { fileInput.value = ''; fileName.textContent = ''; removeFile.hidden = true; submitMessage.textContent = ''; });

  uploadForm.addEventListener('submit', event => {
    event.preventDefault();
    const file = fileInput.files?.[0];
    if (!file) { submitMessage.className = 'mt-3 text-danger'; submitMessage.textContent = 'Choose your final resume first.'; return; }
    if (file.size > maxBytes || !/\.(docx|pdf)$/i.test(file.name)) { submitMessage.className = 'mt-3 text-danger'; submitMessage.textContent = 'Select a DOCX or PDF file no larger than 5 MB.'; return; }
    const body = new FormData(uploadForm);
    submitButton.disabled = true;
    submitMessage.className = 'mt-3 text-muted';
    submitMessage.textContent = 'Submitting your application…';
    $.ajax({
      url: uploadForm.dataset.submitUrl,
      method: 'POST',
      data: body,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' }
    }).done(data => {
      submitMessage.className = 'mt-3 text-success';
      submitMessage.textContent = data.message || 'Application submitted successfully.';
      addBubble('Your application has been submitted. Thank you for your interest in joining our team!');
      window.setTimeout(() => {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('submitResumeModal')).hide();
        uploadForm.reset(); fileName.textContent = ''; removeFile.hidden = true; resumeActions.hidden = true;
      }, 1200);
    }).fail(xhr => {
      const error = xhr.responseJSON?.message || 'The application could not be submitted.';
      submitMessage.className = 'mt-3 text-danger';
      submitMessage.textContent = error;
    }).always(() => { submitButton.disabled = false; });
  });
})();
