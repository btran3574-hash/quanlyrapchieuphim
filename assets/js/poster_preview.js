(() => {
  const file = document.getElementById('PosterFile');
  const preview = document.getElementById('posterPreview');
  const error = document.getElementById('posterError');
  let objectUrl;
  function update() {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null;
    error.textContent = '';
    file.setCustomValidity('');
    const selected = file.files[0];
    if (selected && (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 2 * 1024 * 1024 || !selected.size)) {
      error.textContent = 'Vui lòng chọn ảnh JPG, PNG hoặc WebP, tối đa 2 MB.';
      file.setCustomValidity(error.textContent);
      preview.style.display = 'none';
      return;
    }
    const url = selected ? (objectUrl = URL.createObjectURL(selected)) : preview.dataset.currentPoster;
    preview.style.display = 'none';
    preview.removeAttribute('src');
    if (url && (selected || /^(https:\/\/|images\/posters\/)/i.test(url))) preview.src = url;
  }
  preview.onload = () => { preview.style.display = 'block'; };
  preview.onerror = () => { preview.style.display = 'none'; };
  file.addEventListener('change', update);
  update();
})();
