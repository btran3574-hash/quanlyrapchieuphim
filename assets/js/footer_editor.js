(() => {
  const editor = document.getElementById('footerEditor');
  const preview = document.getElementById('footerPreview');
  function zaloPhone(value) {
    if (!/^\+?[0-9 ().-]+$/.test(value)) return '';
    let phone = value.replace(/\D/g, '');
    if (phone.length === 11 && phone.startsWith('84')) phone = '0' + phone.slice(2);
    return /^0[0-9]{9}$/.test(phone) ? phone : '';
  }
  function update() {
    preview.querySelectorAll('[data-footer]').forEach(node => { node.textContent = editor.elements[node.dataset.footer].value; });
    let count = 0;
    const contactUrls = {};
    preview.querySelectorAll('[data-social]').forEach(link => {
      const key = link.dataset.social;
      const input = editor.elements[key];
      const value = input.value.trim();
      let url = '';
      input.setCustomValidity('');
      if (key === 'zalo') {
        const phone = value ? zaloPhone(value) : '';
        if (phone) url = 'https://zalo.me/' + phone;
        if (value && !phone) input.setCustomValidity('Nhập số Zalo gồm 10 chữ số bắt đầu bằng 0, hoặc dạng +84.');
        document.getElementById('zaloLinkHint').textContent = url ? 'Liên kết tự tạo: ' + url : 'Nhập số điện thoại Zalo, ví dụ 0901234567. Để trống để ẩn Zalo.';
      } else if (value) {
        try { if (new URL(value).protocol === 'https:') url = value; } catch (_) {}
        if (!url) input.setCustomValidity('Vui lòng nhập liên kết HTTPS hợp lệ.');
      }
      link.hidden = !url;
      if (url) { link.href = url; count++; } else link.removeAttribute('href');
      const test = document.getElementById('socialTest-' + key);
      test.hidden = !url;
      if (url) test.href = url; else test.removeAttribute('href');
      contactUrls[key] = url;
    });
    preview.querySelector('[data-social-column]').hidden = count === 0;
    const floating = document.getElementById('floatingContactPreview');
    let activeContacts = 0;
    floating.querySelectorAll('[data-floating-contact]').forEach(link => {
      const url = contactUrls[link.dataset.floatingContact];
      link.hidden = !url;
      if (url) { link.href = url; activeContacts++; } else link.removeAttribute('href');
    });
    floating.querySelector('[data-floating-contacts]').hidden = !activeContacts;
    floating.style.minHeight = Math.max(200, activeContacts * 58 + 40) + 'px';
  }
  editor.addEventListener('input', () => {
    update();
    document.getElementById('saveStatus').textContent = 'Bạn có thay đổi chưa lưu.';
  });
  editor.addEventListener('change', update);
  update();
})();
