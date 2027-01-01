/* Walkridge Field Map: the editor in Tools → Field Map. */
(function () {
  'use strict';

  const { __, sprintf } = wp.i18n;
  const saved = window.wrfmAdmin;
  const $ = (id) => document.getElementById('wrfm-' + id);
  const form = $('form');
  const fields = [...document.querySelectorAll('[data-field]')];
  const settings = [...document.querySelectorAll('[data-setting]')];
  const markers = new Map();
  let places = saved.places;
  let current = null; // the pin being edited, by reference
  let dirty = false;

  /* ── Map ──────────────────────────────────────────────── */

  const map = L.map('wrfm-map');
  L.tileLayer(saved.tiles.url, { attribution: saved.tiles.attribution, maxZoom: saved.tiles.maxZoom }).addTo(map);

  function fit() {
    if (places.length) map.fitBounds(places.map((p) => [p.lat, p.lng]), { padding: [40, 40], maxZoom: 15 });
    else map.setView([39.5, -98.35], 4);
  }

  if (saved.view) map.setView([saved.view.lat, saved.view.lng], saved.view.zoom);
  else fit();
  form.elements.view.value = saved.view ? 'current' : 'fit';

  /* ── Helpers ──────────────────────────────────────────── */

  function say(message, isError) {
    $('status').textContent = message;
    $('status').classList.toggle('is-error', !!isError);
  }

  function changed(message) {
    dirty = true;
    say(message || __('You have unsaved changes.', 'wr-field-map'));
  }

  function newId() {
    let id;
    do { id = 'pin-' + Math.random().toString(36).slice(2, 8); } while (places.some((p) => p.id === id));
    return id;
  }

  const round = (n) => Math.round(n * 1e6) / 1e6;

  /* ── Draw ─────────────────────────────────────────────── */

  function draw() {
    $('count').textContent = places.length;
    $('none').hidden = places.length > 0;
    $('edit').hidden = !current;
    $('add').disabled = places.length >= saved.max;

    const list = $('pins');
    list.replaceChildren(...places.map((place, i) => {
      const row = document.createElement('li');
      row.classList.toggle('is-current', place === current);

      const pick = document.createElement('button');
      pick.type = 'button';
      pick.className = 'wrfm-pick';
      pick.dataset.pick = i;
      if (place === current) pick.setAttribute('aria-current', 'true');
      const note = document.createElement('small');
      note.textContent = [place.category, place.visible ? '' : __('Hidden from visitors', 'wr-field-map')].filter(Boolean).join(' · ');
      pick.append((i + 1) + '. ' + (place.title || __('(no name)', 'wr-field-map')), note);

      const up = mover(place, i, -1, '↑', __('Move %s up', 'wr-field-map'));
      const down = mover(place, i, 1, '↓', __('Move %s down', 'wr-field-map'));
      row.append(pick, up, down);
      return row;
    }));

    markers.forEach((marker) => marker.remove());
    markers.clear();
    places.forEach((place, i) => {
      const marker = L.marker([place.lat, place.lng], {
        draggable: true,
        title: place.title,
        zIndexOffset: place === current ? 1000 : 0,
        icon: L.divIcon({
          className: 'wrfm-pin' + (place === current ? ' is-current' : '') + (place.visible ? '' : ' is-off'),
          html: String(i + 1),
          iconSize: [32, 32],
        }),
      }).addTo(map);
      marker.getElement().setAttribute('aria-label', sprintf(__('Edit pin %1$d, %2$s', 'wr-field-map'), i + 1, place.title));
      marker.on('click', () => edit(place, true));
      // Leaflet doesn't turn Enter into a click on a pin without a popup.
      marker.on('keypress', (e) => {
        if (e.originalEvent.key !== 'Enter') return;
        e.originalEvent.preventDefault();
        edit(place, true);
      });
      marker.on('dragend', () => {
        const at = marker.getLatLng().wrap();
        place.lat = round(at.lat);
        place.lng = round(at.lng);
        current = place;
        fill();
        draw();
        changed(sprintf(__('Moved %s. Save to keep it.', 'wr-field-map'), place.title));
      });
      markers.set(place, marker);
    });

    $('categories').replaceChildren(...[...new Set(places.map((p) => p.category).filter(Boolean))].map((c) => new Option(c, c)));
  }

  function mover(place, i, step, arrow, label) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button button-small';
    button.textContent = arrow;
    button.setAttribute('aria-label', sprintf(label, place.title));
    button.disabled = !places[i + step];
    button.addEventListener('click', () => {
      places.splice(i + step, 0, places.splice(i, 1)[0]);
      draw();
      changed();
      const row = $('pins').children[i + step];
      const same = row.querySelectorAll('.button')[step < 0 ? 0 : 1];
      (same.disabled ? row.querySelector('.button:not(:disabled)') : same).focus();
    });
    return button;
  }

  function fill() {
    fields.forEach((input) => {
      const value = current ? current[input.dataset.field] : '';
      if (input.type === 'checkbox') input.checked = !!value;
      else input.value = value;
      input.setCustomValidity('');
    });
  }

  function edit(place, focus) {
    current = place;
    fill();
    draw();
    if (place) map.panInside([place.lat, place.lng], { padding: [60, 60] });
    if (focus) { $('title').focus(); $('title').select(); }
  }

  // Moving the map changes what gets saved when the view is "the area the map above shows".
  map.on('moveend', () => { if (form.elements.view.value === 'current') dirty = true; });

  /* ── Edit ─────────────────────────────────────────────── */

  $('pins').addEventListener('click', (e) => {
    const pick = e.target.closest('[data-pick]');
    if (pick) edit(places[pick.dataset.pick], true);
  });

  fields.forEach((input) => input.addEventListener('input', () => {
    const key = input.dataset.field;
    if (!current) return;
    if (key === 'lat' || key === 'lng') {
      // Keep the last good value until this one is a real coordinate.
      if (input.value === '' || !input.checkValidity()) return;
      current[key] = round(Number(input.value));
    } else {
      current[key] = input.type === 'checkbox' ? input.checked : input.value;
    }
    draw();
    if (key === 'lat' || key === 'lng') map.panInside([current.lat, current.lng], { padding: [60, 60] });
    changed();
  }));

  settings.forEach((input) => input.addEventListener('input', () => changed()));
  form.querySelectorAll('[name=view]').forEach((input) => input.addEventListener('change', () => changed()));

  $('add').addEventListener('click', () => {
    const at = map.getCenter().wrap();
    const found = $('add').dataset.name || '';
    const place = { id: newId(), title: found || __('New pin', 'wr-field-map'), blurb: '', category: '', link: '', linkLabel: '', lat: round(at.lat), lng: round(at.lng), visible: true };
    delete $('add').dataset.name;
    places.push(place);
    edit(place, true);
    changed(__('Pin added. Name it, then save.', 'wr-field-map'));
  });

  $('delete').addEventListener('click', () => {
    const at = places.indexOf(current);
    const name = current.title;
    places.splice(at, 1);
    edit(places[Math.min(at, places.length - 1)] || null);
    changed(sprintf(__('Deleted %s. Save to keep this, or reload to undo.', 'wr-field-map'), name));
    ($('pins').querySelector('[aria-current]') || $('address')).focus();
  });

  /* ── Find an address (one request per click, as Nominatim asks) ── */

  function find() {
    if ($('find').disabled) return; // Enter in the box calls this too
    const words = $('address').value.trim();
    if (!words) { $('address').focus(); return; }
    $('find').disabled = true;
    say(__('Searching…', 'wr-field-map'));
    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(words))
      .then((r) => (r.ok ? r.json() : Promise.reject()))
      .then((results) => {
        if (!results.length) { say(__('Nothing found. Try adding the town or state.', 'wr-field-map'), true); return; }
        map.setView([Number(results[0].lat), Number(results[0].lon)], 16);
        $('add').dataset.name = results[0].name || words;
        say(sprintf(__('Showing %s. Choose “Add pin at map center” to use it.', 'wr-field-map'), results[0].display_name));
      })
      .catch(() => say(__('Address search is not available right now. You can still move the map and add a pin.', 'wr-field-map'), true))
      .finally(() => setTimeout(() => { $('find').disabled = false; }, 1000));
  }
  $('find').addEventListener('click', find);
  $('address').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); find(); } });
  map.on('dragstart', () => { delete $('add').dataset.name; });

  /* ── Import, export, sample ───────────────────────────── */

  function replaceAll(next, message) {
    // Files exported from 1.x call the link fields tourHref and tourLabel.
    places = next.map((p) => Object.assign({ id: newId(), blurb: '', category: '', visible: true }, p, {
      link: p.link ?? p.tourHref ?? '',
      linkLabel: p.linkLabel ?? p.tourLabel ?? '',
    }));
    edit(null);
    fit();
    changed(message);
  }

  $('sample').addEventListener('click', () => replaceAll(structuredClone(saved.sample), __('Gettysburg sample loaded. Save to use it, or reload to undo.', 'wr-field-map')));

  $('export').addEventListener('click', () => {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([JSON.stringify({ places }, null, 2)], { type: 'application/json' }));
    link.download = 'field-map-pins.json';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
  });

  $('import').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    e.target.value = '';
    if (!file) return;
    try {
      const all = JSON.parse(await file.text()).places;
      if (document.querySelector('.wrfm-admin').inert) {
        say(__('Wait for the save to finish, then choose the file again.', 'wr-field-map'), true);
        return;
      }
      const found = all.filter((p) => p && typeof p.title === 'string' && p.title && Number.isFinite(p.lat) && Number.isFinite(p.lng) && Math.abs(p.lat) <= 90 && Math.abs(p.lng) <= 180);
      if (!found.length || found.length > saved.max) throw new Error();
      const skipped = all.length - found.length;
      replaceAll(found, sprintf(__('%d pins imported. Check them, then save.', 'wr-field-map'), found.length)
        + (skipped ? ' ' + sprintf(__('%d skipped: no name or bad coordinates.', 'wr-field-map'), skipped) : ''));
    } catch (err) {
      say(sprintf(__('That file can’t be used. Choose a file made with “Export pins”, with up to %d pins.', 'wr-field-map'), saved.max), true);
    }
  });

  /* ── Save ─────────────────────────────────────────────── */

  function lock(on) {
    if (on) lock.focus = document.activeElement;
    document.querySelector('.wrfm-admin').inert = on;
    if (!on && lock.focus) lock.focus.focus();
  }

  form.noValidate = true;
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const nameless = places.find((p) => !p.title.trim());
    if (nameless) {
      edit(nameless, true);
      say(__('Every pin needs a name.', 'wr-field-map'), true);
      return;
    }
    const bad = fields.find((input) => current && input.type === 'number' && (input.value === '' || !input.checkValidity()));
    if (bad) {
      bad.focus();
      say(__('Latitude must be between -90 and 90, and longitude between -180 and 180.', 'wr-field-map'), true);
      return;
    }

    const at = map.getCenter().wrap();
    const view = form.elements.view.value === 'current' ? { lat: at.lat, lng: at.lng, zoom: map.getZoom() } : {}; // empty means fit all pins
    const index = places.indexOf(current);
    lock(true); // an edit made while saving would be overwritten by the answer
    say(__('Saving…', 'wr-field-map'));
    wp.apiFetch({
      path: '/wr-field-map/v1/map',
      method: 'POST',
      data: {
        places,
        view,
        settings: Object.fromEntries(settings.map((input) => [input.dataset.setting, input.type === 'checkbox' ? input.checked : input.value])),
      },
    }).then((stored) => {
      places = stored.places;
      current = places[index] || null;
      settings.forEach((input) => {
        const value = stored.settings[input.dataset.setting];
        if (input.type === 'checkbox') input.checked = value;
        else input.value = value;
      });
      fill();
      draw();
      dirty = false;
      say(__('Map saved.', 'wr-field-map'));
    }).catch((err) => say(sprintf(__('Not saved: %s', 'wr-field-map'), (err && err.message) || __('check your connection and try again.', 'wr-field-map')), true))
      .finally(() => lock(false));
  });

  window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  draw();
})();
