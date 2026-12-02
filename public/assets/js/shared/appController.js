window.staffViewReady.then(() => {
function setSidebarToggleIcon(button, collapsed) {
  const path = collapsed ? 'm9 18 6-6-6-6' : 'm15 18-6-6 6-6';
  button.innerHTML = `<svg aria-hidden="true" viewBox="0 0 24 24"><path d="${path}"></path></svg>`;
}

let currentUser = null;
let settingsTrigger = null;
const appUrl = path => typeof window.integrainUrl === 'function' ? window.integrainUrl(path) : path;

function activateUser(email, role) {
  const defaultName = role === 'staff' ? 'Maria Reyes' : 'Store Admin';
  let savedName = defaultName;
  try { savedName = localStorage.getItem(`integrain-profile-${role}`) || defaultName; } catch { /* Use the demo name. */ }
  currentUser = { email, role, name: savedName, title: role === 'staff' ? 'Staff' : 'Administrator' };
  currentUser.initials = currentUser.name.split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0].toUpperCase()).join('');
  document.querySelectorAll(`[data-profile-role="${role}"]`).forEach(profile => {
    profile.querySelector('[data-profile-name]').textContent = currentUser.name;
    profile.querySelector('[data-profile-title]').textContent = currentUser.title;
    profile.querySelector('[data-profile-initials]').textContent = currentUser.initials;
  });
  document.querySelectorAll(`[data-profile-role="${role}"]`).forEach(profile => {
    const panel = profile.closest('.sidebar').querySelector('[data-account-email]');
    if (panel) panel.textContent = currentUser.email;
  });
  const avatar = document.querySelector(`#${role}-page .portal-heading .avatar`);
  if (avatar) avatar.textContent = currentUser.initials;
}
function currentAppPath() {
  const rootPath = document.querySelector('meta[name="app-root-path"]')?.content || '';
  const path = window.location.pathname;
  return rootPath && path.startsWith(`${rootPath}/`) ? path.slice(rootPath.length) : path;
}

function openSettings(trigger) {
  settingsTrigger = trigger;
  const dialog = document.getElementById('settings-dialog');
  if (!dialog || !currentUser) return;
  let preferences = {};
  try { preferences = JSON.parse(localStorage.getItem('integrain-settings')) || {}; } catch { preferences = {}; }
  document.getElementById('settings-display-name').value = currentUser.name;
  document.getElementById('settings-email').textContent = currentUser.email;
  document.getElementById('settings-role').textContent = currentUser.title;
  document.getElementById('settings-time-format').value = preferences.timeFormat || '12-hour';
  document.getElementById('settings-attendance-reminders').checked = Boolean(preferences.attendanceReminders);
  document.getElementById('settings-payroll-updates').checked = Boolean(preferences.payrollUpdates);
  document.getElementById('settings-saved').textContent = '';
  dialog.hidden = false;
  document.getElementById('settings-display-name').focus();
}

function closeSettings() {
  const dialog = document.getElementById('settings-dialog');
  if (!dialog) return;
  dialog.hidden = true;
  if (settingsTrigger) settingsTrigger.focus();
  settingsTrigger = null;
}

function scrollPageToTop() {
  const root = document.documentElement;
  const previousScrollBehavior = root.style.scrollBehavior;
  root.style.scrollBehavior = 'auto';
  window.scrollTo(0, 0);
  root.scrollTop = 0;
  document.body.scrollTop = 0;
  requestAnimationFrame(() => { root.style.scrollBehavior = previousScrollBehavior; });
}

