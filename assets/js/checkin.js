(() => {
  const start = document.getElementById('startScanner');
  const stop = document.getElementById('stopScanner');
  const video = document.getElementById('scannerVideo');
  const status = document.getElementById('scannerStatus');
  let stream, running = false, generation = 0;
  function closeCamera() {
    running = false; generation++;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null; video.srcObject = null; video.hidden = true;
    stop.hidden = true; start.disabled = false;
  }
  stop.addEventListener('click', closeCamera);
  window.addEventListener('pagehide', closeCamera);
  start.addEventListener('click', async () => {
    if (!window.isSecureContext || !navigator.mediaDevices || !window.BarcodeDetector) {
      status.textContent = 'Camera cần HTTPS hoặc localhost và trình duyệt hỗ trợ quét QR (Chrome/Edge). Bạn có thể nhập mã vé hoặc dùng máy quét USB.';
      return;
    }
    start.disabled = true;
    const current = ++generation;
    try {
      const detector = new BarcodeDetector({ formats: ['qr_code'] });
      const camera = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      if (current !== generation) { camera.getTracks().forEach(track => track.stop()); return; }
      stream = camera; video.srcObject = stream; video.hidden = false; stop.hidden = false;
      await video.play(); running = true; status.textContent = 'Đưa mã QR trên vé vào camera.';
      while (running && current === generation) {
        const codes = await detector.detect(video);
        if (codes.length) {
          const value = codes[0].rawValue.trim();
          if (/^RV-[a-f0-9]{32}$/.test(value)) {
            document.getElementById('ticketCode').value = value;
            closeCamera(); document.getElementById('checkinLookup').requestSubmit(); return;
          }
          status.textContent = 'Mã QR này không phải mã vé Rạp Việt.';
        }
        await new Promise(resolve => setTimeout(resolve, 200));
      }
    } catch (_) {
      closeCamera(); status.textContent = 'Không mở được camera. Kiểm tra quyền truy cập hoặc nhập mã vé để tiếp tục.';
    }
  });
})();
