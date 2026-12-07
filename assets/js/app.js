document.addEventListener('DOMContentLoaded', () => {
  // Toggle visibility password
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });

  // Live preview format Rupiah pada input jumlah
  const formatRupiah = (angka) => {
    const num = Number(angka);
    if (!Number.isFinite(num) || num <= 0) return 'Rp 0';
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
  };

  document.querySelectorAll('[data-rupiah-input]').forEach((input) => {
    const previewId = input.getAttribute('data-rupiah-preview');
    const previewEl = previewId ? document.getElementById(previewId) : null;
    const syncPreview = () => {
      if (previewEl) {
        previewEl.textContent = 'Nominal: ' + formatRupiah(input.value);
      }
    };
    input.addEventListener('input', syncPreview);
    syncPreview();
  });

  // Quick nominal chips (+50rb, +100rb, dll)
  document.querySelectorAll('[data-add-amount]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const targetId = chip.getAttribute('data-target-input');
      const addVal = Number(chip.getAttribute('data-add-amount') || 0);
      const input = document.getElementById(targetId);
      if (!input) return;
      const current = Number(input.value || 0);
      input.value = current + addVal;
      input.dispatchEvent(new Event('input'));
      input.focus();
    });
  });

  // Kategori kustom pada pengeluaran saat memilih "Lainnya"
  const kategoriSelect = document.getElementById('kategori');
  const kategoriCustomWrap = document.getElementById('kategoriCustomWrap');
  const kategoriCustomInput = document.getElementById('kategori_custom');
  if (kategoriSelect && kategoriCustomWrap) {
    const toggleCustom = () => {
      const isOther = kategoriSelect.value === 'Lainnya';
      kategoriCustomWrap.style.display = isOther ? 'block' : 'none';
      if (kategoriCustomInput) {
        kategoriCustomInput.required = false;
      }
    };
    kategoriSelect.addEventListener('change', toggleCustom);
    toggleCustom();
  }

  // Modal konfirmasi logout (Alur Profil -> Keluar -> Konfirmasi Logout)
  const logoutModal = document.getElementById('logoutConfirmModal');
  document.querySelectorAll('[data-open-logout-modal]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      if (logoutModal) {
        logoutModal.classList.add('open');
      }
    });
  });

  document.querySelectorAll('[data-close-logout-modal]').forEach((closer) => {
    closer.addEventListener('click', () => {
      if (logoutModal) {
        logoutModal.classList.remove('open');
      }
    });
  });

  if (logoutModal) {
    logoutModal.addEventListener('click', (e) => {
      if (e.target === logoutModal) {
        logoutModal.classList.remove('open');
      }
    });
  }
});
