<!-- Modal Pilihan Cetak Kelengkapan Rapor -->
<div class="modal fade" id="modalKelengkapanOptions" tabindex="-1" aria-labelledby="modalKelengkapanOptionsLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-light">
        <div>
          <h5 class="modal-title fw-bold" id="modalKelengkapanOptionsLabel">
            <i class="bi bi-journal-album text-primary me-2"></i>Opsi Cetak Kelengkapan Rapor
          </h5>
          <div class="small text-muted" id="kelengkapan-target-label"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-3">
          Pilih komponen halaman yang ingin disertakan sebelum membuka halaman preview cetak:
        </p>
        <div class="form-check form-switch p-3 border rounded bg-light">
          <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="opt_include_petunjuk" checked>
          <label class="form-check-label fw-semibold" for="opt_include_petunjuk">
            Sertakan Halaman "PETUNJUK PENGISIAN RAPOR HASIL BELAJAR"
          </label>
          <div class="small text-muted mt-1 ps-4">
            Hilangkan centang apabila halaman petunjuk pengisian sudah tercetak sebelumnya atau tidak perlu dicetak ulang.
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn-launch-kelengkapan">
          <i class="bi bi-printer me-1"></i> Buka Preview Cetak
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var modalEl = document.getElementById('modalKelengkapanOptions');
  if (!modalEl) return;

  var targetUrl = '';
  var labelEl = document.getElementById('kelengkapan-target-label');
  var chkPetunjuk = document.getElementById('opt_include_petunjuk');
  var btnLaunch = document.getElementById('btn-launch-kelengkapan');

  document.addEventListener('click', function(e) {
    var trigger = e.target.closest('.btn-cetak-kelengkapan');
    if (!trigger) return;

    e.preventDefault();
    targetUrl = trigger.getAttribute('href') || '';
    var label = trigger.getAttribute('data-kelengkapan-label') || '';
    if (labelEl) {
      labelEl.textContent = label;
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  if (btnLaunch) {
    btnLaunch.addEventListener('click', function() {
      if (!targetUrl) return;
      var sep = targetUrl.indexOf('?') === -1 ? '?' : '&';
      var includeVal = (chkPetunjuk && chkPetunjuk.checked) ? '1' : '0';
      var finalUrl = targetUrl + sep + 'include_petunjuk=' + includeVal;

      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      window.open(finalUrl, '_blank');
    });
  }
});
</script>
