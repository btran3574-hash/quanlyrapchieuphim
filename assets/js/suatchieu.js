(() => {
  const form = document.getElementById('showScheduleForm');
  if (!form) return;
  const movie = form.elements.MaPhim;
  const day = document.getElementById('showDay');
  const start = document.getElementById('showStart');
  const end = document.getElementById('showEnd');
  const manual = document.getElementById('manualEnd');
  const summary = document.getElementById('showEndSummary');
  const durations = JSON.parse(document.getElementById('movieDurations').textContent);
  const pad = value => String(value).padStart(2, '0');
  function update() {
    end.readOnly = !manual.checked;
    end.required = manual.checked;
    end.setCustomValidity('');
    const duration = Number(durations[movie.value]);
    if (!day.value || !start.value || !duration) {
      if (!manual.checked) end.value = '';
      summary.textContent = 'Chọn phim, ngày chiếu và giờ bắt đầu để tính giờ kết thúc.';
      return;
    }
    const startAt = new Date(day.value + 'T' + start.value + ':00Z');
    if (Number.isNaN(startAt.getTime())) return;
    let endAt;
    if (manual.checked) {
      if (!end.value) { summary.textContent = 'Vui lòng chọn giờ kết thúc.'; return; }
      endAt = new Date(day.value + 'T' + end.value + ':00Z');
      if (endAt <= startAt) endAt.setUTCDate(endAt.getUTCDate() + 1);
      if (summary.dataset.originalStart.slice(0, 16) === day.value + ' ' + start.value && summary.dataset.originalEnd.slice(11, 16) === end.value) {
        endAt = new Date(summary.dataset.originalEnd.replace(' ', 'T') + 'Z');
      }
      if (endAt.getTime() - startAt.getTime() < duration * 60000) end.setCustomValidity('Khoảng thời gian ngắn hơn thời lượng phim.');
    } else {
      endAt = new Date(startAt.getTime() + duration * 60000);
      end.value = pad(endAt.getUTCHours()) + ':' + pad(endAt.getUTCMinutes());
    }
    summary.textContent = `Phim dài ${duration} phút · Kết thúc lúc ${pad(endAt.getUTCHours())}:${pad(endAt.getUTCMinutes())} ngày ${pad(endAt.getUTCDate())}/${pad(endAt.getUTCMonth() + 1)}/${endAt.getUTCFullYear()} (giờ Việt Nam).`;
  }
  [movie, day, start, end, manual].forEach(input => input.addEventListener('change', update));
  update();
})();
