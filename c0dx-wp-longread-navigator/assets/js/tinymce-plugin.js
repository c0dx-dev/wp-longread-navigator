(function () {
  'use strict';

  if (typeof tinymce === 'undefined') {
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

  function hasClass(value, cls) {
    return (' ' + (value || '') + ' ').indexOf(' ' + cls + ' ') !== -1;
  }

  tinymce.PluginManager.add('c0dx_wln_tinymce', function (editor) {
    var i18n = editor.settings.c0dx_wln_i18n || {};
    function translate(key, fallback) {
      return i18n[key] || fallback;
    }

    editor.addButton('c0dx_wln_point', {
      text: translate('buttonText', 'Nav point'),
      tooltip: translate('buttonTooltip', 'Add to longread navigation'),
      icon: false,
      onclick: function () {
        var node = editor.selection.getNode();
        var selectedText = editor.selection.getContent({ format: 'text' }) || (node ? node.textContent : '');
        var existingId = node && node.getAttribute ? (node.getAttribute('id') || '') : '';
        var existingTitle = node && node.getAttribute ? (node.getAttribute('data-nav-title') || '') : '';
        var existingLevel = node && node.getAttribute ? (node.getAttribute('data-nav-level') || '1') : '1';

        editor.windowManager.open({
          title: translate('dialogTitle', 'Longread navigation point'),
          body: [
            { type: 'textbox', name: 'id', label: translate('anchorId', 'Anchor ID'), value: existingId || slugify(selectedText) },
            { type: 'textbox', name: 'title', label: translate('shortTitle', 'Short title'), value: existingTitle },
            { type: 'listbox', name: 'level', label: translate('level', 'Level'), value: existingLevel, values: [
              { text: '1', value: '1' },
              { text: '2', value: '2' },
              { text: '3', value: '3' },
              { text: '4', value: '4' },
              { text: '5', value: '5' },
              { text: '6', value: '6' }
            ] }
          ],
          onsubmit: function (e) {
            var data = e.data || {};
            var id = slugify(data.id || selectedText);
            var title = data.title || '';
            var level = data.level || '1';
            var tag = node && node.nodeName ? node.nodeName.toLowerCase() : '';
            var blockTags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'section'];

            if (node && node.setAttribute && blockTags.indexOf(tag) !== -1) {
              var cls = node.getAttribute('class') || '';
              if (!hasClass(cls, 'c0dx-wln-point')) {
                node.setAttribute('class', (cls + ' c0dx-wln-point').trim());
              }
              node.setAttribute('id', id);
              if (title) {
                node.setAttribute('data-nav-title', title);
              } else {
                node.removeAttribute('data-nav-title');
              }
              node.setAttribute('data-nav-level', level);
              editor.nodeChanged();
            } else {
              var html = editor.selection.getContent() || selectedText || translate('fallbackText', 'Navigation point');
              var attrs = ' id="' + editor.dom.encode(id) + '" class="c0dx-wln-point"';
              if (title) {
                attrs += ' data-nav-title="' + editor.dom.encode(title) + '"';
              }
              attrs += ' data-nav-level="' + editor.dom.encode(level) + '"';
              editor.selection.setContent('<h2' + attrs + '>' + html + '</h2>');
            }
          }
        });
      }
    });
  });
})();
