<section class="panel vacancy-manager" data-vacancies-url="<?= site_url('api/admin/vacancies') ?>">
  <div class="panel-title"><div><h2>Job openings</h2><p>Only openings marked open are shown to customers.</p></div></div>
  <form id="vacancy-form" class="vacancy-form">
    <input type="hidden" name="opening_id">
    <div class="vacancy-grid">
      <label>Job title<input name="description" maxlength="255" required></label>
      <label>Employment type<input name="employment_type" maxlength="80" placeholder="Full-time, part-time"></label>
      <label>Available slots<input name="slots" type="number" min="1" max="100" value="1"></label>
      <label class="vacancy-open"><input name="is_open" type="checkbox" checked> Confirm this opening is available</label>
      <label>Responsibilities<textarea name="responsibilities" rows="3"></textarea></label>
      <label>Qualifications<textarea name="qualifications" rows="3"></textarea></label>
      <label>Requirements<textarea name="requirements" rows="3"></textarea></label>
    </div>
    <div class="vacancy-actions"><button class="button" type="submit">Save opening</button><button class="button secondary" type="reset">Clear</button></div>
    <p id="vacancy-message" role="status"></p>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Position</th><th>Type</th><th>Slots</th><th>Status</th><th>Action</th></tr></thead><tbody id="vacancy-list"><tr><td colspan="5">Loading openings…</td></tr></tbody></table></div>
</section>
