<div class="admin-dashboard-content">
  <div class="stats-grid admin-stats">
    <article class="stat-card">
      <div class="stat-icon green">&#9811;</div>
      <div><small>Total employees</small><strong id="dashboard-total-employees">0</strong><em class="positive">Active employees</em>
      </div>
    </article>
    <article class="stat-card">
      <div class="stat-icon blue">&#9635;</div>
      <div><small>Today's attendance</small><strong id="dashboard-attendance-count">0 / 0</strong><em id="dashboard-attendance-rate">0% present</em></div>
    </article>
    <article class="stat-card">
      <div class="stat-icon orange">&#9819;</div>
      <div><small>Pending applicants</small><strong id="dashboard-pending-applicants">0</strong><em><a href="#" data-admin="applicants">View
            applicants →</a></em></div>
    </article>
    <article class="stat-card">
      <div class="stat-icon violet">&#9633;</div>
      <div><small>Payroll transactions</small><strong id="dashboard-payroll-total">0.00</strong><em>This month</em></div>
    </article>
  </div>
  <div class="admin-columns">
    <article class="panel chart-panel">
      <div class="panel-title">
        <div>
          <h2>Attendance Summary</h2>
          <p>Team attendance this week</p>
        </div><span class="chart-legend"><i class="present-dot"></i> Present <i class="absent-dot"></i>
          Absent</span>
      </div>
      <div class="bar-chart" aria-label="Attendance bar chart">
        <div class="bar-column">
          <div class="bars"><i style="height:75%"></i><i class="absent-bar" style="height:18%"></i></div>
          <small>Mon</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:87%"></i><i class="absent-bar" style="height:11%"></i></div>
          <small>Tue</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:68%"></i><i class="absent-bar" style="height:25%"></i></div>
          <small>Wed</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:82%"></i><i class="absent-bar" style="height:15%"></i></div>
          <small>Thu</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:73%"></i><i class="absent-bar" style="height:19%"></i></div>
          <small>Fri</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:90%"></i><i class="absent-bar" style="height:8%"></i></div>
          <small>Sat</small>
        </div>
        <div class="bar-column">
          <div class="bars"><i style="height:64%"></i><i class="absent-bar" style="height:26%"></i></div>
          <small>Sun</small>
        </div>
      </div>
    </article>
    <article class="panel payroll-panel">
      <div class="panel-title">
        <div>
          <h2>Payroll Summary</h2>
          <p>Monthly breakdown</p>
        </div><button class="icon-button" aria-label="More">&#8942;</button>
      </div>
      <div class="payroll-body">
        <div class="donut">
          <div><b id="dashboard-payroll-donut">0.00</b><small>Total payroll</small></div>
        </div>
        <ul class="payroll-legend">
          <li><i class="c1"></i>Base pay <b data-payroll-part="basic">0%</b></li>
          <li><i class="c2"></i>Overtime <b data-payroll-part="overtime">0%</b></li>
          <li><i class="c3"></i>Holiday <b data-payroll-part="holiday">0%</b></li>
          <li><i class="c4"></i>Deductions <b data-payroll-part="deductions">0%</b></li>
        </ul>
      </div>
    </article>
    <article class="panel transactions-panel">
      <div class="panel-title">
        <div>
          <h2>Recent Transactions</h2>
          <p>Latest store activity</p>
        </div><button class="icon-button" aria-label="More">&#8942;</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Type</th>
              <th>Amount</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody id="dashboard-recent-transactions"><tr><td colspan="3">Loading transactions</td></tr></tbody>
        </table>
      </div>
    </article>
  </div>
</div>
