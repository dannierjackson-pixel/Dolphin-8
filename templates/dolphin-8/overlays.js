/*! addtosite image overlays — v202610122025 | https://www.addtosite.com */
(function (window, document) {
  'use strict';

  if (window.ats_overlays_loaded) return;
  window.ats_overlays_loaded = true;

  function cfg(key, fallback) {
    var c = window.ats_config || {};
    return c[key] === undefined ? fallback : c[key];
  }

  var MIN_SIZE = Number(cfg('overlay_min_size', 200));
  if (!(MIN_SIZE >= 0)) MIN_SIZE = 200;
  var SIZE = parseInt(cfg('overlay_size', 32), 10);
  SIZE = isNaN(SIZE) ? 32 : Math.max(16, Math.min(64, SIZE));
  var VISIBLE = cfg('overlay_show') === 'visible';
  var CUSTOM = ['overlay_show', 'overlay_services', 'overlay_size', 'overlay_orientation',
    'overlay_target', 'overlay_use_image', 'overlay_html'].some(function (key) { return cfg(key) !== undefined; });
  var TARGET = cfg('overlay_target', '');
  var EXCLUDE = 'header, footer, .ats_kit, .ats_follow, .ats_overlay, .ats_image_layer, [hidden], [data-ats-no-overlay]';
  var layer = null;
  var entries = [];
  var current = null;
  var hideTimer = null;
  var queued = false;
  var resizer = null;
  var watched = [];

  function eligible(img) {
    if (!img || img.tagName !== 'IMG' || !img.isConnected || img.closest(EXCLUDE)) return false;
    if (TARGET) {
      try { if (!img.matches(TARGET)) return false; }
      catch (e) { return false; }
    }
    var rect = img.getBoundingClientRect();
    return rect.width >= MIN_SIZE && rect.height >= MIN_SIZE &&
      window.getComputedStyle(img).visibility !== 'hidden';
  }

  function context(img) {
    var canonical = document.querySelector('link[rel=canonical]');
    var image = img.currentSrc || img.src;
    var description = img.getAttribute('longdesc');
    // Resolve relative descriptions against the host page, like any HTML link.
    if (description) {
      try { description = new URL(description, document.baseURI).href; }
      catch (e) { description = ''; }
    }
    return {
      url: cfg('overlay_use_image') === true ? image : description || (canonical && canonical.href) || window.location.href,
      title: img.alt || document.title || '',
      image: image
    };
  }

  function services() {
    var wanted = cfg('overlay_services', ['pinterest', 'dd']);
    if (!Array.isArray(wanted)) wanted = ['pinterest', 'dd'];
    var allow = cfg('services');
    var deny = cfg('exclude_services');
    if (typeof allow === 'string') allow = allow.split(',').map(function (key) { return key.trim(); }).filter(Boolean);
    if (typeof deny === 'string') deny = deny.split(',').map(function (key) { return key.trim(); });
    var mobile = /Android|iPhone|iPad|iPod|Mobile/i.test(window.navigator.userAgent);
    var available = window.addtosite.services.filter(function (svc) {
      if (!(svc.url || svc.action)) return false;
      if (svc.platforms && svc.platforms.indexOf('mobile') !== -1 && !mobile) return false;
      if (allow && allow.length) return allow.indexOf(svc.key) !== -1;
      return !deny || deny.indexOf(svc.key) === -1;
    });
    return wanted.filter(function (key, index) {
      if (wanted.indexOf(key) !== index) return false;
      return key === 'dd' ? available.length > 0 : available.some(function (svc) { return svc.key === key; });
    });
  }

  function sync(entry) {
    var ctx = context(entry.img);
    entry.ctx = ctx;
    if (!entry.kit) return;
    entry.kit.setAttribute('data-url', ctx.url);
    entry.kit.setAttribute('data-title', ctx.title);
    entry.kit.setAttribute('data-image', ctx.image);
  }

  function cancelHide() {
    clearTimeout(hideTimer);
    hideTimer = null;
  }

  function hide() {
    if (current && !VISIBLE) current.el.hidden = true;
    current = null;
  }

  function scheduleHide() {
    cancelHide();
    hideTimer = setTimeout(function () {
      if (current && current.el.contains(document.activeElement)) return;
      hide();
    }, 250);
  }

  function customKit() {
    var html = cfg('overlay_html');
    if (typeof html !== 'string' || !html.trim()) return null;
    var template = document.createElement('template');
    template.innerHTML = html.trim();
    var nodes = [].slice.call(template.content.childNodes).filter(function (node) {
      return node.nodeType === 1 || node.nodeType === 3 && node.textContent.trim();
    });
    if (nodes.length !== 1 || nodes[0].nodeType !== 1 || !nodes[0].matches('.ats_kit')) return null;
    // Host-authored markup is trusted configuration, not fetched page content.
    // The root must still be a container the widget can populate safely.
    if (/^(SCRIPT|STYLE|IMG|INPUT|IFRAME|LINK)$/.test(nodes[0].tagName)) return null;
    return nodes[0];
  }

  function build(img) {
    var existing = entries.find(function (entry) { return entry.img === img; });
    if (existing) return existing;
    var entry = { img: img, el: document.createElement(CUSTOM ? 'div' : 'button'), kit: null };
    entry.el.hidden = true;
    if (CUSTOM) {
      entry.el.className = 'ats_image_bar';
      entry.kit = customKit();
      if (!entry.kit) {
        var keys = services();
        if (!keys.length) return null;
        var moreOnly = keys.length === 1 && keys[0] === 'dd';
        entry.kit = document.createElement('div');
        entry.kit.className = (moreOnly ? '' : 'ats_kit ') + 'ats_kit_size_' + SIZE + ' ats_image_kit' +
          (cfg('overlay_orientation') === 'horizontal' ? ' ats_image_horizontal' : '');
        keys.forEach(function (key) {
          var anchor = document.createElement(moreOnly ? 'button' : 'a');
          anchor.className = key === 'dd' ? 'ats_dd' : 'ats_btn_' + key;
          if (moreOnly) {
            // A kit with no declared services generates defaults. A single More
            // control instead uses the public menu API without creating a kit.
            anchor.type = 'button';
            anchor.className += ' ats_btn';
            anchor.style.cssText = 'width:' + SIZE + 'px;height:' + SIZE + 'px;color:#fff;border:0;padding:0';
            anchor.setAttribute('aria-label', window.addtosite.t('more'));
            anchor.innerHTML = '<svg viewBox="0 0 24 24" width="' + Math.round(SIZE * 0.62) + '" height="' + Math.round(SIZE * 0.62) + '" aria-hidden="true"><path fill="currentColor" d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7z"/></svg>';
            anchor.addEventListener('click', function () { window.addtosite.menu(context(entry.img)); });
          }
          entry.kit.appendChild(anchor);
        });
      }
      entry.el.appendChild(entry.kit);
    } else {
      entry.el.type = 'button';
      entry.el.className = 'ats_img_share';
      entry.el.setAttribute('aria-label', 'Share this image');
      entry.el.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">' +
        '<path fill="currentColor" d="M13 4v7h7v2h-7v7h-2v-7H4v-2h7V4h2z"/></svg><span>Share</span>';
      entry.el.addEventListener('click', function (e) {
        e.preventDefault();
        window.addtosite.menu(context(entry.img));
      });
    }
    entry.el.addEventListener('mouseenter', cancelHide);
    entry.el.addEventListener('mouseleave', scheduleHide);
    entry.el.addEventListener('focusin', cancelHide);
    entry.el.addEventListener('focusout', scheduleHide);
    // Refresh attributes before widget click handlers read them, including srcset changes.
    entry.el.addEventListener('click', function () { sync(entry); }, true);
    sync(entry);
    layer.appendChild(entry.el);
    entries.push(entry);
    if (entry.kit && !moreOnly) window.addtosite.refresh(entry.kit);
    return entry;
  }

  function axes() {
    var words = String(cfg('overlay_position', 'top-left')).toLowerCase().split(/[\s-]+/);
    var y = words.indexOf('bottom') !== -1 ? 'bottom' : words.indexOf('top') !== -1 ? 'top' : 'center';
    var x = words.indexOf('right') !== -1 ? 'right' : words.indexOf('left') !== -1 ? 'left' : 'center';
    return { x: x, y: y };
  }

  function place(entry) {
    var rect = entry.img.getBoundingClientRect();
    var pos = axes();
    var width = entry.el.offsetWidth;
    var height = entry.el.offsetHeight;
    var left = pos.x === 'left' ? rect.left + 10 : pos.x === 'right' ? rect.right - width - 10 : rect.left + (rect.width - width) / 2;
    var top = pos.y === 'top' ? rect.top + 10 : pos.y === 'bottom' ? rect.bottom - height - 10 : rect.top + (rect.height - height) / 2;
    entry.el.style.left = Math.round(left) + 'px';
    entry.el.style.top = Math.round(top) + 'px';
    // A fixed layer must respect the image's scrollable or clipped ancestors,
    // otherwise a gallery's buttons can escape over unrelated page content.
    var clip = { left: 0, top: 0, right: window.innerWidth, bottom: window.innerHeight };
    for (var node = entry.img.parentElement; node; node = node.parentElement) {
      var style = window.getComputedStyle(node);
      var box = node.getBoundingClientRect();
      if (/(auto|scroll|hidden|clip)/.test(style.overflowX)) {
        clip.left = Math.max(clip.left, box.left);
        clip.right = Math.min(clip.right, box.right);
      }
      if (/(auto|scroll|hidden|clip)/.test(style.overflowY)) {
        clip.top = Math.max(clip.top, box.top);
        clip.bottom = Math.min(clip.bottom, box.bottom);
      }
    }
    entry.el.style.visibility = left >= clip.right || left + width <= clip.left || top >= clip.bottom || top + height <= clip.top ? 'hidden' : '';
    var inset = [clip.top - top, left + width - clip.right,
      top + height - clip.bottom, clip.left - left];
    // Negative insets let quick menus extend beyond the bar and image. Only
    // the viewport and clipping gallery ancestors constrain the expanded menu.
    // Avoid a clip layer entirely when nothing is clipped: mobile Chromium can
    // stop painting these fixed descendants after the host changes its theme.
    entry.el.style.clipPath = inset.some(function (value) { return value > 0; })
      ? 'inset(' + inset.join('px ') + 'px)' : '';
  }

  function show(img) {
    if (!eligible(img)) return;
    cancelHide();
    var entry = build(img);
    if (!entry) return;
    if (!VISIBLE && current !== entry) hide();
    current = entry;
    sync(entry);
    entry.el.hidden = false;
    place(entry);
  }

  function refresh() {
    queued = false;
    var images = [].slice.call(document.querySelectorAll('img')).filter(function (img) {
      return !img.closest(EXCLUDE);
    });
    if (resizer) {
      watched.forEach(function (img) { if (images.indexOf(img) === -1) resizer.unobserve(img); });
      images.forEach(function (img) { if (watched.indexOf(img) === -1) resizer.observe(img); });
      watched = images;
    }
    entries = entries.filter(function (entry) {
      if (eligible(entry.img)) return true;
      if (current === entry) current = null;
      entry.el.remove();
      return false;
    });
    if (VISIBLE) images.forEach(function (img) { if (eligible(img)) show(img); });
    else if (current) { sync(current); place(current); }
  }

  function schedule() {
    if (queued) return;
    queued = true;
    (window.requestAnimationFrame || function (fn) { setTimeout(fn, 16); })(refresh);
  }

  function onOver(e) {
    if (VISIBLE) return;
    if (eligible(e.target)) show(e.target);
    else if (!layer.contains(e.target)) scheduleHide();
  }

  function start() {
    if (!document.getElementById('ats_overlay_styles')) {
      var style = document.createElement('style');
      style.id = 'ats_overlay_styles';
      style.textContent = ".ats_image_layer{position:fixed;inset:0;overflow:hidden;pointer-events:none;z-index:2147482000;}.ats_image_layer>[hidden]{display:none !important;}.ats_image_bar,.ats_img_share{position:absolute;pointer-events:auto;}.ats_image_bar .ats_image_kit{display:flex;flex-direction:column;flex-wrap:nowrap;align-items:flex-start;gap:4px;width:max-content;margin:0;}.ats_image_bar .ats_image_horizontal{flex-direction:row;}.ats_img_share{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 12px;border:0;border-radius:6px;background:rgba(17,24,39,.88);color:#fff;font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,Helvetica,Arial,sans-serif;font-size:13px;font-weight:600;line-height:1;cursor:pointer;-webkit-tap-highlight-color:transparent;}.ats_img_share:hover{background:rgba(17,24,39,1);}.ats_img_share:focus-visible{outline:2px solid #fff;outline-offset:2px;}.ats_img_share svg{display:block;}";
      (document.head || document.documentElement).appendChild(style);
    }
    layer = document.createElement('div');
    layer.className = 'ats_image_layer';
    document.body.appendChild(layer);
    if (window.ResizeObserver) {
      resizer = new ResizeObserver(schedule);
      resizer.observe(document.documentElement);
    }
    document.addEventListener('mouseover', onOver, true);
    document.addEventListener('focusin', onOver, true);
    document.addEventListener('touchstart', onOver, { passive: true, capture: true });
    document.addEventListener('load', function (event) { if (event.target.tagName === 'IMG') schedule(); }, true);
    // Capturing also catches scrollable galleries, whose scroll events do not bubble.
    document.addEventListener('scroll', schedule, { passive: true, capture: true });
    window.addEventListener('resize', schedule, { passive: true });
    if (window.MutationObserver) {
      new MutationObserver(function (records) {
        var changed = records.some(function (record) {
          var target = record.target.nodeType === 1 ? record.target : record.target.parentElement;
          if (target && target.closest('.ats_image_layer, .ats_overlay')) return false;
          if (record.type === 'attributes') return true;
          return [].slice.call(record.addedNodes).concat([].slice.call(record.removedNodes)).some(function (node) {
            return node.nodeType === 1 && !node.matches('.ats_image_layer, .ats_overlay, #ats_styles, #ats_overlay_styles');
          });
        });
        if (changed) schedule();
      }).observe(document.documentElement, {
        childList: true, subtree: true, attributes: true,
        attributeFilter: ['src', 'srcset', 'sizes', 'width', 'height', 'class', 'style', 'hidden', 'alt', 'longdesc', 'href', 'data-ats-no-overlay']
      });
    }
    refresh();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})(window, document);
