/* ============================================================
   BudgetCollab — JavaScript principal
   ============================================================ */

'use strict';

// ── Theme (dark/light) ────────────────────────────────────
const themeToggleBtn = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeBtn(savedTheme);

if (themeToggleBtn) {
  themeToggleBtn.addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    updateThemeBtn(next);
  });
}

function updateThemeBtn(theme) {
  if (!themeToggleBtn) return;
  const icon  = themeToggleBtn.querySelector('.theme-icon');
  const label = themeToggleBtn.querySelector('.nav-label');
  if (icon)  icon.textContent  = theme === 'dark' ? '☀️' : '🌙';
  if (label) label.textContent = theme === 'dark' ? 'Mode clair' : 'Mode sombre';
}

// ── Sidebar collapse ──────────────────────────────────────
const sidebar      = document.getElementById('sidebar');
const mainWrapper  = document.querySelector('.main-wrapper');
const sidebarToggle = document.getElementById('sidebarToggle');
const menuBtn      = document.getElementById('menuBtn');
const overlay      = document.getElementById('sidebarOverlay');

// Desktop collapse
if (sidebarToggle) {
  const isMobile = () => window.innerWidth <= 768;
  const collapsed = localStorage.getItem('sidebarCollapsed') === '1';
  if (!isMobile() && collapsed) {
    sidebar.classList.add('collapsed');
    mainWrapper && mainWrapper.classList.add('collapsed');
  }

  sidebarToggle.addEventListener('click', () => {
    if (isMobile()) return;
    sidebar.classList.toggle('collapsed');
    mainWrapper && mainWrapper.classList.toggle('collapsed');
    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
  });
}

// Mobile open/close
if (menuBtn) {
  menuBtn.addEventListener('click', () => {
    sidebar && sidebar.classList.toggle('mobile-open');
    overlay && overlay.classList.toggle('open');
  });
}
if (overlay) {
  overlay.addEventListener('click', () => {
    sidebar && sidebar.classList.remove('mobile-open');
    overlay.classList.remove('open');
  });
}

// ── Modals ────────────────────────────────────────────────
document.addEventListener('click', (e) => {
  // Ouvre modal
  if (e.target.matches('[data-modal]')) {
    e.preventDefault();
    const id = e.target.getAttribute('data-modal');
    openModal(id);
    // Pré-remplir si data-fill-* présents
    const dataset = e.target.dataset;
    if (dataset.fill) {
      const form = document.querySelector(`#${id} form`);
      if (form) {
        Object.keys(dataset).filter(k => k.startsWith('fill')).forEach(k => {
          const fieldName = k.replace('fill', '').toLowerCase();
          const field = form.querySelector(`[name="${fieldName}"]`) ||
                        form.querySelector(`#${fieldName}`) ||
                        form.querySelector(`[name="${camelToKebab(fieldName)}"]`);
          if (field) field.value = dataset[k];
        });
      }
    }
  }
  // Ferme modal via backdrop
  if (e.target.matches('.modal-backdrop')) closeAllModals();
  // Ferme modal via bouton
  if (e.target.matches('.modal-close, [data-modal-close]')) closeAllModals();
});

function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeAllModals() {
  document.querySelectorAll('.modal-backdrop.open').forEach(m => m.classList.remove('open'));
}
function camelToKebab(str) {
  return str.replace(/([A-Z])/g, m => '_' + m.toLowerCase());
}

// ── Flash auto-dismiss ────────────────────────────────────
document.querySelectorAll('.alert').forEach(a => {
  setTimeout(() => a.style.opacity = '0', 4500);
  setTimeout(() => a.remove(), 5000);
  a.style.transition = 'opacity .5s';
});

// ── Confirmation de suppression ───────────────────────────
document.addEventListener('click', (e) => {
  if (e.target.matches('[data-confirm]')) {
    const msg = e.target.getAttribute('data-confirm') || 'Confirmer la suppression ?';
    if (!confirm(msg)) {
      e.preventDefault();
      e.stopPropagation();
    }
  }
});

