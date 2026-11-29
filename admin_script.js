/* M Nas Solutions — Super Admin App Script */
(function () {
  'use strict';

  // ── Theme ────────────────────────────────────────────────────
  const THEME_KEY = 'mnas_admin_theme';
  const body = document.body;

  function applyTheme(t) {
    body.classList.toggle('dark', t === 'dark');
    document.querySelectorAll('.theme-icon').forEach(el => {
      el.className = t === 'dark' ? 'fas fa-sun theme-icon' : 'fas fa-moon theme-icon';
    });
  }

  const savedTheme = localStorage.getItem(THEME_KEY) ||
    (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  applyTheme(savedTheme);

  document.querySelectorAll('.btn-theme-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const next = body.classList.contains('dark') ? 'light' : 'dark';
      applyTheme(next);
      localStorage.setItem(THEME_KEY, next);
    });
  });

  // ── Sidebar toggle ───────────────────────────────────────────
  const sidebar    = document.querySelector('.sidebar');
  const backdrop   = document.querySelector('.sidebar-backdrop');
  const menuToggle = document.querySelector('.btn-menu-toggle');

  function openSidebar() {
    sidebar && sidebar.classList.add('open');
    backdrop && backdrop.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar && sidebar.classList.remove('open');
    backdrop && backdrop.classList.remove('show');
    document.body.style.overflow = '';
  }

  menuToggle  && menuToggle.addEventListener('click', openSidebar);
  backdrop    && backdrop.addEventListener('click', closeSidebar);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });

  // ── Auto-dismiss alerts ──────────────────────────────────────
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity 0.4s, transform 0.4s';
      el.style.opacity = '0'; el.style.transform = 'translateY(-8px)';
      setTimeout(() => el.remove(), 420);
    }, parseInt(el.dataset.autoDismiss) || 5000);
  });

  // ── Toast helper ─────────────────────────────────────────────
  window.adminToast = function (title, msg, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<i class="fas ${icon}"></i><div><div class="toast-title">${title}</div>${msg ? `<div class="toast-msg">${msg}</div>` : ''}</div>`;
    container.appendChild(t);
    setTimeout(() => {
      t.style.opacity = '0'; t.style.transform = 'translateX(20px)';
      t.style.transition = 'all 0.35s'; setTimeout(() => t.remove(), 380);
    }, 4500);
  };

  // ── Tab switching ────────────────────────────────────────────
  document.querySelectorAll('.tab-btn[data-tab]').forEach(btn => {
    btn.addEventListener('click', function () {
      const tabGroup = this.closest('[data-tab-group]') || document;
      tabGroup.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      tabGroup.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      this.classList.add('active');
      const pane = tabGroup.querySelector(`#${this.dataset.tab}`);
      if (pane) pane.classList.add('active');
    });
  });

  // ── Modal helpers ────────────────────────────────────────────
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const m = document.getElementById(btn.dataset.modalOpen);
      if (m) m.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close], .modal-close').forEach(btn => {
    btn.addEventListener('click', () => {
      const overlay = btn.closest('.modal-overlay');
      if (overlay) overlay.classList.remove('open');
    });
  });
  document.querySelectorAll('.modal-overlay').forEach(ov => {
    ov.addEventListener('click', e => {
      if (e.target === ov) ov.classList.remove('open');
    });
  });

  // ── Confirm delete ───────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // ── Chart mini bars (dashboard) ──────────────────────────────
  document.querySelectorAll('.chart-bar[data-pct]').forEach(bar => {
    bar.style.height = (parseFloat(bar.dataset.pct) || 10) + '%';
  });

})();

/* global tab switch (used in edit_content.php) */
function switchTab(tabId) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  const pane = document.getElementById(tabId);
  if (pane) pane.classList.add('active');
  if (event && event.currentTarget) event.currentTarget.classList.add('active');
}