function showPage(name, staffAlreadyLoaded = false, adminModule = 'overview') {
  const view = document.querySelector(`[data-view="${name}"]`);
  if (!view) {
    if (name === 'staff' && typeof window.loadStaffView === 'function') {
      window.loadStaffView().then(loaded => { if (loaded) showPage('staff', true); });
    }
    return;
  }
  document.body.classList.toggle('portal-view', name === 'staff' || name === 'admin');
  document.body.classList.remove('sidebar-collapsed');
  document.querySelectorAll('.sidebar-toggle').forEach(button => {
    button.setAttribute('aria-expanded', 'true');
    button.setAttribute('aria-label', 'Hide sidebar');
    setSidebarToggleIcon(button, false);
  });
  document.querySelectorAll('.page').forEach(p => p.classList.toggle('active', p === view));
  document.querySelectorAll('.nav-link').forEach(a => a.classList.toggle('active', a.dataset.page === name));
  document.querySelector('.top-nav').classList.remove('open'); document.querySelector('.menu-toggle').setAttribute('aria-expanded', 'false');
  if (name === 'admin') {
    document.querySelectorAll('[data-admin].side-link').forEach(link => link.classList.toggle('selected', (link.dataset.admin === 'overview' ? 'dashboard' : link.dataset.admin) === adminModule));
    loadAdminModule(adminModule);
  }
  if (name === 'staff' && !staffAlreadyLoaded && typeof window.loadStaffView === 'function') window.loadStaffView();
  scrollPageToTop();
  requestAnimationFrame(scrollPageToTop);
}
function selectStaffSection(section) {
  const labels = {
    overview: ['Good morning, Maria', 'Here is your personal overview.'],
    transactions: ['My Transactions', 'Review your salary, bonus, and deduction history.'],
    attendance: ['My Attendance', 'Your work days and time records at a glance.'],
    salary: ['Salary & Requests', 'Review your pay and manage salary advance requests.']
  };
  if (!labels[section]) section = 'overview';
  document.querySelectorAll('#staff-page [data-staff-view]').forEach(view => { view.hidden = view.dataset.staffView !== section; });
  document.querySelectorAll('#staff-page [data-staff].side-link').forEach(link => {
    const selected = link.dataset.staff === section;
    link.classList.toggle('selected', selected);
    link.setAttribute('aria-current', selected ? 'page' : 'false');
  });
  document.getElementById('staff-heading').textContent = labels[section][0];
  document.getElementById('staff-subheading').textContent = labels[section][1];
  if (section === 'attendance') window.staffPortal.renderStaffAttendance();
  if (section === 'salary') { window.staffPortal.refreshStaffAdvanceStatus(); window.staffPortal.renderStaffSalary(); }
}
window.addEventListener('pageshow', scrollPageToTop);
function openLogin() {
  document.getElementById('login-error').textContent = '';
  document.getElementById('login-form').reset();
  document.getElementById('forgot-password-form').hidden = true;
  document.getElementById('reset-password-form').hidden = true;
  document.getElementById('login-form').hidden = false;
  showPage('login');
}
function showLoginError(message) {
  document.getElementById('login-error-message').textContent = message;
  const modalElement = document.getElementById('loginErrorModal');
  if (window.bootstrap?.Modal) {
    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
  } else {
    document.getElementById('login-error').textContent = message;
  }
}
document.addEventListener('click', async e => {
  if (!e.target.closest('[data-account-panel], [data-account-toggle]')) {
    document.querySelectorAll('[data-account-panel]').forEach(panel => { panel.hidden = true; });
    document.querySelectorAll('[data-account-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
  }
  const sidebarToggle = e.target.closest('.sidebar-toggle'); if (sidebarToggle) {
    const collapsed = document.body.classList.toggle('sidebar-collapsed');
    document.querySelectorAll('.sidebar-toggle').forEach(button => {
      button.setAttribute('aria-expanded', String(!collapsed));
      button.setAttribute('aria-label', collapsed ? 'Show sidebar' : 'Hide sidebar');
      setSidebarToggleIcon(button, collapsed);
    });
    return;
  }
  const login = e.target.closest('[data-login]'); if (login) { openLogin(); return; }
  const applyNav = e.target.closest('[data-apply-nav]'); if (applyNav) {
    e.preventDefault();
    showPage('home');
    document.querySelectorAll('.top-nav .nav-link').forEach(link => link.classList.toggle('active', link === applyNav));
    requestAnimationFrame(() => document.getElementById('apply')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    return;
  }
  const apply = e.target.closest('[data-apply-start]'); if (apply) { e.preventDefault(); startJobApplication(); return; }
  const accountToggle = e.target.closest('[data-account-toggle]'); if (accountToggle) {
    const sidebar = accountToggle.closest('.sidebar');
    const panel = sidebar.querySelector('[data-account-panel]');
    const open = panel.hidden;
    document.querySelectorAll('[data-account-panel]').forEach(item => { item.hidden = true; });
    document.querySelectorAll('[data-account-toggle]').forEach(item => item.setAttribute('aria-expanded', 'false'));
    panel.hidden = !open;
    accountToggle.setAttribute('aria-expanded', String(open));
    return;
  }
  const settings = e.target.closest('[data-settings-open]'); if (settings) {
    const panel = settings.closest('[data-account-panel]');
    let focusTarget = settings;
    if (panel) {
      const sidebar = panel.closest('.sidebar');
      focusTarget = sidebar.querySelector('[data-account-toggle]');
      panel.hidden = true;
      focusTarget.setAttribute('aria-expanded', 'false');
    }
    openSettings(focusTarget); return;
  }
  if (e.target.closest('[data-settings-close]') || e.target.id === 'settings-dialog') { closeSettings(); return; }
  const logout = e.target.closest('[data-logout]'); if (logout) { if (!await confirmAdminAction('Are you sure you want to log out?')) return; await fetch(appUrl('api/auth/logout'), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } }); currentUser = null; document.querySelectorAll('[data-account-panel]').forEach(item => { item.hidden = true; }); document.querySelectorAll('[data-account-toggle]').forEach(item => item.setAttribute('aria-expanded', 'false')); closeSettings(); showPage('home'); return; }
  const page = e.target.closest('[data-page]'); if (page) { e.preventDefault(); showPage(page.dataset.page); return; }
  const add = e.target.closest('[data-add]'); if (add) { toast(`${add.dataset.add} added to your basket`); return; }
  const filter = e.target.closest('[data-filter]'); if (filter) { document.querySelectorAll('.filter').forEach(f => f.classList.toggle('active', f === filter)); renderProducts('all-products', filter.dataset.filter === 'All' ? products : products.filter(p => p.type === filter.dataset.filter)); return; }
  const staff = e.target.closest('[data-staff]'); if (staff) {
    e.preventDefault();
    const section = staff.dataset.staff;
    history.pushState({ role: 'staff', section }, '', appUrl(`staff/portal?section=${encodeURIComponent(section)}`));
    selectStaffSection(section);
    return;
  }
  const admin = e.target.closest('[data-admin]'); if (admin) { e.preventDefault(); document.querySelectorAll('[data-admin].side-link').forEach(x => x.classList.toggle('selected', x === admin)); const module = admin.dataset.admin; history.pushState({ role: 'admin', module }, '', appUrl(`admin/modules/${module === 'overview' ? 'dashboard' : module}`)); loadAdminModule(module); return; }
  const quick = e.target.closest('.quick-question'); if (quick) { sendChat(quick.textContent); return; }
});
const menu = document.querySelector('.menu-toggle'); menu.addEventListener('click', () => { const nav = document.querySelector('.top-nav'), open = nav.classList.toggle('open'); menu.setAttribute('aria-expanded', String(open)); });
document.getElementById('login-form').addEventListener('submit', async e => {
  e.preventDefault();
  const identity = document.getElementById('login-email').value.trim();
  const email = identity.toLowerCase();
  const password = document.getElementById('login-password').value;
  if (!email || !password) return;
  const submitButton = e.currentTarget.querySelector('[type="submit"]');
  const originalButtonText = submitButton.innerHTML;
  submitButton.disabled = true;
  submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Signing in…';

  try {
    const response = await fetch(appUrl('api/auth/login'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ identity: email, password })
    });
    const responseText = await response.text();
    let result;
    try {
      result = responseText ? JSON.parse(responseText) : null;
    } catch {
      result = null;
    }
    if (!result || typeof result !== 'object') {
      throw new Error('The login server returned an invalid response. Please try again.');
    }
    if (!response.ok) {
      if (response.status === 401) {
        showLoginError('The username/email or password is incorrect. Please check your details and try again.', identity);
        return;
      }
      throw new Error(result.message || 'Unable to sign in. Please try again.');
    }
    const role = String(result.role || '').trim().toLowerCase();
    if (!['admin', 'staff'].includes(role)) throw new Error('This account does not have an Admin or Staff role. Please contact the administrator.');
    document.getElementById('login-error').textContent = '';
    activateUser(email, role);
    if (role === 'staff') {
      history.replaceState({ role: 'staff' }, '', appUrl('staff/portal'));
      const portalAlreadyRendered = Boolean(document.getElementById('staff-page'));
      const loaded = portalAlreadyRendered || await window.loadStaffView();
      if (!loaded) {
        showLoginError(window.staffViewLoadError || 'Unable to open the staff portal. Please sign in again.');
        return;
      }
      showPage('staff', true);
      if (portalAlreadyRendered && typeof window.initializeStaffPortal === 'function') {
        await window.initializeStaffPortal();
      }
    } else {
      history.replaceState({ role: 'admin', module: 'dashboard' }, '', appUrl('admin'));
      showPage('admin');
    }
  } catch (error) {
    showLoginError(error.message === 'Failed to fetch'
      ? 'The server could not be reached. Please try again later.'
      : error.message);
  } finally {
    submitButton.disabled = false;
    submitButton.innerHTML = originalButtonText;
  }
});
document.getElementById('loginErrorModal').addEventListener('hidden.bs.modal', () => {
  document.getElementById('login-password').focus();
});
document.getElementById('toggle-password').addEventListener('click', e => { const input = document.getElementById('login-password'), visible = input.type === 'password'; input.type = visible ? 'text' : 'password'; const label = visible ? 'Hide password' : 'Show password'; e.currentTarget.innerHTML = `<i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}" aria-hidden="true"></i>`; e.currentTarget.setAttribute('aria-label', label); e.currentTarget.title = label; });
let passwordResetIdentity = '';
function showResetForm(formId) {
  ['login-form', 'forgot-password-form', 'reset-password-form'].forEach(id => { document.getElementById(id).hidden = id !== formId; });
}
async function requestPasswordResetCode() {
  const identity = document.getElementById('reset-identity').value.trim();
  const message = document.getElementById('forgot-password-message');
  const button = document.querySelector('#forgot-password-form [type="submit"]');
  if (!identity) return;
  button.disabled = true;
  message.textContent = 'Sending reset code…';
  try {
    const response = await fetch(appUrl('api/auth/forgot-password'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ identity })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Unable to request a reset code.');
    passwordResetIdentity = identity;
    document.getElementById('reset-password-message').textContent = result.message;
    showResetForm('reset-password-form');
  } catch (error) {
    message.textContent = error.message === 'Failed to fetch' ? 'The server could not be reached. Please try again later.' : error.message;
  } finally { button.disabled = false; }
}
document.getElementById('forgot-password-link').addEventListener('click', () => {
  document.getElementById('forgot-password-message').textContent = '';
  document.getElementById('reset-identity').value = document.getElementById('login-email').value.trim();
  showResetForm('forgot-password-form');
});
document.getElementById('back-to-login').addEventListener('click', () => showResetForm('login-form'));
document.getElementById('reset-back-to-login').addEventListener('click', () => openLogin());
document.getElementById('forgot-password-form').addEventListener('submit', async event => { event.preventDefault(); await requestPasswordResetCode(); });
document.getElementById('resend-reset-code').addEventListener('click', async () => {
  document.getElementById('reset-identity').value = passwordResetIdentity;
  showResetForm('forgot-password-form');
  document.getElementById('forgot-password-message').textContent = '';
  await requestPasswordResetCode();
});
document.getElementById('reset-password-form').addEventListener('submit', async event => {
  event.preventDefault();
  const button = event.currentTarget.querySelector('[type="submit"]');
  const message = document.getElementById('reset-password-message');
  button.disabled = true;
  message.textContent = '';
  try {
    const response = await fetch(appUrl('api/auth/reset-password'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ identity: passwordResetIdentity, otp: document.getElementById('reset-otp').value.trim(), password: document.getElementById('reset-new-password').value })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Unable to reset password.');
    openLogin();
    document.getElementById('login-error').textContent = result.message;
  } catch (error) { message.textContent = error.message === 'Failed to fetch' ? 'The server could not be reached. Please try again later.' : error.message; }
  finally { button.disabled = false; }
});
function toast(message) { const el = document.getElementById('toast'); el.textContent = message; el.classList.add('show'); clearTimeout(window.toastTimer); window.toastTimer = setTimeout(() => el.classList.remove('show'), 2600) }
  window.toast = toast;
