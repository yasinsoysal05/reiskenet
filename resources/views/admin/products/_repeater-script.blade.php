{{-- Ürün / kategori formlarındaki tekrar eden satırlar (galeri, özet değerler, rozetler) ve dosya yükleme alanları. --}}
@once
<script>
(function () {
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  document.addEventListener('click', function (e) {
    const add = e.target.closest('[data-repeater-add]');
    if (add) {
      const box = document.getElementById(add.dataset.repeaterAdd);
      const tpl = document.getElementById(add.dataset.repeaterAdd + '-tpl');
      const html = tpl.innerHTML.replaceAll('__i__', 'n' + Date.now());
      box.insertAdjacentHTML('beforeend', html);
      return;
    }
    const row = e.target.closest('[data-repeater-row]');
    if (row && e.target.closest('[data-repeater-remove]')) { row.remove(); return; }
    if (row && e.target.closest('[data-repeater-up]') && row.previousElementSibling) { row.parentNode.insertBefore(row, row.previousElementSibling); return; }
    if (row && e.target.closest('[data-repeater-down]') && row.nextElementSibling) { row.parentNode.insertBefore(row.nextElementSibling, row); return; }
    const up = e.target.closest('[data-upload-button]');
    if (up) { up.closest('[data-upload]').querySelector('[data-upload-file]').click(); }
  });
  document.addEventListener('change', function (e) {
    const file = e.target.closest('[data-upload-file]');
    if (!file || !file.files.length) return;
    const wrap = file.closest('[data-upload]');
    const btn = wrap.querySelector('[data-upload-button]');
    const fd = new FormData();
    fd.append('file', file.files[0]);
    btn.disabled = true;
    fetch(@json(route('admin.blocks.upload')), { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : r.json().then(j => Promise.reject(j)))
      .then(j => {
        wrap.querySelector('[data-upload-input]').value = j.url;
        const img = wrap.querySelector('[data-upload-preview]');
        if (img) { img.src = j.thumb || j.url; img.style.display = ''; }
        const row = wrap.closest('[data-repeater-row]');
        if (row) {
          if (j.w && row.querySelector('[data-w]')) row.querySelector('[data-w]').value = j.w;
          if (j.h && row.querySelector('[data-h]')) row.querySelector('[data-h]').value = j.h;
        }
      })
      .catch(err => alert((err && err.message) || 'Dosya yüklenemedi.'))
      .finally(() => { btn.disabled = false; file.value = ''; });
  });
  document.addEventListener('input', function (e) {
    const input = e.target.closest('[data-upload-input]');
    if (!input) return;
    const img = input.closest('[data-upload]').querySelector('[data-upload-preview]');
    if (img) { img.src = input.value; img.style.display = input.value ? '' : 'none'; }
  });
})();
</script>
@endonce
