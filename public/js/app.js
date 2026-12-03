'use strict';

function openModal(id) {
  var m = document.getElementById(id);
  if (m) {
    m.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(id) {
  var m = typeof id === 'string' ? document.getElementById(id) : id;
  if (m) {
    m.classList.add('hidden');
    document.body.style.overflow = '';
  }
}

function openMobileDrawer() {
  var bd = document.getElementById('mobileDrawerBackdrop');
  var dr = document.getElementById('mobileDrawer');
  if (bd) bd.classList.add('open');
  if (dr) dr.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeMobileDrawer() {
  var bd = document.getElementById('mobileDrawerBackdrop');
  var dr = document.getElementById('mobileDrawer');
  if (bd) bd.classList.remove('open');
  if (dr) dr.classList.remove('open');
  document.body.style.overflow = '';
}

var _toastTimer = null;
function showToast(msg, type) {
  var el = document.getElementById('toastEl');
  if (!el) {
    el = document.createElement('div');
    el.id = 'toastEl';
    document.body.appendChild(el);
  }
  el.className = 'toast-notif toast-' + (type || 'success') + ' show';
  el.textContent = msg;
  clearTimeout(_toastTimer);
  _toastTimer = setTimeout(function () {
    el.classList.remove('show');
  }, 4200);
}

function startLiveClock() {
  var clockEls = document.querySelectorAll('[data-live-clock]');
  var dateEls = document.querySelectorAll('[data-live-date]');
  if (!clockEls.length && !dateEls.length) return;

  function tick() {
    var now = new Date();
    var timeStr = now.toLocaleTimeString('en-US', {
      hour: 'numeric',
      minute: '2-digit',
      second: '2-digit',
      hour12: true
    });
    var dateStr = now.toLocaleDateString('en-US', {
      weekday: 'short',
      month: 'short',
      day: 'numeric',
      year: 'numeric'
    });
    clockEls.forEach(function (el) { el.textContent = timeStr; });
    dateEls.forEach(function (el) { el.textContent = dateStr; });
  }
  tick();
  setInterval(tick, 1000);
}

function initTablePagination() {
  document.querySelectorAll('.data-table').forEach(function (table, index) {
    var tbody = table.tBodies[0];
    if (!tbody) return;

    var rows = Array.prototype.filter.call(tbody.rows, function (row) {
      return !row.querySelector('td[colspan]');
    });
    if (!rows.length) return;

    var pageSize = 5;
    var currentPage = 1;
    var controls = document.createElement('div');
    controls.className = 'table-pagination';

    var sizeLabel = document.createElement('label');
    var sizeSelect = document.createElement('select');
    sizeSelect.className = 'table-page-size';
    sizeSelect.id = 'table-page-size-' + index;
    sizeLabel.htmlFor = sizeSelect.id;
    sizeLabel.textContent = 'Rows per page';

    [5, 10, 15, 20].forEach(function (size) {
      var option = document.createElement('option');
      option.value = String(size);
      option.textContent = String(size);
      sizeSelect.appendChild(option);
    });

    var summary = document.createElement('span');
    summary.className = 'table-page-summary';
    summary.setAttribute('aria-live', 'polite');

    var nav = document.createElement('div');
    nav.className = 'table-page-nav';

    var previousButton = document.createElement('button');
    previousButton.type = 'button';
    previousButton.className = 'btn btn-sm btn-secondary';
    previousButton.textContent = 'Previous';
    previousButton.setAttribute('aria-label', 'Previous table page');

    var nextButton = document.createElement('button');
    nextButton.type = 'button';
    nextButton.className = 'btn btn-sm btn-secondary';
    nextButton.textContent = 'Next';
    nextButton.setAttribute('aria-label', 'Next table page');

    nav.appendChild(previousButton);
    nav.appendChild(nextButton);
    controls.appendChild(sizeLabel);
    controls.appendChild(sizeSelect);
    controls.appendChild(summary);
    controls.appendChild(nav);

    var tableWrap = table.closest('.table-wrap');
    if (tableWrap && tableWrap.parentNode) {
      tableWrap.parentNode.insertBefore(controls, tableWrap);
    } else {
      table.parentNode.insertBefore(controls, table);
    }

    function renderPage() {
      var pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
      currentPage = Math.min(currentPage, pageCount);
      var firstRow = (currentPage - 1) * pageSize;
      var lastRow = Math.min(firstRow + pageSize, rows.length);

      rows.forEach(function (row, rowIndex) {
        row.hidden = rowIndex < firstRow || rowIndex >= lastRow;
      });

      summary.textContent = 'Showing ' + (firstRow + 1) + '–' + lastRow + ' of ' + rows.length;
      previousButton.disabled = currentPage === 1;
      nextButton.disabled = currentPage === pageCount;
    }

    sizeSelect.addEventListener('change', function () {
      pageSize = Number(sizeSelect.value);
      currentPage = 1;
      renderPage();
    });
    previousButton.addEventListener('click', function () {
      if (currentPage > 1) {
        currentPage -= 1;
        renderPage();
      }
    });
    nextButton.addEventListener('click', function () {
      if (currentPage < Math.ceil(rows.length / pageSize)) {
        currentPage += 1;
        renderPage();
      }
    });

    renderPage();
  });
}

function initAvatarPreviews() {
  document.querySelectorAll('[data-avatar-preview]').forEach(function (input) {
    var preview = document.getElementById(input.getAttribute('data-avatar-preview'));
    var previewUrl = null;
    if (!preview) return;

    input.addEventListener('change', function () {
      if (!input.files || !input.files.length) return;
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(input.files[0]);
      preview.src = previewUrl;
    });
  });
}

/* ============================================================================
   LIVE WEATHER INTEGRATION (Open-Meteo Free Weather API, No API Key Required)
   ============================================================================ */
var PH_MUNICIPALITY_COORDS = {
  'isulan':        { lat: 6.6294, lon: 124.6050, name: 'Isulan, Sultan Kudarat' },
  'sultan kudarat':{ lat: 6.6294, lon: 124.6050, name: 'Isulan, Sultan Kudarat' },
  'bambad':        { lat: 6.6520, lon: 124.5900, name: 'Bambad, Isulan, Sultan Kudarat' },
  'kalawag':       { lat: 6.6294, lon: 124.6050, name: 'Kalawag, Isulan, Sultan Kudarat' },
  'kenram':        { lat: 6.6380, lon: 124.5980, name: 'Kenram, Isulan, Sultan Kudarat' },
  'dansuli':       { lat: 6.6150, lon: 124.5950, name: 'Dansuli, Isulan, Sultan Kudarat' },
  'laguilayan':    { lat: 6.6450, lon: 124.6220, name: 'Laguilayan, Isulan, Sultan Kudarat' }
};

function wxDegToCompass(deg) {
  var dirs = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
  return dirs[Math.round((deg % 360) / 22.5) % 16] || 'E';
}

function wxDescribeCode(code) {
  if (code === 0) return 'Clear Sky';
  if (code <= 3) return 'Partly Cloudy';
  if (code <= 48) return 'Hazy / Fog';
  if (code <= 67) return 'Rain Showers';
  if (code <= 82) return 'Heavy Rain';
  return 'Thunderstorm';
}

function wxAdvisoryText(role, temp, rainProb, code) {
  var isRainy = code >= 51 || rainProb >= 50;
  var isHot = temp >= 34;

  if (role === 'supplier') {
    if (isRainy) return 'Rain risk (' + rainProb + '%) along pickup corridors. Bring tarps/crates for farm-gate pickups.';
    if (isHot) return 'Warm dry pickup conditions (' + Math.round(temp) + '°C). Schedule morning pickups for leafy greens.';
    return 'Clear arterial road conditions. Smooth farm-gate Supplier Pickup window active.';
  }
  if (role === 'ag_worker') {
    if (isRainy) return 'High rain risk (' + rainProb + '%). Advise barangay farmers on post-harvest drying & drainage.';
    return 'Favorable barangay field visit weather. Ideal window for crop pricing & farmer onboarding.';
  }
  if (role === 'lgu_admin') {
    if (isRainy) return 'Wet weather alert (' + rainProb + '% rain). Monitor perishable crops for post-harvest spoilage risk.';
    return 'Stable municipal harvest conditions. Active farm-gate pickup logistics running normally.';
  }
  if (isRainy) return 'Rain expected (' + rainProb + '% chance). Cover harvested sacks & secure livestock pens.';
  if (isHot) return 'High heat index. Harvest greens early morning & ensure hydration/shade for livestock.';
  return 'Favorable harvest & farm-gate pickup window. Keep produce shaded prior to supplier arrival.';
}

function resolveCoords(locationStr) {
  var lower = (locationStr || '').toLowerCase();
  var keys = Object.keys(PH_MUNICIPALITY_COORDS);
  for (var i = 0; i < keys.length; i++) {
    if (lower.indexOf(keys[i]) !== -1) {
      return Promise.resolve(PH_MUNICIPALITY_COORDS[keys[i]]);
    }
  }
  var q = encodeURIComponent((locationStr || 'Isulan Sultan Kudarat').split(',')[0].trim() + ', Philippines');
  return fetch('https://geocoding-api.open-meteo.com/v1/search?name=' + q + '&count=1&language=en&format=json')
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d && d.results && d.results.length) {
        return { lat: d.results[0].latitude, lon: d.results[0].longitude, name: d.results[0].name };
      }
      return PH_MUNICIPALITY_COORDS.isulan;
    })
    .catch(function () { return PH_MUNICIPALITY_COORDS.isulan; });
}

