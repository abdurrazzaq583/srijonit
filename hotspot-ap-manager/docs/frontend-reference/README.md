# Frontend Reference

Open `index.html` directly in a browser. The reference uses only local HTML, CSS, and JavaScript—no build step or package install is needed.

## Included

- Responsive Monitoring / Business / System sidebar navigation.
- Dashboard, Access Points, DHCP Clients, IP / ARP, Active Users, Device Tracking, Billing, Events, and Settings screens.
- Search, table filters, sticky page tools/table headings, responsive tables, sample AP details dialog, theme toggle, and mobile menu.
- Sample values based on the project’s current UI vocabulary.

## Important

All rows and counters in this reference are mock data. It does not authenticate, call MikroTik, or write to SQLite. Backend endpoint notes are in the developer guide. To integrate it, replace the `sample` object and mock button handlers in `app.js` with authenticated `fetch()` calls; use `credentials: 'same-origin'` so the session cookie is sent.

| UI screen | Suggested live API |
|---|---|
| Dashboard | `GET /api/overview` |
| Access Points | `GET /api/aps` |
| DHCP Clients | `GET /api/clients` |
| IP / ARP List | `GET /api/arp` |
| Active Users | `GET /api/active` |
| Device Tracking | `GET /api/clients?limit=2000`, then `GET /api/clients/:mac` |
| Billing & Portal | `GET /api/packages`, `GET /api/orders`, `GET /api/portal/offer?mac=` |
| Events | `GET /api/events` |
| Settings | `GET /api/settings`, `GET /api/system` |

## Suggested integration pattern

```js
async function getJson(path) {
  const response = await fetch(path, { credentials: 'same-origin' });
  const body = await response.json();
  if (!response.ok) throw new Error(body.error || `HTTP ${response.status}`);
  return body;
}

// Example: replace the static AP rows with current backend data.
const aps = await getJson('/api/aps');
```

Use `textContent` or an HTML escaping helper for API values before displaying them. Keep form validation and authorization on the backend; hiding a UI button does not protect an API route.
