function switchTab(id, el) {
    document.querySelectorAll('.s4-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.s4-panel').forEach(function(p) { p.classList.remove('active'); });
    el.classList.add('active');
    document.getElementById('tab-' + id).classList.add('active');
  }


//   section 5
// section 5 carousel
(function () {
  const track = document.getElementById('track');
  const cards = track.querySelectorAll('.s5-card');
  const dotsWrap = document.getElementById('s5dots');
  const counter = document.getElementById('s5counter');
  const total = cards.length;
  let idx = 0, timer;
  const dots = [];

  for (let i = 0; i < total; i++) {
    const d = document.createElement('button');
    d.className = 's5-dot' + (i === 0 ? ' active' : '');
    d.setAttribute('aria-label', 'Slide ' + (i + 1));
    d.onclick = () => go(i);
    dotsWrap.appendChild(d);
    dots.push(d);
  }

  function go(n) {
    idx = (n + total) % total;
    track.style.transform = 'translateX(-' + idx * 100 + '%)';
    dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    counter.textContent = (idx + 1) + ' / ' + total;
    clearInterval(timer);
    timer = setInterval(() => go(idx + 1), 5000);
  }

  document.getElementById('s5prev').onclick = () => go(idx - 1);
  document.getElementById('s5next').onclick = () => go(idx + 1);
  timer = setInterval(() => go(idx + 1), 5000);
})();

// section 13
function toggleFaq(btn) {
  const body = btn.nextElementSibling;
  const icon = btn.querySelector('.s13-faq-icon');
  const isOpen = body.classList.contains('open');
  document.querySelectorAll('.s13-faq-body').forEach(b => b.classList.remove('open'));
  document.querySelectorAll('.s13-faq-icon').forEach(i => i.classList.remove('open'));
  if (!isOpen) { body.classList.add('open'); icon.classList.add('open'); }
}


// sticky button
const US_SLOTS = ['8:00am','8:30am','9:00am','9:30am','10:00am','10:30am','11:00am','11:30am','1:00pm','1:30pm','2:00pm','2:30pm','3:00pm','3:30pm','4:00pm','4:30pm'];
const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const DAYS_SHORT = ['MON','TUE','WED','THU','FRI','SAT','SUN'];
const TZ_OFFSETS = {'America/New_York':0,'America/Chicago':-1,'America/Denver':-2,'America/Los_Angeles':-3,'Asia/Kolkata':9.5};

let curYear, curMonth, selectedDate = null, selectedTime = null;

/* ══════════════════════════════════════
   MODAL OPEN / CLOSE
══════════════════════════════════════ */
function openBooking() {
  const now = new Date();
  curYear  = now.getFullYear();
  curMonth = now.getMonth();
  selectedDate = null;
  selectedTime = null;
  document.getElementById('bkOverlay').style.display = 'flex';
  document.body.style.overflow = 'hidden';
  renderCal();
  const tp = document.getElementById('timesPanel');
  if (tp) tp.style.display = 'none';
  goStep(1);
}

function closeBooking() {
  document.getElementById('bkOverlay').style.display = 'none';
  document.body.style.overflow = '';
  selectedDate = null;
  selectedTime = null;
  goStep(1);
  const tp = document.getElementById('timesPanel');
  if (tp) tp.style.display = 'none';
}

function handleOverlayClick(e) {
  if (e.target === document.getElementById('bkOverlay')) closeBooking();
}

function goStep(n) {
  document.querySelectorAll('.bk-step').forEach(s => s.classList.remove('active'));
  const target = document.getElementById('step' + n);
  if (target) target.classList.add('active');
}

/* ══════════════════════════════════════
   CALENDAR
══════════════════════════════════════ */
function prevMonth() {
  const now = new Date();
  if (curYear === now.getFullYear() && curMonth === now.getMonth()) return;
  curMonth--;
  if (curMonth < 0) { curMonth = 11; curYear--; }
  renderCal();
}

function nextMonth() {
  curMonth++;
  if (curMonth > 11) { curMonth = 0; curYear++; }
  renderCal();
}

