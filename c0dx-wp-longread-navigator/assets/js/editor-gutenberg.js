(function (wp) {
  'use strict';

  if (!wp || !wp.hooks || !wp.compose || !wp.element || !wp.components) {
    return;
  }

  var addFilter = wp.hooks.addFilter;
  var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
  var Fragment = wp.element.Fragment;
  var createElement = wp.element.createElement;
  var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
  var PanelBody = wp.components.PanelBody;
  var ToggleControl = wp.components.ToggleControl;
  var TextControl = wp.components.TextControl;
  var SelectControl = wp.components.SelectControl;
  var __ = wp.i18n && wp.i18n.__ ? wp.i18n.__ : function (text) { return text; };
  var pointClass = (window.c0dxWlnEditor && window.c0dxWlnEditor.pointClass) || 'c0dx-wln-point';
  var enableLevels = !!(window.c0dxWlnEditor && window.c0dxWlnEditor.enableLevels);

  if (!InspectorControls) {
    return;
  }

  function transliterate(text) {
    var map = {
      'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'e','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'h','ц':'c','ч':'ch','ш':'sh','щ':'sch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'
    };
    return String(text || '').replace(/[А-Яа-яЁё]/g, function (ch) {
      return map[ch.toLowerCase()] || '';
    });
  }

  function slugify(text) {
    var slug = transliterate(text).toLowerCase().replace(/<[^>]*>/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    return slug || 'section';
  }

  function addAttributes(settings, name) {
    if (name !== 'core/heading') {
      return settings;
    }
    settings.attributes = settings.attributes || {};
    settings.attributes.c0dxWlnEnabled = { type: 'boolean', default: false };
    settings.attributes.c0dxWlnTitle = { type: 'string', default: '' };
    settings.attributes.c0dxWlnLevel = { type: 'string', default: '1' };
    return settings;
  }

  addFilter('blocks.registerBlockType', 'c0dx-wln/add-heading-attributes', addAttributes);

  var withControls = createHigherOrderComponent(function (BlockEdit) {
    return function (props) {
      if (props.name !== 'core/heading') {
        return createElement(BlockEdit, props);
      }

      var attrs = props.attributes;
      var setAttributes = props.setAttributes;
      var contentText = attrs.content || '';

      function enableChanged(value) {
        var update = { c0dxWlnEnabled: value };
        if (value && !attrs.anchor) {
          update.anchor = slugify(contentText);
        }
        setAttributes(update);
      }

      var controls = [
        createElement(ToggleControl, {
          key: 'enabled',
          label: __('Add this heading to longread navigation', 'c0dx-wp-longread-navigator'),
          checked: !!attrs.c0dxWlnEnabled,
          onChange: enableChanged
        })
      ];

      if (attrs.c0dxWlnEnabled) {
        controls.push(createElement(TextControl, {
          key: 'anchor',
          label: __('Anchor ID', 'c0dx-wp-longread-navigator'),
          value: attrs.anchor || '',
          help: __('Latin letters, numbers and hyphens are recommended.', 'c0dx-wp-longread-navigator'),
          onChange: function (value) { setAttributes({ anchor: slugify(value) }); }
        }));
        controls.push(createElement(TextControl, {
          key: 'title',
          label: __('Short title in navigation', 'c0dx-wp-longread-navigator'),
          value: attrs.c0dxWlnTitle || '',
          onChange: function (value) { setAttributes({ c0dxWlnTitle: value }); }
        }));
        if (enableLevels) {
          controls.push(createElement(SelectControl, {
            key: 'level',
            label: __('Navigation level', 'c0dx-wp-longread-navigator'),
            value: attrs.c0dxWlnLevel || '1',
            options: [
              { label: '1', value: '1' },
              { label: '2', value: '2' },
              { label: '3', value: '3' },
              { label: '4', value: '4' },
              { label: '5', value: '5' },
              { label: '6', value: '6' }
            ],
            onChange: function (value) { setAttributes({ c0dxWlnLevel: value }); }
          }));
        }
      }

      return createElement(Fragment, {},
        createElement(BlockEdit, props),
        createElement(InspectorControls, {},
          createElement(PanelBody, {
            title: __('Longread navigation', 'c0dx-wp-longread-navigator'),
            initialOpen: false
          }, controls)
        )
      );
    };
  }, 'withC0dxWlnControls');

  addFilter('editor.BlockEdit', 'c0dx-wln/heading-controls', withControls);

  function addSaveProps(extraProps, blockType, attributes) {
    if (blockType.name !== 'core/heading' || !attributes.c0dxWlnEnabled) {
      return extraProps;
    }
    var className = extraProps.className || '';
    if (className.indexOf(pointClass) === -1) {
      className = (className + ' ' + pointClass).trim();
    }
    extraProps.className = className;
    if (attributes.anchor) {
      extraProps.id = attributes.anchor;
    }
    if (attributes.c0dxWlnTitle) {
      extraProps['data-nav-title'] = attributes.c0dxWlnTitle;
    }
    if (attributes.c0dxWlnLevel && attributes.c0dxWlnLevel !== '1') {
      extraProps['data-nav-level'] = attributes.c0dxWlnLevel;
    }
    return extraProps;
  }

  addFilter('blocks.getSaveContent.extraProps', 'c0dx-wln/save-heading-props', addSaveProps);
})(window.wp);
