(() => {
  function filter() {
    const params = new URLSearchParams(location.search);
    for (const [key, value] of [['q',document.getElementById('movieSearch').value.trim()], ['theloai',document.getElementById('genreFilter').value]]) {
      if (value) params.set(key, value); else params.delete(key);
    }
    params.delete('all');
    params.delete('page');
    params.delete('phim');
    location.search = params.toString();
  }
  document.getElementById('genreFilter').addEventListener('change', filter);
  document.getElementById('movieSearch').addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); filter(); } });
})();
// Hero carousel auto-slide
(function(){
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('#heroDots span');
  let current = 0;
  if (!slides.length) return;
  function show(i) {
    slides.forEach((s,k)=>s.classList.toggle('active',k===i));
    dots.forEach((d,k)=>d.classList.toggle('active',k===i));
    current = i;
  }
  dots.forEach(d => d.addEventListener('click', () => show(parseInt(d.dataset.index))));
  setInterval(()=>show((current+1)%slides.length), 5000);
})();