function renderCal() {
  const monthEl = document.getElementById('calMonth');
  const grid    = document.getElementById('calGrid');
  if (!monthEl || !grid) return;

  monthEl.textContent = MONTHS[curMonth] + ' ' + curYear;
  grid.innerHTML = '';

  /* Day name headers */
  DAYS_SHORT.forEach(d => {
    const el = document.createElement('div');
    el.className = 'cal-day-name';
    el.textContent = d;
    grid.appendChild(el);
  });

  /* Leading empty cells (Mon=0 … Sun=6) */
  const first    = new Date(curYear, curMonth, 1);
  let   startDay = first.getDay();
  startDay = (startDay === 0) ? 6 : startDay - 1;
  for (let i = 0; i < startDay; i++) {
    const el = document.createElement('div');
    el.className = 'cal-day empty';
    grid.appendChild(el);
  }

  /* Day cells */
  const totalDays = new Date(curYear, curMonth + 1, 0).getDate();
  const today     = new Date(); today.setHours(0, 0, 0, 0);

  for (let d = 1; d <= totalDays; d++) {
    const el  = document.createElement('button');
    const dt  = new Date(curYear, curMonth, d);
    const dow = dt.getDay(); // 0=Sun, 6=Sat

    el.className   = 'cal-day';
    el.textContent = d;
    el.type        = 'button';

    if (dt < today || dow === 0 || dow === 6) {
      el.classList.add('past');
      el.disabled = true;
    } else {
      el.classList.add('available');
      el.addEventListener('click', () => selectDate(d, el));
    }

    /* Keep selection highlight when re-rendering */
    if (
      selectedDate &&
      d === selectedDate.getDate() &&
      curMonth === selectedDate.getMonth() &&
      curYear  === selectedDate.getFullYear()
    ) {
      el.classList.add('selected');
    }

    grid.appendChild(el);
  }
}

/* ══════════════════════════════════════
   DATE & TIME SELECTION
══════════════════════════════════════ */
function selectDate(d, el) {
  selectedDate = new Date(curYear, curMonth, d);
  selectedTime = null;

  document.querySelectorAll('.cal-day').forEach(b => b.classList.remove('selected'));
  el.classList.add('selected');

  renderTimes();

  const tp = document.getElementById('timesPanel');
  if (tp) tp.style.display = 'block';

  const dNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const lbl    = document.getElementById('selectedDateLabel');
  if (lbl) lbl.textContent = dNames[selectedDate.getDay()] + ', ' + MONTHS[selectedDate.getMonth()].slice(0,3) + ' ' + d;
}

function renderTimes() {
  const wrap = document.getElementById('timesWrap');
  if (!wrap) return;
  if (!selectedDate) { wrap.innerHTML = ''; return; }

  const tzEl  = document.getElementById('tzSelect');
  const tz    = tzEl ? tzEl.value : 'America/New_York';
  wrap.innerHTML = '';

  US_SLOTS.forEach(slot => {
    const btn  = document.createElement('button');
    btn.type        = 'button';
    btn.className   = 'time-btn';
    btn.textContent = convertTime(slot, TZ_OFFSETS[tz] || 0);
    btn.addEventListener('click', () => {
      selectedTime = slot;
      document.querySelectorAll('.time-btn').forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      setTimeout(showStep2, 280);
    });
    wrap.appendChild(btn);
  });
}

function convertTime(slot, offset) {
  if (offset === 0) return slot;
  const isPM = slot.includes('pm');
  const isAM = slot.includes('am');
  let [h, m] = slot.replace('am','').replace('pm','').split(':').map(Number);
  if (isPM && h !== 12) h += 12;
  if (isAM && h === 12) h = 0;
  let total = h * 60 + m + (offset * 60);
  total = ((total % 1440) + 1440) % 1440;
  let nh = Math.floor(total / 60);
  const nm     = total % 60;
  const period = nh >= 12 ? 'pm' : 'am';
  if (nh > 12) nh -= 12;
  if (nh === 0) nh = 12;
  return nh + ':' + (nm < 10 ? '0' : '') + nm + period;
}

function showStep2() {
  const tzEl    = document.getElementById('tzSelect');
  const tz      = tzEl ? tzEl.value : 'America/New_York';
  const tzLabel = tzEl ? tzEl.selectedOptions[0].text : 'Eastern Time (ET)';
  const d       = selectedDate;
  const dNames  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const sumEl   = document.getElementById('bookingSummary');
  if (sumEl) {
    sumEl.textContent =
      dNames[d.getDay()] + ', ' + MONTHS[d.getMonth()] + ' ' + d.getDate() +
      ', ' + d.getFullYear() + ' · ' + convertTime(selectedTime, TZ_OFFSETS[tz]) +
      ' · ' + tzLabel;
  }
  goStep(2);
}

/* ══════════════════════════════════════
   FORM HELPERS
══════════════════════════════════════ */

