<section class="panel">
  <div class="panel-title">
    <div>
      <h2>Reports</h2>
      <p>Attendance and payroll summaries</p>
    </div>
  </div>
  <form class="module-search report-filters" id="report-filter-form">
    <label>From<input type="date" name="from" value="<?= esc(date('Y-m-01')) ?>" required></label>
    <label>To<input type="date" name="to" value="<?= esc(date('Y-m-d')) ?>" required></label>
    <button class="button secondary" type="submit">Apply dates</button>
  </form>
  <p id="report-message" role="status" aria-live="polite"></p>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Report</th>
          <th>Period</th>
          <th>Summary</th>
        </tr>
      </thead>
      <tbody id="report-summary-list">
        <tr><td colspan="3">Loading report data&#8230;</td></tr>
      </tbody>
    </table>
  </div>
</section>
