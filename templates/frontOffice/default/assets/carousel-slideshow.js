/*
 * The slideshow of the Carousel module: the slides scroll natively, this only adds the buttons.
 * It moves by itself when asked to (data-autoplay, in seconds), never for a visitor who asked
 * their system for less motion, and stops for good as soon as the visitor takes over.
 */
(() => {
  if (customElements.get('carousel-slideshow')) {
    return;
  }

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  customElements.define('carousel-slideshow', class extends HTMLElement {
    connectedCallback() {
      this.track = this.querySelector('[data-carousel-track]');
      this.slides = [...this.querySelectorAll('[data-carousel-slide]')];
      this.controls = this.querySelector('[data-carousel-controls]');

      if (!this.track || !this.controls) {
        return;
      }

      this.picks = [...this.querySelectorAll('[data-carousel-pick]')];
      this.toggle = this.querySelector('[data-carousel-toggle]');
      this.status = this.querySelector('[data-carousel-status]');
      this.current = 0;
      this.abort = new AbortController();

      const on = (target, type, listener) => target.addEventListener(type, listener, { signal: this.abort.signal });

      on(this.querySelector('[data-carousel-previous]'), 'click', () => this.choose(this.current - 1));
      on(this.querySelector('[data-carousel-next]'), 'click', () => this.choose(this.current + 1));
      this.picks.forEach((pick, index) => on(pick, 'click', () => this.choose(index)));

      this.observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => this.show(this.slides.indexOf(entry.target)));
      }, { root: this.track, threshold: 0.6 });
      this.slides.forEach((slide) => this.observer.observe(slide));

      this.controls.hidden = false;

      if (this.toggle) {
        on(this.toggle, 'click', () => (this.playing ? this.stop() : this.start()));
        on(this, 'pointerenter', () => { this.held = true; });
        on(this, 'pointerleave', () => { this.held = false; });
        on(this.track, 'focusin', () => this.stop());
        on(this.track, 'pointerdown', () => this.stop());

        if (reducedMotion.matches) {
          this.stop();
        } else {
          this.start();
        }
      }
    }

    disconnectedCallback() {
      clearInterval(this.timer);
      this.observer?.disconnect();
      this.abort?.abort();
    }

    /** The visitor picks a slide: the slideshow stops moving by itself and says where it is. */
    choose(index) {
      this.stop();
      this.goTo(index);
      this.status.textContent = this.slides[this.current].getAttribute('aria-label');
    }

    goTo(index) {
      const target = (index + this.slides.length) % this.slides.length;

      this.show(target);
      this.track.scrollTo({ left: this.slides[target].offsetLeft, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    }

    show(index) {
      this.current = index;
      this.picks.forEach((pick, position) => {
        if (position === index) {
          pick.setAttribute('aria-current', 'true');
        } else {
          pick.removeAttribute('aria-current');
        }
      });
    }

    start() {
      this.setPlaying(true);
      this.timer = setInterval(() => {
        if (!this.held && !document.hidden) {
          this.goTo(this.current + 1);
        }
      }, Number(this.dataset.autoplay) * 1000);
    }

    stop() {
      this.setPlaying(false);
    }

    setPlaying(playing) {
      clearInterval(this.timer);
      this.playing = playing;

      if (this.toggle) {
        this.toggleAttribute('data-stopped', !playing);
        this.toggle.setAttribute('aria-label', playing ? this.toggle.dataset.labelStop : this.toggle.dataset.labelStart);
      }
    }
  });
})();
