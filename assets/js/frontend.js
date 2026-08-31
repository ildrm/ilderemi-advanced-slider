(() => {
  'use strict';

  const l10n = window.IASL10n || {};
  const instances = new Map();
  const syncGroups = new Map();

  class IASlider {
    constructor(root) {
      this.root = root;
      this.viewport = root.querySelector('.ias-viewport');
      this.track = root.querySelector('.ias-track');
      this.slides = Array.from(root.querySelectorAll('.ias-slide'));
      this.prevButton = root.querySelector('.ias-prev');
      this.nextButton = root.querySelector('.ias-next');
      this.pagination = root.querySelector('.ias-pagination');
      this.toggle = root.querySelector('.ias-autoplay-toggle');
      this.live = root.querySelector('.ias-live');
      this.config = this.parseConfig();
      this.index = Math.min(this.config.startAt || 0, Math.max(0, this.slides.length - 1));
      this.visible = 1;
      this.timer = null;
      this.pauseReasons = new Set();
      this.pointerStart = null;
      this.destroyed = false;
      this.reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      this.isRTL = getComputedStyle(root).direction === 'rtl';
      this.boundResize = () => this.layout();
      this.boundVisibility = () => this.onDocumentVisibility();
      this.init();
    }

    parseConfig() {
      try { return JSON.parse(this.root.dataset.iasSlider || '{}'); }
      catch (_) { return {}; }
    }

    init() {
      if (!this.track || !this.slides.length) return;
      this.root.classList.add('is-initialized');
      this.bind();
      this.layout();
      this.registerSync();
      this.setupObserver();
      this.startAutoplay();
      this.emit('slider:init');
      queueMicrotask(() => this.emit('slider:ready'));
    }

    bind() {
      this.prevButton?.addEventListener('click', () => this.previous(true));
      this.nextButton?.addEventListener('click', () => this.next(true));
      this.toggle?.addEventListener('click', () => this.toggleAutoplay());
      if (this.config.keyboard) this.root.addEventListener('keydown', (e) => this.onKeydown(e));
      if (this.config.mousewheel) this.root.addEventListener('wheel', (e) => this.onWheel(e), { passive: false });
      if (this.config.drag) this.bindPointer();
      if (this.config.pauseHover) {
        this.root.addEventListener('mouseenter', () => this.pause('hover'));
        this.root.addEventListener('mouseleave', () => this.resume('hover'));
      }
      if (this.config.pauseFocus) {
        this.root.addEventListener('focusin', () => this.pause('focus'));
        this.root.addEventListener('focusout', (e) => { if (!this.root.contains(e.relatedTarget)) this.resume('focus'); });
      }
      window.addEventListener('resize', this.boundResize, { passive: true });
      document.addEventListener('visibilitychange', this.boundVisibility);
    }

    bindPointer() {
      this.viewport.addEventListener('pointerdown', (e) => {
        if (e.button !== 0 || e.target.closest('a,button,input,select,textarea,video,iframe')) return;
        this.pointerStart = { x: e.clientX, y: e.clientY, id: e.pointerId };
        this.viewport.setPointerCapture?.(e.pointerId);
        this.pause('drag');
      });
      this.viewport.addEventListener('pointerup', (e) => {
        if (!this.pointerStart) return;
        const dx = e.clientX - this.pointerStart.x;
        const dy = e.clientY - this.pointerStart.y;
        const delta = this.config.direction === 'vertical' ? dy : dx;
        if (Math.abs(delta) > 42) {
          const previous = this.config.direction === 'horizontal' && this.isRTL ? delta < 0 : delta > 0;
          previous ? this.previous(true) : this.next(true);
        }
        this.pointerStart = null;
        this.resume('drag');
      });
      this.viewport.addEventListener('pointercancel', () => { this.pointerStart = null; this.resume('drag'); });
    }

    setupObserver() {
      if (!this.config.pauseViewport || !('IntersectionObserver' in window)) return;
      this.observer = new IntersectionObserver(([entry]) => {
        entry && entry.isIntersecting && entry.intersectionRatio >= 0.2 ? this.resume('viewport') : this.pause('viewport');
      }, { threshold: [0, 0.2, 0.75] });
      this.observer.observe(this.root);
    }

    registerSync() {
      const group = this.root.dataset.iasSync;
      if (!group) return;
      if (!syncGroups.has(group)) syncGroups.set(group, new Set());
      syncGroups.get(group).add(this);
    }

    sync(index) {
      const group = this.root.dataset.iasSync;
      if (!group || !syncGroups.has(group)) return;
      syncGroups.get(group).forEach((instance) => { if (instance !== this) instance.goTo(index, false, true); });
    }

    responsiveVisible() {
      if (this.config.effect === 'fade' || this.config.effect === 'scale') return 1;
      const width = this.root.getBoundingClientRect().width || window.innerWidth;
      if (width <= Number(this.config.breakpointMobile || 767)) return Number(this.config.slidesMobile || 1);
      if (width <= Number(this.config.breakpointTablet || 1024)) return Number(this.config.slidesTablet || 1);
      return Number(this.config.slidesDesktop || 1);
    }

    maxIndex() { return Math.max(0, this.slides.length - this.visible); }

    layout() {
      if (this.destroyed) return;
      this.visible = Math.min(this.slides.length, Math.max(1, this.responsiveVisible()));
      this.index = Math.min(this.index, this.maxIndex());
      this.root.style.setProperty('--ias-gap', `${Number(this.config.gap || 0)}px`);
      this.root.style.setProperty('--ias-visible', String(this.visible));
      if (this.config.direction === 'vertical' && !this.config.height && this.viewport.getBoundingClientRect().height < 100) {
        this.viewport.style.height = '520px';
      }
      this.renderPagination();
      this.applyTransform(false);
    }

    applyTransform(announce = true) {
      const vertical = this.config.direction === 'vertical';
      if (this.config.effect === 'fade' || this.config.effect === 'scale') {
        this.track.style.transform = 'none';
        this.slides.forEach((slide, i) => slide.classList.toggle('is-active', i === this.index));
      } else {
        const first = this.slides[0];
        const target = this.slides[this.index];
        const firstOffset = vertical ? first.offsetTop : first.offsetLeft;
        const targetOffset = vertical ? target.offsetTop : target.offsetLeft;
        const distance = -(targetOffset - firstOffset);
        this.track.style.transform = vertical ? `translate3d(0, ${distance}px, 0)` : `translate3d(${distance}px, 0, 0)`;
      }
      this.updateA11y();
      this.updateControls();
      this.updatePagination();
      this.pauseInactiveVideos();
      if (this.config.adaptiveHeight) this.setAdaptiveHeight();
      if (announce) this.announce();
    }

    setAdaptiveHeight() {
      requestAnimationFrame(() => {
        const visibleSlides = this.slides.slice(this.index, this.index + this.visible);
        const height = Math.max(...visibleSlides.map((slide) => slide.scrollHeight), 0);
        if (height) this.viewport.style.height = `${height}px`;
      });
    }

    updateA11y() {
      this.slides.forEach((slide, i) => {
        const visible = i >= this.index && i < this.index + this.visible;
        slide.setAttribute('aria-hidden', visible ? 'false' : 'true');
        slide.toggleAttribute('inert', !visible);
      });
    }

    updateControls() {
      const atStart = this.index <= 0;
      const atEnd = this.index >= this.maxIndex();
      if (this.prevButton) this.prevButton.disabled = !this.config.loop && atStart;
      if (this.nextButton) this.nextButton.disabled = !this.config.loop && atEnd;
    }

    renderPagination() {
      if (!this.pagination) return;
      this.pagination.innerHTML = '';
      const pages = this.maxIndex() + 1;
      if (pages <= 1) { this.pagination.hidden = true; return; }
      this.pagination.hidden = false;
      if (this.config.pagination === 'bullets') {
        for (let i = 0; i < pages; i += 1) {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'ias-bullet';
          button.setAttribute('aria-label', String((l10n.slideLabel || 'Slide %1$d of %2$d').replace('%1$d', i + 1).replace('%2$d', pages)));
          button.addEventListener('click', () => this.goTo(i, true));
          this.pagination.appendChild(button);
        }
      } else if (this.config.pagination === 'fraction') {
        this.pagination.innerHTML = '<span class="ias-current"></span><span aria-hidden="true"> / </span><span class="ias-total"></span>';
      } else if (this.config.pagination === 'progress') {
        this.pagination.innerHTML = '<span class="ias-progress-track"><span class="ias-progress-bar"></span></span>';
      }
    }

    updatePagination() {
      if (!this.pagination || this.pagination.hidden) return;
      const pages = this.maxIndex() + 1;
      if (this.config.pagination === 'bullets') {
        Array.from(this.pagination.children).forEach((bullet, i) => {
          bullet.classList.toggle('is-active', i === this.index);
          if (i === this.index) bullet.setAttribute('aria-current', 'true'); else bullet.removeAttribute('aria-current');
        });
      } else if (this.config.pagination === 'fraction') {
        const current = this.pagination.querySelector('.ias-current');
        const total = this.pagination.querySelector('.ias-total');
        if (current) current.textContent = String(this.index + 1);
        if (total) total.textContent = String(pages);
      } else if (this.config.pagination === 'progress') {
        const bar = this.pagination.querySelector('.ias-progress-bar');
        if (bar) bar.style.transform = `scaleX(${(this.index + 1) / pages})`;
      }
    }

    announce() {
      if (!this.live) return;
      const pages = this.maxIndex() + 1;
      this.live.textContent = String((l10n.slideLabel || 'Slide %1$d of %2$d').replace('%1$d', this.index + 1).replace('%2$d', pages));
    }

    next(user = false) {
      let next = this.index + 1;
      if (next > this.maxIndex()) next = this.config.loop ? 0 : this.maxIndex();
      this.goTo(next, user);
    }

    previous(user = false) {
      let next = this.index - 1;
      if (next < 0) next = this.config.loop ? this.maxIndex() : 0;
      this.goTo(next, user);
    }

    goTo(index, user = false, fromSync = false) {
      const target = Math.max(0, Math.min(Number(index) || 0, this.maxIndex()));
      if (target === this.index && !fromSync) return;
      this.emit('slider:transition-start', { from: this.index, to: target, user });
      this.index = target;
      this.applyTransform(true);
      if (!fromSync) this.sync(target);
      this.emit('slider:slide-change', { index: target, user });
      window.setTimeout(() => this.emit('slider:transition-end', { index: target }), this.reducedMotion ? 0 : 420);
    }

    onKeydown(e) {
      const tag = e.target?.tagName?.toLowerCase();
      if (['input', 'textarea', 'select'].includes(tag)) return;
      const horizontal = this.config.direction !== 'vertical';
      if (horizontal && e.key === 'ArrowLeft') { e.preventDefault(); this.isRTL ? this.next(true) : this.previous(true); }
      if (horizontal && e.key === 'ArrowRight') { e.preventDefault(); this.isRTL ? this.previous(true) : this.next(true); }
      if (!horizontal && e.key === 'ArrowUp') { e.preventDefault(); this.previous(true); }
      if (!horizontal && e.key === 'ArrowDown') { e.preventDefault(); this.next(true); }
      if (e.key === 'Home') { e.preventDefault(); this.goTo(0, true); }
      if (e.key === 'End') { e.preventDefault(); this.goTo(this.maxIndex(), true); }
    }

    onWheel(e) {
      const delta = this.config.direction === 'vertical' ? e.deltaY : (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY);
      if (Math.abs(delta) < 10) return;
      e.preventDefault();
      if (this.wheelLocked) return;
      this.wheelLocked = true;
      delta > 0 ? this.next(true) : this.previous(true);
      window.setTimeout(() => { this.wheelLocked = false; }, 350);
    }

    startAutoplay() {
      if (!this.config.autoplay || this.reducedMotion || this.slides.length <= 1) return;
      this.scheduleAutoplay();
    }

    scheduleAutoplay() {
      this.stopTimer();
      if (!this.config.autoplay || this.pauseReasons.size || this.destroyed) return;
      this.timer = window.setTimeout(() => { this.next(false); this.scheduleAutoplay(); }, Number(this.config.autoplayDelay || 5000));
    }

    stopTimer() { if (this.timer) { window.clearTimeout(this.timer); this.timer = null; } }
    pause(reason = 'manual') { this.pauseReasons.add(reason); this.stopTimer(); }
    resume(reason = 'manual') { this.pauseReasons.delete(reason); this.scheduleAutoplay(); }

    toggleAutoplay() {
      if (this.pauseReasons.has('manual')) {
        this.resume('manual');
        this.toggle?.setAttribute('aria-pressed', 'false');
        this.toggle?.setAttribute('aria-label', l10n.pause || 'Pause autoplay');
        if (this.toggle) this.toggle.innerHTML = '<span aria-hidden="true">❚❚</span>';
      } else {
        this.pause('manual');
        this.toggle?.setAttribute('aria-pressed', 'true');
        this.toggle?.setAttribute('aria-label', l10n.play || 'Start autoplay');
        if (this.toggle) this.toggle.innerHTML = '<span aria-hidden="true">▶</span>';
      }
    }

    onDocumentVisibility() { document.hidden ? this.pause('document') : this.resume('document'); }

    pauseInactiveVideos() {
      this.slides.forEach((slide, i) => {
        if (i >= this.index && i < this.index + this.visible) return;
        slide.querySelectorAll('video').forEach((video) => video.pause());
      });
    }

    emit(name, detail = {}) {
      this.root.dispatchEvent(new CustomEvent(name, { detail: { slider: this, ...detail }, bubbles: true }));
    }

    destroy() {
      this.destroyed = true;
      this.stopTimer();
      this.observer?.disconnect();
      window.removeEventListener('resize', this.boundResize);
      document.removeEventListener('visibilitychange', this.boundVisibility);
      const group = this.root.dataset.iasSync;
      if (group && syncGroups.has(group)) syncGroups.get(group).delete(this);
      instances.delete(this.root);
      this.emit('slider:destroy');
    }
  }

  function init(root = document) {
    root.querySelectorAll?.('[data-ias-slider]').forEach((el) => {
      if (!instances.has(el)) instances.set(el, new IASlider(el));
    });
  }

  window.IlderemiAdvancedSlider = {
    init,
    get: (el) => instances.get(typeof el === 'string' ? document.querySelector(el) : el),
    next: (el) => window.IlderemiAdvancedSlider.get(el)?.next(true),
    previous: (el) => window.IlderemiAdvancedSlider.get(el)?.previous(true),
    goTo: (el, index) => window.IlderemiAdvancedSlider.get(el)?.goTo(index, true),
    play: (el) => window.IlderemiAdvancedSlider.get(el)?.resume('manual'),
    pause: (el) => window.IlderemiAdvancedSlider.get(el)?.pause('manual'),
    destroy: (el) => window.IlderemiAdvancedSlider.get(el)?.destroy(),
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init()); else init();
  document.addEventListener('elementor/popup/show', () => init());
  window.addEventListener('elementor/frontend/init', () => {
    if (window.elementorFrontend?.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/global', ($scope) => init($scope?.[0] || document));
    }
  });
})();
