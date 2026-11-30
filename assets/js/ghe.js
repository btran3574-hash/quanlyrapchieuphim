(() => {
  const room = document.getElementById('roomPicker');
  if (room) room.addEventListener('change', () => { if (room.value) room.form.requestSubmit(); });
  const form = document.getElementById('bulkSeatsForm');
  if (!form) return;
  const preview = document.getElementById('bulkPreview');
  function update() {
    const first = form.elements.HangTu.value.toUpperCase();
    const last = form.elements.HangDen.value.toUpperCase();
    const count = Number(form.elements.MoiHang.value);
    const start = Number(form.elements.SoBatDau.value);
    form.elements.HangDen.setCustomValidity('');
    form.elements.MoiHang.setCustomValidity('');
    if (!/^[A-Z]$/.test(first) || !/^[A-Z]$/.test(last) || !Number.isInteger(count) || !Number.isInteger(start) || count < 1 || count > 50 || start < 1 || start > 999) {
      preview.textContent = 'Nhập hàng A–Z, mỗi hàng 1–50 ghế và số bắt đầu 1–999.';
      return;
    }
    if (last < first) {
      form.elements.HangDen.setCustomValidity('Hàng cuối không đứng trước hàng đầu.');
      preview.textContent = 'Vui lòng kiểm tra thứ tự hàng.';
      return;
    }
    const total = (last.charCodeAt(0) - first.charCodeAt(0) + 1) * count;
    if (total > 1000) form.elements.MoiHang.setCustomValidity('Mỗi lần chỉ tạo tối đa 1.000 ghế.');
    preview.textContent = `${first}–${last}, mỗi hàng ${count} ghế: ${total} vị trí (${first}${start} đến ${last}${start + count - 1}). Vị trí đã có sẽ được bỏ qua.`;
  }
  form.addEventListener('input', update);
  update();
})();

(() => {
  const mode = document.getElementById('multiSeatMode');
  if (!mode) return;
  const seats = Array.from(document.querySelectorAll('[data-seat-id]'));
  const rowButtons = Array.from(document.querySelectorAll('[data-select-row]'));
  const rowLabels = Array.from(document.querySelectorAll('[data-row-label]'));
  const singleEditor = document.getElementById('seatEditor');
  const batchEditor = document.getElementById('batchSeatEditor');
  const inputs = document.getElementById('batchSeatInputs');
  const batchForm = document.getElementById('batchSeatsForm');
  const save = document.getElementById('saveBatchSeats');
  const hint = document.getElementById('seatSelectionHint');
  const all = document.getElementById('selectAllSeats');
  const clear = document.getElementById('clearSeatSelection');
  const selected = new Set(Array.from(inputs.querySelectorAll('input')).map(input => input.value));
  const limit = 500;
  seats.forEach(seat => { seat.dataset.singleSelected = String(seat.hasAttribute('aria-current')); });
  document.getElementById('seatSelectionTools').hidden = false;
  function update() {
    singleEditor.hidden = mode.checked;
    batchEditor.hidden = !mode.checked;
    all.hidden = clear.hidden = !mode.checked;
    rowLabels.forEach(label => { label.hidden = mode.checked; });
    rowButtons.forEach(button => {
      button.hidden = !mode.checked;
      const rowSeats = seats.filter(seat => seat.dataset.seatRow === button.dataset.selectRow);
      button.setAttribute('aria-pressed', String(rowSeats.every(seat => selected.has(seat.dataset.seatId))));
    });
    seats.forEach(seat => {
      const active = mode.checked ? selected.has(seat.dataset.seatId) : seat.dataset.singleSelected === 'true';
      seat.classList.toggle('selected', active);
      if (mode.checked) {
        seat.setAttribute('role', 'button');
        seat.setAttribute('aria-pressed', String(active));
        seat.removeAttribute('aria-current');
      } else {
        seat.removeAttribute('role'); seat.removeAttribute('aria-pressed');
        if (active) seat.setAttribute('aria-current', 'true'); else seat.removeAttribute('aria-current');
      }
    });
    inputs.replaceChildren();
    const names = [];
    seats.forEach(seat => {
      if (!selected.has(seat.dataset.seatId)) return;
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = 'seats[]'; input.value = seat.dataset.seatId;
      inputs.appendChild(input); names.push(seat.dataset.seatName);
    });
    document.getElementById('batchSeatCount').textContent = selected.size ? `Đang chọn ${selected.size} ghế` : 'Chọn ghế trên sơ đồ để chỉnh sửa.';
    document.getElementById('batchSeatNames').textContent = names.slice(0, 30).join(', ') + (names.length > 30 ? `… và ${names.length - 30} ghế khác` : '');
    save.disabled = !selected.size || (!batchForm.elements.BatchLoaiGhe.value && !batchForm.elements.BatchTrangThai.value);
    hint.textContent = mode.checked ? 'Bấm ghế để chọn/bỏ chọn, hoặc bấm chữ hàng để chọn cả hàng. Tối đa 500 ghế/lần.' : 'Bấm vào một ghế trên sơ đồ để mở bảng chỉnh sửa.';
  }
  function selectGroup(group) {
    if (group.every(seat => selected.has(seat.dataset.seatId))) group.forEach(seat => selected.delete(seat.dataset.seatId));
    else {
      const added = group.filter(seat => !selected.has(seat.dataset.seatId));
      if (selected.size + added.length > limit) { hint.textContent = 'Chỉ chọn tối đa 500 ghế/lần. Vui lòng chọn ít ghế hơn.'; return; }
      added.forEach(seat => selected.add(seat.dataset.seatId));
    }
    update();
  }
  mode.addEventListener('change', () => { selected.clear(); update(); });
  seats.forEach(seat => {
    seat.addEventListener('click', event => {
      if (!mode.checked) return;
      event.preventDefault(); selectGroup([seat]);
    });
    seat.addEventListener('keydown', event => {
      if (mode.checked && event.key === ' ') { event.preventDefault(); selectGroup([seat]); }
    });
  });
  rowButtons.forEach(button => button.addEventListener('click', () => selectGroup(seats.filter(seat => seat.dataset.seatRow === button.dataset.selectRow))));
  all.addEventListener('click', () => selectGroup(seats));
  clear.addEventListener('click', () => { selected.clear(); update(); });
  batchForm.addEventListener('change', update);
  update();
})();
