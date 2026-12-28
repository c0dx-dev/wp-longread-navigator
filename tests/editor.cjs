'use strict';
// Synthetic Gutenberg filter checks, not a practical block editor test.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../c0dx-wp-longread-navigator/assets/js/editor-gutenberg.js'), 'utf8');
function save(enableLevels, attrs) {
  const filters = {};
  const wp = { hooks: { addFilter: (name, ns, fn) => { filters[name] = fn; } },
    compose: { createHigherOrderComponent: fn => fn }, element: {}, components: {}, blockEditor: { InspectorControls: {} } };
  vm.runInNewContext(source, { window: { wp, c0dxWlnEditor: { enableLevels } } });
  return filters['blocks.getSaveContent.extraProps']({}, { name: 'core/heading' }, attrs);
}
const attrs = { c0dxWlnEnabled: true, c0dxWlnTitle: 'Title', c0dxWlnLevel: '3', anchor: 'AbC' };
assert.deepEqual(save(true, attrs), save(false, attrs));
assert.equal(save(false, attrs)['data-nav-level'], '3');
assert.equal(save(false, attrs).id, 'AbC');
assert.equal(save(true, { ...attrs, c0dxWlnLevel: '1' })['data-nav-level'], undefined);
console.log('OK Gutenberg save props stable across display setting');
const tinySource = fs.readFileSync(require('node:path').join(__dirname, '../c0dx-wp-longread-navigator/assets/js/tinymce-plugin.js'), 'utf8');
let button, dialog;
const attributes = { id: 'AbC-%', class: '', 'data-nav-title': '' };
const heading = { nodeName: 'H2', textContent: 'Repeat', getAttribute: name => attributes[name] || '',
  setAttribute: (name, value) => { attributes[name] = value; }, removeAttribute: name => { delete attributes[name]; } };
const editor = { settings: {}, selection: { getNode: () => heading, getContent: () => 'Repeat' },
  addButton: (name, config) => { button = config; }, windowManager: { open: config => { dialog = config; } }, nodeChanged: () => {} };
vm.runInNewContext(tinySource, { tinymce: { PluginManager: { add: (name, register) => register(editor) } } });
button.onclick();
assert.equal(dialog.body[0].value, 'AbC-%');
dialog.onsubmit({ data: { id: 'AbC-%', level: '2' } });
assert.equal(attributes.id, 'AbC-%');
dialog.onsubmit({ data: { id: '', level: '2' } });
assert.equal(attributes.id, undefined);
console.log('OK TinyMCE preserves entered ID and leaves empty ID for frontend generation');
