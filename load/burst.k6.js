import http from 'k6/http';
import { check, sleep } from 'k6';
import { SharedArray } from 'k6/data';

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
};

function params(name, token) {
  return { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' }, timeout: '60s', tags: { name } };
}

let sessionDone = false;   // satu sesi presensi per VU (per perangkat), tanpa retry

export default function () {
  const token = tokens[__VU - 1];

  if (!sessionDone) {
    sessionDone = true;
    const home = http.get(`${BASE}/api/home`, params('home', token));
    check(home, { 'home 200': (r) => r.status === 200 });

    const res = http.post(`${BASE}/api/attendance`, {
      type: 'in',
      latitude: '-0.4675',
      longitude: '117.1563',
      client_key: `bench:${RUN_ID}:${__VU}`,
      photo: http.file(photo, 'photo.jpg', 'image/jpeg'),
    }, params('attendance', token));
    check(res, { 'presensi 201': (r) => r.status === 201 });

    http.get(`${BASE}/api/home`, params('home', token));                 // muat ulang setelah presensi
    http.get(`${BASE}/api/attendance/history`, params('history', token));
  } else {
    http.get(`${BASE}/api/sync/versions`, params('sync', token));       // aplikasi tetap terbuka
  }
  sleep(1);
}
