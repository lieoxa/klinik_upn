import './bootstrap';

// ---------------------------------------------------------------------------
// Toggle generik (navbar mahasiswa + drawer sidebar petugas).
// ---------------------------------------------------------------------------
(() => {
  const toggles = document.querySelectorAll('[data-toggle]');

  const setState = (btn, open) => {
    const target = document.getElementById(btn.getAttribute('aria-controls'));
    if (!target) return;
    btn.setAttribute('aria-expanded', String(open));
    target.classList.toggle('is-open', open);
    if (target.id === 'sidebar') document.body.classList.toggle('is-sidebar-open', open);
  };

  toggles.forEach((btn) => {
    btn.addEventListener('click', () => setState(btn, btn.getAttribute('aria-expanded') !== 'true'));
  });

  document.querySelectorAll('[data-dismiss]').forEach((el) => {
    el.addEventListener('click', () => toggles.forEach((b) => setState(b, false)));
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') toggles.forEach((b) => setState(b, false));
  });

  window.matchMedia('(min-width: 1025px)').addEventListener('change', (e) => {
    if (e.matches) toggles.forEach((b) => setState(b, false));
  });
})();

// ---------------------------------------------------------------------------
// Dialog <dialog> generik: [data-dialog-open="id"] / [data-dialog-close].
// Dipakai panel Tambah, modal Ubah, dan dialog rekam medis.
// ---------------------------------------------------------------------------
document.addEventListener('click', (event) => {
  const opener = event.target.closest('[data-dialog-open]');
  if (opener) {
    event.preventDefault();
    document.getElementById(opener.dataset.dialogOpen)?.showModal();
    return;
  }

  const closer = event.target.closest('[data-dialog-close]');
  if (closer) {
    event.preventDefault();
    closer.closest('dialog')?.close();
  }
});

// Klik di area gelap (backdrop) menutup dialog.
document.querySelectorAll('dialog').forEach((dialog) => {
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
});

// ---------------------------------------------------------------------------
// Dialog yang harus terbuka otomatis.
// Kasus utama: validasi server gagal -> Blade menandai dialog yang sama lewat
// data-open-on-load, sehingga pesan error tetap terlihat di dalam dialog.
// ---------------------------------------------------------------------------
(() => {
  const auto = document.querySelector('dialog[data-open-on-load]');
  if (!auto) return;

  auto.showModal();
  auto.querySelector('input:not([type=hidden]), select, textarea')?.focus();
})();

// ---------------------------------------------------------------------------
// Tampilkan / sembunyikan kata sandi. Tombol hanya mengubah atribut type,
// tidak menyimpan apa pun.
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.getAttribute('data-password-toggle'));
    if (!input) return;

    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    btn.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
    btn.setAttribute('aria-pressed', String(tampil));
  });
});

// ---------------------------------------------------------------------------
// Live antrian: hitung mundur ringan untuk label "diperbarui" saja.
// Data tetap dari server; ini hanya penanda waktu agar halaman terasa hidup.
// ---------------------------------------------------------------------------
(() => {
  const el = document.querySelector('[data-refresh-label]');
  if (!el) return;

  let detik = 0;
  const render = () => {
    el.textContent = detik === 0 ? 'baru saja' : `${detik} detik lalu`;
  };

  render();
  window.setInterval(() => {
    detik += 1;
    render();
  }, 1000);
})();

