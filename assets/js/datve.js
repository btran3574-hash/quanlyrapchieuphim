(() => {
  const seats = Array.from(document.querySelectorAll('input[name="MaGhe"][form="bookingForm"]'));
  const summary = document.getElementById('bookingSeatSummary');
  function update() {
    let selected;
    seats.forEach(input => {
      const active = input.checked && !input.disabled;
      input.closest('.seat').classList.toggle('selected', active);
      if (active) selected = input;
    });
    summary.textContent = selected ? `Ghế đang chọn: ${selected.dataset.seatName}` : 'Chưa chọn ghế. Bấm vào một ghế còn trống trên sơ đồ.';
  }
  seats.forEach(input => input.addEventListener('change', update));
  document.getElementById('bookingForm').addEventListener('reset', () => setTimeout(update, 0));
  update();
})();

(() => {
  const form = document.getElementById('bookingForm');
  const search = document.getElementById('customerSearch');
  if (!search) return;
  const customerId = document.getElementById('customerId');
  const results = document.getElementById('customerResults');
  const status = document.getElementById('customerSearchStatus');
  const account = document.getElementById('accountBuyer');
  const counter = document.getElementById('counterBuyer');
  const self = document.getElementById('selfBuyer');
  let timer;
  let controller;
  let sequence = 0;
  search.setAttribute('aria-controls', 'customerResults');
  function clearResults() {
    results.replaceChildren(); results.hidden = true;
    search.setAttribute('aria-expanded', 'false');
  }
  function validate() {
    search.setCustomValidity(form.elements.LoaiKhachHang.value === 'account' && !customerId.value ? 'Vui lòng tìm và chọn tài khoản khách hàng trong kết quả.' : '');
  }
  function changeMode() {
    sequence++; clearTimeout(timer); controller?.abort(); clearResults();
    const type = form.elements.LoaiKhachHang.value;
    account.hidden = type !== 'account'; counter.hidden = type !== 'counter';
    if (self) self.hidden = type !== 'self';
    search.disabled = type !== 'account'; search.required = type === 'account';
    counter.querySelectorAll('input').forEach(input => { input.disabled = type !== 'counter'; });
    if (type === 'account') status.textContent = customerId.value ? 'Đã chọn tài khoản khách hàng.' : 'Nhập tên hoặc email rồi bấm chọn tài khoản trong kết quả.';
    validate();
  }
  form.querySelectorAll('input[name="LoaiKhachHang"]').forEach(input => input.addEventListener('change', changeMode));
  search.addEventListener('input', () => {
    customerId.value = ''; sequence++; clearTimeout(timer); controller?.abort(); clearResults(); validate();
    const q = search.value.trim();
    if (q.length < 2) { status.textContent = 'Nhập ít nhất 2 ký tự tên hoặc email.'; return; }
    status.textContent = 'Đang tìm khách hàng…';
    const current = sequence;
    timer = setTimeout(async () => {
      controller = new AbortController();
      try {
        const response = await fetch('timkhachhang.php?q=' + encodeURIComponent(q), {credentials:'same-origin', signal:controller.signal});
        if (!response.ok) throw new Error('search');
        const data = await response.json();
        if (current !== sequence || form.elements.LoaiKhachHang.value !== 'account') return;
        clearResults();
        data.customers.forEach(customer => {
          const item = document.createElement('li');
          const button = document.createElement('button');
          button.type = 'button';
          button.textContent = customer.TenDangNhap + ' · ' + customer.Email;
          button.addEventListener('click', () => {
            customerId.value = String(customer.MaTaiKhoan);
            search.value = customer.TenDangNhap + ' · ' + customer.Email;
            status.textContent = 'Đã chọn: ' + customer.TenDangNhap;
            clearResults(); validate();
          });
          item.appendChild(button); results.appendChild(item);
        });
        results.hidden = !data.customers.length;
        search.setAttribute('aria-expanded', String(!results.hidden));
        status.textContent = data.customers.length ? 'Bấm chọn tài khoản trong kết quả (tối đa 10). Nhập cụ thể hơn nếu chưa thấy khách.' : 'Không tìm thấy tài khoản đang hoạt động. Thử tên/email khác hoặc chọn Khách mua tại quầy.';
      } catch (error) {
        if (error.name !== 'AbortError' && current === sequence) status.textContent = 'Chưa tìm được khách hàng. Vui lòng thử lại.';
      }
    }, 250);
  });
  search.addEventListener('keydown', event => {
    if (event.key === 'Enter') { event.preventDefault(); results.querySelector('button')?.focus(); }
    if (event.key === 'Escape') clearResults();
  });
  form.addEventListener('reset', () => setTimeout(() => { customerId.value = ''; changeMode(); }, 0));
  changeMode();
})();
