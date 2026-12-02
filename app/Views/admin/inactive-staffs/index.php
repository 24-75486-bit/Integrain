<section class="panel inactive-staff-manager" data-inactive-url="<?= site_url('api/admin/inactive-staffs') ?>">
  <div class="panel-title"><div><h2>Inactive Staffs</h2><p>Former staff and employees no longer in the active directory.</p></div></div>
  <label class="module-search">Search inactive staff<input type="search" id="inactive-staff-search" placeholder="Name or employee code" autocomplete="off"></label>
  <p id="inactive-staff-message" role="status"></p>
  <div class="table-wrap"><table><thead><tr><th>Employee Name</th><th>Applied Date</th><th>Resigned Date</th><th>Action</th></tr></thead><tbody id="inactive-staff-list"><tr><td colspan="4" class="table-empty-state">Loading staff…</td></tr></tbody></table></div>
</section>
