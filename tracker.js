/* =============================================
   MDW Analytics Tracker — tracker.js
   index.html ke </body> se pehle add karo:
   <script src="tracker.js"></script>
   ============================================= */

(function () {

  var API = '/track.php';

  /* Session ID */
  var sid = sessionStorage.getItem('mdw_sid');
  if (!sid) {
    sid = 'mdw_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    sessionStorage.setItem('mdw_sid', sid);
  }

  /* Device / Browser / OS */
  function getDevice() {
    var ua = navigator.userAgent;
    if (/Mobi|Android/i.test(ua)) return 'mobile';
    if (/Tablet|iPad/i.test(ua))  return 'tablet';
    return 'desktop';
  }
  function getBrowser() {
    var ua = navigator.userAgent;
    if (/Edg/i.test(ua))       return 'Edge';
    if (/Chrome/i.test(ua))    return 'Chrome';
    if (/Firefox/i.test(ua))   return 'Firefox';
    if (/Safari/i.test(ua))    return 'Safari';
    if (/OPR|Opera/i.test(ua)) return 'Opera';
    return 'Other';
  }
  function getOS() {
    var ua = navigator.userAgent;
    if (/Windows NT/i.test(ua))       return 'Windows';
    if (/Mac OS X/i.test(ua))         return 'macOS';
    if (/Android/i.test(ua))          return 'Android';
    if (/iPhone|iPad|iPod/i.test(ua)) return 'iOS';
    if (/Linux/i.test(ua))            return 'Linux';
    return 'Other';
  }

  /* Send */
  function send(data) {
    var blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
    if (navigator.sendBeacon) {
      navigator.sendBeacon(API, blob);
    } else {
      fetch(API, { method: 'POST', body: blob, keepalive: true }).catch(function () {});
    }
  }

  /* Section selectors */
  function getAllSections() {
    return document.querySelectorAll(
      'section[id^="section-"], [id="section-dm"], [id="section-web"], ' +
      '[id="section-app"], [id="tab-dm"], [id="tab-web"], [id="tab-app"]'
    );
  }

  /* Section Time Tracking */
  var sectionTimers  = {};
  var activeSections = {};

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var id = entry.target.id;
      if (!id) return;
      if (!sectionTimers[id]) sectionTimers[id] = { total: 0, start: null };
      if (entry.isIntersecting) {
        sectionTimers[id].start = Date.now();
        activeSections[id] = true;
      } else {
        if (sectionTimers[id].start) {
          sectionTimers[id].total += Math.round((Date.now() - sectionTimers[id].start) / 1000);
          sectionTimers[id].start = null;
        }
        delete activeSections[id];
      }
    });
  }, { threshold: 0.3 });

  getAllSections().forEach(function (sec) { observer.observe(sec); });

  /* Flush sections */
  function flushSections() {
    getAllSections().forEach(function (sec) {
      var id = sec.id;
      if (!id || !sectionTimers[id]) return;
      if (sectionTimers[id].start) {
        sectionTimers[id].total += Math.round((Date.now() - sectionTimers[id].start) / 1000);
        sectionTimers[id].start = Date.now();
      }
    });
    var sections = [];
    Object.keys(sectionTimers).forEach(function (id) {
      if (sectionTimers[id].total > 0) {
        sections.push({ section_id: id, time_spent: sectionTimers[id].total });
      }
    });
    if (sections.length > 0) {
      send({ type: 'sections', session_id: sid, sections: sections });
    }
  }

  /* Page Time */
  var pageStart = Date.now();
  function getPageSeconds() {
    return Math.round((Date.now() - pageStart) / 1000);
  }

  /* INIT */
  send({
    type:        'init',
    session_id:  sid,
    device:      getDevice(),
    browser:     getBrowser(),
    os:          getOS(),
    referrer:    document.referrer || 'direct',
    landing_url: window.location.href
  });

  /* Har 30 sec ping */
  setInterval(function () {
    flushSections();
    send({ type: 'ping', session_id: sid, total_time: getPageSeconds() });
  }, 30000);

  /* Page unload */
  function onUnload() {
    flushSections();
    send({ type: 'ping', session_id: sid, total_time: getPageSeconds() });
  }
  window.addEventListener('beforeunload', onUnload);
  window.addEventListener('pagehide', onUnload);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') onUnload();
  });

})();
