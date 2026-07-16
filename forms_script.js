/**
 * MDW Landing Page — Form Submission Script
 * UPDATED: Sends lead to BOTH CRM endpoints simultaneously
 */

const API_URLS = [
    'https://mdigitalwork.com/crm/api/add_lead.php',
    'https://crm.mdigitalwork.com/crm/api/add_lead.php'
];

const _loc = {
    latitude: '',
    longitude: '',
    city: '',
    region: '',
    country: '',
    ip: '',
    source: ''
};

function withTimeout(promise, ms = 5000) {
    return Promise.race([
        promise,
        new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), ms))
    ]);
}

function setLoc(data = {}) {
    if (data.ip && !_loc.ip) _loc.ip = data.ip;
    if (data.city && !_loc.city) _loc.city = data.city;
    if (data.region && !_loc.region) _loc.region = data.region;
    if (data.country && !_loc.country) _loc.country = data.country;
    if ((data.latitude || data.latitude === 0) && !_loc.latitude) _loc.latitude = String(data.latitude);
    if ((data.longitude || data.longitude === 0) && !_loc.longitude) _loc.longitude = String(data.longitude);
    if (data.source && !_loc.source) _loc.source = data.source;
}

async function fetchIpLocation() {
    const providers = [
        async () => {
            const r = await withTimeout(fetch('https://ipapi.co/json/', { headers: { 'Accept': 'application/json' } }), 4500);
            if (!r.ok) throw new Error('ipapi failed');
            const d = await r.json();
            return { ip: d.ip || '', city: d.city || '', region: d.region || '', country: d.country_name || d.country || '', latitude: d.latitude || '', longitude: d.longitude || '', source: 'ipapi' };
        },
        async () => {
            const r = await withTimeout(fetch('https://ipwho.is/'), 4500);
            if (!r.ok) throw new Error('ipwho.is failed');
            const d = await r.json();
            if (d.success === false) throw new Error('ipwho.is invalid');
            return { ip: d.ip || '', city: d.city || '', region: d.region || '', country: d.country || '', latitude: d.latitude || '', longitude: d.longitude || '', source: 'ipwho.is' };
        },
        async () => {
            const r = await withTimeout(fetch('https://ipinfo.io/json'), 4500);
            if (!r.ok) throw new Error('ipinfo failed');
            const d = await r.json();
            const loc = (d.loc || '').split(',');
            return { ip: d.ip || '', city: d.city || '', region: d.region || '', country: d.country || '', latitude: loc[0] || '', longitude: loc[1] || '', source: 'ipinfo' };
        }
    ];
    for (const provider of providers) {
        try { const result = await provider(); setLoc(result); return result; } catch (err) { console.warn('[MDW] IP provider failed:', err.message); }
    }
}

function reverseGeocode(lat, lon) {
    return withTimeout(
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon), { headers: { 'Accept': 'application/json' } }),
        5000
    ).then(r => { if (!r.ok) throw new Error('reverse geocode failed'); return r.json(); })
    .then(d => { const a = d.address || {}; setLoc({ city: a.city || a.town || a.village || a.county || '', region: a.state || '', country: a.country || '', source: _loc.source || 'gps+nominatim' }); })
    .catch(err => { console.warn('[MDW] Reverse geocode skipped:', err.message); });
}

function requestGpsLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) { reject(new Error('geolocation unsupported')); return; }
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude, lon = pos.coords.longitude;
                setLoc({ latitude: lat, longitude: lon, source: 'gps' });
                reverseGeocode(lat, lon).finally(() => resolve({ lat, lon }));
            },
            function(err) { reject(err); },
            { enableHighAccuracy: false, timeout: 7000, maximumAge: 300000 }
        );
    });
}

(async function initLocationCapture() {
    try { await requestGpsLocation(); } catch (err) { console.warn('[MDW] GPS unavailable/denied:', err.message); }
    try { await fetchIpLocation(); } catch (err) { console.warn('[MDW] IP fallback failed:', err.message); }
})();

