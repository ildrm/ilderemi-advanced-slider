(() => {
  'use strict';
  const root = document.querySelector('[data-ias-admin]');
  if (!root) return;

  const slides = root.querySelector('[data-slides]');
  const template = document.getElementById('ias-slide-template');

  const renumber = () => {
    if (!slides) return;
    Array.from(slides.querySelectorAll('[data-slide-card]')).forEach((card, index) => {
      card.querySelector('[data-slide-number]').textContent = String(index + 1);
      card.querySelectorAll('[name]').forEach((field) => {
        field.name = field.name.replace(/ias\[slides\]\[[^\]]+\]/, `ias[slides][${index}]`);
      });
    });
  };

  const bindCard = (card) => {
    card.querySelector('[data-remove-slide]')?.addEventListener('click', () => { card.remove(); renumber(); });
    card.querySelector('[data-move-up]')?.addEventListener('click', () => { if (card.previousElementSibling) slides.insertBefore(card, card.previousElementSibling); renumber(); });
    card.querySelector('[data-move-down]')?.addEventListener('click', () => { if (card.nextElementSibling) slides.insertBefore(card.nextElementSibling, card); renumber(); });
    card.querySelector('[data-duplicate-slide]')?.addEventListener('click', () => {
      const clone = card.cloneNode(true);
      card.after(clone);
      bindCard(clone);
      renumber();
    });
    card.querySelector('[data-choose-image]')?.addEventListener('click', () => {
      const frame = wp.media({ title: IASAdmin.chooseImages, multiple: false, library: { type: 'image' } });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first()?.toJSON();
        if (attachment) card.querySelector('input[name$="[image_id]"]').value = attachment.id;
      });
      frame.open();
    });
  };

  slides?.querySelectorAll('[data-slide-card]').forEach(bindCard);
  root.querySelector('[data-add-slide]')?.addEventListener('click', () => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(slides.children.length));
    const card = wrapper.firstElementChild;
    slides.appendChild(card);
    bindCard(card);
    renumber();
  });

  root.querySelectorAll('[data-tab]').forEach((button) => button.addEventListener('click', () => {
    root.querySelectorAll('[data-tab]').forEach((el) => { el.classList.remove('is-active'); el.setAttribute('aria-selected', 'false'); });
    root.querySelectorAll('[data-panel]').forEach((el) => { el.classList.remove('is-active'); el.hidden = true; });
    button.classList.add('is-active');
    button.setAttribute('aria-selected', 'true');
    const panel = root.querySelector(`[data-panel="${button.dataset.tab}"]`);
    if (panel) { panel.classList.add('is-active'); panel.hidden = false; }
  }));

  const sourceSelect = root.querySelector('select[name="ias[source]"]');
  const updateSource = () => {
    root.querySelectorAll('[data-source-panel]').forEach((panel) => { panel.hidden = panel.dataset.sourcePanel !== sourceSelect.value; });
  };
  sourceSelect?.addEventListener('change', updateSource);
  updateSource();

  root.querySelector('[data-choose-gallery]')?.addEventListener('click', () => {
    const idsInput = root.querySelector('[data-gallery-ids]');
    const frame = wp.media({ title: IASAdmin.chooseImages, button: { text: IASAdmin.useImages }, multiple: true, library: { type: 'image' } });
    frame.on('select', () => {
      const ids = frame.state().get('selection').map((model) => model.id);
      idsInput.value = ids.join(',');
      const summary = root.querySelector('[data-gallery-summary]');
      if (summary) summary.textContent = `${ids.length} image${ids.length === 1 ? '' : 's'} selected`;
    });
    frame.open();
  });
})();
