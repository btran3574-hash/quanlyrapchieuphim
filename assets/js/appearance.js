(() => {
  const editor = document.getElementById('appearanceEditor');
  const urls = new Map();
  const status = document.getElementById('appearanceStatus');
  const frame = document.getElementById('appearanceFrame');
  let previewWidth = 1280;
  function resizePreview() {
    const width = frame.parentElement.clientWidth;
    if (!width) return;
    const scale = Math.min(1, width / previewWidth);
    frame.style.width = previewWidth + 'px';
    frame.style.height = Math.max(760, 600 / scale) + 'px';
    frame.style.transform = `scale(${scale})`;
    frame.style.marginLeft = Math.max(0, (width - previewWidth * scale) / 2) + 'px';
    frame.parentElement.style.height = Math.max(760 * scale, 600) + 'px';
  }
  new ResizeObserver(resizePreview).observe(frame.parentElement);
  document.querySelectorAll('[data-width]').forEach(button => button.addEventListener('click', () => {
    previewWidth = Number(button.dataset.width);
    resizePreview();
    document.querySelectorAll('[data-width]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
  }));
  editor.addEventListener('input', () => { status.textContent = 'Bạn có thay đổi chưa lưu.'; });
  editor.addEventListener('change', event => {
    const input = event.target;
    if (!input.matches('[data-image-preview]')) return;
    const preview = document.getElementById(input.dataset.imagePreview);
    if (!preview.dataset.original) preview.dataset.original = preview.getAttribute('src') || '';
    if (urls.has(input)) URL.revokeObjectURL(urls.get(input));
    const file = input.files[0];
    input.setCustomValidity('');
    if (file && (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || !file.size || file.size > 2 * 1024 * 1024)) {
      input.setCustomValidity('Chọn ảnh JPG, PNG hoặc WebP, tối đa 2 MB.');
      input.reportValidity();
      preview.hidden = true;
      return;
    }
    const source = file ? URL.createObjectURL(file) : preview.dataset.original;
    if (file) urls.set(input, source);
    preview.hidden = !source;
    if (source) preview.src = source; else preview.removeAttribute('src');
  });
  const accentInput = editor.elements.accent;
  const buttonInput = editor.elements.button;
  if (accentInput && buttonInput) {
    function contrastText(color) {
      const channels = color.slice(1).match(/../g).map(value => {
        const channel = parseInt(value, 16) / 255;
        return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
      });
      const luminance = channels[0] * .2126 + channels[1] * .7152 + channels[2] * .0722;
      return (luminance + .05) / .05 > 1.05 / (luminance + .05) ? '#000000' : '#ffffff';
    }
    function updateColors() {
      const accent = accentInput.value;
      const button = buttonInput.value;
      if (![accent, button].every(value => /^#[0-9a-f]{6}$/i.test(value))) return;
      document.getElementById('accent-code').textContent = accent;
      document.getElementById('button-code').textContent = button;
      const sample = document.getElementById('colorSample');
      sample.style.setProperty('--sample-accent', accent);
      sample.style.setProperty('--sample-button', button);
      sample.style.setProperty('--sample-text', contrastText(button));
      editor.querySelectorAll('[data-palette]').forEach(option => option.setAttribute('aria-pressed', String(option.dataset.palette === editor.elements.preset.value)));
      const rgb = accent.slice(1).match(/../g).map(value => parseInt(value, 16));
      const hover = '#' + button.slice(1).match(/../g).map(value => Math.round(parseInt(value, 16) * .85).toString(16).padStart(2, '0')).join('');
      const theme = frame.contentDocument?.getElementById('appearanceTheme');
      if (theme) theme.textContent = `:root{--accent:${accent};--accent-2:${button};--accent-soft:rgba(${rgb.join(',')},.15);--button:${button};--button-hover:${hover};--button-text:${contrastText(button)};--accent-text:${contrastText(accent)};}`;
    }
    function applyPalette(option) {
      accentInput.value = option.dataset.accent;
      buttonInput.value = option.dataset.button;
      editor.elements.preset.value = option.dataset.palette;
      updateColors();
      status.textContent = 'Bạn có thay đổi chưa lưu.';
    }
    editor.querySelectorAll('[data-palette]').forEach(option => option.addEventListener('click', () => applyPalette(option)));
    [accentInput, buttonInput].forEach(input => input.addEventListener('input', () => {
      editor.elements.preset.value = 'custom';
      updateColors();
    }));
    document.getElementById('resetColors').addEventListener('click', () => applyPalette(editor.querySelector('[data-palette="orange"]')));
    frame.addEventListener('load', updateColors);
    updateColors();
  }
  const list = document.getElementById('bannerList');
  if (!list) return;
  document.getElementById('addBanner').addEventListener('click', () => {
    if (list.children.length >= 8) { status.textContent = 'Tối đa 8 banner.'; return; }
    const id = Array.from(crypto.getRandomValues(new Uint8Array(8)), value => value.toString(16).padStart(2, '0')).join('');
    list.insertAdjacentHTML('beforeend', document.getElementById('bannerTemplate').innerHTML.replaceAll('__ID__', id));
    list.lastElementChild.querySelector('[name$="[order]"]').value = list.children.length;
    list.lastElementChild.querySelector('[name$="[title]"]').focus();
    status.textContent = 'Bạn có thay đổi chưa lưu.';
  });
  list.addEventListener('click', event => {
    const button = event.target.closest('[data-remove-banner]');
    if (!button) return;
    button.closest('fieldset').querySelectorAll('input[type="file"]').forEach(input => {
      if (urls.has(input)) URL.revokeObjectURL(urls.get(input));
    });
    button.closest('fieldset').remove();
    status.textContent = 'Bạn có thay đổi chưa lưu.';
  });
})();