function reverseGeocodeDevice(lat, lon, fallbackLabel) {
  var url = 'https://api.bigdatacloud.net/data/reverse-geocode-client?latitude='
    + encodeURIComponent(lat)
    + '&longitude=' + encodeURIComponent(lon)
    + '&localityLanguage=en';

  return fetch(url)
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (!d) return fallbackLabel;
      var parts = [];
      if (d.locality || d.city) parts.push(d.locality || d.city);
      if (d.principalSubdivision && parts.indexOf(d.principalSubdivision) === -1) {
        parts.push(d.principalSubdivision);
      }
      return parts.length ? parts.join(', ') : (d.countryName || fallbackLabel);
    })
    .catch(function () {
      return lat.toFixed(3) + ', ' + lon.toFixed(3);
    });
}

function getDeviceCoordinates(forceRefresh) {
  if (!forceRefresh) {
    try {
      var saved = sessionStorage.getItem('anihan_device_coords');
      if (saved) {
        var parsed = JSON.parse(saved);
        if (parsed && (Date.now() - parsed.ts < 600000)) {
          return Promise.resolve(parsed.coords);
        }
      }
    } catch (e) {}
  }

  if (!navigator.geolocation) {
    return Promise.reject(new Error('Geolocation not supported'));
  }

  return new Promise(function (resolve, reject) {
    navigator.geolocation.getCurrentPosition(
      function (pos) {
        var baseCoords = {
          lat: pos.coords.latitude,
          lon: pos.coords.longitude,
          source: 'device'
        };
        reverseGeocodeDevice(baseCoords.lat, baseCoords.lon, 'Device Location').then(function (placeName) {
          baseCoords.name = placeName;
          try {
            sessionStorage.setItem('anihan_device_coords', JSON.stringify({ ts: Date.now(), coords: baseCoords }));
          } catch (e) {}
          resolve(baseCoords);
        });
      },
      function (err) {
        reject(err);
      },
      { enableHighAccuracy: false, timeout: 6500, maximumAge: 300000 }
    );
  });
}

