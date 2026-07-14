import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  scenarios: {
    competing_checkouts: {
      executor: 'per-vu-iterations',
      vus: Number(__ENV.VUS || 10),
      iterations: 1,
      maxDuration: '30s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.20'],
    http_req_duration: ['p(95)<1000'],
  },
};

const baseUrl = __ENV.BASE_URL || 'http://localhost:8080/api/v1';
const token = __ENV.TOKEN;
const productId = Number(__ENV.PRODUCT_ID || 1);

export default function () {
  const response = http.post(
    `${baseUrl}/orders`,
    JSON.stringify({ items: [{ product_id: productId, quantity: 1 }] }),
    {
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        'Idempotency-Key': `k6-${__VU}-${Date.now()}`,
      },
    },
  );

  check(response, {
    'created or rejected for inventory': (r) => r.status === 201 || r.status === 409,
  });

  sleep(0.2);
}
