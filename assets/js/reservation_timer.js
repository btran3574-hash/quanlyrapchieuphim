(() => {
  const timer = document.getElementById('reservationCountdown');
  if (!timer) return;
  const began = Date.now();
  const available = Number(timer.dataset.expires) - Number(timer.dataset.now);
  function update() {
    const seconds = Math.max(0, Math.ceil((available - (Date.now() - began)) / 1000));
    timer.textContent = seconds ? `Thời gian giữ ghế còn ${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2,'0')}` : 'Đã hết thời gian giữ ghế. Vui lòng đặt lại vé.';
    if (!seconds) document.querySelectorAll('#ticketPayment button').forEach(button => { button.disabled = true; });
  }
  update(); setInterval(update, 1000);
})();
