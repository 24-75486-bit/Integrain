window.staffViewReady = Promise.resolve(false);

window.loadStaffView = async function loadStaffView() {
  const target = document.getElementById('staff-view-container');
  if (!target) return false;
  window.staffViewLoadError = '';
  target.innerHTML = '<section class="panel"><p>Loading your staff portal…</p></section>';
  const portalUrl = typeof window.integrainUrl === 'function' ? window.integrainUrl('staff/portal') : '/staff/portal';
  window.staffViewReady = fetch(portalUrl, { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
    .then(async response => {
      if (!response.ok) {
        const detail = await response.json().catch(() => ({}));
        if (response.status === 401) throw new Error('Your staff login session expired. Please sign in again.');
        if (response.status === 403) throw new Error('This account does not have staff access. Please sign in with a staff account.');
        throw new Error(detail.message || 'Unable to load the staff portal.');
      }
      const markup = await response.text();
      if (response.redirected || !markup.includes('id="staff-page"')) {
        throw new Error('Your staff session could not be verified. Please sign in again with an active staff account.');
      }
      target.innerHTML = markup;
      if (typeof window.initializeStaffPortal === 'function') await window.initializeStaffPortal();
      return true;
    })
    .catch(error => {
      window.staffViewLoadError = error.message;
      target.innerHTML = `<section class="panel"><p>${error.message}</p></section>`;
      return false;
    });
  return window.staffViewReady;
};
