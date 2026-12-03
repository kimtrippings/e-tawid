(() => {
  const hero = document.querySelector('.hero-image');
  if (!hero) return;

  const photos = [
    'assets/spot.jpg',
    'assets/bg.jpeg',
    'assets/bg4.jpg'
  ];
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  Promise.all(photos.map((src) => new Promise((resolve) => {
    const image = new Image();
    image.onload = () => resolve(src);
    image.onerror = () => resolve(null);
    image.src = src;
  }))).then((loadedPhotos) => {
    const availablePhotos = loadedPhotos.filter(Boolean);
    if (!availablePhotos.length) return;

    const slides = availablePhotos.map((src, index) => {
      const slide = document.createElement('span');
      slide.className = 'hero-background-slide';
      slide.setAttribute('aria-hidden', 'true');
      slide.style.backgroundImage = `linear-gradient(90deg, rgba(5,27,66,.58), rgba(7,51,103,.2) 72%), url("${src}")`;
      if (index === 0) slide.classList.add('is-active');
      hero.appendChild(slide);
      return slide;
    });

    let activeIndex = 0;
    const dots = [...document.querySelectorAll('[data-hero-slide]')];
    const showSlide = (index) => {
      slides[activeIndex]?.classList.remove('is-active');
      activeIndex = (index + slides.length) % slides.length;
      slides[activeIndex].classList.add('is-active');
      dots.forEach((dot, dotIndex) => {
        dot.classList.toggle('is-active', dotIndex === activeIndex);
        dot.setAttribute('aria-pressed', dotIndex === activeIndex ? 'true' : 'false');
      });
    };
    dots.forEach((dot) => dot.addEventListener('click', () => showSlide(Number(dot.dataset.heroSlide) || 0)));
    if (!reducedMotion && slides.length > 1) window.setInterval(() => showSlide(activeIndex + 1), 6000);
  });
})();