function applyWeatherToWidget(el, data, coords) {
  var cur = data.current || {};
  var daily = data.daily || {};
  var role = el.getAttribute('data-role') || 'farmer';

  var temp = Math.round(cur.temperature_2m || 30);
  var hum = Math.round(cur.relative_humidity_2m || 70);
  var heat = Math.round(cur.apparent_temperature || (temp + 3));
  var windSpd = Math.round(cur.wind_speed_10m || 12);
  var windDir = wxDegToCompass(cur.wind_direction_10m || 90);
  var code = cur.weather_code != null ? cur.weather_code : 1;
  var rainProb = (daily.precipitation_probability_max && daily.precipitation_probability_max[0] != null)
    ? Math.round(daily.precipitation_probability_max[0])
    : 15;

  var q = function (sel) { return el.querySelector(sel); };
  if (coords && coords.name && q('[data-wx-loc]')) {
    q('[data-wx-loc]').textContent = coords.name;
  }
  var srcTag = (coords && coords.source === 'device') ? 'DEVICE GPS' : 'REGISTERED BARANGAY';
  if (q('[data-wx-temp]')) q('[data-wx-temp]').innerHTML = temp + '&deg;';
  if (q('[data-wx-cond]')) q('[data-wx-cond]').textContent = wxDescribeCode(code);
  if (q('[data-wx-badge]')) q('[data-wx-badge]').innerHTML = '&#9899; ' + srcTag + ' &bull; ' + wxDescribeCode(code).toUpperCase();
  if (q('[data-wx-advisory]')) q('[data-wx-advisory]').textContent = wxAdvisoryText(role, temp, rainProb, code);
  if (q('[data-wx-humidity]')) q('[data-wx-humidity]').textContent = hum + '%';
  if (q('[data-wx-rain]')) q('[data-wx-rain]').textContent = rainProb + '%';
  if (q('[data-wx-heat]')) q('[data-wx-heat]').innerHTML = heat + '&deg;C';
  if (q('[data-wx-wind]')) q('[data-wx-wind]').textContent = windSpd + ' km/h ' + windDir;

  var fcWrap = q('[data-wx-forecast]');
  if (fcWrap && daily.time && daily.time.length) {
    var html = '';
    for (var i = 0; i < Math.min(3, daily.time.length); i++) {
      var dt = new Date(daily.time[i] + 'T00:00:00');
      var lbl = i === 0 ? 'Today' : dt.toLocaleDateString('en-US', { weekday: 'short' });
      var tmax = Math.round(daily.temperature_2m_max[i]);
      var tmin = Math.round(daily.temperature_2m_min[i]);
      var rpop = daily.precipitation_probability_max ? Math.round(daily.precipitation_probability_max[i] || 0) : 0;
      html += '<div class="wx-fc-day"><span>' + lbl + '</span><strong>' + tmax + '°/' + tmin + '°</strong><span>' + rpop + '% rain</span></div>';
    }
    fcWrap.innerHTML = html;
  }
}

