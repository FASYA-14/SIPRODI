<?php
declare(strict_types=1);

$flashes = pullFlashes();
?>
    </main>
  </div>
</div>

<!-- Toast Notification Stack -->
<div class="toast-container-siprodi" aria-live="polite" aria-atomic="true">
  <?php foreach ($flashes as $flash):
    $tone = in_array($flash['type'], ['success', 'warning', 'danger', 'info'], true) ? $flash['type'] : 'info';
    $titleMap = [
      'success' => 'Berhasil',
      'warning' => 'Perhatian',
      'danger' => 'Terjadi Kesalahan',
      'info' => 'Informasi',
    ];
  ?>
    <div class="siprodi-toast <?= e($tone) ?>">
      <div class="flex-grow-1">
        <div class="fw-semibold" style="font-size:13px;"><?= e($titleMap[$tone]) ?></div>
        <div class="text-secondary" style="font-size:12.5px;"><?= e($flash['message']) ?></div>
      </div>
      <button type="button" class="btn-close btn-sm" onclick="this.closest('.siprodi-toast').remove()" aria-label="Tutup"></button>
    </div>
  <?php endforeach; ?>
</div>

<!-- Global Delete Confirmation Dialog -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center gap-2" id="confirmDeleteLabel">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:28px;height:28px;background:var(--danger-soft);color:var(--danger);">
            <i data-lucide="alert-triangle" style="width:15px;height:15px;"></i>
          </span>
          Konfirmasi Hapus
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" id="confirmDeleteForm" data-loading-submit>
        <?= csrfField() ?>
        <input type="hidden" name="action" id="confirmDeleteAction" value="delete">
        <input type="hidden" name="id" id="confirmDeleteId" value="">
        <input type="hidden" name="extra" id="confirmDeleteExtra" value="">
        <div class="modal-body">
          <p class="mb-0 text-secondary" style="font-size:13.5px;" id="confirmDeleteMessage">
            Apakah Anda yakin ingin menghapus data ini?
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-siprodi-outline" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-siprodi-danger">Ya, Hapus</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@0.453.0/dist/umd/lucide.min.js"></script>
<script src="<?= e(appUrl('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): ?>
  <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>