// ── Validation formulaires côté client ───────────────────
document.querySelectorAll('form[data-validate]').forEach(form => {
  form.addEventListener('submit', (e) => {
    clearErrors(form);
    const errors = validateForm(form);
    if (errors.length) {
      e.preventDefault();
      errors.forEach(({ field, message }) => showError(field, message));
      // Scroll to first error
      const firstErr = form.querySelector('.form-error:not(:empty)');
      if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
});

function validateForm(form) {
  const errors = [];
  form.querySelectorAll('[data-rule]').forEach(field => {
    const rules = field.getAttribute('data-rule').split('|');
    const label = field.getAttribute('data-label') || field.name || 'Ce champ';
    const val   = field.value.trim();

    rules.forEach(rule => {
      if (rule === 'required' && !val) {
        errors.push({ field, message: `${label} est obligatoire.` });
      }
      if (rule === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
        errors.push({ field, message: `${label} doit être un email valide.` });
      }
      if (rule.startsWith('min:')) {
        const min = parseFloat(rule.split(':')[1]);
        if (val && parseFloat(val) < min) {
          errors.push({ field, message: `${label} doit être au moins ${min}.` });
        }
      }
      if (rule.startsWith('minlen:')) {
        const min = parseInt(rule.split(':')[1]);
        if (val.length < min) {
          errors.push({ field, message: `${label} doit contenir au moins ${min} caractères.` });
        }
      }
      if (rule === 'positive' && val && parseFloat(val) <= 0) {
        errors.push({ field, message: `${label} doit être un nombre positif.` });
      }
      if (rule === 'match') {
        const target = form.querySelector(`[name="${field.getAttribute('data-match')}"]`);
        if (target && val !== target.value) {
          errors.push({ field, message: `${label} ne correspond pas.` });
        }
      }
    });
  });
  return errors;
}

function showError(field, message) {
  field.classList.add('error');
  let hint = field.nextElementSibling;
  if (!hint || !hint.classList.contains('form-error')) {
    hint = document.createElement('span');
    hint.className = 'form-error';
    field.after(hint);
  }
  hint.textContent = message;
}

function clearErrors(form) {
  form.querySelectorAll('.error').forEach(f => f.classList.remove('error'));
  form.querySelectorAll('.form-error').forEach(e => e.remove());
}

// ── Type de transaction : affiche les bonnes catégories ──
const typeSelect = document.getElementById('transaction_type');
if (typeSelect) {
  typeSelect.addEventListener('change', filterCategories);
  filterCategories.call(typeSelect);
}

function filterCategories() {
  const type = this.value || (typeSelect && typeSelect.value);
  const catSelect = document.getElementById('categorie_id');
  if (!catSelect) return;
  Array.from(catSelect.options).forEach(opt => {
    const t = opt.getAttribute('data-type');
    opt.hidden = t && t !== type && t !== 'both' ? true : false;
  });
  if (catSelect.options[catSelect.selectedIndex]?.hidden) {
    catSelect.value = '';
  }
}

// ── Budget : calcul plafond restant ──────────────────────
function updateBudgetRemaining() {
  const globalInput = document.getElementById('plafond_global');
  const catInputs   = document.querySelectorAll('.cat-plafond-input');
  if (!globalInput) return;

  const global = parseFloat(globalInput.value) || 0;
  let used = 0;
  catInputs.forEach(inp => { used += parseFloat(inp.value) || 0; });
  const remaining = global - used;

  const el = document.getElementById('budget_remaining');
  if (el) {
    el.textContent = remaining.toFixed(2) + ' €';
    el.style.color = remaining < 0 ? 'var(--danger)' : 'var(--success)';
  }
}

document.querySelectorAll('#plafond_global, .cat-plafond-input').forEach(inp => {
  inp.addEventListener('input', updateBudgetRemaining);
});
updateBudgetRemaining();

// ── Ajout de ligne catégorie budget ──────────────────────
const addCatLimitBtn = document.getElementById('addCatLimit');
if (addCatLimitBtn) {
  addCatLimitBtn.addEventListener('click', () => {
    const template = document.getElementById('catLimitTemplate');
    const container = document.getElementById('catLimitsContainer');
    if (template && container) {
      const clone = template.content.cloneNode(true);
      container.appendChild(clone);
      container.querySelectorAll('.cat-plafond-input').forEach(inp => {
        inp.addEventListener('input', updateBudgetRemaining);
      });
      updateBudgetRemaining();
    }
  });
}

document.addEventListener('click', (e) => {
  if (e.target.matches('.remove-cat-limit')) {
    e.target.closest('.cat-limit-row')?.remove();
    updateBudgetRemaining();
  }
});

// ── Invite membre budget ──────────────────────────────────
const inviteForm = document.getElementById('inviteForm');
if (inviteForm) {
  inviteForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd  = new FormData(inviteForm);
    const btn = inviteForm.querySelector('[type=submit]');
    btn.disabled = true;
    btn.textContent = 'Envoi…';

    try {
      const res  = await fetch(inviteForm.action, { method: 'POST', body: fd });
      const data = await res.json();
      showToast(data.success ? 'success' : 'error', data.message || 'Une erreur est survenue');
      if (data.success) {
        closeAllModals();
        setTimeout(() => location.reload(), 1000);
      }
    } catch {
      showToast('error', 'Erreur réseau');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Inviter';
    }
  });
}

// ── Toast ─────────────────────────────────────────────────
function showToast(type, message) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `alert alert-${type}`;
  toast.style.cssText = 'min-width:240px;max-width:360px;box-shadow:var(--shadow-lg);animation:modalIn .2s ease;';
  toast.innerHTML = `<span class="alert-icon">${type==='success'?'✔':type==='error'?'✘':'ℹ'}</span>${message}`;
  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity='0'; toast.style.transition='opacity .4s'; }, 3500);
  setTimeout(() => toast.remove(), 4000);
}

// ── Exposer pour les autres scripts ──────────────────────
window.BudgetCollab = { openModal, closeAllModals, showToast };