function loadWeatherForCoords(el, coords, forceRefresh) {
  var cacheKey = 'anihan_wx_' + coords.lat.toFixed(2) + '_' + coords.lon.toFixed(2);
  if (!forceRefresh) {
    try {
      var cached = sessionStorage.getItem(cacheKey);
      if (cached) {
        var parsed = JSON.parse(cached);
        if (parsed && (Date.now() - parsed.ts < 600000)) {
          applyWeatherToWidget(el, parsed.data, coords);
          return;
        }
      }
    } catch (e) {}
  }

  var url = 'https://api.open-meteo.com/v1/forecast'
    + '?latitude=' + coords.lat
    + '&longitude=' + coords.lon
    + '&current=temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m,wind_direction_10m'
    + '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max'
    + '&timezone=auto&forecast_days=3';

  fetch(url)
    .then(function (res) { return res.json(); })
    .then(function (data) {
      if (data && data.current) {
        try { sessionStorage.setItem(cacheKey, JSON.stringify({ ts: Date.now(), data: data })); } catch (e) {}
        applyWeatherToWidget(el, data, coords);
      }
    })
    .catch(function () {
      var badge = el.querySelector('[data-wx-badge]');
      if (badge) badge.innerHTML = '&#9899; AGROMET OFFLINE FALLBACK';
    });
}

function initLiveWeatherWidgets() {
  var widgets = document.querySelectorAll('[data-weather-widget]');
  if (!widgets.length) return;

  widgets.forEach(function (el) {
    var fallbackLoc = el.getAttribute('data-location') || 'Isulan, Sultan Kudarat';
    var gpsBtn = el.querySelector('[data-wx-gps-btn]');

    function runLookup(forceGps) {
      var badge = el.querySelector('[data-wx-badge]');
      if (badge) badge.innerHTML = '&#9899; DETECTING DEVICE LOCATION...';

      getDeviceCoordinates(forceGps)
        .then(function (deviceCoords) {
          loadWeatherForCoords(el, deviceCoords, forceGps);
        })
        .catch(function () {
          resolveCoords(fallbackLoc).then(function (fbCoords) {
            fbCoords.source = 'barangay';
            fbCoords.name = fallbackLoc;
            loadWeatherForCoords(el, fbCoords, false);
          });
        });
    }

    if (gpsBtn) {
      gpsBtn.addEventListener('click', function () {
        runLookup(true);
      });
    }

    runLookup(false);
  });
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var m = btn.closest('.modal-backdrop');
      if (m) closeModal(m.id);
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach(function (m) {
    m.addEventListener('click', function (e) {
      if (e.target === m) closeModal(m.id);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach(function (m) {
        closeModal(m.id);
      });
      closeMobileDrawer();
    }
  });

  initTablePagination();
  initAvatarPreviews();
  startLiveClock();
  initLiveWeatherWidgets();
});