document.getElementById('settings-form').addEventListener('submit', event => {
  event.preventDefault();
  if (!currentUser) return;
  const name = document.getElementById('settings-display-name').value.trim();
  if (!name) return;
  const settings = {
    timeFormat: document.getElementById('settings-time-format').value,
    attendanceReminders: document.getElementById('settings-attendance-reminders').checked,
    payrollUpdates: document.getElementById('settings-payroll-updates').checked
  };
  try {
    localStorage.setItem(`integrain-profile-${currentUser.role}`, name);
    localStorage.setItem('integrain-settings', JSON.stringify(settings));
  } catch {
    document.getElementById('settings-saved').textContent = 'Could not save settings in browser storage.';
    return;
  }
  const email = currentUser.email;
  const role = currentUser.role;
  activateUser(email, role);
  document.getElementById('settings-display-name').value = currentUser.name;
  document.getElementById('settings-saved').textContent = 'Settings saved on this device.';
});

const homepageApplication = document.getElementById('home-application-form');
if (homepageApplication) {
  const birthDateInput = homepageApplication.elements.birth_date;
  const ageInput = homepageApplication.elements.age;
  const message = document.getElementById('home-application-message');
  const submitButton = homepageApplication.querySelector('[type="submit"]');
  const updateApplicationAge = () => {
    const value = birthDateInput.value;
    if (!value) { ageInput.value = ''; return; }
    const birthday = new Date(`${value}T00:00:00`);
    const today = new Date();
    let age = today.getFullYear() - birthday.getFullYear();
    if (today.getMonth() < birthday.getMonth() || (today.getMonth() === birthday.getMonth() && today.getDate() < birthday.getDate())) age--;
    ageInput.value = age >= 0 ? String(age) : '';
  };
  birthDateInput.addEventListener('input', updateApplicationAge);
  homepageApplication.addEventListener('submit', async event => {
    event.preventDefault();
    updateApplicationAge();
    if (!homepageApplication.reportValidity()) return;
    if (homepageApplication.elements.full_name.value.trim().split(/\s+/).length < 2) {
      homepageApplication.elements.full_name.setCustomValidity('Enter your first and last name.');
      homepageApplication.reportValidity();
      homepageApplication.elements.full_name.setCustomValidity('');
      return;
    }
    message.textContent = '';
    message.classList.remove('is-error');
    submitButton.disabled = true;
    try {
      const response = await fetch(appUrl('api/applications/form'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        body: JSON.stringify({
          full_name: homepageApplication.elements.full_name.value.trim(),
          email: homepageApplication.elements.email.value.trim(),
          phone: homepageApplication.elements.phone.value.trim(),
          opening_id: homepageApplication.elements.opening_id.value,
          birth_date: birthDateInput.value
        })
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'We could not save your application.');
      message.textContent = result.message;
      homepageApplication.reset();
      ageInput.value = '';
    } catch (error) {
      message.textContent = error.message === 'Failed to fetch' ? 'Unable to connect. Please try again.' : error.message;
      message.classList.add('is-error');
    } finally { submitButton.disabled = false; }
  });
}

document.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    if (!document.getElementById('settings-dialog').hidden) closeSettings();
    document.querySelectorAll('[data-account-panel]').forEach(panel => { panel.hidden = true; });
    document.querySelectorAll('[data-account-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
  }
});

if (window.integrainInitialRole === 'admin') showPage('admin', false, window.integrainInitialModule || 'overview');
if (window.integrainInitialRole === 'staff') {
  window.loadStaffView().then(loaded => { if (loaded) { showPage('staff', true); selectStaffSection(new URLSearchParams(location.search).get('section') || 'overview'); } });
}
if (window.integrainInitialPage === 'login') showPage('login');
window.addEventListener('popstate', () => {
  const path = currentAppPath().replace(/\/+$/, '');
  if (path === '/admin' || path.startsWith('/admin/modules/')) {
    const module = path.startsWith('/admin/modules/') ? path.split('/').pop() : 'dashboard';
    showPage('admin', false, module);
  } else if (path === '/staff/portal') {
    window.loadStaffView().then(loaded => { if (loaded) { showPage('staff', true); selectStaffSection(new URLSearchParams(location.search).get('section') || 'overview'); } });
  } else if (path === '/login') showPage('login');
  else showPage('home');
});

});
