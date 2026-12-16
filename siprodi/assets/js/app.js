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
});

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
