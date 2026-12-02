const adminModuleNames = {
  overview: 'dashboard',
  employees: 'employees',
  'inactive-staffs': 'inactive-staffs',
  attendance: 'attendance',
  products: 'products',
  applicants: 'applicants',
  vacancies: 'vacancies',
  salary: 'salary',
  reports: 'reports'
};

function confirmAdminAction(message) {
  let dialog = document.getElementById('admin-confirm-dialog');
  if (!dialog) {
    dialog = document.createElement('div');
    dialog.id = 'admin-confirm-dialog';
    dialog.className = 'admin-confirm-overlay';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', 'admin-confirm-message');
    dialog.hidden = true;
    dialog.innerHTML = '<div class="admin-confirm-panel"><p id="admin-confirm-message"></p><div class="admin-confirm-actions"><button type="button" class="button secondary" data-confirm-no>No</button><button type="button" class="button" data-confirm-yes>Yes</button></div></div>';
    document.body.append(dialog);
  }

  return new Promise(resolve => {
    const finish = answer => {
      dialog.hidden = true;
      dialog.removeEventListener('click', handleClick);
      document.removeEventListener('keydown', handleKeydown);
      resolve(answer);
    };
    const handleClick = event => {
      if (event.target === dialog || event.target.closest('[data-confirm-no]')) finish(false);
      else if (event.target.closest('[data-confirm-yes]')) finish(true);
    };
    const handleKeydown = event => {
      if (event.key === 'Escape') finish(false);
    };
    dialog.querySelector('#admin-confirm-message').textContent = message;
    dialog.addEventListener('click', handleClick);
    document.addEventListener('keydown', handleKeydown);
    dialog.hidden = false;
    dialog.querySelector('[data-confirm-yes]').focus();
  });
}

async function loadAdminModule(name) {
  const moduleName = adminModuleNames[name] || 'dashboard';
  const previousTarget = document.getElementById('admin-module-content');
  if (!previousTarget) return;
  const target = previousTarget.cloneNode(false);
  previousTarget.replaceWith(target);
  const heading = document.getElementById('admin-heading');
  if (!heading) return;

  heading.textContent = moduleName === 'salary' ? 'Payroll & Salary' : moduleName[0].toUpperCase() + moduleName.slice(1);
  target.setAttribute('aria-busy', 'true');

  try {
    const moduleUrl = typeof window.integrainUrl === 'function' ? window.integrainUrl(`admin/modules/${moduleName}`) : `/admin/modules/${moduleName}`;
    const response = await fetch(moduleUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (!response.ok) throw new Error('Unable to load this section.');
    target.innerHTML = await response.text();
    if (moduleName === 'employees') initializeEmployeeDirectory(target);
    if (moduleName === 'inactive-staffs') initializeInactiveStaffs(target);
    if (moduleName === 'attendance') initializeAttendanceManager(target);
    if (moduleName === 'products') await initializeProductManager(target);
    if (moduleName === 'applicants') await initializeApplicants(target);
    if (moduleName === 'vacancies') await initializeVacancies(target);
    if (moduleName === 'salary') await initializeSalaryManager(target);
    if (moduleName === 'reports') await initializeReports(target);
    if (moduleName === 'dashboard') await initializeDashboard(target);
  } catch (error) {
    target.innerHTML = '<section class="panel"><p>Unable to load this section. Make sure the backend is running.</p></section>';
  } finally {
    target.removeAttribute('aria-busy');
  }
}

const attendanceRecords = new Map();

function escapeEmployeeText(value) {
  return String(value ?? '').replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
}

function employeeAge(birthday) {
  if (!birthday) return 'â€”';
  const birthDate = new Date(`${birthday}T00:00:00`);
  const today = new Date();
  let age = today.getFullYear() - birthDate.getFullYear();
  if (today.getMonth() < birthDate.getMonth() || (today.getMonth() === birthDate.getMonth() && today.getDate() < birthDate.getDate())) age--;
  return age >= 0 ? age : 'â€”';
}

function localDateKey(date = new Date()) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function displayAttendanceTime(value) {
  if (!value) return 'â€”';
  let timeFormat = '12-hour';
  try { timeFormat = JSON.parse(localStorage.getItem('integrain-settings'))?.timeFormat || timeFormat; } catch { /* Keep the default clock format. */ }
  const [hour, minute] = String(value).split(':').map(Number);
  return new Date(2000, 0, 1, hour || 0, minute || 0).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit', hour12: timeFormat !== '24-hour' });
}

function adminCsrfToken() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }

