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
