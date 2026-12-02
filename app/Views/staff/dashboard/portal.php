<section class="page" id="staff-page" data-view="staff">
  <div class="portal-shell">
    <button class="sidebar-toggle" type="button" aria-label="Hide sidebar" aria-expanded="true">&#8249;</button>
    <?= view('staff/dashboard/partials/sidebar') ?>
    <div class="portal-content">
      <div class="portal-heading">
        <div><span class="eyebrow" id="staff-date"><?= esc(date('l, F j, Y')) ?></span>
          <h1 id="staff-heading">Staff dashboard</h1>
          <p id="staff-subheading">Here is your personal overview.</p>
        </div><button class="avatar" id="staff-avatar">ST</button>
      </div>
      <?= view('staff/dashboard/modules/overview') ?>
      <?= view('staff/dashboard/modules/transaction') ?>
      <?= view('staff/dashboard/modules/attendance') ?>
      <?= view('staff/dashboard/modules/salary') ?>
    </div>
  </div>
</section>