/* Name field: allow only letters, spaces, hyphens, apostrophes */
function filterName(input) {
  const pos     = input.selectionStart;
  const cleaned = input.value.replace(/[^a-zA-Z\s'\-]/g, '');
  if (input.value !== cleaned) {
    input.value = cleaned;
    try { input.setSelectionRange(pos - 1, pos - 1); } catch(e) {}
  }
}

/* US Phone auto-formatter: +1 (XXX) XXX-XXXX */
function formatUSPhone(input) {
  let val = input.value.replace(/\D/g, '');
  if (val.startsWith('1')) val = val.slice(1);
  val = val.slice(0, 10);
  if (!val.length) { input.value = ''; return; }
  if (val.length <= 3)      input.value = '+1 (' + val;
  else if (val.length <= 6) input.value = '+1 (' + val.slice(0,3) + ') ' + val.slice(3);
  else                      input.value = '+1 (' + val.slice(0,3) + ') ' + val.slice(3,6) + '-' + val.slice(6);
}

/* Validators */
function isValidEmail(val) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim());
}
function isValidUSPhone(val) {
  const d = val.replace(/\D/g, '');
  return (d.startsWith('1') ? d.slice(1) : d).length === 10;
}
function isValidName(val) {
  return /^[a-zA-Z\s'\-]+$/.test(val.trim()) && val.trim().length > 0;
}

/* Show / clear inline errors */
function showErr(fieldId, msg) {
  const errEl   = document.getElementById('err-' + fieldId);
  const inputEl = document.getElementById('f' + fieldId.charAt(0).toUpperCase() + fieldId.slice(1))
                  || document.getElementById('f' + fieldId)
                  || document.getElementById(fieldId);
  if (errEl)   errEl.textContent = msg;
  if (inputEl) inputEl.classList.add('input-error');
}
function clearErr(id) {
  const errEl   = document.getElementById('err-' + id);
  const inputEl = document.getElementById('f' + id.charAt(0).toUpperCase() + id.slice(1))
                  || document.getElementById(id);
  if (errEl)   errEl.textContent = '';
  if (inputEl) inputEl.classList.remove('input-error');
  /* handle select separately */
  if (id === 'fService') {
    const sel = document.getElementById('fService');
    if (sel) sel.classList.remove('input-error');
  }
}

/* ══════════════════════════════════════
   FORM SUBMIT WITH FULL VALIDATION
══════════════════════════════════════ */
const BOOKING_API_URLS = [
  'https://mdigitalwork.com/crm/api/add_lead.php',
  'https://crm.mdigitalwork.com/crm/api/add_lead.php'
];

// IP/location state for booking form (mirrors forms_script.js pattern)
const _bkLoc = { latitude: '', longitude: '', city: '', region: '', country: '', ip: '', source: '' };
(async function initBkLocation() {
  try {
    const r = await fetch('https://ipapi.co/json/', { headers: { Accept: 'application/json' } });
    if (r.ok) {
      const d = await r.json();
      _bkLoc.ip        = d.ip        || '';
      _bkLoc.city      = d.city      || '';
      _bkLoc.region    = d.region    || '';
      _bkLoc.country   = d.country_name || d.country || '';
      _bkLoc.latitude  = String(d.latitude  || '');
      _bkLoc.longitude = String(d.longitude || '');
      _bkLoc.source    = 'ipapi';
    }
  } catch (e) { /* silent fallback */ }
})();

function submitForm() {
  /* Clear previous errors */
  ['fName','fLName','fEmail','fPhone','fService'].forEach(function(id) {
    const errEl = document.getElementById('err-' + id);
    if (errEl) errEl.textContent = '';
    const el = document.getElementById('f' + id.charAt(0).toUpperCase() + id.slice(1))
               || document.getElementById(id);
    if (el) el.classList.remove('input-error');
  });

  const fNameVal    = (document.getElementById('fName')    || {}).value || '';
  const lNameVal    = (document.getElementById('lName')    || {}).value || '';
  const fEmailVal   = (document.getElementById('fEmail')   || {}).value || '';
  const fPhoneVal   = (document.getElementById('fPhone')   || {}).value || '';
  const fServiceVal = (document.getElementById('fService') || {}).value || '';

  let ok = true;

  /* First Name */
  if (!fNameVal.trim()) {
    showErr('fName', 'First name is required.');
    ok = false;
  } else if (!isValidName(fNameVal)) {
    showErr('fName', 'Name cannot contain numbers or symbols.');
    ok = false;
  }

  /* Last Name */
  if (!lNameVal.trim()) {
    showErr('lName', 'Last name is required.');
    ok = false;
  } else if (!isValidName(lNameVal)) {
    showErr('lName', 'Name cannot contain numbers or symbols.');
    ok = false;
  }

  /* Email */
  if (!fEmailVal.trim()) {
    showErr('fEmail', 'Email is required.');
    ok = false;
  } else if (!isValidEmail(fEmailVal)) {
    showErr('fEmail', 'Enter a valid email address.');
    ok = false;
  }

  /* Phone */
  if (!fPhoneVal.trim()) {
    showErr('fPhone', 'Phone number is required.');
    ok = false;
  } else if (!isValidUSPhone(fPhoneVal)) {
    showErr('fPhone', 'Enter a valid US number: +1 (555) 000-0000');
    ok = false;
  }

  /* Service */
  if (!fServiceVal) {
    showErr('fService', 'Please select a service.');
    const sel = document.getElementById('fService');
    if (sel) sel.classList.add('input-error');
    ok = false;
  }

  if (!ok) return;

  /* ── Build date/time strings ── */
  const d      = selectedDate;
  const dNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const tzEl   = document.getElementById('tzSelect');
  const tz     = tzEl ? tzEl.value : 'America/New_York';

  // Human-readable date: e.g. "Monday, May 12, 2026"
  const fullDayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  const contactDate = d
    ? fullDayNames[d.getDay()] + ', ' + MONTHS[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear()
    : '';

  // Human-readable time in user's selected timezone: e.g. "10:00 AM IST"
  const tzLabels = {
    'America/New_York'    : 'ET',
    'America/Chicago'     : 'CT',
    'America/Denver'      : 'MT',
    'America/Los_Angeles' : 'PT',
    'Asia/Kolkata'        : 'IST'
  };
  const contactTime = selectedTime
    ? convertTime(selectedTime, TZ_OFFSETS[tz]) + ' ' + (tzLabels[tz] || tz)
    : '';

  // ISO date string for easy DB storage: YYYY-MM-DD
  const isoDate = d
    ? d.getFullYear() + '-' +
      String(d.getMonth() + 1).padStart(2, '0') + '-' +
      String(d.getDate()).padStart(2, '0')
    : '';

  /* ── Build confirm summary (shown in Step 3) ── */
  const confEl = document.getElementById('confirmDetails');
  if (confEl && d) {
    confEl.textContent =
      fNameVal.trim() + ' ' + lNameVal.trim() +
      ' — ' + dNames[d.getDay()] + ', ' + MONTHS[d.getMonth()] + ' ' + d.getDate() +
      ', ' + d.getFullYear() + ' at ' + contactTime +
      ' · ' + fServiceVal;
  }

  /* ── Disable submit button during API call ── */
  const submitBtn = document.querySelector('.form-submit');
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'Booking...';
  }

  /* ── Send to CRM ── */
  const payload = {
    full_name    : fNameVal.trim() + ' ' + lNameVal.trim(),
    email        : fEmailVal.trim(),
    phone        : fPhoneVal.trim(),
    service      : fServiceVal,
    lead_source  : 'Booking Form',
    contact_date : isoDate,
    contact_time : contactTime,
    timezone     : tz,
    page_url     : window.location.href,
    latitude     : _bkLoc.latitude  || '',
    longitude    : _bkLoc.longitude || '',
    city         : _bkLoc.city      || '',
    region       : _bkLoc.region    || '',
    country      : _bkLoc.country   || '',
    user_ip      : _bkLoc.ip        || '',
    location_source: _bkLoc.source  || ''
  };

  console.log('[MDW Booking] Sending to CRM:', JSON.stringify(payload, null, 2));

  // Send to BOTH CRM endpoints simultaneously
  Promise.allSettled(
    BOOKING_API_URLS.map(function(url) {
      return fetch(url, {
        method  : 'POST',
        headers : { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body    : JSON.stringify(payload)
      })
      .then(function(res) { return res.json(); })
      .then(function(body) {
        console.log('[MDW Booking] ' + url + ' → response:', JSON.stringify(body));
        return body;
      })
      .catch(function(err) {
        console.warn('[MDW Booking] ' + url + ' failed:', err.message);
        return { status: 'error' };
      });
    })
  )
  .then(function(results) {
    var anySuccess = results.some(function(r) {
      return r.status === 'fulfilled' && r.value && r.value.status === 'success';
    });
    console.log('[MDW Booking] Both APIs done. Any success:', anySuccess);
    goStep(3);
    setTimeout(function() { window.location.href = 'thankyou.html'; }, 3500);
  })
  .finally(function() {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Schedule My Free Session';
    }
  });
}