window.initializeStaffPortal = async function initializeStaffPortal() {
  const page = document.getElementById('staff-page');
  if (!page) return;

  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const api = async (url, options = {}) => {
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    if (options.body) headers['Content-Type'] = 'application/json';
    if (options.method && options.method !== 'GET') headers['X-CSRF-TOKEN'] = csrf();
    const targetUrl = typeof window.integrainUrl === 'function' ? window.integrainUrl(url) : url;
    const response = await fetch(targetUrl, { credentials: 'same-origin', ...options, headers });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'The server could not complete this request.');
    return result;
  };
  const money = value => `â‚±${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const formatTime = value => {
    if (!value) return 'â€”';
    const [hour, minute] = String(value).split(':').map(Number);
    let hour12 = '12-hour';
    try { hour12 = JSON.parse(localStorage.getItem('integrain-settings'))?.timeFormat || hour12; } catch { /* Keep the default format. */ }
    return new Date(2000, 0, 1, hour || 0, minute || 0).toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit', hour12: hour12 !== '24-hour' });
  };
  const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const dateKey = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  const attendanceDays = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  const today = new Date();
  let shownMonth = today.getMonth();
  let shownYear = today.getFullYear();
  let selectedDate = dateKey(today);
  let profile;
  let attendance = [];
  let transactions = [];
  let requests = [];
  let payslips = [];

  try {
    [profile, attendance, transactions, requests, payslips] = await Promise.all([
      api('/api/staff/profile'), api('/api/staff/attendance'), api('/api/staff/payroll'), api('/api/staff/pay-requests'), api('/api/staff/payslips')
    ]);
  } catch (error) {
    const log = page.querySelector('#staff-attendance-log');
    if (log) log.innerHTML = `<tr><td colspan="5">${escape(error.message)}</td></tr>`;
    return;
  }
  const employeeName = profile.name;
  const dailyRate = Number(profile.daily_rate || 0);
  const workHours = Number(profile.work_hours_per_day || 8);
  const overtimeMultiplier = Number(profile.overtime_multiplier || 1);
  const fullName = employeeName.split(/\s+/);
  const initials = fullName.slice(0, 2).map(part => part[0]?.toUpperCase() || '').join('');
  page.querySelectorAll('[data-profile-role="staff"]').forEach(element => {
    const name = element.querySelector('[data-profile-name]');
    const badge = element.querySelector('[data-profile-initials]');
    if (name) name.textContent = employeeName;
    if (badge) badge.textContent = initials;
  });
  const heading = page.querySelector('#staff-heading');
  if (heading) heading.innerHTML = `Good morning, ${escape(fullName[0] || employeeName)} <span>â˜€</span>`;

  const avatar = page.querySelector('#staff-avatar');
  if (avatar) avatar.textContent = initials || 'ST';
  const dateHeading = page.querySelector('#staff-date');
  if (dateHeading) dateHeading.textContent = new Intl.DateTimeFormat('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' }).format(new Date());

  const monthRows = () => attendance.filter(row => {
    const date = String(row.attendance_date || '');
    return date.startsWith(`${shownYear}-${String(shownMonth + 1).padStart(2, '0')}-`);
  });
  const workedMinutes = row => Math.max(0, Math.round(Number(row.hours_worked || 0) * 60));
  const duration = minutes => `${Math.floor(minutes / 60)}h ${String(minutes % 60).padStart(2, '0')}m`;
  const dateLabel = value => new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
  const transactionDate = row => row.txn_date || row['DATE(requested_at)'] || row.requested_at;
  const transactionAmount = row => Number(row.amount || 0);

  function drawCalendar(id, labelId) {
    const calendar = page.querySelector(`#${id}`);
    const label = page.querySelector(`#${labelId}`);
    if (!calendar || !label) return;
    const firstDay = new Date(shownYear, shownMonth, 1).getDay();
    const count = new Date(shownYear, shownMonth + 1, 0).getDate();
    label.textContent = new Date(shownYear, shownMonth, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
    const records = new Map(monthRows().map(row => [String(row.attendance_date), row]));
    const gaps = Array.from({ length: firstDay }, () => '<span class="calendar-empty" aria-hidden="true"></span>').join('');
    const days = Array.from({ length: count }, (_, i) => {
      const date = `${shownYear}-${String(shownMonth + 1).padStart(2, '0')}-${String(i + 1).padStart(2, '0')}`;
      const row = records.get(date);
      const classes = ['calendar-day'];
      if (row) classes.push('marked', row.time_out ? 'has-attendance' : 'in-progress');
      if (date === dateKey(new Date())) classes.push('today');
      if (date === selectedDate) classes.push('selected');
      return `<button type="button" class="${classes.join(' ')}" data-attendance-date="${date}" aria-label="${date}${row ? `: ${escape(row.attendance_status)}` : ': No record'}" aria-pressed="${date === selectedDate}">${i + 1}${row ? '<i aria-hidden="true"></i>' : ''}</button>`;
    }).join('');
    calendar.innerHTML = attendanceDays.map(day => `<span class="weekday">${day}</span>`).join('') + gaps + days;
  }

  function updateDetail(prefix, row) {
    const date = row?.attendance_date || selectedDate;
    const label = page.querySelector(`#${prefix}-selected-date`);
    if (label) label.textContent = new Date(`${date}T00:00:00`).toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    const set = (suffix, value) => { const node = page.querySelector(`#${prefix}-${suffix}`); if (node) node.textContent = value; };
    set('time-in', formatTime(row?.time_in));
    set('time-out', formatTime(row?.time_out));
    const minutes = row ? workedMinutes(row) : 0;
    if (prefix === 'attendance') {
      set('selected-hours', row?.time_out ? duration(minutes) : row?.time_in ? 'In progress' : 'â€”');
      set('selected-pay', row?.time_out ? money((minutes / 60) * dailyRate / workHours) : 'â€”');
    } else set('hours', row?.time_out ? duration(minutes) : row?.time_in ? 'In progress' : 'â€”');
  }

  function renderAttendance() {
    const rows = monthRows();
    const minutes = rows.reduce((sum, row) => sum + workedMinutes(row), 0);
    const payableDays = rows.reduce((sum, row) => sum + (row.attendance_status === 'Half-Day' ? 0.5 : ['Present', 'Late'].includes(row.attendance_status) ? 1 : 0), 0);
    const earned = payableDays * dailyRate;
    const set = (id, value) => { const node = page.querySelector(`#${id}`); if (node) node.textContent = value; };
    const todayRow = attendance.find(row => String(row.attendance_date) === dateKey(new Date()));
    set('staff-today-status', todayRow?.attendance_status || 'No record');
    set('staff-today-time', todayRow ? `Time in ${formatTime(todayRow.time_in)}${todayRow.time_out ? ` Â· Time out ${formatTime(todayRow.time_out)}` : ''}` : 'No time entry today');
    set('attendance-present-count', `${payableDays} day${payableDays === 1 ? '' : 's'}`);
    set('attendance-hours-count', duration(minutes));
    set('attendance-earned-pay', money(earned));
    drawCalendar('calendar', 'month-label');
    drawCalendar('attendance-calendar', 'attendance-month-label');
    const selected = attendance.find(row => String(row.attendance_date) === selectedDate);
    updateDetail('overview', selected);
    updateDetail('attendance', selected);
    const log = page.querySelector('#staff-attendance-log');
    if (log) log.innerHTML = rows.length ? [...rows].reverse().map(row => `<tr><td>${dateLabel(row.attendance_date)}</td><td>${formatTime(row.time_in)}</td><td>${formatTime(row.time_out)}</td><td>${row.time_out ? duration(workedMinutes(row)) : 'In progress'}</td><td><span class="status-pill ${row.time_out ? 'status-paid' : 'status-pending'}">${escape(row.attendance_status)}</span></td></tr>`).join('') : '<tr><td colspan="5" class="attendance-empty">No attendance records for this month yet.</td></tr>';
    const overtimeHours = rows.reduce((sum, row) => sum + (['Present', 'Late', 'Half-Day'].includes(row.attendance_status) ? Number(row.overtime_hours || 0) : 0), 0);
    renderSalary(earned, minutes, payableDays, overtimeHours);
  }

  function renderRequests() {
    const pending = requests.filter(request => request.status === 'Pending').length;
    const count = page.querySelector('#staff-pending');
    if (count) count.textContent = String(pending);
    const status = page.querySelector('#staff-request-status');
    const latest = requests[0];
    if (status) status.innerHTML = latest
      ? `<span class="status-pill ${latest.status === 'Approved' ? 'status-paid' : latest.status === 'Rejected' ? 'status-absent' : 'status-pending'}">${escape(latest.status)}</span><span>${escape(latest.request_type)} · ${money(latest.amount)} · ${dateLabel(String(latest.requested_at).slice(0, 10))}</span>`
      : '<span>No request yet.</span>';
    const list = page.querySelector('#staff-request-list');
    if (list) list.innerHTML = requests.length ? requests.map(request => `<tr><td>${escape(request.request_type)}</td><td>${money(request.amount)}</td><td>${escape(request.reason || '—')}</td><td>${dateLabel(String(request.requested_at).slice(0, 10))}</td><td><span class="status-pill ${request.status === 'Approved' ? 'status-paid' : request.status === 'Rejected' ? 'status-absent' : 'status-pending'}">${escape(request.status)}</span></td><td>${escape(request.admin_remarks || '—')}</td></tr>`).join('') : '<tr><td colspan="6">No salary requests yet.</td></tr>';
  }

  function renderSalary(earned, minutes, payableDays, overtimeHours) {
    const overtimePay = overtimeHours * (dailyRate / workHours) * overtimeMultiplier;
    const set = (id, value) => { const node = page.querySelector(`#${id}`); if (node) node.textContent = value; };
    set('staff-total-earned-pay', money(earned + overtimePay));
    set('staff-earned-pay', money(earned + overtimePay));
    set('salary-stat-rate', money(dailyRate));
    set('salary-stat-advance', money(profile.outstanding_advance));
    set('salary-days', String(payableDays));
    set('salary-daily-rate', money(dailyRate));
    set('salary-earned-basic', money(earned));
    set('salary-ot-hours', String(overtimeHours));
    set('salary-ot-pay', money(overtimePay));
    set('salary-estimated-gross', money(earned + overtimePay));
    set('staff-basic-monthly', money(dailyRate * 22));
    set('staff-allowance', money(0));
    set('staff-last-net-pay', money(payslips.find(row => row.payment_status === 'Released')?.net_pay || 0));
    const note = page.querySelector('#attendance-pay-note');
    if (note) note.textContent = `Estimated hourly rate: ${money(dailyRate / workHours)} (${money(dailyRate)} daily rate ÷ ${workHours} hours).`;
  }

  function renderTransactions() {
    const list = page.querySelector('#staff-transactions-list');
    const recentList = page.querySelector('#staff-recent-transactions-list');
    const count = page.querySelector('#staff-transaction-count');
    if (count) count.textContent = `${transactions.length} record${transactions.length === 1 ? '' : 's'}`;
    const rows = transactions.map(row => ({
      type: row.txn_type || row.request_type || 'Transaction',
      date: transactionDate(row),
      details: row.reason || (row.txn_type === 'Salary' ? 'Payroll transaction' : '—'),
      status: row.txn_status || row.request_status || 'Recorded',
      amount: transactionAmount(row),
    }));
    if (list) list.innerHTML = rows.length ? rows.map(row => `<tr><td>${escape(row.type)}</td><td>${escape(row.details)}</td><td>${row.date ? dateLabel(String(row.date).slice(0, 10)) : '—'}</td><td class="amount-positive">${money(row.amount)}</td><td><span class="status-pill ${row.status === 'Released' || row.status === 'Approved' ? 'status-paid' : 'status-pending'}">${escape(row.status)}</span></td></tr>`).join('') : '<tr><td colspan="5">No salary transactions yet.</td></tr>';
    if (recentList) recentList.innerHTML = rows.length ? rows.slice(0, 4).map(row => `<tr><td><i class="row-dot green-dot"></i> ${escape(row.type)}</td><td>${money(row.amount)}</td><td>${row.date ? dateLabel(String(row.date).slice(0, 10)) : '—'}</td></tr>`).join('') : '<tr><td colspan="3">No salary transactions yet.</td></tr>';
  }

  function renderPayslips() {
    const list = page.querySelector('#staff-payslip-list');
    const selector = page.querySelector('#request-payslip');
    if (list) list.innerHTML = payslips.length ? payslips.map(row => `<tr><td>${dateLabel(row.period_start)} – ${dateLabel(row.period_end)}</td><td>${Number(row.days_worked).toLocaleString('en-PH')}</td><td>${money(row.gross_pay)}</td><td>${money(Number(row.holiday_pay || 0) + Number(row.adjustments_total || 0))}</td><td>${money(row.advance_deduction)}</td><td>${money(row.net_pay)}</td><td><span class="status-pill ${row.payment_status === 'Released' ? 'status-paid' : 'status-pending'}">${escape(row.payment_status)}</span></td></tr>`).join('') : '<tr><td colspan="7">No payslips recorded yet.</td></tr>';
    if (selector) {
      const computed = payslips.filter(row => row.payment_status === 'Computed' && Number(row.net_pay) > 0);
      selector.innerHTML = computed.length ? computed.map(row => `<option value="${Number(row.transaction_id)}">${dateLabel(row.period_start)} – ${dateLabel(row.period_end)} · ${money(row.net_pay)}</option>`).join('') : '<option value="">No computed salary is available</option>';
      const salaryOption = page.querySelector('#request-type option[value="Salary Request"]');
      if (salaryOption) salaryOption.disabled = computed.length === 0;
    }
  }

  function renderRequestType() {
    const type = page.querySelector('#request-type')?.value || 'Paycheck Advance';
    const advanceFields = page.querySelector('#request-advance-fields');
    const salaryFields = page.querySelector('#request-salary-fields');
    if (advanceFields) advanceFields.hidden = type !== 'Paycheck Advance';
    if (salaryFields) salaryFields.hidden = type !== 'Salary Request';
  }
  function shiftMonth(delta) {
    const month = new Date(shownYear, shownMonth + delta, 1);
    shownYear = month.getFullYear();
    shownMonth = month.getMonth();
    selectedDate = `${shownYear}-${String(shownMonth + 1).padStart(2, '0')}-01`;
    renderAttendance();
  }

  const prev = page.querySelector('#prev-month');
  const next = page.querySelector('#next-month');
  const attendancePrev = page.querySelector('#attendance-prev-month');
  const attendanceNext = page.querySelector('#attendance-next-month');
  prev?.addEventListener('click', () => shiftMonth(-1));
  next?.addEventListener('click', () => shiftMonth(1));
  attendancePrev?.addEventListener('click', () => shiftMonth(-1));
  attendanceNext?.addEventListener('click', () => shiftMonth(1));
  page.addEventListener('click', event => {
    const day = event.target.closest('[data-attendance-date]');
    if (!day) return;
    selectedDate = day.dataset.attendanceDate;
    renderAttendance();
  });

  const amountField = page.querySelector('#advance-amount');
  const reasonField = page.querySelector('#advance-reason');
  page.querySelector('#request-type')?.addEventListener('change', renderRequestType);
  page.querySelector('#request-advance')?.addEventListener('click', async () => {
    const type = page.querySelector('#request-type')?.value || 'Paycheck Advance';
    const amount = Number(amountField?.value);
    const transactionId = Number(page.querySelector('#request-payslip')?.value || 0);
    const reason = reasonField.value.trim();
    if (type === 'Paycheck Advance' && (!Number.isFinite(amount) || amount <= 0)) { window.toast('Enter an advance amount greater than zero.'); amountField.focus(); return; }
    if (type === 'Salary Request' && transactionId < 1) { window.toast('Choose a computed salary record.'); return; }
    if (!reason) { window.toast('Enter a reason for the request.'); reasonField.focus(); return; }
    const button = page.querySelector('#request-advance');
    button.disabled = true;
    try {
      await api('/api/staff/pay-requests', { method: 'POST', body: JSON.stringify({ request_type: type, amount: type === 'Paycheck Advance' ? amount : null, payroll_transaction_id: type === 'Salary Request' ? transactionId : null, reason }) });
      [requests, transactions, payslips] = await Promise.all([api('/api/staff/pay-requests'), api('/api/staff/payroll'), api('/api/staff/payslips')]);
      if (amountField) amountField.value = '';
      reasonField.value = '';
      renderRequests();
      renderTransactions();
      renderPayslips();
      renderAttendance();
      renderRequestType();
      window.toast(type === 'Salary Request' ? 'Salary release request submitted.' : 'Salary advance request submitted.');
    } catch (error) { window.toast(error.message); }
    finally { button.disabled = false; }
  });

  renderRequests();
  renderTransactions();
  renderPayslips();
  renderRequestType();
  renderAttendance();
  window.staffPortal = {
    renderStaffAttendance: renderAttendance,
    renderStaffSalary: renderAttendance,
    refreshStaffAdvanceStatus: async () => { try { [requests, payslips] = await Promise.all([api('/api/staff/pay-requests'), api('/api/staff/payslips')]); renderRequests(); renderPayslips(); renderAttendance(); } catch (error) { window.toast(error.message); } }
  };
};
