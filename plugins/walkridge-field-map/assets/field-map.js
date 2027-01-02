/* Walkridge Field Map: the visitor's map. Each [wr_field_map] on a page runs on its own. */
(function () {
  'use strict';

  const text = window.wrfmText || {};
  const STOPS_KEY = 'wrfm-stops';
  const MAX_STOPS = 10;
  const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /** Build an element. Text is always set as text, never as HTML. */
  function el(tag, props, children) {
    const node = Object.assign(document.createElement(tag), props || {});
    (children || []).forEach((child) => child && node.append(child));
    return node;
  }

  const hidden = (words) => el('span', { className: 'screen-reader-text', textContent: ' ' + words });
  const point = (p) => p.lat + ',' + p.lng;
  const directionsUrl = (p) => 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(point(p));

  /** Maps on the same page share one list of stops. */
  const STOPS_EVENT = 'wrfm-stops-changed';

  function readStops() {
    try {
      const saved = JSON.parse(localStorage.getItem(STOPS_KEY));
      return Array.isArray(saved) ? saved.filter((s) => s && s.id && isFinite(s.lat) && isFinite(s.lng)).slice(0, MAX_STOPS) : [];
    } catch (e) {
      return [];
    }
  }

  function start(root) {
    const data = JSON.parse(root.querySelector('[data-wrfm-data]').textContent);
    const $ = (name) => root.querySelector('[data-wrfm-' + name + ']');
    const places = data.places.map((p, i) => Object.assign({ num: i + 1 }, p));
    const byId = new Map(places.map((p) => [p.id, p]));
    const rows = new Map();
    const markers = new Map();
    const search = $('search');
    const category = $('cat');
    const list = $('list');
    let map = null;
    let monumentLayer = null;
    let monuments = [];
    let stops = data.stops ? readStops().map((s) => byId.get(s.id) || s) : [];
    let opener = null; // what opened the popup on show
    let lastPick = 0;
    let nextOpener = null; // the same for the popup about to show

    const say = (message) => { if ($('status')) $('status').textContent = message; };

    /* ── Stops ──────────────────────────────────────────────── */

    function saveStops() {
      try {
        localStorage.setItem(STOPS_KEY, JSON.stringify(stops.map(({ id, title, blurb, lat, lng }) => ({ id, title, blurb, lat, lng }))));
      } catch (e) { /* private browsing: the list still works until the page closes */ }
      drawStops();
      document.dispatchEvent(new CustomEvent(STOPS_EVENT, { detail: { from: root, stops } }));
    }

    function toggleStop(place) {
      const at = stops.findIndex((s) => s.id === place.id);
      if (at !== -1) {
        stops.splice(at, 1);
        say(text.removedMsg.replace('%s', place.title));
      } else if (stops.length >= MAX_STOPS) {
        say(text.full);
        return;
      } else {
        stops.push(place);
        say(text.addedMsg.replace('%s', place.title));
      }
      saveStops();
    }

    /** One button that adds or removes a stop. The name stays the same; aria-pressed carries the state. */
    function stopButton(place) {
      const button = el('button', { type: 'button', className: 'wrfm__btn wrfm__btn--quiet' });
      button.dataset.stop = place.id;
      button.append(text.add, hidden(place.title));
      button.addEventListener('click', () => toggleStop(place));
      return button;
    }

    function markStopButtons() {
      root.querySelectorAll('[data-stop]').forEach((button) => {
        button.setAttribute('aria-pressed', String(stops.some((s) => s.id === button.dataset.stop)));
      });
    }

    function drawStops() {
      markStopButtons();
      const box = $('stops');
      if (!box) return;
      // Keep focus inside the box when its last stop is removed.
      if (!stops.length && box.contains(document.activeElement)) root.querySelector('[data-wrfm-pick]').focus();
      box.hidden = !stops.length;
      $('stop-count').textContent = stops.length;
      $('stop-list').replaceChildren(...stops.map((stop, i) => {
        const up = el('button', { type: 'button', className: 'wrfm__btn wrfm__btn--quiet', disabled: i === 0 }, [text.moveUp, hidden(stop.title)]);
        const remove = el('button', { type: 'button', className: 'wrfm__btn wrfm__btn--quiet' }, [text.remove, hidden(stop.title)]);
        up.addEventListener('click', () => {
          stops.splice(i - 1, 0, stops.splice(i, 1)[0]);
          saveStops();
          const row = $('stop-list').children[i - 1];
          (row.querySelector('button:not(:disabled)')).focus();
        });
        remove.addEventListener('click', () => {
          toggleStop(stop);
          const row = $('stop-list').children[Math.min(i, stops.length - 1)];
          if (row) row.querySelector('button:last-child').focus();
        });
        return el('li', {}, [el('span', { textContent: stop.title }), el('span', { className: 'wrfm__row-actions' }, [up, remove])]);
      }));

      if (!stops.length) return;
      $('routes').replaceChildren(...routeLegs().map(([from, to, all]) => el('a', {
        className: 'wrfm__btn',
        href: routeUrl(stops.slice(from, to + 1)),
        target: '_blank',
        rel: 'noopener',
      }, [all ? text.route : text.routePart.replace('%1$d', from + 1).replace('%2$d', to + 1), hidden(text.newTab)])));
    }

    /** Google Maps on a phone takes a start, an end and three stops between, so longer lists get one link per part. */
    function routeLegs() {
      const legs = [];
      let from = 0;
      do {
        const to = Math.min(from + 4, stops.length - 1);
        legs.push([from, to, stops.length <= 5]);
        from = to;
      } while (from < stops.length - 1);
      return legs;
    }

    function routeUrl(leg) {
      const middle = leg.slice(1, -1).map(point).join('|');
      return directionsUrl(leg[leg.length - 1])
        + (leg.length > 1 ? '&origin=' + encodeURIComponent(point(leg[0])) : '')
        + (middle ? '&waypoints=' + encodeURIComponent(middle) : '');
    }

    /** Print from a hidden frame, so pop-up blockers can't stop it. */
    function printStops() {
      const frame = el('iframe', { title: text.myStops });
      frame.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden';
      document.body.append(frame);
      const doc = frame.contentDocument;
      doc.title = data.site + ' - ' + text.myStops;
      doc.documentElement.lang = document.documentElement.lang;
      doc.head.append(el('style', { textContent: 'body{font:12pt/1.45 Georgia,serif;margin:0}h1{font-size:18pt;margin:0}li{margin:0 0 12pt;break-inside:avoid}small{display:block;font-family:monospace}' }));
      doc.body.append(
        el('h1', { textContent: data.site }),
        el('p', { textContent: data.contact }),
        el('h2', { textContent: text.myStops }),
        el('ol', {}, stops.map((s) => el('li', {}, [
          el('strong', { textContent: s.title }),
          s.blurb ? el('div', { textContent: s.blurb }) : null,
          el('small', { textContent: point(s) }),
        ])))
      );
      frame.contentWindow.addEventListener('afterprint', () => setTimeout(() => frame.remove(), 0));
      frame.contentWindow.focus();
      frame.contentWindow.print();
    }

    /* ── Popups ─────────────────────────────────────────────── */

    function popupContent(place, kind) {
      const actions = el('p', { className: 'wrfm__actions' }, [
        place.link ? el('a', { className: 'wrfm__btn', href: place.link }, [place.linkLabel || text.details, hidden(place.title)]) : null,
        el('a', { className: 'wrfm__btn wrfm__btn--quiet', href: directionsUrl(place), target: '_blank', rel: 'noopener' }, [text.directions, hidden(place.title + ' ' + text.newTab)]),
        data.stops ? stopButton(place) : null,
      ]);
      return el('div', { className: 'wrfm__popup' }, [
        el('strong', { className: 'wrfm__popup-title', textContent: place.title, tabIndex: -1 }),
        kind ? el('span', { className: 'wrfm__cat', textContent: kind }) : null,
        place.blurb ? el('p', { textContent: place.blurb }) : null,
        actions,
      ]);
    }

    function open(id, from) {
      const marker = markers.get(id);
      if (!map || !marker) return;
      map.closePopup(); // picking an open place again shows it from the start: focus, pan and scroll
      nextOpener = from || null;
      const pick = ++lastPick;
      // Zooming to a clustered monument takes a moment. Skip it if the guest has picked something else since.
      const show = () => { if (pick === lastPick) marker.openPopup(); };
      if (monumentLayer && monumentLayer.hasLayer(marker)) {
        monumentLayer.zoomToShowLayer(marker, show);
      } else {
        // No animation here: it would cancel the pan that brings the whole popup into view.
        map.setView(marker.getLatLng(), Math.max(map.getZoom(), 15), { animate: false });
        show();
      }
      const box = $('map').getBoundingClientRect();
      if (box.top < 0 || box.bottom > window.innerHeight) $('map').scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
    }

    /* ── Map ────────────────────────────────────────────────── */

    function addMarker(place, html, kind, layer) {
      const marker = L.marker([place.lat, place.lng], { icon: html, title: place.title, riseOnHover: true, zIndexOffset: place.num ? 1000 : 0 });
      marker.bindPopup(() => popupContent(place, kind), { maxWidth: 280, autoPanPadding: [24, 24] });
      marker.on('add', () => marker.getElement().setAttribute('aria-label', (place.num ? place.num + '. ' : '') + place.title + (kind ? ', ' + kind : '')));
      markers.set(place.id, marker);
      layer.addLayer(marker);
    }

    function fit() {
      if (data.view) map.setView([data.view.lat, data.view.lng], data.view.zoom, { animate: false });
      else map.fitBounds(places.map((p) => [p.lat, p.lng]), { padding: [36, 36], maxZoom: 15, animate: false });
    }

    function drawMap() {
      map = L.map($('map'), { scrollWheelZoom: false, zoomAnimation: !calm, fadeAnimation: !calm, markerZoomAnimation: !calm });
      // Wheel zoom starts only after a click, so scrolling the page never gets stuck on the map.
      map.on('click focus', () => map.scrollWheelZoom.enable());
      map.on('blur', () => map.scrollWheelZoom.disable());
      fit();

      const layers = {};
      Object.entries(data.tiles).forEach(([name, tile], i) => {
        layers[name] = L.tileLayer(tile.url, { attribution: tile.attribution, maxZoom: tile.maxZoom });
        if (i === 0) layers[name].addTo(map);
      });
      if (Object.keys(layers).length > 1) addLayerSwitch(layers);

      places.forEach((p) => addMarker(p, L.divIcon({ className: 'wrfm__pin wrfm-c' + p.color, html: String(p.num), iconSize: [32, 32] }), p.category, map));

      map.on('popupopen', (e) => {
        lastPick++; // whatever was still zooming is out of date now
        opener = nextOpener;
        nextOpener = null;
        markStopButtons();
        const id = [...markers].find(([, m]) => m === e.popup._source);
        rows.forEach((row, key) => row.classList.toggle('is-active', !!id && key === id[0]));
        e.popup.getElement().querySelector('.wrfm__popup-title').focus({ preventScroll: true });
      });
      map.on('popupclose', (e) => {
        rows.forEach((row) => row.classList.remove('is-active'));
        // Give focus back to whatever opened the popup. Without animation the popup is already gone here, and focus is on the body.
        const active = document.activeElement;
        const pin = e.popup._source && e.popup._source.getElement();
        if (!active || active === document.body || e.popup.getElement().contains(active)) (opener || pin || $('map')).focus({ preventScroll: true });
        opener = null;
      });
      $('map').addEventListener('keydown', (e) => { if (e.key === 'Escape') map.closePopup(); });

      // The guest may have filtered the list before the map was drawn.
      if ((search && search.value) || (category && category.value)) filter();
      if (data.monuments) loadMonuments();
      new ResizeObserver(() => map.invalidateSize({ animate: false })).observe($('map'));
    }

    function addLayerSwitch(layers) {
      const control = L.control({ position: 'topright' });
      control.onAdd = () => {
        const button = el('button', { type: 'button', className: 'wrfm__btn wrfm__switch', textContent: text.satellite });
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => {
          const on = button.getAttribute('aria-pressed') !== 'true';
          button.setAttribute('aria-pressed', String(on));
          map.removeLayer(on ? layers.map : layers.satellite);
          map.addLayer(on ? layers.satellite : layers.map);
        });
        L.DomEvent.disableClickPropagation(button);
        return button;
      };
      control.addTo(map);
    }

    function loadMonuments() {
      fetch(data.monuments).then((r) => (r.ok ? r.json() : Promise.reject())).then((found) => {
        monuments = found.monuments.map(([id, title, lat, lng]) => ({ id: 'm:' + id, title, lat, lng })); // a saved pin id can't contain a colon
        if (!monuments.length) return;
        monumentLayer = L.markerClusterGroup({
          showCoverageOnHover: false,
          animate: !calm,
          iconCreateFunction: (cluster) => L.divIcon({ className: 'wrfm__cluster', html: String(cluster.getChildCount()), iconSize: [36, 36] }),
        });
        monuments.forEach((m) => addMarker(m, L.divIcon({ className: 'wrfm__dot', html: '<i></i>', iconSize: [24, 24] }), text.monument, monumentLayer));
        monumentLayer.addTo(map);
        const nameClusters = () => $('map').querySelectorAll('.wrfm__cluster').forEach((c) => c.setAttribute('aria-label', text.cluster.replace('%d', c.textContent)));
        map.on('zoomend moveend layeradd', nameClusters);
        nameClusters();
        map.attributionControl.addAttribution(el('span', { textContent: found.attribution }).innerHTML);
        filter();
      }).catch(() => { /* the map works without this layer */ });
    }

    /* ── Search and filter ──────────────────────────────────── */

    function filter() {
      if (!list) return;
      const words = search ? search.value.trim().toLowerCase() : '';
      const only = category ? category.value : '';
      let shown = 0;
      places.forEach((p) => {
        const match = (!only || p.category === only) && (!words || [p.title, p.blurb, p.category].join(' ').toLowerCase().includes(words));
        rows.get(p.id).hidden = !match;
        if (match) shown++;
        const marker = markers.get(p.id);
        if (marker) match ? marker.addTo(map) : marker.remove();
      });

      // Monuments show in the list only when searched for. There are hundreds.
      list.querySelectorAll('[data-found]').forEach((row) => row.remove());
      if (words.length > 1 && !only) {
        monuments.filter((m) => m.title.toLowerCase().includes(words)).slice(0, 12).forEach((m) => {
          const pick = el('button', { type: 'button', className: 'wrfm__pick', textContent: m.title });
          pick.addEventListener('click', () => open(m.id, pick));
          const row = el('li', {}, [el('span', { className: 'wrfm__num wrfm__num--dot' }), el('div', {}, [el('h3', {}, [pick]), el('span', { className: 'wrfm__cat', textContent: text.monument })])]);
          row.dataset.found = '';
          list.append(row);
          shown++;
        });
      }
      if (words || only) say(text.count.replace('%d', shown));
      else say('');
    }

    /* ── Wire up ────────────────────────────────────────────── */

    if (list) {
      list.querySelectorAll('li').forEach((row) => {
        const place = byId.get(row.dataset.id);
        rows.set(place.id, row);
        const pick = row.querySelector('[data-wrfm-pick]');
        pick.addEventListener('click', () => { drawOnce(); open(place.id, pick); });
        if (data.stops) row.lastElementChild.append(stopButton(place));
      });
      $('tools').hidden = !(search || category);
      let wait;
      if (search) search.addEventListener('input', () => { clearTimeout(wait); wait = setTimeout(filter, 150); });
      if (category) category.addEventListener('change', filter);
      if (data.stops) {
        $('print').addEventListener('click', printStops);
        drawStops();
        const adopt = (next) => { stops = next.map((s) => byId.get(s.id) || s); drawStops(); };
        document.addEventListener(STOPS_EVENT, (e) => { if (e.detail.from !== root) adopt(e.detail.stops); });
        window.addEventListener('storage', (e) => { if (e.key === STOPS_KEY) adopt(readStops()); });
      }
    }

    // Nothing is requested from the tile server until the map is close to view.
    const watcher = new IntersectionObserver((entries) => entries.some((e) => e.isIntersecting) && drawOnce(), { rootMargin: '300px' });
    function drawOnce() {
      if (map) return;
      watcher.disconnect();
      drawMap();
    }
    watcher.observe($('map'));
  }

  function startAll() {
    document.querySelectorAll('[data-wrfm]').forEach(start);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startAll);
  else startAll();
})();