async function adminApi(url, options = {}) {
  const headers = { Accept: 'application/json', ...(options.headers || {}) };
  if (options.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
  if (options.method && options.method !== 'GET') headers['X-CSRF-TOKEN'] = adminCsrfToken();
  const targetUrl = typeof window.integrainUrl === 'function' ? window.integrainUrl(url) : url;
  const response = await fetch(targetUrl, { credentials: 'same-origin', ...options, headers });
  const result = await response.json();
  if (!response.ok) throw new Error(result.message || 'The server could not complete this request.');
  return result;
}

async function initializeEmployeeDirectory(root) {
  const list = root.querySelector('#employee-list');
  const form = root.querySelector('#employee-form');
  if (!list || !form) return;

  let employees = [];
  const message = root.querySelector('#employee-form-message');
  const search = root.querySelector('#employee-search');
  const render = () => {
    list.innerHTML = employees.map(employee => {
      const state = !employee.time_in ? 'Not timed in' : employee.time_out ? 'Complete' : 'In progress';
      const action = !employee.time_in ? 'Time in' : employee.time_out ? 'Done' : 'Time out';
      return `<tr>
        <td><div class="employee-name-cell">${employee.picture ? `<img class="employee-thumbnail" src="${escapeEmployeeText(employee.picture)}" alt="">` : '<span class="employee-thumbnail employee-placeholder" aria-hidden="true">&#128100;</span>'}<span>${escapeEmployeeText(employee.name)}</span></div></td>
        <td>${escapeEmployeeText(employee.position) || 'â€”'}</td>
        <td>${employee.birthday ? new Date(`${employee.birthday}T00:00:00`).toLocaleDateString() : 'â€”'}</td>
        <td>${employeeAge(employee.birthday)}</td>
        <td>${displayAttendanceTime(employee.time_in)}</td>
        <td>${displayAttendanceTime(employee.time_out)}</td>
        <td><div class="attendance-controls"><span class="attendance-state ${employee.time_out ? 'is-complete' : employee.time_in ? 'is-active' : ''}">${state}</span><button type="button" class="employee-time-button" data-employee-time="${Number(employee.id)}" ${employee.time_out ? 'disabled' : ''}>${action}</button></div></td>
        <td><div class="employee-row-actions"><button type="button" class="employee-edit" data-employee-edit="${Number(employee.id)}">Edit</button>${employee.failed_invitation_id ? `<button type="button" data-resend-invitation="${Number(employee.failed_invitation_id)}">Resend invitation</button>` : ''}<button type="button" class="employee-remove" data-employee-remove="${Number(employee.id)}" aria-label="Remove ${escapeEmployeeText(employee.name)}">Remove</button></div></td>
      </tr>`;
    }).join('');
    if (!employees.length) list.innerHTML = '<tr><td colspan="8">No active employees yet.</td></tr>';
  };
  const reload = async () => {
    list.innerHTML = '<tr><td colspan="8">Loading employeesâ€¦</td></tr>';
    try { employees = await adminApi(`/api/admin/employees${search?.value.trim() ? `?q=${encodeURIComponent(search.value.trim())}` : ''}`); render(); return true; }
    catch (error) { list.innerHTML = `<tr><td colspan="8">${escapeEmployeeText(error.message)}</td></tr>`; return false; }
  };
  await reload();
  let searchTimer;
  search?.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(reload, 250); });

  const birthdayInput = form.querySelector('[name="birthday"]');
  const ageInput = form.querySelector('[name="age"]');
  birthdayInput.max = localDateKey();
  birthdayInput.addEventListener('input', () => { ageInput.value = employeeAge(birthdayInput.value) === 'â€”' ? '' : employeeAge(birthdayInput.value); });

  const pictureInput = form.querySelector('[name="picture"]');
  const preview = root.querySelector('#employee-photo-preview');
  let picture = '';
  let editingEmployeeId = null;
  const showPicturePreview = value => {
    picture = value || '';
    preview.innerHTML = picture ? `<img src="${escapeEmployeeText(picture)}" alt="Selected employee picture">` : 'Picture preview';
  };
  const resetEmployeeForm = () => {
    editingEmployeeId = null;
    form.classList.remove('is-editing');
    form.reset();
    ageInput.value = '';
    showPicturePreview('');
    message.textContent = '';
    form.querySelector('h3').textContent = 'Employee details';
    form.querySelector('[type="submit"]').textContent = 'Save employee';
  };
  root.querySelectorAll('[data-employee-form-toggle]').forEach(button => button.addEventListener('click', async () => {
    if (form.hidden) {
      if (!await confirmAdminAction('Do you want to add an employee?')) return;
      resetEmployeeForm();
      form.hidden = false;
      form.querySelector('[name="name"]').focus();
    } else { resetEmployeeForm(); form.hidden = true; }
  }));
  pictureInput.addEventListener('change', () => {
    const file = pictureInput.files[0];
    picture = '';
    if (!file) return;
    if (!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) {
      pictureInput.value = '';
      message.textContent = 'Choose an image no larger than 5 MB.';
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const image = new Image();
      image.onload = () => {
        const canvas = document.createElement('canvas');
        const scale = Math.min(1, 500 / Math.max(image.width, image.height));
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        showPicturePreview(canvas.toDataURL('image/jpeg', 0.82));
      };
      image.src = reader.result;
    };
    reader.readAsDataURL(file);
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const data = new FormData(form);
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    try {
      const saveResult = await adminApi(editingEmployeeId ? `/api/admin/employees/${editingEmployeeId}` : '/api/admin/employees', {
        method: editingEmployeeId ? 'PATCH' : 'POST',
        body: JSON.stringify({ name: data.get('name').trim(), position: data.get('position').trim(), email: data.get('email').trim(), birthday: data.get('birthday'), picture })
      });
      if (saveResult.email_sent === false) window.toast(saveResult.message);
      if (await reload()) { resetEmployeeForm(); form.hidden = true; }
    } catch (error) { message.textContent = error.message; }
    finally { button.disabled = false; }
  });

  list.addEventListener('click', async event => {
    const timeButton = event.target.closest('[data-employee-time]');
    if (timeButton) {
      const employee = employees.find(item => Number(item.id) === Number(timeButton.dataset.employeeTime));
      if (!employee) return;
      const now = new Date();
      const localTime = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`;
      const record = { employee_id: employee.id, attendance_date: localDateKey(now), time_in: employee.time_in || localTime, time_out: employee.time_in ? localTime : null, status: 'Present' };
      timeButton.disabled = true;
      try { await adminApi('/api/admin/attendance', { method: 'POST', body: JSON.stringify(record) }); await reload(); }
      catch (error) { window.toast(error.message); timeButton.disabled = false; }
      return;
    }
    const editButton = event.target.closest('[data-employee-edit]');
    if (editButton) {
      const employee = employees.find(item => Number(item.id) === Number(editButton.dataset.employeeEdit));
      if (!employee || !await confirmAdminAction(`Do you want to edit ${employee.name}?`)) return;
      editingEmployeeId = Number(employee.id);
      form.classList.add('is-editing');
      form.elements.name.value = employee.name;
      form.elements.position.value = employee.position || '';
      form.elements.email.value = employee.email || '';
      form.elements.birthday.value = employee.birthday || '';
      ageInput.value = employeeAge(employee.birthday) === 'â€”' ? '' : employeeAge(employee.birthday);
      showPicturePreview(employee.picture);
      message.textContent = '';
      form.querySelector('h3').textContent = `Edit ${employee.name}`;
      form.querySelector('[type="submit"]').textContent = 'Save changes';
      form.hidden = false;
      form.querySelector('[name="name"]').focus();
      return;
    }
    const resendButton = event.target.closest('[data-resend-invitation]');
    if (resendButton) {
      resendButton.disabled = true;
      try { const result = await adminApi(`/api/admin/notifications/${Number(resendButton.dataset.resendInvitation)}/resend`, { method: 'POST', body: '{}' }); window.toast(result.message); await reload(); }
      catch (error) { window.toast(error.message); resendButton.disabled = false; }
      return;
    }
    const button = event.target.closest('[data-employee-remove]');
    if (!button || !await confirmAdminAction('Remove this employee from the active directory?')) return;
    button.disabled = true;
    try { await adminApi(`/api/admin/employees/${Number(button.dataset.employeeRemove)}`, { method: 'DELETE' }); await reload(); }
    catch (error) { window.toast(error.message); button.disabled = false; }
  });
}
function escapeProductText(value) {
  return String(value ?? '').replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
}

async function initializeInactiveStaffs(root) {
  const section = root.querySelector('.inactive-staff-manager');
  const list = root.querySelector('#inactive-staff-list');
  const search = root.querySelector('#inactive-staff-search');
  if (!section || !list) return;
  const base = typeof window.integrainUrl === 'function' ? window.integrainUrl(section.dataset.inactiveUrl) : section.dataset.inactiveUrl;
  const load = async () => {
    list.innerHTML = '<tr><td colspan="4" class="table-empty-state">Loading staff?</td></tr>';
    try {
      const query = search?.value.trim() ? `?q=${encodeURIComponent(search.value.trim())}` : '';
      const rows = await adminApi(`${base}${query}`);
      list.innerHTML = rows.length ? rows.map(row => `<tr><td>${escapeEmployeeText(`${row.first_name} ${row.last_name}`)}</td><td>${row.date_hired ? new Date(`${row.date_hired}T00:00:00`).toLocaleDateString('en-PH') : '?'}</td><td>${row.resigned_date ? new Date(`${row.resigned_date}T00:00:00`).toLocaleDateString('en-PH') : '?'}</td><td><button type="button" class="button secondary" data-reactivate-employee="${Number(row.employee_id)}">Accept</button></td></tr>`).join('') : '<tr><td colspan="4" class="table-empty-state">No inactive employees found.</td></tr>';
    } catch (error) { list.innerHTML = `<tr><td colspan="4" class="table-empty-state">${escapeEmployeeText(error.message)}</td></tr>`; }
  };
  await load();
  let timer;
  search?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
  list.addEventListener('click', async event => {
    const button = event.target.closest('[data-reactivate-employee]');
    if (!button || !await confirmAdminAction('Reactivate this employee?')) return;
    button.disabled = true;
    try {
      const result = await adminApi(`/api/admin/inactive-staffs/${Number(button.dataset.reactivateEmployee)}/reactivate`, { method: 'PATCH', body: '{}' });
      window.toast(result.message);
      await load();
    } catch (error) { window.toast(error.message); button.disabled = false; }
  });
}
async function initializeProductManager(root) {
  const list = root.querySelector('#admin-product-list');
  const form = root.querySelector('#product-form');
  if (!list || !form) return;

  let products = [];
  let editingId = null;
  let image = '';
  const imageInput = form.elements.image;
  const preview = root.querySelector('#product-image-preview');
  const message = root.querySelector('#product-form-message');
  const search = root.querySelector('#product-search');
  const showPreview = value => {
    image = value || '';
    preview.innerHTML = image ? `<img src="${escapeProductText(image)}" alt="Selected rice product">` : 'Picture preview';
  };
  const render = () => {
    list.innerHTML = products.map(product => `<tr><td><div class="product-admin-name">${product.image ? `<img src="${escapeProductText(product.image)}" alt="">` : '<span class="product-admin-placeholder">Rice</span>'}<b>${escapeProductText(product.name)}</b></div></td><td>${escapeProductText(product.type)}</td><td>â‚±${Number(product.price).toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}</td><td>${escapeProductText(product.weight || 'per kg')}</td><td><button type="button" class="employee-edit" data-product-edit="${Number(product.id)}">Edit</button></td></tr>`).join('');
    if (!products.length) list.innerHTML = '<tr><td colspan="5">No products have been added yet.</td></tr>';
  };
  const reload = async () => {
    list.innerHTML = '<tr><td colspan="5">Loading productsâ€¦</td></tr>';
    try { products = await adminApi(`/api/admin/products${search?.value.trim() ? `?q=${encodeURIComponent(search.value.trim())}` : ''}`); render(); return true; }
    catch (error) { list.innerHTML = `<tr><td colspan="5">${escapeProductText(error.message)}</td></tr>`; return false; }
  };
  await reload();
  let searchTimer;
  search?.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(reload, 250); });

  const reset = () => {
    editingId = null;
    form.reset();
    form.classList.remove('is-editing');
    form.querySelector('h3').textContent = 'Rice details';
    form.querySelector('[type="submit"]').textContent = 'Save rice';
    showPreview('');
    message.textContent = '';
  };
  root.querySelectorAll('[data-product-form-toggle]').forEach(button => button.addEventListener('click', async () => {
    const opening = form.hidden;
    if (opening && !await confirmAdminAction('Do you want to add a rice product?')) return;
    reset();
    form.hidden = !opening;
    if (opening) form.elements.name.focus();
  }));
  imageInput.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) {
      imageInput.value = '';
      message.textContent = 'Choose an image no larger than 5 MB.';
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const photo = new Image();
      photo.onload = () => {
        const canvas = document.createElement('canvas');
        const scale = Math.min(1, 600 / Math.max(photo.width, photo.height));
        canvas.width = Math.round(photo.width * scale);
        canvas.height = Math.round(photo.height * scale);
        canvas.getContext('2d').drawImage(photo, 0, 0, canvas.width, canvas.height);
        showPreview(canvas.toDataURL('image/jpeg', 0.82));
      };
      photo.src = reader.result;
    };
    reader.readAsDataURL(file);
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const data = new FormData(form);
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    try {
      await adminApi(editingId ? `/api/admin/products/${editingId}` : '/api/admin/products', {
        method: editingId ? 'PATCH' : 'POST',
        body: JSON.stringify({ name: data.get('name').trim(), type: data.get('type'), price: Number(data.get('price')), weight: data.get('weight'), image })
      });
      if (await reload()) { reset(); form.hidden = true; window.dispatchEvent(new CustomEvent('integrain-products-updated', { detail: products })); }
    } catch (error) { message.textContent = error.message; }
    finally { button.disabled = false; }
  });
  list.addEventListener('click', async event => {
    const button = event.target.closest('[data-product-edit]');
    if (!button) return;
    const product = products.find(item => Number(item.id) === Number(button.dataset.productEdit));
    if (!product || !await confirmAdminAction(`Do you want to edit ${product.name}?`)) return;
    editingId = Number(product.id);
    form.classList.add('is-editing');
    form.elements.name.value = product.name;
    form.elements.type.value = product.type;
    form.elements.price.value = product.price;
    form.elements.weight.value = product.weight || 'per kg';
    showPreview(product.image);
    form.querySelector('h3').textContent = `Edit ${product.name}`;
    form.querySelector('[type="submit"]').textContent = 'Save changes';
    message.textContent = '';
    form.hidden = false;
    form.elements.name.focus();
  });
}
async function initializeSalaryManager(root) {
  const requestList = root.querySelector('#salary-request-list');
  const payrollList = root.querySelector('#salary-payroll-list');
  if (!requestList || !payrollList) return;

  const requestEmpty = root.querySelector('#salary-request-empty');
  const monthLabel = root.querySelector('#salary-month');
  const stats = root.querySelector('#salary-admin-stats');
  const money = amount => `â‚±${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
  let summary = { employees: [], period_start: '', period_end: '' };
  let requests = [];

  const load = async () => {
    try {
      [summary, requests] = await Promise.all([adminApi('/api/admin/payroll/summary'), adminApi('/api/admin/pay-requests')]);
      monthLabel.textContent = new Date(`${summary.period_end}T00:00:00`).toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
      render();
    } catch (error) {
      requestList.innerHTML = `<tr><td colspan="5">${escapeEmployeeText(error.message)}</td></tr>`;
      payrollList.innerHTML = `<tr><td colspan="6">${escapeEmployeeText(error.message)}</td></tr>`;
    }
  };
  const render = () => {
    const pending = requests.filter(request => request.status === 'Pending');
    const released = summary.employees.filter(employee => employee.status === 'Released').length;
    const total = summary.employees.reduce((sum, employee) => sum + Number(employee.net_pay || 0), 0);
    stats.innerHTML = `<article class="stat-card"><div><small>Monthly payroll</small><strong>${money(total)}</strong></div></article>
      <article class="stat-card"><div><small>Pending advances</small><strong>${pending.length}</strong></div></article>
      <article class="stat-card"><div><small>Paid salaries</small><strong>${released} / ${summary.employees.length}</strong></div></article>`;

    requestList.innerHTML = requests.map(request => {
      const pendingRequest = request.status === 'Pending';
      const actions = pendingRequest
        ? `<div class="salary-actions"><button class="salary-approve" type="button" data-salary-action="Approved" data-request-id="${Number(request.id)}">Approve</button><button class="salary-reject" type="button" data-salary-action="Rejected" data-request-id="${Number(request.id)}">Reject</button></div>`
        : `<span class="salary-status ${request.status === 'Approved' ? 'is-approved' : 'is-rejected'}">${escapeEmployeeText(request.status)}</span>`;
      return `<tr><td>${escapeEmployeeText(request.employee_name || 'Employee')}</td><td>${request.requested_at ? new Date(request.requested_at.replace(' ', 'T')).toLocaleDateString('en-PH') : 'â€”'}</td><td>${money(request.amount)}</td><td>${escapeEmployeeText(request.reason || 'â€”')}</td><td>${actions}</td></tr>`;
    }).join('');
    requestEmpty.hidden = pending.length > 0;
    if (!requests.length) requestList.innerHTML = '<tr><td colspan="5" class="salary-no-records">No salary advance requests yet.</td></tr>';

    payrollList.innerHTML = summary.employees.map(employee => {
      const gross = Number(employee.gross_pay || 0);
      const advances = Number(employee.advance_deduction || employee.approved_advances || 0);
      const status = employee.status === 'Released'
        ? `<span class="salary-status is-approved">Paid ${employee.released_at ? new Date(employee.released_at.replace(' ', 'T')).toLocaleDateString('en-PH') : ''}</span>`
        : '<span class="salary-status is-pending">Awaiting approval</span>';
      const cannotProcess = employee.status === 'Released' || Number(employee.daily_rate) <= 0;
      return `<tr><td><b>${escapeEmployeeText(employee.name)}</b></td><td>${money(gross)}</td><td>${money(advances)}</td><td><b>${money(employee.net_pay)}</b></td><td>${status}</td><td><button type="button" class="salary-pay" data-payroll-id="${Number(employee.id)}" ${cannotProcess ? 'disabled' : ''}>Approve salary</button></td></tr>`;
    }).join('');
    if (!summary.employees.length) payrollList.innerHTML = '<tr><td colspan="6">No active employees are available for payroll.</td></tr>';
  };
  await load();

  root.addEventListener('click', async event => {
    const requestButton = event.target.closest('[data-salary-action]');
    if (requestButton) {
      const request = requests.find(item => Number(item.id) === Number(requestButton.dataset.requestId));
      if (!request || request.status !== 'Pending') return;
      const decision = requestButton.dataset.salaryAction;
      if (!await confirmAdminAction(`${decision} ${request.employee_name}â€™s salary request?`)) return;
      requestButton.disabled = true;
      try {
        await adminApi(`/api/admin/pay-requests/${Number(request.id)}`, { method: 'PATCH', body: JSON.stringify({ decision }) });
        await load();
      } catch (error) { window.toast(error.message); requestButton.disabled = false; }
      return;
    }
    const payButton = event.target.closest('[data-payroll-id]');
    if (!payButton || payButton.disabled) return;
    const employee = summary.employees.find(item => Number(item.id) === Number(payButton.dataset.payrollId));
    if (!employee || !await confirmAdminAction(`Compute and release salary for ${employee.name}?`)) return;
    payButton.disabled = true;
    try {
      await adminApi('/api/admin/payroll/process', { method: 'POST', body: JSON.stringify({ employee_id: employee.id, period_start: summary.period_start, period_end: summary.period_end }) });
      await load();
    } catch (error) { window.toast(error.message); payButton.disabled = false; }
  });
}

async function initializeAttendanceManager(root) {
  const list = root.querySelector('#admin-attendance-list');
  if (!list) return;
  const today = localDateKey();
  try {
    const result = await adminApi(`/api/admin/attendance?from=${today.slice(0, 8)}01&to=${today}`);
    const todayRows = result.rows.filter(row => row.attendance_date === today);
    root.querySelector('#attendance-present-count').textContent = String(todayRows.filter(row => ['Present', 'Late', 'Half-Day'].includes(row.attendance_status)).length);
    root.querySelector('#attendance-absent-count').textContent = String(result.stats.absent_count);
    root.querySelector('#attendance-rate').textContent = `${result.stats.attendance_rate}%`;
    list.innerHTML = result.rows.length ? result.rows.map(row => `<tr><td>${escapeEmployeeText(row.employee_name)}</td><td>${new Date(`${row.attendance_date}T00:00:00`).toLocaleDateString()}</td><td>${displayAttendanceTime(row.time_in)}</td><td>${displayAttendanceTime(row.time_out)}</td><td>${escapeEmployeeText(row.attendance_status)}</td></tr>`).join('') : '<tr><td colspan="5">No attendance records for this period.</td></tr>';
  } catch (error) { list.innerHTML = `<tr><td colspan="5">${escapeEmployeeText(error.message)}</td></tr>`; }
}

async function initializeReports(root) {
  const list = root.querySelector('#report-summary-list');
  const form = root.querySelector('#report-filter-form');
  if (!list || !form) return;
  const message = root.querySelector('#report-message');
  const load = async () => {
    const data = new FormData(form);
    const query = new URLSearchParams({ from: data.get('from'), to: data.get('to') });
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    list.innerHTML = '<tr><td colspan="3">Loading report data…</td></tr>';
    message.textContent = '';
    try {
      const result = await adminApi(`/api/admin/reports/summary?${query}`);
      list.innerHTML = result.rows.length
        ? result.rows.map(row => `<tr><td>${escapeEmployeeText(row.report)}</td><td>${escapeEmployeeText(row.period)}</td><td>${escapeEmployeeText(row.summary)}</td></tr>`).join('')
        : '<tr><td colspan="3">No report data is available for these dates.</td></tr>';
    } catch (error) {
      list.innerHTML = `<tr><td colspan="3">${escapeEmployeeText(error.message)}</td></tr>`;
      message.textContent = error.message;
    } finally { button.disabled = false; }
  };
  form.addEventListener('submit', event => { event.preventDefault(); load(); });
  await load();
}

async function initializeDashboard(root) {
  try {
    const data = await adminApi('/api/admin/dashboard');
    const setText = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value; };
    setText('#dashboard-total-employees', String(data.employees));
    setText('#dashboard-attendance-count', `${data.present} / ${data.employees}`);
    setText('#dashboard-attendance-rate', `${data.attendance_rate}% present`);
    setText('#dashboard-pending-applicants', String(data.applicants));
    setText('#dashboard-payroll-total', `â‚± ${Number(data.payroll).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`);
    setText('#dashboard-payroll-donut', `â‚±${Number(data.payroll).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`);
    const chartColumns = [...root.querySelectorAll('.bar-chart .bar-column')];
    (data.attendance_week || []).forEach((day, index) => {
      const column = chartColumns[index];
      if (!column) return;
      const label = column.querySelector('small');
      if (label) label.textContent = day.day;
      const bars = column.querySelectorAll('.bars i');
      const scale = Number(data.employees) > 0 ? 100 / Number(data.employees) : 0;
      if (bars[0]) bars[0].style.height = `${Math.min(100, Number(day.present) * scale)}%`;
      if (bars[1]) bars[1].style.height = `${Math.min(100, Number(day.absent) * scale)}%`;
    });
    const parts = data.payroll_parts || {};
    const partValues = ['basic', 'overtime', 'holiday', 'deductions'].map(key => Math.max(0, Number(parts[key] || 0)));
    const partTotal = partValues.reduce((sum, amount) => sum + amount, 0);
    let boundary = 0;
    const colors = ['#087346', '#e8aa31', '#dd594c', '#2195af'];
    const stops = partValues.map((amount, index) => {
      const start = partTotal ? boundary / partTotal * 100 : (index ? 100 : 0);
      boundary += amount;
      const end = partTotal ? boundary / partTotal * 100 : (index ? 100 : 100);
      return `${colors[index]} ${start}% ${end}%`;
    });
    const donut = root.querySelector('.donut');
    if (donut) donut.style.background = `conic-gradient(${stops.join(', ')})`;
    root.querySelectorAll('[data-payroll-part]').forEach(element => {
      const index = ['basic', 'overtime', 'holiday', 'deductions'].indexOf(element.dataset.payrollPart);
      element.textContent = `${partTotal ? Math.round(partValues[index] / partTotal * 100) : 0}%`;
    });
    const transactions = root.querySelector('#dashboard-recent-transactions');
    if (transactions) transactions.innerHTML = data.transactions.length ? data.transactions.map(row => `<tr><td><i class="row-dot green-dot"></i> ${escapeEmployeeText(row.txn_type)}</td><td>â‚± ${Number(row.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</td><td>${new Date(`${row.txn_date}T00:00:00`).toLocaleDateString('en-PH')}</td></tr>`).join('') : '<tr><td colspan="3">No payroll activity recorded yet.</td></tr>';
  } catch { /* Keep the dashboard shell visible if its summary endpoint is unavailable. */ }
}
async function initializeApplicants(root) {
  const list = root.querySelector('#applicant-list');
  const message = root.querySelector('#applicant-message');
  if (!list) return;
  const rawUrl = root.querySelector('.applicant-manager')?.dataset.applicantsUrl;
  const url = typeof window.integrainUrl === 'function' ? window.integrainUrl(rawUrl) : rawUrl;
  const search = root.querySelector('#applicant-search');
  const dialog = root.querySelector('#resume-dialog');
  const image = root.querySelector('#resume-image');
  const pdf = root.querySelector('#resume-pdf');
  const unavailable = root.querySelector('#resume-unavailable');
  const download = root.querySelector('#resume-download');
  let rows = [];
  const load = async () => {
    list.innerHTML = '<tr><td colspan="5">Loading applicationsâ€¦</td></tr>';
    try {
      const query = search?.value.trim() ? `?q=${encodeURIComponent(search.value.trim())}` : '';
      const response = await fetch(`${url}${query}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      rows = await response.json();
      if (!response.ok) throw new Error(rows.message || 'Unable to load applications.');
      if (!rows.length) { list.innerHTML = '<tr><td colspan="6" class="table-empty-state">No applications have been submitted.</td></tr>'; return; }
      list.innerHTML = rows.map(row => `<tr>
        <td><strong>${escapeEmployeeText(`${row.first_name} ${row.last_name}`)}</strong><small class="applicant-contact">${escapeEmployeeText(row.email)}${row.contact_no ? ` Â· ${escapeEmployeeText(row.contact_no)}` : ''}</small><details data-applicant-details="${Number(row.applicant_id)}"><summary>Applicant details</summary><p>Birthday: ${row.birth_date ? new Date(`${row.birth_date}T00:00:00`).toLocaleDateString('en-PH') : 'Not provided'}</p><p>${escapeEmployeeText(row.address || 'No address provided')}</p><p>${escapeEmployeeText(row.message || 'No objective provided')}</p></details></td>
        <td>${escapeEmployeeText(row.applied_for)}</td><td>${row.date_applied ? new Date(row.date_applied.replace(' ', 'T')).toLocaleString() : 'â€”'}</td>
        <td><span class="applicant-status-badge status-${String(row.application_status).toLowerCase().replace(/[^a-z]+/g, '-')}">${escapeEmployeeText(row.application_status)}</span></td>
        <td><div class="applicant-actions">${row.resume_url ? `<button type="button" class="button secondary" data-view-resume="${Number(row.applicant_id)}">View</button>` : '<span>No resume</span>'}${row.application_status !== 'Accepted' ? `<button type="button" data-applicant-decision="Accepted" data-applicant-id="${Number(row.applicant_id)}">Accept</button>` : ''}${row.application_status !== 'Rejected' ? `<button type="button" data-applicant-decision="Rejected" data-applicant-id="${Number(row.applicant_id)}">Reject</button>` : ''}${row.failed_notification_id ? `<button type="button" data-resend-notification="${Number(row.failed_notification_id)}">Resend email</button>` : ''}</div></td></tr>`).join('');
      list.querySelectorAll('tr').forEach(row => { if (row.cells.length === 5) { const actionCell = row.cells[4]; const view = actionCell.querySelector('[data-view-resume]'); const resumeCell = document.createElement('td'); if (view) { view.textContent = 'View Resume'; resumeCell.append(view); } else resumeCell.textContent = 'No resume'; actionCell.before(resumeCell); } });
    } catch (error) { list.innerHTML = `<tr><td colspan="6">${escapeEmployeeText(error.message)}</td></tr>`; }
  };
  await load();
  let searchTimer;
  search?.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(load, 250); });
  const setStatus = async (applicantId, status, refresh = true) => {
    const response = await fetch(`${url}/${applicantId}`, { method: 'PATCH', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': adminCsrfToken(), Accept: 'application/json' }, body: JSON.stringify({ status }) });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Unable to update status.');
    message.textContent = data.message;
    if (data.email_sent === false) window.toast(data.message);
    if (refresh) await load();
    else {
      const record = rows.find(row => Number(row.applicant_id) === Number(applicantId));
      if (record) record.application_status = status;
      const row = list.querySelector(`[data-applicant-details="${Number(applicantId)}"]`)?.closest('tr');
      const badge = row?.querySelector('.applicant-status-badge');
      if (badge) { badge.className = `applicant-status-badge status-${status.toLowerCase().replace(/[^a-z]+/g, '-')}`; badge.textContent = status; }
    }
  };
  const updateUnderReview = async applicantId => {
    const applicant = rows.find(row => Number(row.applicant_id) === Number(applicantId));
    if (applicant?.application_status === 'Pending') await setStatus(applicantId, 'Under Review', false);
  };
  list.addEventListener('toggle', async event => {
    const details = event.target.closest('details[data-applicant-details]');
    if (!details?.open) return;
    try {
      await updateUnderReview(details.dataset.applicantId);
    } catch (error) { message.textContent = error.message; }
  }, true);
  list.addEventListener('click', async event => {
    const viewButton = event.target.closest('[data-view-resume]');
    if (viewButton) {
      const applicantId = Number(viewButton.dataset.viewResume);
      const resumeUrl = typeof window.integrainUrl === 'function' ? window.integrainUrl(`/api/admin/applicants/${applicantId}/resume`) : `/api/admin/applicants/${applicantId}/resume`;
      viewButton.disabled = true;
      try {
        await updateUnderReview(applicantId);
        image.hidden = true; pdf.hidden = true; unavailable.hidden = true;
        download.href = resumeUrl;
        // Use the response content type so renamed uploads are displayed according to their real type.
        const response = await fetch(resumeUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok) throw new Error('The resume could not be opened.');
        const blob = await response.blob();
        const objectUrl = URL.createObjectURL(blob);
        if (blob.type === 'application/pdf') { pdf.src = objectUrl; pdf.hidden = false; }
        else if (blob.type.startsWith('image/')) { image.src = objectUrl; image.hidden = false; }
        else { unavailable.hidden = false; }
        root._resumeObjectUrl && URL.revokeObjectURL(root._resumeObjectUrl);
        root._resumeObjectUrl = objectUrl;
        dialog.showModal();
      } catch (error) { message.textContent = error.message; }
      finally { viewButton.disabled = false; }
      return;
    }
    const decisionButton = event.target.closest('[data-applicant-decision]');
    if (decisionButton) {
      const applicant = rows.find(row => Number(row.applicant_id) === Number(decisionButton.dataset.applicantId));
      const status = decisionButton.dataset.applicantDecision;
      if (!applicant || !await confirmAdminAction(`${status} ${applicant.first_name} ${applicant.last_name}â€™s application?`)) return;
      decisionButton.disabled = true;
      try { await setStatus(Number(applicant.applicant_id), status); }
      catch (error) { message.textContent = error.message; decisionButton.disabled = false; }
      return;
    }
    const resend = event.target.closest('[data-resend-notification]');
    if (resend) {
      resend.disabled = true;
      try { const data = await adminApi(`/api/admin/notifications/${Number(resend.dataset.resendNotification)}/resend`, { method: 'POST', body: '{}' }); message.textContent = data.message; await load(); }
      catch (error) { message.textContent = error.message; resend.disabled = false; }
    }
  });
  root.querySelector('[data-resume-close]')?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
  dialog?.addEventListener('close', () => { pdf.src = 'about:blank'; image.removeAttribute('src'); if (root._resumeObjectUrl) URL.revokeObjectURL(root._resumeObjectUrl); root._resumeObjectUrl = null; });
}

async function initializeVacancies(root) {
  const section = root.querySelector('.vacancy-manager');
  const form = root.querySelector('#vacancy-form');
  const list = root.querySelector('#vacancy-list');
  if (!section || !form || !list) return;
  const rawBase = section.dataset.vacanciesUrl;
  const base = typeof window.integrainUrl === 'function' ? window.integrainUrl(rawBase) : rawBase;
  const message = root.querySelector('#vacancy-message');
  const render = async () => {
    try {
      const response = await fetch(base, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const rows = await response.json();
      if (!response.ok) throw new Error(rows.message || 'Unable to load openings.');
      list.innerHTML = rows.length ? rows.map(row => `<tr><td>${escapeEmployeeText(row.description)}</td><td>${escapeEmployeeText(row.employment_type || 'â€”')}</td><td>${Number(row.slots)}</td><td>${Number(row.is_open) ? 'Open' : 'Closed'}</td><td><button type="button" class="button secondary" data-edit-vacancy="${Number(row.opening_id)}">Edit</button></td></tr>`).join('') : '<tr><td colspan="5">No job openings are recorded.</td></tr>';
      section._vacancies = rows;
    } catch (error) { list.innerHTML = `<tr><td colspan="5">${escapeEmployeeText(error.message)}</td></tr>`; }
  };
  await render();
  list.addEventListener('click', event => {
    const button = event.target.closest('[data-edit-vacancy]');
    if (!button) return;
    const vacancy = section._vacancies?.find(row => Number(row.opening_id) === Number(button.dataset.editVacancy));
    if (!vacancy) return;
    for (const key of ['opening_id', 'description', 'employment_type', 'slots', 'responsibilities', 'qualifications', 'requirements']) form.elements[key].value = vacancy[key] ?? '';
    form.elements.is_open.checked = Number(vacancy.is_open) === 1;
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
  form.addEventListener('reset', () => window.setTimeout(() => { form.elements.is_open.checked = true; message.textContent = ''; }, 0));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const id = form.elements.opening_id.value;
    const body = Object.fromEntries(new FormData(form).entries());
    body.is_open = form.elements.is_open.checked;
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    try {
      const response = await fetch(id ? `${base}/${id}` : base, { method: id ? 'PATCH' : 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': adminCsrfToken(), Accept: 'application/json' }, body: JSON.stringify(body) });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Unable to save opening.');
      message.textContent = data.message;
      form.reset();
      await render();
    } catch (error) { message.textContent = error.message; }
    finally { button.disabled = false; }
  });
}
