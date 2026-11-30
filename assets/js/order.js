(() => {
  const form = document.getElementById('orderSelection');
  if (!form) return;
  form.addEventListener('input', () => {
    document.getElementById('orderDirty').hidden = false;
    const button = document.querySelector('#ticketPayment button');
    if (button) button.disabled = true;
  });
})();
