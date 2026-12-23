(() => {
  const menuButton = document.querySelector('.menu-toggle');
  const menu = document.querySelector('.main-nav');
  if (menuButton && menu) {
    menuButton.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      menuButton.setAttribute('aria-expanded', String(open));
    });
  }

  const slider = document.querySelector('[data-slider]');
  if (!slider) return;

  const slides = Array.from(document.querySelectorAll('#slideData [data-year]'), el => ({
    year: el.dataset.year,
    name: el.dataset.name,
    urls: [el.dataset.photo, el.dataset.photoAlt].filter(Boolean)
  }));
  if (!slides.length) return;

  const image = document.getElementById('slideImage');
  const placeholder = document.getElementById('slidePlaceholder');
  const loading = document.getElementById('slideLoading');
  const title = document.getElementById('slideTitle');
  const year = document.getElementById('slideKicker');
  const indexText = document.getElementById('slideIndex');
  const progress = document.getElementById('slideProgress');
  const cache = new Map();
  let current = 0;
  let initialized = false;
  let active = false;
  let paused = false;
  let requestId = 0;
  let timer = null;

  function load(index) {
    if (cache.has(index)) return cache.get(index);
    const pending = new Promise(resolve => {
      let source = 0;
      function tryPhoto() {
        if (source >= slides[index].urls.length) { resolve(null); return; }
        const photo = new Image();
        photo.decoding = 'async';
        let done = false;
        const timeout = setTimeout(() => finish(false), 3500);
        function finish(ok) {
          if (done) return;
          done = true;
          clearTimeout(timeout);
          photo.onload = null;
          photo.onerror = null;
          if (!ok) { source++; tryPhoto(); return; }
          if (typeof photo.decode === 'function') {
            photo.decode().catch(() => {}).then(() => resolve(photo.src));
          } else resolve(photo.src);
        }
        photo.onload = () => finish(photo.naturalWidth > 0);
        photo.onerror = () => finish(false);
        photo.src = slides[index].urls[source];
      }
      tryPhoto();
    });
    cache.set(index, pending);
    return pending;
  }

  function schedule() {
    clearTimeout(timer);
    if (initialized && active && !paused && !document.hidden) {
      timer = setTimeout(() => change(current + 1, 1), 4200);
    }
  }

  function display(index, url) {
    image.src = url;
    image.alt = `${slides[index].name} — The International ${slides[index].year}`;
    placeholder.classList.add('is-hidden');
    initialized = true;
    current = index;
    title.textContent = slides[index].name;
    year.textContent = `THE INTERNATIONAL / ${slides[index].year}`;
    indexText.textContent = String(index + 1).padStart(2, '0');
    progress.style.width = `${(index + 1) / slides.length * 100}%`;
    loading.textContent = '';
    schedule();

    // Only one next image is cached. No hidden animation or heavy background effect.
    if (active && !document.hidden) {
      setTimeout(() => { if (active && !document.hidden) load((index + 1) % slides.length); }, 450);
    }
  }

  async function change(start, step) {
    if (!active) return;
    const id = ++requestId;
    clearTimeout(timer);
    for (let offset = 0; offset < slides.length; offset++) {
      const index = (start + offset * step + slides.length * 2) % slides.length;
      const url = await load(index);
      if (id !== requestId || !active) return;
      if (url) { display(index, url); return; }
    }
    if (!initialized) placeholder.textContent = 'Не удалось загрузить фотографии турнира';
    loading.textContent = '';
    schedule();
  }

  document.getElementById('slidePrev').addEventListener('click', () => change(current - 1, -1));
  document.getElementById('slideNext').addEventListener('click', () => change(current + 1, 1));
  slider.addEventListener('mouseenter', () => { paused = true; schedule(); });
  slider.addEventListener('mouseleave', () => { paused = false; schedule(); });
  slider.addEventListener('focusin', () => { paused = true; schedule(); });
  slider.addEventListener('focusout', () => { paused = false; schedule(); });
  document.addEventListener('visibilitychange', schedule);

  // Load external tournament photos only when a user scrolls to the slideshow.
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      active = entries[0].isIntersecting;
      if (active) {
        if (!initialized) change(0, 1);
        else schedule();
      } else {
        clearTimeout(timer);
      }
    }, { rootMargin: '100px 0px', threshold: 0.01 });
    observer.observe(slider);
  } else {
    active = true;
    change(0, 1);
  }
})();
