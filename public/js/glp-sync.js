/*
 * DURASOL Gestión GLP — conexión de la interfaz con la base de datos (Laravel).
 *
 * La interfaz original guarda todo en localStorage (claves glp_*). Este script
 * no cambia nada visual: intercepta esas escrituras y las envía al servidor,
 * carga los datos de la base de datos al abrir el sistema y trae cada pocos
 * segundos los cambios hechos desde otras computadoras.
 *
 * - En cada módulo (iframe): solo marca las claves modificadas como pendientes.
 * - En la ventana principal: envía los pendientes, consulta cambios y los aplica.
 */
(function () {
  'use strict';

  var w = window;
  if (w.__glpSyncInstalled) return;
  w.__glpSyncInstalled = true;

  var PREFIX = 'glp_';
  var PENDING = '__glp_pending_sync__';

  var proto = w.Storage && w.Storage.prototype;
  if (!proto) return;
  var ls;
  try { ls = w.localStorage; } catch (e) { return; }
  if (!ls) return;

  var nSet = proto.setItem, nRem = proto.removeItem, nClr = proto.clear, nGet = proto.getItem, nKey = proto.key;
  var hasOwn = Object.prototype.hasOwnProperty;

  function isGlpKey(key) { return typeof key === 'string' && key.indexOf(PREFIX) === 0; }

  function readPending() {
    try { var p = JSON.parse(nGet.call(ls, PENDING) || '{}'); return p && typeof p === 'object' ? p : {}; }
    catch (e) { return {}; }
  }

  function writePending(p) {
    try {
      if (Object.keys(p).length) nSet.call(ls, PENDING, JSON.stringify(p));
      else nRem.call(ls, PENDING);
    } catch (e) { /* sin espacio: se reintenta en el próximo cambio */ }
  }

  function topWindow() { try { return w.top; } catch (e) { return null; } }

  function requestFlush() {
    var t = topWindow();
    try { if (t && t.GLPSync) t.GLPSync.schedule(); } catch (e) { /* ignorar */ }
  }

  // Claves que no se pudieron cargar completas en el navegador (falta de espacio):
  // sus cambios no se envían al servidor para no reemplazar la información guardada.
  function isBlocked(key) {
    var t = topWindow();
    try { return !!(t && t.GLPSync && t.GLPSync.isBlocked(key)); } catch (e) { return false; }
  }

  function markDirty(keys) {
    keys = keys.filter(function (k) { return !isBlocked(k); });
    if (!keys.length) return;
    var p = readPending();
    for (var i = 0; i < keys.length; i++) p[keys[i]] = 1;
    writePending(p);
    requestFlush();
  }

  function glpKeys() {
    var out = [];
    for (var i = 0; i < ls.length; i++) { var k = nKey.call(ls, i); if (isGlpKey(k)) out.push(k); }
    return out;
  }

  // ---- Interceptar las escrituras de la interfaz (en esta ventana o iframe) ----
  proto.setItem = function (key, value) {
    var r = nSet.apply(this, arguments);
    if (this === ls && isGlpKey(String(key))) markDirty([String(key)]);
    return r;
  };
  proto.removeItem = function (key) {
    var existed = this === ls && isGlpKey(String(key)) && nGet.call(ls, String(key)) !== null;
    var r = nRem.apply(this, arguments);
    if (existed) markDirty([String(key)]);
    return r;
  };
  proto.clear = function () {
    if (this !== ls) return nClr.apply(this, arguments);
    var keys = glpKeys(), pending = readPending();
    var r = nClr.apply(this, arguments);
    for (var i = 0; i < keys.length; i++) pending[keys[i]] = 1;
    writePending(pending);
    requestFlush();
    return r;
  };

  // Los módulos terminan aquí; la ventana principal coordina el servidor.
  if (w.top !== w || !w.GLP_CONFIG) return;

  var cfg = w.GLP_CONFIG;
  var revision = Number(cfg.revision) || 0;
  var pollMs = Math.max(3000, Number(cfg.pollMs) || 15000);
  var flushTimer = null, pollTimer = null, flushing = false, polling = false;
  var failures = 0, stopped = false, blocked = {};

  // ---- 1) Cargar en el navegador los datos de la base de datos ----
  (function initialLoad() {
    var data = cfg.data || {}, pending = readPending();
    glpKeys().forEach(function (k) {
      if (!pending[k] && !hasOwn.call(data, k)) nRem.call(ls, k);
    });
    Object.keys(data).forEach(function (k) {
      if (!isGlpKey(k) || pending[k]) return;
      if (nGet.call(ls, k) !== data[k]) {
        try { nSet.call(ls, k, data[k]); }
        catch (e) {
          console.error('[GLP] No hay espacio en el navegador para ' + k, e);
          blocked[k] = true;
          try { nRem.call(ls, k); } catch (e2) { }
        }
      }
    });
    cfg.data = null;
    var lost = Object.keys(blocked);
    if (lost.length) {
      setTimeout(function () {
        alert('El navegador no tiene espacio suficiente para cargar toda la información (' + lost.join(', ') + ').\n\n' +
          'Para no perder datos, los cambios en esa sección NO se guardarán en el servidor hasta resolverlo. ' +
          'Descarga un respaldo e inicia un nuevo mes en Respaldo, o usa otro navegador.');
      }, 300);
    }
  })();

  // ---- Comunicación con Laravel ----
  function request(method, url, body, keepalive) {
    var opts = {
      method: method,
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': cfg.csrf }
    };
    if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
      if (keepalive && opts.body.length < 60000) opts.keepalive = true;
    }
    return fetch(url, opts).then(function (res) {
      if (res.status === 401 || res.status === 419) { var a = new Error('Sesión expirada'); a.auth = true; throw a; }
      if (!res.ok) { var e = new Error('HTTP ' + res.status); e.status = res.status; throw e; }
      return res.json();
    });
  }

  function sessionExpired() {
    if (stopped) return;
    stopped = true;
    try { alert('Tu sesión expiró. Vuelve a ingresar: los cambios que no se alcanzaron a guardar se enviarán al entrar.'); } catch (e) { }
    w.location.href = cfg.loginUrl;
  }

  function handleError(err, retry) {
    if (err && err.auth) return sessionExpired();
    failures++;
    console.warn('[GLP] Sin conexión con el servidor, se reintentará.', err);
    var delay = Math.min(60000, 2000 * Math.pow(2, Math.min(failures, 5)));
    if (retry) retry(delay);
  }

  // ---- 2) Enviar los cambios pendientes ----
  function schedule(delay) {
    if (stopped) return;
    clearTimeout(flushTimer);
    flushTimer = setTimeout(flush, delay == null ? 400 : delay);
  }

  function flush(useKeepalive) {
    if (stopped || flushing) return;
    var keys = Object.keys(readPending()).filter(function (k) { return isGlpKey(k) && !blocked[k]; });
    if (!keys.length) { writePending({}); return; }
    var items = keys.map(function (k) { return { key: k, value: nGet.call(ls, k) }; });
    flushing = true;
    request('POST', cfg.apiUrl, { items: items }, useKeepalive === true).then(function () {
      flushing = false;
      failures = 0;
      var p = readPending();
      items.forEach(function (it) { if (nGet.call(ls, it.key) === it.value) delete p[it.key]; });
      writePending(p);
      if (Object.keys(p).length) schedule(250);
    }).catch(function (err) {
      flushing = false;
      handleError(err, schedule);
    });
  }

  // ---- 3) Traer cambios hechos desde otras computadoras ----
  function applyRemote(items) {
    var pending = readPending(), last = {}, changed = false;
    items.forEach(function (it) { last[it.key] = it.value; });
    Object.keys(last).forEach(function (k) {
      if (!isGlpKey(k) || pending[k] || blocked[k]) return;
      var v = last[k], cur = nGet.call(ls, k);
      try {
        if (v === null) { if (cur !== null) { nRem.call(ls, k); changed = true; } }
        else if (cur !== v) { nSet.call(ls, k, v); changed = true; }
      } catch (e) { console.error('[GLP] No se pudo aplicar ' + k, e); blocked[k] = true; }
    });
    // Los módulos ya escuchan el evento "storage"; además se usa el mismo
    // aviso de actualización que la interfaz usa al restaurar un respaldo.
    if (changed && typeof w.refreshAll === 'function') {
      try { w.refreshAll(); } catch (e) { }
    }
  }

  function schedulePoll(delay) {
    clearTimeout(pollTimer);
    if (!stopped) pollTimer = setTimeout(poll, delay == null ? pollMs : delay);
  }

  function poll() {
    if (stopped || polling) return;
    if (document.hidden) return schedulePoll();
    flush();
    polling = true;
    request('GET', cfg.apiUrl + '?desde=' + encodeURIComponent(revision)).then(function (res) {
      polling = false;
      failures = 0;
      applyRemote(res.items || []);
      revision = Math.max(revision, Number(res.revision) || 0);
      schedulePoll();
    }).catch(function (err) {
      polling = false;
      handleError(err, schedulePoll);
    });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) flush(true);
    else schedulePoll(0);
  });
  w.addEventListener('online', function () { schedule(0); schedulePoll(0); });
  w.addEventListener('pagehide', function () { flush(true); });
  w.addEventListener('beforeunload', function (e) {
    if (!stopped && Object.keys(readPending()).length) { flush(true); e.preventDefault(); e.returnValue = ''; }
  });

  w.GLPSync = {
    schedule: schedule,
    flush: flush,
    poll: poll,
    pending: function () { return Object.keys(readPending()); },
    isBlocked: function (k) { return !!blocked[k]; },
    blocked: function () { return Object.keys(blocked); },
    revision: function () { return revision; }
  };

  if (Object.keys(readPending()).length) schedule(0);
  schedulePoll();
})();
