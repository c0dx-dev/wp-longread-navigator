(function () {
  'use strict';

  var cfg = window.c0dxWlnConfig || {};
  var pointClass = cfg.pointClass || 'c0dx-wln-point';
  var navs = [];
  var points = [];
  var ticking = false;
  var lastActiveId = '';

  function transliterate(text) {
    var map = {
      'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'e','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'h','ц':'c','ч':'ch','ш':'sh','щ':'sch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'
    };
    return String(text || '').replace(/[А-Яа-яЁё]/g, function (ch) {
      return map[ch.toLowerCase()] || '';
    });
  }

  function slugify(text, fallback) {
    var out = transliterate(text).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    return out || fallback || 'section';
  }

  function getOffset() {
    var mobile = window.matchMedia && window.matchMedia('(max-width: 991px)').matches;
    var offset = mobile ? parseInt(cfg.mobileScrollOffset || 80, 10) : parseInt(cfg.scrollOffset || 120, 10);
    if (cfg.includeAdminBar) {
      var bar = document.getElementById('wpadminbar');
      if (bar) {
        offset += bar.offsetHeight || 0;
      }
    }
    return offset;
  }

  function textContent(node) {
    return (node.getAttribute('data-nav-title') || node.textContent || '').replace(/\s+/g, ' ').trim();
  }

  function truncate(text) {
    var max = parseInt(cfg.maxTitleLength || 70, 10);
    if (!cfg.truncateItems || !max || text.length <= max) {
      return text;
    }
    return text.slice(0, Math.max(1, max - 1)) + '…';
  }

  function collectPoints() {
    var nodes = Array.prototype.slice.call(document.querySelectorAll('.' + pointClass));
    var used = {};
    points = nodes.reduce(function (result, node, index) {
      var title = textContent(node) || ((cfg.sectionLabel || 'Section') + ' ' + (index + 1));
      if (!node.id) {
        var base = 'c0dx-wln-' + slugify(title, 'section-' + (index + 1));
        var id = base;
        var suffix = 2;
        while (document.getElementById(id) || used[id]) {
          id = base + '-' + suffix;
          suffix += 1;
        }
        node.id = id;
      } else if (used[node.id]) {
        return result;
      }

      used[node.id] = true;
      result.push({
        id: node.id,
        title: title,
        level: cfg.enableLevels ? Math.max(1, Math.min(6, parseInt(node.getAttribute('data-nav-level') || '1', 10))) : 1,
        node: node
      });
      return result;
    }, []);
  }

  function buildList(nav) {
    var list = nav.querySelector('[data-c0dx-wln-list]');
    if (!list) {
      return;
    }
    list.innerHTML = '';
    points.forEach(function (point) {
      var li = document.createElement('li');
      li.className = 'c0dx-wln-nav__item c0dx-wln-nav__item--level-' + point.level;
      li.setAttribute('data-c0dx-wln-target', point.id);

      var a = document.createElement('a');
      a.className = 'c0dx-wln-nav__link';
      a.href = '#' + point.id;
      a.title = point.title;
      a.textContent = truncate(point.title);

      li.appendChild(a);
      list.appendChild(li);
    });
  }

  function populateNavs() {
    navs = Array.prototype.slice.call(document.querySelectorAll('[data-c0dx-wln-nav]'));
    if (!navs.length || !points.length) {
      navs.forEach(function (nav) { nav.style.display = 'none'; });
      return;
    }
    navs.forEach(function (nav) {
      nav.style.display = '';
      buildList(nav);
    });
  }

  function scrollToTarget(id, pushHash) {
    var target = document.getElementById(id);
    if (!target) {
      return;
    }
    var top = target.getBoundingClientRect().top + window.pageYOffset - getOffset();
    try {
      window.scrollTo({ top: top, behavior: cfg.smoothScroll ? 'smooth' : 'auto' });
    } catch (e) {
      window.scrollTo(0, top);
    }
    if (pushHash && window.history && window.history.pushState) {
      window.history.pushState(null, '', '#' + id);
    }
  }

  function bindNavs() {
    document.addEventListener('click', function (event) {
      var toggle = event.target.closest ? event.target.closest('.c0dx-wln-nav__toggle') : null;
      if (toggle) {
        var nav = toggle.closest('[data-c0dx-wln-nav]');
        if (nav) {
          var open = !nav.classList.contains('is-open');
          nav.classList.toggle('is-open', open);
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        return;
      }

      var link = event.target.closest ? event.target.closest('.c0dx-wln-nav__link') : null;
      if (!link || !link.hash) {
        return;
      }
      var id = decodeURIComponent(link.hash.slice(1));
      if (!document.getElementById(id)) {
        return;
      }
      event.preventDefault();
      scrollToTarget(id, !!cfg.updateHashClick);
      setActive(id);
      if (cfg.closeMobileClick) {
        navs.forEach(function (nav) {
          if (nav.getAttribute('data-c0dx-wln-context') === 'mobile') {
            nav.classList.remove('is-open');
            var btn = nav.querySelector('.c0dx-wln-nav__toggle');
            if (btn) {
              btn.setAttribute('aria-expanded', 'false');
            }
          }
        });
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') {
        return;
      }
      navs.forEach(function (nav) {
        nav.classList.remove('is-open');
        var btn = nav.querySelector('.c0dx-wln-nav__toggle');
        if (btn) {
          btn.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  function setActive(id) {
    if (!id || id === lastActiveId) {
      return;
    }
    lastActiveId = id;
    navs.forEach(function (nav) {
      Array.prototype.forEach.call(nav.querySelectorAll('.c0dx-wln-nav__item'), function (item) {
        var isActive = item.getAttribute('data-c0dx-wln-target') === id;
        var link = item.querySelector('.c0dx-wln-nav__link');
        item.classList.toggle('is-active', isActive);
        if (link) {
          if (isActive) {
            link.setAttribute('aria-current', 'location');
          } else {
            link.removeAttribute('aria-current');
          }
        }
      });
    });
    if (cfg.updateHashScroll && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + id);
    }
  }

  function updateActiveByScroll() {
    ticking = false;
    if (!cfg.highlightActive || !points.length) {
      return;
    }
    var offset = getOffset() + 8;
    var current = points[0];
    points.forEach(function (point) {
      if (point.node.getBoundingClientRect().top <= offset) {
        current = point;
      }
    });
    if (current) {
      setActive(current.id);
    }
  }

  function onScroll() {
    if (!ticking) {
      window.requestAnimationFrame(updateActiveByScroll);
      ticking = true;
    }
  }

  function fixInitialHash() {
    if (!window.location.hash) {
      return;
    }
    var id = decodeURIComponent(window.location.hash.slice(1));
    if (!document.getElementById(id)) {
      return;
    }
    window.setTimeout(function () {
      scrollToTarget(id, false);
      setActive(id);
    }, 80);
  }

  function init() {
    collectPoints();
    populateNavs();
    bindNavs();
    updateActiveByScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    fixInitialHash();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
