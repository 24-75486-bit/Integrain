    <section class="page" id="admin-page" data-view="admin">
      <div class="portal-shell">
        <button class="sidebar-toggle" type="button" aria-label="Hide sidebar" aria-expanded="true">&#8249;</button>
        <aside class="sidebar"><a class="side-brand" href="#home"><span class="brand-mark" aria-hidden="true"><svg
                viewBox="0 0 64 64" focusable="false">
                <path
                  d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
              </svg></span><span>Jun &amp;
              Bebot's<small>RICE RETAILER</small></span></a>
          <p class="side-label">ADMIN PORTAL</p>
          <button class="side-link selected" data-admin="overview"><svg class="nav-icon">
              <use href="#icon-dashboard" xlink:href="#icon-dashboard" />
            </svg><span>Dashboard</span></button><button class="side-link" data-admin="employees"><svg class="nav-icon">
              <use href="#icon-users" xlink:href="#icon-users" />
          </svg><span>Employees</span></button><button class="side-link" data-admin="inactive-staffs"><svg class="nav-icon"><use href="#icon-users" xlink:href="#icon-users" /></svg><span>Inactive Staffs</span></button><button class="side-link" data-admin="attendance"><svg
              class="nav-icon">
              <use href="#icon-clock" xlink:href="#icon-clock" />
            </svg><span>Attendance</span></button><button class="side-link" data-admin="products"><svg class="nav-icon">
              <use href="#icon-box" xlink:href="#icon-box" />
            </svg>
            <span>Add product</span></button><button class="side-link" data-admin="applicants"><svg class="nav-icon">
              <use href="#icon-applicants" xlink:href="#icon-applicants" />
            </svg>
            <span>Applicants</span></button><button class="side-link" data-admin="vacancies"><svg class="nav-icon">
              <use href="#icon-applicants" xlink:href="#icon-applicants" />
            </svg><span>Job openings</span></button><button class="side-link" data-admin="salary"><svg
              class="nav-icon">
              <use href="#icon-wallet" xlink:href="#icon-wallet" />
            </svg>
            <span>Salary</span></button><button class="side-link" data-admin="reports"><svg class="nav-icon">
              <use href="#icon-report" xlink:href="#icon-report" />
            </svg>
            <span>Reports</span></button>
          <div class="account-menu" data-account-panel hidden>
            <p class="account-email" data-account-email></p>
            <button type="button" class="account-menu-item" data-settings-open><span
                aria-hidden="true">⚙</span>Settings</button>
            <button type="button" class="account-menu-item account-logout" data-logout><span
                aria-hidden="true">↪</span>Log out</button>
          </div>
          <button class="sidebar-profile" type="button" data-account-toggle data-profile-role="admin"
            aria-expanded="false"><span class="sidebar-avatar" data-profile-initials>SA</span><span
              class="sidebar-user-copy"><strong data-profile-name>Store
                Admin</strong><small data-profile-title>Administrator</small></span><span class="account-chevron"
              aria-hidden="true">⌃</span></button>
        </aside>
        <div class="portal-content">
          <div class="portal-heading">
            <div><span class="eyebrow"><?= esc(date('l, F j, Y')) ?></span>
              <h1 id="admin-heading">Dashboard</h1>
              <p>Here's what's happening at your store today.</p>
            </div><button class="avatar">JB</button>
          </div>
          <div id="admin-module-content" aria-live="polite"></div>
        </div>
      </div>
    </section>
