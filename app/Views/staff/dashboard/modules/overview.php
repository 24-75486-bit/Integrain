<section class="staff-view" data-staff-view="overview">
        <div class="stats-grid">
          <article class="stat-card">
            <div class="stat-icon green">&#10003;</div>
            <div><small>Attendance today</small><strong id="staff-today-status">No record</strong><em
                id="staff-today-time">No time entry today</em></div>
          </article>
          <article class="stat-card">
            <div class="stat-icon blue">&#8369;</div>
            <div><small>Estimated pay</small><strong id="staff-total-earned-pay">&#8369;0.00</strong><em>This month,
                based on attendance</em></div>
          </article>
          <article class="stat-card">
            <div class="stat-icon orange">&#9633;</div>
            <div><small>Pending requests</small><strong id="staff-pending">0</strong><em><a href="#"
                  data-staff="salary">View details &#8594;</a></em></div>
          </article>
        </div>
        <div class="staff-columns">
          <article class="panel calendar-panel">
            <div class="panel-title">
              <div>
                <h2>My Attendance</h2>
                <p>Tap a date to view your time and hours.</p>
              </div>
              <div class="calendar-arrows"><button id="prev-month" aria-label="Previous month">&#8249;</button><b
                  id="month-label">September 2026</b><button id="next-month" aria-label="Next month">&#8250;</button>
              </div>
            </div>
            <div class="calendar" id="calendar"></div>
            <div class="legend"><span><i class="present-dot"></i> Present</span><span><i class="absent-dot"></i>
                No record</span></div>
            <div class="calendar-day-detail">
              <h3 id="overview-selected-date">Select a date</h3>
              <div class="calendar-detail-grid">
                <p><span>Time in</span><b id="overview-time-in">â€”</b></p>
                <p><span>Time out</span><b id="overview-time-out">â€”</b></p>
                <p><span>Hours</span><b id="overview-hours">â€”</b></p>
              </div>
            </div>
          </article>
          <article class="panel">
            <div class="panel-title">
              <div>
                <h2>Recent Transactions</h2>
                <p>Your latest pay activity</p>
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
                <tbody id="staff-recent-transactions-list"><tr><td colspan="3">Loading transactions</td></tr></tbody>
              </table>
            </div>
          </article>
          <article class="panel request-panel">
            <div class="panel-title">
              <div>
                <h2>Salary Request</h2>
                <p>Need an advance or salary?</p>
              </div>
            </div>
            <p>Submit your request and we'll process it as soon as possible.</p><button class="button full"
              type="button" data-staff="salary">Request advance</button>
            <div class="salary-details">
              <h3>Your salary details</h3>
              <p><span>Basic salary</span><b id="staff-basic-monthly">&#8369;0.00</b></p>
              <p><span>Allowance</span><b id="staff-allowance">&#8369;0.00</b></p>
              <p class="net"><span>Last net pay</span><b id="staff-last-net-pay">&#8369;0.00</b></p>
            </div>
          </article>
        </div>
      </section>
