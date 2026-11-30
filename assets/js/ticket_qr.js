(() => {
  const element = document.getElementById('ticketQr');
  if (element && window.QRCode) new QRCode(element, {
    text: element.dataset.code, width: 192, height: 192,
    colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M
  });
})();
