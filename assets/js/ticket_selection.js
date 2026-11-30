(() => {
  const form = document.getElementById('ticketDeleteSelection');
  if (!form) return;
  const boxes = [...document.querySelectorAll('.ticket-delete-checkbox')];
  const all = document.getElementById('selectAllTickets');
  const button = document.getElementById('deleteSelectedTickets');
  const count = document.getElementById('selectedTicketCount');
  function update() {
    const selected = boxes.filter(box => box.checked).length;
    count.textContent = `Đã chọn ${selected} vé trên trang này`;
    button.disabled = selected === 0;
    all.checked = selected > 0 && selected === boxes.length;
    all.indeterminate = selected > 0 && selected < boxes.length;
  }
  boxes.forEach(box => box.addEventListener('change', update));
  all.addEventListener('change', () => { boxes.forEach(box => { box.checked = all.checked; }); update(); });
  update();
})();
