/**
 * SIPRODI Enterprise UI Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
  const body = document.body;
  const collapseBtn = document.getElementById('sidebarCollapseBtn');
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const backdrop = document.getElementById('sidebarBackdrop');
  const globalSearchInput = document.getElementById('globalSearchInput');

  // Restore sidebar collapsed state on desktop
  if (localStorage.getItem('siprodi_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
    body.classList.add('sidebar-collapsed');
  }

  if (collapseBtn) {
    collapseBtn.addEventListener('click', () => {
      body.classList.toggle('sidebar-collapsed');
      localStorage.setItem(
        'siprodi_sidebar_collapsed',
        body.classList.contains('sidebar-collapsed') ? '1' : '0'
      );
    });
  }

  const closeMobileDrawer = () => body.classList.remove('sidebar-mobile-open');

  if (mobileMenuBtn) {
    mobileMenuBtn.addEventListener('click', () => {
      body.classList.toggle('sidebar-mobile-open');
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeMobileDrawer);
  }

  // Ctrl+K / Cmd+K shortcut for global search
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      if (globalSearchInput) {
        e.preventDefault();
        globalSearchInput.focus();
        globalSearchInput.select();
      }
    }
    if (e.key === 'Escape') {
      closeMobileDrawer();
    }
  });

  // Auto-dismiss toasts
  document.querySelectorAll('.siprodi-toast').forEach((toast) => {
    setTimeout(() => {
      toast.style.transition = 'opacity 220ms ease, transform 220ms ease';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(14px)';
      setTimeout(() => toast.remove(), 230);
    }, 4500);
  });

  // Global delete confirmation modal binding
  const deleteModalEl = document.getElementById('confirmDeleteModal');
  if (deleteModalEl && typeof bootstrap !== 'undefined') {
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const deleteMessageEl = document.getElementById('confirmDeleteMessage');
    const deleteActionInput = document.getElementById('confirmDeleteAction');
    const deleteIdInput = document.getElementById('confirmDeleteId');
    const deleteExtraInput = document.getElementById('confirmDeleteExtra');
    const deleteForm = document.getElementById('confirmDeleteForm');

    document.querySelectorAll('[data-confirm-delete]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const label = btn.getAttribute('data-label') || 'data ini';
        const action = btn.getAttribute('data-action') || 'delete';
        const id = btn.getAttribute('data-id') || '';
        const extra = btn.getAttribute('data-extra') || '';
        const formAction = btn.getAttribute('data-url') || window.location.href;

        if (deleteMessageEl) {
          deleteMessageEl.innerHTML = `Apakah Anda yakin ingin menghapus <strong>${escapeHtml(label)}</strong>? Tindakan ini tidak dapat dibatalkan.`;
        }
        if (deleteActionInput) deleteActionInput.value = action;
        if (deleteIdInput) deleteIdInput.value = id;
        if (deleteExtraInput) deleteExtraInput.value = extra;
        if (deleteForm) deleteForm.setAttribute('action', formAction);
        deleteModal.show();
      });
    });
  }

  // Subtle button loading state on form submission
  document.querySelectorAll('form[data-loading-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        const original = btn.innerHTML;
        btn.dataset.originalHtml = original;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
      }
    });
  });

  // Initialize Lucide icons if loaded
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // Hook logout links to clear client Firebase session before server logout
  document.querySelectorAll('a[href*="logout"]').forEach((link) => {
    link.addEventListener('click', async (e) => {
      if (window.siprodiFirebase && typeof window.siprodiFirebase.signOutFirebase === 'function') {
        e.preventDefault();
        const target = link.getAttribute('href') || '/logout.php';
        try {
          await window.siprodiFirebase.signOutFirebase();
        } catch (_) {}
        window.location.href = target;
      }
    });
  });

  // Live Notification Polling untuk menerima info permintaan client secara interaktif
  if (window.SIPRODI_NOTIF_API) {
    const pollNotifications = async () => {
      try {
        const res = await fetch(window.SIPRODI_NOTIF_API, { credentials: 'same-origin' });
        if (!res.ok) return;
        const data = await res.json();

        const badge = document.getElementById('notifCountBadge');
        const headerCount = document.getElementById('notifHeaderCount');
        const bodyEl = document.getElementById('notifDropdownBody');

        if (badge) {
          badge.textContent = data.count ?? 0;
          badge.classList.toggle('d-none', !data.count);
        }
        if (headerCount) {
          headerCount.textContent = `${data.count ?? 0} perlu perhatian`;
        }
        if (bodyEl && Array.isArray(data.items)) {
          if (data.items.length === 0) {
            bodyEl.innerHTML = '<div class="p-4 text-center text-secondary" style="font-size:13px;">Tidak ada notifikasi tertunda saat ini.</div>';
          } else {
            bodyEl.innerHTML = data.items.map((n) => `
              <a href="${escapeHtml(n.url)}" class="notif-item">
                <span class="notif-dot ${escapeHtml(n.tone || 'info')}"></span>
                <div class="min-w-0">
                  <div class="fw-semibold" style="font-size:12.5px;">${escapeHtml(n.title)}</div>
                  <div class="text-secondary text-truncate" style="font-size:12px;max-width:270px;">${escapeHtml(n.desc)}</div>
                </div>
              </a>
            `).join('');
          }
        }

        // Tampilkan toast real-time jika ada notifikasi sistem baru dari database
        if (data.latest_notif && data.latest_notif.notif_id) {
          const latestId = String(data.latest_notif.notif_id);
          const lastSeen = sessionStorage.getItem('siprodi_last_notif_id');
          if (lastSeen !== latestId) {
            sessionStorage.setItem('siprodi_last_notif_id', latestId);
            if (lastSeen !== null) {
              window.showToast(
                data.latest_notif.tone || 'info',
                `${data.latest_notif.title}: ${data.latest_notif.desc}`
              );
            }
          }
        }
      } catch (_) {
        // Abaikan error jaringan sementara saat polling
      }
    };

    window.markAllNotificationsRead = async () => {
      try {
        await fetch(window.SIPRODI_NOTIF_API + '?action=mark_all_read', { credentials: 'same-origin' });
        await pollNotifications();
      } catch (_) {}
    };

    pollNotifications();
    setInterval(pollNotifications, 12000);
  }

  // Interactive quick-status buttons & selectors (Administrator, Pengelola Prodi, Dosen ONLY)
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.js-quick-status');
    if (!btn) return;
    e.preventDefault();

    const url = btn.getAttribute('data-api-url');
    if (!url) return;

    let payload = {};
    try {
      payload = JSON.parse(btn.getAttribute('data-payload') || '{}');
    } catch (_) {
      payload = {};
    }

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

    try {
      const result = await window.siprodiApiPost(url, payload);
      const row = btn.closest('tr');
      if (row) {
        const statusCell = row.querySelector('[data-status-cell]');
        if (statusCell && result.badgeHtml) {
          statusCell.innerHTML = result.badgeHtml;
        }
        const returnDateCell = row.querySelector('[data-return-date-cell]');
        if (returnDateCell && result.tanggalKembali) {
          returnDateCell.textContent = result.tanggalKembali;
        }
        row.querySelectorAll('.js-quick-status').forEach((siblingBtn) => {
          const sibPayload = siblingBtn.getAttribute('data-payload') || '';
          siblingBtn.classList.toggle('active', sibPayload === btn.getAttribute('data-payload'));
        });
      }
      window.showToast('success', result.message || 'Status berhasil diperbarui.');
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
      }
    } catch (err) {
      window.showToast('danger', err instanceof Error ? err.message : 'Gagal memperbarui status.');
    } finally {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    }
  });

  document.querySelectorAll('.js-quick-status-select').forEach((el) => {
    el.dataset.prevValue = el.value;
  });

  document.addEventListener('change', async (e) => {
    const select = e.target.closest('.js-quick-status-select');
    if (!select) return;
    const url = select.getAttribute('data-api-url');
    if (!url) return;

    let basePayload = {};
    try {
      basePayload = JSON.parse(select.getAttribute('data-payload') || '{}');
    } catch (_) {
      basePayload = {};
    }
    const statusField = select.getAttribute('data-status-field') || 'status';
    basePayload[statusField] = select.value;

    const prevValue = select.dataset.prevValue || '';
    select.disabled = true;

    try {
      const result = await window.siprodiApiPost(url, basePayload);
      select.dataset.prevValue = select.value;
      const row = select.closest('tr');
      if (row) {
        const statusCell = row.querySelector('[data-status-cell]');
        if (statusCell && result.badgeHtml) {
          statusCell.innerHTML = result.badgeHtml;
        }
      }
      window.showToast('success', result.message || 'Status berhasil diperbarui.');
    } catch (err) {
      if (prevValue) select.value = prevValue;
      window.showToast('danger', err instanceof Error ? err.message : 'Gagal memperbarui status.');
    } finally {
      select.disabled = false;
    }
  });

  // Auto-fill paired NIM or Nama when selecting from mahasiswa datalists (both remain freely editable)
  document.addEventListener('input', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement)) return;
    const pairRole = input.getAttribute('data-mhs-pair');
    if (!pairRole) return;
    const form = input.closest('form');
    if (!form) return;

    const val = input.value.trim();
    if (!val) return;

    if (pairRole === 'nim') {
      const list = document.getElementById('mahasiswaNameList');
      const nimInput = form.querySelector('[data-mhs-pair="nama"]');
      if (!list || !(nimInput instanceof HTMLInputElement)) return;
      const match = Array.from(list.options).find(
        (opt) => opt.value.trim().toLowerCase() === val.toLowerCase()
      );
      if (match && match.dataset.nim) {
        nimInput.value = match.dataset.nim;
      }
    } else if (pairRole === 'nama') {
      const list = document.getElementById('mahasiswaNimList');
      const namaInput = form.querySelector('[data-mhs-pair="nim"]');
      if (!list || !(namaInput instanceof HTMLInputElement)) return;
      const match = Array.from(list.options).find(
        (opt) => opt.value.trim().toLowerCase() === val.toLowerCase()
      );
      if (match && match.dataset.nama) {
        namaInput.value = match.dataset.nama;
      }
    }
  });
});

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (meta) return meta.getAttribute('content') || '';
  const hidden = document.querySelector('input[name="csrf_token"]');
  return hidden ? hidden.value : '';
}

window.siprodiApiPost = async function (url, data) {
  const res = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': getCsrfToken(),
      Accept: 'application/json',
    },
    body: JSON.stringify(data || {}),
  });
  let payload = {};
  try {
    payload = await res.json();
  } catch (_) {}
  if (!res.ok || payload.ok === false) {
    throw new Error(payload.error || `Permintaan gagal (${res.status}).`);
  }
  return payload;
};

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

window.showToast = function (type, message) {
  let container = document.querySelector('.toast-container-siprodi');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container-siprodi';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `siprodi-toast ${type}`;
  const titleMap = {
    success: 'Berhasil',
    warning: 'Perhatian',
    danger: 'Gagal',
    info: 'Informasi',
  };
  toast.innerHTML = `
    <div class="flex-grow-1">
      <div class="fw-semibold" style="font-size:13px;">${titleMap[type] || 'Informasi'}</div>
      <div class="text-secondary" style="font-size:12.5px;">${escapeHtml(message)}</div>
    </div>
    <button type="button" class="btn-close btn-sm" aria-label="Tutup"></button>
  `;
  toast.querySelector('.btn-close').addEventListener('click', () => toast.remove());
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 4500);
};
