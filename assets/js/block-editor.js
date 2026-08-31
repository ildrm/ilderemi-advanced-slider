(function (blocks, element, components, blockEditor, i18n, serverSideRender) {
  'use strict';
  const el = element.createElement;
  const { InspectorControls } = blockEditor;
  const { PanelBody, SelectControl, Placeholder } = components;
  const ServerSideRender = serverSideRender;
  const __ = i18n.__;
  const options = [{ label: __('Select a slider', 'ilderemi-advanced-slider'), value: 0 }].concat((window.IASBlockData?.sliders || []).map((item) => ({ label: item.title, value: item.id })));

  blocks.registerBlockType('ilderemi/advanced-slider', {
    apiVersion: 3,
    title: __('Advanced Slider', 'ilderemi-advanced-slider'),
    description: __('Render a reusable Ilderemi Advanced Slider.', 'ilderemi-advanced-slider'),
    icon: 'images-alt2',
    category: 'design',
    attributes: { sliderId: { type: 'integer', default: 0 } },
    edit: function (props) {
      const id = Number(props.attributes.sliderId || 0);
      const select = el(SelectControl, { label: __('Slider', 'ilderemi-advanced-slider'), value: id, options, onChange: (value) => props.setAttributes({ sliderId: Number(value) }) });
      return el(element.Fragment, {},
        el(InspectorControls, {}, el(PanelBody, { title: __('Slider', 'ilderemi-advanced-slider'), initialOpen: true }, select)),
        id ? el(ServerSideRender, { block: 'ilderemi/advanced-slider', attributes: { sliderId: id } }) : el(Placeholder, { icon: 'images-alt2', label: __('Advanced Slider', 'ilderemi-advanced-slider'), instructions: __('Choose a reusable slider.', 'ilderemi-advanced-slider') }, select)
      );
    },
    save: function () { return null; }
  });
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n, window.wp.serverSideRender);