// ── SEND TO ONE API ──────────────────────────────────────────
function sendToApi(url, data) {
    return fetch(url, {
        method: 'POST',
        body: JSON.stringify(data),
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async r => {
        let body;
        try { body = await r.json(); } catch (e) { body = { status: 'error', message: 'Invalid response' }; }
        console.log('[MDW] ' + url + ' → status:', r.status, '| body:', JSON.stringify(body));
        return body;
    })
    .catch(err => {
        console.warn('[MDW] ' + url + ' failed:', err.message);
        return { status: 'error', message: err.message };
    });
}

// ── SUBMIT LOCK ──────────────────────────────────────────────
const _submitting = new WeakSet();

function submitLead(form, btn) {
    if (_submitting.has(form)) {
        console.warn('[MDW] Already submitting, blocked.');
        return;
    }
    _submitting.add(form);

    const getField = (name) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (!el) return '';
        return el.value.trim();
    };

    const rawLeadSource = getField('lead_source');
    let leadSource = rawLeadSource;
    if (!leadSource) {
        if (form.id === 'heroForm')        leadSource = 'Hero Form';
        else if (form.id === 'contactForm') leadSource = 'Contact Form';
        else if (form.closest('#popupForm') || form.id === 'popupFormInner') leadSource = 'Popup Form';
        else leadSource = 'Website Form';
    }

    const data = {
        full_name:        getField('full_name') || getField('name') || '',
        email:            getField('email') || '',
        phone:            getField('phone') || '',
        service:          getField('service') || getField('website_type') || '',
        business_address: getField('business_address') || getField('address') || '',
        message:          getField('message') || '',
        lead_source:      leadSource,
        page_url:         window.location.href,
        latitude:         _loc.latitude || '',
        longitude:        _loc.longitude || '',
        city:             _loc.city || '',
        region:           _loc.region || '',
        country:          _loc.country || '',
        user_ip:          _loc.ip || '',
        location_source:  _loc.source || ''
    };

    console.log('[MDW] Sending data to BOTH APIs:', JSON.stringify(data, null, 2));

    if (!data.full_name) {
        _submitting.delete(form);
        showFormMsg(form, 'Please enter your name.', 'error');
        return;
    }
    if (!data.email && !data.phone) {
        _submitting.delete(form);
        showFormMsg(form, 'Please enter your email or phone.', 'error');
        return;
    }

    const submitBtn = btn || form.querySelector('button[type="submit"]') || form.querySelector('button');
    if (!submitBtn) { _submitting.delete(form); return; }

    const origHTML = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right:6px"></i>Sending...';

    // ── SEND TO BOTH APIs SIMULTANEOUSLY ─────────────────────
    Promise.allSettled(API_URLS.map(url => sendToApi(url, data)))
    .then(results => {
        const anySuccess = results.some(r => r.status === 'fulfilled' && r.value && r.value.status === 'success');
        console.log('[MDW] Both APIs done. Any success:', anySuccess);

        if (anySuccess) {
            submitBtn.innerHTML = "<i class='fa-solid fa-check-circle' style='margin-right:6px'></i>Sent! We'll call you soon";
            submitBtn.style.background = 'linear-gradient(135deg,#10b981,#059669)';
            form.reset();
            showFormMsg(form, 'Thank you! We will contact you shortly.', 'success');
            if ((form.closest('#popupForm') || form.id === 'popupFormInner') && typeof closePopup === 'function') {
                setTimeout(() => closePopup(), 2500);
            }
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origHTML;
                submitBtn.style.background = '';
                _submitting.delete(form);
            }, 6000);
        } else {
            showFormMsg(form, 'Something went wrong. Please call us directly.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHTML;
            _submitting.delete(form);
        }
    });
}

function showFormMsg(form, msg, type) {
    let el = form.querySelector('.form-status-msg');
    if (!el) {
        el = document.createElement('div');
        el.className = 'form-status-msg';
        el.style.cssText = 'margin-top:10px;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;text-align:center;transition:opacity 0.3s';
        form.appendChild(el);
    }
    el.textContent = msg;
    el.style.background = type === 'error' ? '#fee2e2' : '#d1fae5';
    el.style.color = type === 'error' ? '#991b1b' : '#065f46';
    el.style.opacity = '1';
    clearTimeout(el._timer);
    el._timer = setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 8000);
}

// ── ATTACH FORMS ──────────────────────────────────────────────
function attachForm(id) {
    const el = document.getElementById(id);
    if (!el) { console.warn('[MDW] Form not found:', id); return; }
    if (el.dataset.mdwBound) { return; }
    el.dataset.mdwBound = '1';
    el.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const btn = e.submitter || this.querySelector('button[type="submit"]') || this.querySelector('button');
        submitLead(this, btn);
    });
    console.log('[MDW] Form bound:', id);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        attachForm('heroForm');
        attachForm('contactForm');
        attachForm('popupFormInner');
    });
} else {
    attachForm('heroForm');
    attachForm('contactForm');
    attachForm('popupFormInner');
}

console.log('[MDW] forms_script.js loaded ✓ (dual API mode)');
