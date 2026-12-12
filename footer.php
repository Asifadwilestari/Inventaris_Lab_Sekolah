  </main>
  <footer class="page-foot no-print">
    <span>© <?= date('Y') ?> Sistem Informasi Inventaris Laboratorium Sekolah</span>
    <span class="text-muted">Tekan <kbd>/</kbd> untuk mencari</span>
  </footer>
</div>

<!-- Modal konfirmasi hapus (dipakai semua halaman) -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <form method="post" class="modal-content text-center p-3">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="id" id="hapusId">
      <div class="del-ico"><i class="bi bi-trash3-fill"></i></div>
      <h5 class="mt-3 mb-1">Hapus data ini?</h5>
      <p class="text-muted mb-3"><strong id="hapusNama">-</strong><br><small>Tindakan ini tidak dapat dibatalkan.</small></p>
      <div class="d-flex gap-2 justify-content-center">
        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger px-4">Ya, Hapus</button>
      </div>
    </form>
  </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastBox" style="z-index:2000"></div>
<script>window.FLASH = <?= json_encode($_SESSION['flash'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<?php unset($_SESSION['flash']); ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="assets/app.js"></script>
<?php if (!empty($extraScript)) echo $extraScript; ?>
</body>
</html>
