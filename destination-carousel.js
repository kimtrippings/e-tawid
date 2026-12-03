(() => {
  const carousels = document.querySelectorAll('[data-destination-carousel]');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  carousels.forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('.destination-carousel-slide'));
    const dots = Array.from(carousel.querySelectorAll('.destination-carousel-dots button'));
    if (slides.length < 2) return;

    let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
    let timer = null;
    let isVisible = true;
    let isHovered = false;
    let hasFocus = false;

    const showSlide = (nextIndex) => {
      activeIndex = (nextIndex + slides.length) % slides.length;
      slides.forEach((slide, index) => {
        const active = index === activeIndex;
        slide.hidden = false;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      });
      dots.forEach((dot, index) => dot.setAttribute('aria-current', index === activeIndex ? 'true' : 'false'));
    };

    const stopTimer = () => {
      if (timer !== null) window.clearInterval(timer);
      timer = null;
    };

    const syncTimer = () => {
      stopTimer();
      if (reducedMotion.matches || !isVisible || isHovered || hasFocus || document.hidden) return;
      timer = window.setInterval(() => showSlide(activeIndex + 1), 5200);
    };

    carousel.querySelector('[data-carousel-previous]')?.addEventListener('click', () => {
      showSlide(activeIndex - 1);
      syncTimer();
    });
    carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => {
      showSlide(activeIndex + 1);
      syncTimer();
    });
    dots.forEach((dot, index) => dot.addEventListener('click', () => {
      showSlide(index);
      syncTimer();
    }));

    carousel.addEventListener('mouseenter', () => { isHovered = true; syncTimer(); });
    carousel.addEventListener('mouseleave', () => { isHovered = false; syncTimer(); });
    carousel.addEventListener('focusin', () => { hasFocus = true; syncTimer(); });
    carousel.addEventListener('focusout', (event) => {
      if (!carousel.contains(event.relatedTarget)) {
        hasFocus = false;
        syncTimer();
      }
    });
    document.addEventListener('visibilitychange', syncTimer);
    reducedMotion.addEventListener?.('change', syncTimer);

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(([entry]) => {
        isVisible = entry.isIntersecting;
        syncTimer();
      }, { threshold: 0.15 });
      observer.observe(carousel);
    }

    showSlide(activeIndex);
    syncTimer();
  });
})();
