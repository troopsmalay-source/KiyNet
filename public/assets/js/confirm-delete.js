/* confirm-delete.js — modal konfirmasi hapus global KiNet.
   Ganti confirm() native: form[data-confirm] membuka modal sebelum submit.
   Anti double-click: tombol disable saat proses. Tidak mengubah endpoint backend. */
(function () {
    'use strict';

    var modalEl = null;
    var bsModal = null;
    var pendingForm = null;
    var confirmBtn = null;

    function ensureModal() {
        if (modalEl) { return; }
        modalEl = document.createElement('div');
        modalEl.className = 'modal fade modal-danger';
        modalEl.id = 'globalConfirmModal';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.innerHTML =
            '<div class="modal-dialog modal-sm modal-dialog-centered">' +
            '  <div class="modal-content">' +
            '    <div class="modal-header">' +
            '      <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus</h5>' +
            '      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>' +
            '    </div>' +
            '    <div class="modal-body">' +
            '      <p class="mb-1" data-confirm-message>Apakah Anda yakin ingin menghapus data ini?</p>' +
            '      <p class="mb-0 text-danger fw-semibold" data-confirm-target></p>' +
            '    </div>' +
            '    <div class="modal-footer">' +
            '      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>' +
            '      <button type="button" class="btn btn-danger" data-confirm-yes><i class="bi bi-trash me-1"></i>Ya, Hapus</button>' +
            '    </div>' +
            '  </div>' +
            '</div>';
        document.body.appendChild(modalEl);
        bsModal = new bootstrap.Modal(modalEl);
        confirmBtn = modalEl.querySelector('[data-confirm-yes]');

        confirmBtn.addEventListener('click', function () {
            if (!pendingForm) { return; }
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menghapus...';
            pendingForm.submit();
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="bi bi-trash me-1"></i>Ya, Hapus';
            pendingForm = null;
        });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('form[data-confirm]')) { return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        ensureModal();
        pendingForm = form;
        modalEl.querySelector('[data-confirm-message]').textContent =
            form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin menghapus data ini?';
        var target = form.getAttribute('data-confirm-target');
        var targetEl = modalEl.querySelector('[data-confirm-target]');
        targetEl.textContent = target || '';
        targetEl.style.display = target ? '' : 'none';
        bsModal.show();
    }, true);
})();
