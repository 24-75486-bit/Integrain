  <div class="chat-launcher" id="chat-launcher">
    <button class="chat-launcher-button" id="chat-open" type="button" aria-label="Open store chat"
      aria-controls="chat-box" aria-expanded="false">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-3.5 2 1.1-4A7.5 7.5 0 1 1 20 11.5Z" />
        <path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" />
      </svg>
    </button>
  </div>
  <aside class="chat-box" id="chat-box" aria-label="Store assistant" aria-hidden="true">
    <div class="chat-head">
      <div><span>&#10022;</span><b>Store Assistant<small>Here to help you</small></b></div><button id="chat-close"
        aria-label="Close chat">&#215;</button>
    </div>
    <div class="chat-messages" id="chat-messages">
      <div class="chat-bubble bot">Hi there! Ask me about our rice, prices, store hours, or applying to join our
        team.</div><button type="button" class="quick-question">What are your store hours?</button><button type="button" class="quick-question">Do
        you have rice for cooking?</button><button class="quick-question apply-question" data-apply-start>Apply for a
        job</button>
    </div>
    <div id="resume-actions" class="resume-actions" hidden>
      <a id="resume-download" class="button secondary" href="#" download><i class="bi bi-download"></i> Download editable resume</a>
      <button id="submit-resume-open" class="button" type="button" data-bs-toggle="modal" data-bs-target="#submitResumeModal">Submit Resume</button>
    </div>
    <form id="chat-form" data-chat-url="<?= site_url('api/chat/message') ?>"><input id="chat-input" maxlength="2000" placeholder="Type your message..." aria-label="Message"><button
        id="chat-send" aria-label="Send message">&#10148;</button></form>
  </aside>
  <div class="modal fade" id="submitResumeModal" tabindex="-1" aria-labelledby="submitResumeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <form id="resume-upload-form" data-submit-url="<?= site_url('api/applications') ?>" enctype="multipart/form-data">
        <div class="modal-header"><h2 class="modal-title fs-5" id="submitResumeTitle">Submit Your Application</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><p>Please upload your final resume. Review and update it before submitting.</p>
          <label class="form-label" for="resume-file">Upload Resume</label><input class="form-control" id="resume-file" name="resume" type="file" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
          <div class="form-text">Accepted formats: DOCX and PDF. Maximum file size: 5 MB.</div>
          <div class="d-flex align-items-center gap-2 mt-2"><span id="resume-filename" class="small text-break"></span><button id="resume-file-remove" class="btn btn-sm btn-outline-secondary" type="button" hidden>Remove</button></div>
          <div id="resume-submit-message" class="mt-3" role="status"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" id="resume-submit-button" type="submit">Submit Application</button></div>
      </form>
    </div></div>
  </div>
