import http from 'k6/http';
import { check, sleep } from 'k6';
import { SharedArray } from 'k6/data';
import { Rate } from 'k6/metrics';

// Proporsi request yang melebihi batas layanan (SLO) 2 detik.
const slow = new Rate('slow_over_2s');
const SLO_MS = 2000;

const tokens = new SharedArray('tokens', () => JSON.parse(open('/runtime/tokens.json')));
const photo = open('/load/photo.jpg', 'b');
const BASE = __ENV.BASE_URL || 'http://nginx';
const RUN_ID = __ENV.RUN_ID || 'dev';

export const options = {
  scenarios: {
    burst: {
      executor: 'ramping-vus',
      startVUs: 0,
      gracefulStop: '60s',
      stages: [
        { duration: '30s', target: 100 },
        { duration: '30s', target: 200 },
        { duration: '50s', target: 500 },
        { duration: '10s', target: 500 },
      ],
    },
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
  // Threshold di bawah selalu lulus; fungsinya hanya agar k6 menyimpan statistik per endpoint
  // di summary.json. Beban dan alur pengguna tidak berubah.
  thresholds: {
    'http_req_duration{name:home}': ['max>=0'],
    'http_req_duration{name:attendance}': ['max>=0'],
    'http_req_duration{name:history}': ['max>=0'],
    'http_req_duration{name:sync}': ['max>=0'],
    'http_req_failed{name:home}': ['rate>=0'],
    'http_req_failed{name:attendance}': ['rate>=0'],
    'http_req_failed{name:history}': ['rate>=0'],
    'http_req_failed{name:sync}': ['rate>=0'],
    'slow_over_2s': ['rate>=0'],
    'slow_over_2s{name:home}': ['rate>=0'],
    'slow_over_2s{name:attendance}': ['rate>=0'],
    'slow_over_2s{name:history}': ['rate>=0'],
    'slow_over_2s{name:sync}': ['rate>=0'],
  },
};

function record(res, name) {
  slow.add(res.timings.duration > SLO_MS, { name });
  return res;
}

function params(name, token) {
  return { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' }, timeout: '60s', tags: { name } };
}

let sessionDone = false;   // satu sesi presensi per VU (per perangkat), tanpa retry

export default function () {
  const token = tokens[__VU - 1];

  if (!sessionDone) {
    sessionDone = true;
    const home = record(http.get(`${BASE}/api/home`, params('home', token)), 'home');
    check(home, { 'home 200': (r) => r.status === 200 });

    const res = http.post(`${BASE}/api/attendance`, {
      type: 'in',
      latitude: '-0.4675',
      longitude: '117.1563',
      client_key: `bench:${RUN_ID}:${__VU}`,
      photo: http.file(photo, 'photo.jpg', 'image/jpeg'),
    }, params('attendance', token));
    record(res, 'attendance');
    check(res, { 'presensi 201': (r) => r.status === 201 });

    record(http.get(`${BASE}/api/home`, params('home', token)), 'home');               // muat ulang setelah presensi
    record(http.get(`${BASE}/api/attendance/history`, params('history', token)), 'history');
  } else {
    record(http.get(`${BASE}/api/sync/versions`, params('sync', token)), 'sync');     // aplikasi tetap terbuka
  }
  sleep(1);
}
