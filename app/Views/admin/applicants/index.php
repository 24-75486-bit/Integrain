<section class="panel applicant-manager" data-applicants-url="<?= site_url('api/admin/applicants') ?>">
  <div class="panel-title"><div><h2>Applicants</h2><p>Review resumes and manage submitted applications.</p></div></div>
  <label class="module-search">Search applicants<input type="search" id="applicant-search" placeholder="Name, email, or position" autocomplete="off"></label>
  <p class="admin-data-message" id="applicant-message" role="status"></p>
  <div class="table-wrap"><table><thead><tr><th>Applicant</th><th>Position</th><th>Submitted</th><th>Status</th><th>Resume</th><th>Action</th></tr></thead>
    <tbody id="applicant-list"><tr><td colspan="6" class="table-empty-state">Loading applications…</td></tr></tbody>
  </table></div>
  <dialog class="resume-dialog" id="resume-dialog" aria-labelledby="resume-dialog-title"><div class="resume-dialog-header"><h2 id="resume-dialog-title">Applicant resume</h2><button type="button" data-resume-close aria-label="Close">Close</button></div><div class="resume-dialog-content"><img id="resume-image" alt="Applicant resume" hidden><iframe id="resume-pdf" title="Applicant PDF resume" hidden></iframe><p id="resume-unavailable" hidden>This file type cannot be previewed. <a id="resume-download" href="#" target="_blank" rel="noopener">Open or download the resume</a>.</p></div></dialog>
</section>
