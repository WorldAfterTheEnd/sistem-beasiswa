/* =====================================================================
   SiBeasiswa — Vanilla JavaScript (ES6+)
   Sidebar, modal, filter tabel/kartu, validasi form, polling status.
   ===================================================================== */
(() => {
  'use strict';

  const $  = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* ---------------------------------------------------------------
   * Toast
   * ------------------------------------------------------------- */
  const toast = (message, type = 'info', ms = 4500) => {
    const region = $('#toast-region');
    if (!region) return;
    const el = document.createElement('div');
    el.className = `toast${type === 'success' ? ' is-success' : ''}`;
    el.textContent = message;
    region.appendChild(el);
    setTimeout(() => el.remove(), ms);
  };
  window.sbToast = toast;

  /* ---------------------------------------------------------------
   * Sidebar responsif
   * ------------------------------------------------------------- */
  const setSidebar = (open) => document.body.classList.toggle('sidebar-open', open);
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-sidebar-toggle]')) setSidebar(true);
    else if (e.target.closest('[data-sidebar-close]')) setSidebar(false);
  });

  /* ---------------------------------------------------------------
   * Alert: tutup manual & auto-hide untuk alert sukses
   * ------------------------------------------------------------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-dismiss]');
    if (btn) btn.closest('.alert')?.remove();
  });
  $$('.alert-success').forEach((a) => setTimeout(() => a.remove(), 7000));

  /* ---------------------------------------------------------------
   * Modal + pengisian data dari atribut data-payload (JSON)
   * ------------------------------------------------------------- */
  let lastFocus = null;

  const fillModal = (modal, payload) => {
    $$('form', modal).forEach((f) => {
      f.reset();
      clearErrors(f);
    });
    const has = (k) => payload[k] !== undefined && payload[k] !== null && payload[k] !== '' && payload[k] !== false && payload[k] !== 0 && payload[k] !== '0';

    $$('[data-f]', modal).forEach((el) => {
      const v = payload[el.dataset.f];
      el.textContent = v === undefined || v === null || v === '' ? '-' : String(v);
    });
    $$('[data-f-href]', modal).forEach((el) => {
      const v = payload[el.dataset.fHref];
      if (v) { el.href = v; el.hidden = false; } else { el.removeAttribute('href'); el.hidden = true; }
    });
    $$('[data-f-class]', modal).forEach((el) => {
      const v = payload[el.dataset.fClass];
      el.className = `badge badge-${v || 'netral'}`;
    });
    $$('[data-f-show]', modal).forEach((el) => { el.hidden = !has(el.dataset.fShow); });
    $$('[data-f-hide]', modal).forEach((el) => { el.hidden = has(el.dataset.fHide); });
    $$('[data-f-disabled]', modal).forEach((el) => { el.disabled = has(el.dataset.fDisabled); });
    $$('[data-f-stage]', modal).forEach((el) => { el.dataset.stage = payload[el.dataset.fStage] ?? '1'; });
    $$('[data-f-rejected]', modal).forEach((el) => { el.dataset.rejected = has(el.dataset.fRejected) ? '1' : '0'; });
    $$('[data-f-action]', modal).forEach((el) => { if (payload[el.dataset.fAction]) el.action = payload[el.dataset.fAction]; });

    $$('input[name], select[name], textarea[name]', modal).forEach((el) => {
      if (el.type === 'file' || el.name === 'csrf_token' || el.name === 'aksi') return;
      if (Object.prototype.hasOwnProperty.call(payload, el.name)) {
        el.value = payload[el.name] ?? '';
        el.dispatchEvent(new Event('input', { bubbles: true }));
      }
    });
  };

  const openModal = (id, trigger) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    lastFocus = trigger || document.activeElement;
    if (trigger?.dataset.payload) {
      try { fillModal(modal, JSON.parse(trigger.dataset.payload)); } catch (err) { console.error('Payload tidak valid', err); }
    }
    modal.hidden = false;
    document.body.classList.add('modal-open');
    const target = $('[autofocus]:not([hidden])', modal) || $('.modal-dialog', modal);
    target?.setAttribute('tabindex', '-1');
    target?.focus();
  };

  const closeModal = (modal) => {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    if (!$$('.modal').some((m) => !m.hidden)) document.body.classList.remove('modal-open');
    lastFocus?.focus?.();
  };

  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) { e.preventDefault(); openModal(opener.dataset.modalOpen, opener); return; }
    if (e.target.closest('[data-modal-close]')) { closeModal(e.target.closest('.modal')); return; }
    if (e.target.classList?.contains('modal')) closeModal(e.target);
  });

  document.addEventListener('keydown', (e) => {
    const open = $$('.modal').filter((m) => !m.hidden).pop();
    if (!open) return;
    if (e.key === 'Escape') { closeModal(open); return; }
    if (e.key === 'Tab') { // focus trap
      const f = $$('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])', open)
        .filter((el) => !el.closest('[hidden]'));
      if (!f.length) return;
      const first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  // Buka modal otomatis (mis. setelah galat validasi server)
  const auto = $('[data-auto-open]');
  if (auto) openModal(auto.dataset.autoOpen, auto);

  /* ---------------------------------------------------------------
   * Filter tabel / kartu (pencarian + select)
   *   <div data-filter-scope>
   *     <input data-filter-input> <select data-filter-select="status">
   *     <tr|div data-filter-item data-search="..." data-status="...">
   *     <div data-no-result>
   * ------------------------------------------------------------- */
  const norm = (s) => (s || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

  $$('[data-filter-scope]').forEach((scope) => {
    const input   = $('[data-filter-input]', scope);
    const selects = $$('[data-filter-select]', scope);
    const items   = $$('[data-filter-item]', scope);
    const empty   = $('[data-no-result]', scope);
    const counter = $('[data-filter-count]', scope);

    const apply = () => {
      const q = norm(input?.value.trim());
      let visible = 0;
      items.forEach((it) => {
        let ok = !q || norm(it.dataset.search).includes(q);
        selects.forEach((s) => {
          if (ok && s.value !== '' && it.dataset[s.dataset.filterSelect] !== s.value) ok = false;
        });
        it.classList.toggle('row-hidden', !ok);
        it.hidden = !ok;
        if (ok) visible++;
      });
      empty?.classList.toggle('is-visible', visible === 0);
      if (counter) counter.textContent = String(visible);
    };

    input?.addEventListener('input', apply);
    selects.forEach((s) => s.addEventListener('change', apply));
    apply();
  });

  /* ---------------------------------------------------------------
   * Validasi form (data-validate) — pesan berbahasa Indonesia
   * ------------------------------------------------------------- */
  function errorAnchor(el) { return el.closest('.input-pw, .input-affix, .file-drop') || el; }

  function setError(el, message) {
    el.closest('.form-group')?.querySelectorAll('[data-server-error]').forEach((n) => n.remove());
    const anchor = errorAnchor(el);
    let box = el._errBox;
    if (!message) {
      el.classList.remove('is-invalid');
      el.closest('.file-drop')?.classList.remove('is-invalid');
      el.removeAttribute('aria-invalid');
      box?.remove();
      el._errBox = null;
      return;
    }
    el.classList.add('is-invalid');
    el.closest('.file-drop')?.classList.add('is-invalid');
    el.setAttribute('aria-invalid', 'true');
    if (!box) {
      box = document.createElement('div');
      box.className = 'error-text';
      box.setAttribute('role', 'alert');
      anchor.insertAdjacentElement('afterend', box);
      el._errBox = box;
    }
    box.textContent = message;
  }

  function clearErrors(form) {
    $$('.error-text[role="alert"]', form).forEach((b) => b.remove());
    $$('.is-invalid', form).forEach((el) => { el.classList.remove('is-invalid'); el._errBox = null; });
  }

  function validateField(el, submitter) {
    if (!el.name || el.disabled || el.closest('[hidden]') || ['hidden', 'submit', 'button'].includes(el.type)) return '';
    const value = el.type === 'file' ? '' : el.value.trim();

    const requiredNow = el.required || (el.dataset.requiredWhen && submitter?.value === el.dataset.requiredWhen);
    if (el.type === 'file') {
      const file = el.files?.[0];
      if (!file) return requiredNow ? 'Pilih berkas terlebih dahulu.' : '';
      const exts = (el.dataset.acceptExt || '').split(',').map((s) => s.trim().toLowerCase()).filter(Boolean);
      const ext  = file.name.split('.').pop().toLowerCase();
      if (exts.length && !exts.includes(ext)) return `Format berkas harus ${exts.join(', ').toUpperCase()}.`;
      const max = Number(el.dataset.maxSize || 0);
      if (max && file.size > max) return `Ukuran berkas maksimal ${(max / 1048576).toFixed(0)} MB.`;
      return '';
    }

    if (requiredNow && value === '') return el.dataset.msgRequired || 'Kolom ini wajib diisi.';
    if (value === '') return '';

    if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return 'Format email tidak valid.';
    if (el.minLength > 0 && value.length < el.minLength) return `Minimal ${el.minLength} karakter.`;
    if (el.maxLength > 0 && value.length > el.maxLength) return `Maksimal ${el.maxLength} karakter.`;
    if (el.pattern && !new RegExp(`^(?:${el.pattern})$`).test(value)) return el.dataset.msgPattern || 'Format tidak sesuai.';
    if (el.type === 'number') {
      const n = Number(value);
      if (Number.isNaN(n)) return 'Masukkan angka yang valid.';
      if (el.min !== '' && n < Number(el.min)) return el.dataset.msgMin || `Nilai minimal ${el.min}.`;
      if (el.max !== '' && n > Number(el.max)) return el.dataset.msgMax || `Nilai maksimal ${el.max}.`;
    }
    if (el.dataset.match) {
      const other = $(el.dataset.match, el.form);
      if (other && other.value !== el.value) return 'Konfirmasi tidak sama.';
    }
    return '';
  }

  $$('form[data-validate]').forEach((form) => {
    form.noValidate = true;

    form.addEventListener('submit', (e) => {
      if (form.dataset.submitting === '1') { e.preventDefault(); return; }
      let firstBad = null;
      $$('input, select, textarea', form).forEach((el) => {
        const msg = validateField(el, e.submitter);
        setError(el, msg);
        if (msg && !firstBad) firstBad = el;
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
        firstBad.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return;
      }
      form.dataset.submitting = '1';
      const btn = e.submitter || $('button[type="submit"]', form);
      btn?.classList.add('is-busy');
      if (btn && btn.dataset.busyText) btn.textContent = btn.dataset.busyText;
    });

    const live = (e) => {
      const el = e.target;
      if (!el.matches?.('input, select, textarea')) return;
      if (el._errBox || el.classList.contains('is-invalid')) setError(el, validateField(el, null));
    };
    form.addEventListener('input', live);
    form.addEventListener('change', live);
    form.addEventListener('blur', (e) => {
      const el = e.target;
      if (el.matches?.('input:not([type="file"]), textarea') && el.value.trim() !== '') setError(el, validateField(el, null));
    }, true);
  });

  // Form tanpa data-validate tetap dicegah dari kirim ganda
  $$('form:not([data-validate])').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.submitting === '1') { e.preventDefault(); return; }
      form.dataset.submitting = '1';
    });
  });

  // Aksi "kembali ke bfcache" — izinkan submit ulang
  window.addEventListener('pageshow', (e) => {
    if (e.persisted) $$('form').forEach((f) => { delete f.dataset.submitting; });
  });

  /* ---------------------------------------------------------------
   * Toggle tampil/sembunyi password
   * ------------------------------------------------------------- */
  $$('[data-pw-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = $(btn.dataset.pwToggle);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      btn.classList.toggle('is-on', show);
    });
  });

  /* ---------------------------------------------------------------
   * Counter karakter & pratinjau Rupiah
   * ------------------------------------------------------------- */
  $$('[data-counter]').forEach((area) => {
    const out = $(area.dataset.counter);
    const upd = () => { if (out) out.textContent = `${area.value.length} / ${area.maxLength > 0 ? area.maxLength : '∞'}`; };
    area.addEventListener('input', upd);
    upd();
  });

  const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
  $$('[data-rupiah-preview]').forEach((input) => {
    const out = $(input.dataset.rupiahPreview);
    const upd = () => { if (out) out.textContent = input.value !== '' && !Number.isNaN(Number(input.value)) ? rupiah(input.value) : ''; };
    input.addEventListener('input', upd);
    upd();
  });

  /* ---------------------------------------------------------------
   * Tombol akun demo (halaman login)
   * ------------------------------------------------------------- */
  $$('[data-demo-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const email = $('#email'), pass = $('#password');
      if (email) email.value = btn.dataset.demoEmail;
      if (pass) pass.value = btn.dataset.demoPassword;
      $('form[data-validate]')?.querySelectorAll('.is-invalid').forEach((el) => setError(el, ''));
      (pass || email)?.focus();
      toast('Kredensial demo terisi. Klik "Masuk" untuk melanjutkan.', 'success', 2800);
    });
  });

  /* ---------------------------------------------------------------
   * Polling status pengajuan (mahasiswa/riwayat.php)
   * ------------------------------------------------------------- */
  const poller = $('[data-poll-url]');
  if (poller) {
    const url = poller.dataset.pollUrl;
    let hash = poller.dataset.pollHash;
    let busy = false;
    const tick = async () => {
      if (document.hidden || busy) return;
      busy = true;
      try {
        const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
        if (res.ok) {
          const data = await res.json();
          if (data.hash && data.hash !== hash) {
            hash = data.hash;
            toast('Status pengajuan Anda diperbarui. Memuat ulang…', 'success', 2500);
            setTimeout(() => window.location.reload(), 1600);
          }
        } else if (res.status === 401 || res.status === 403) {
          window.location.reload();
        }
      } catch (err) { /* abaikan galat jaringan sementara */ }
      busy = false;
    };
    setInterval(tick, 20000);
    document.addEventListener('visibilitychange', tick);
  }
})();
