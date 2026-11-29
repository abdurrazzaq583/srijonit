# Hotspot Reseller Panel — merged features

This document describes the hotspot reseller features that were merged into the
existing ISP platform (`Reseller` → sub-reseller hierarchy) together with the
Access Point (Device Watcher) module.

All pages live in the **reseller panel** (`/reseller/...`) except the recharge
approval queue, which is in the **admin panel** (`/admin/reseller-recharges`).

---

## 1. Modules added to the reseller panel

| Menu | URL | Purpose |
| ---- | --- | ------- |
| Hotspot Users | `/reseller/hotspot-users` | সব hotspot user (huser) এক জায়গায় — bill, buy cost, profit, expiry |
| Create Hotspot User | `/reseller/hotspot-users/create` | প্যাকেজ বেছে user + invoice + balance debit + receipt print |
| Manage Users | `/reseller/hierarchy` | নিজের branch (reseller + sub-resellers), tier, pricing, transfer |
| Recharge | `/reseller/recharges` | bKash/Nagad recharge request, sub-reseller approval, direct transfer |
| Access Points | `/reseller/access-points` | Device watcher — UP/DOWN, ONU MAC/power, port forward, ping |
| Invoice Reports | `/reseller/invoices/report` | Filter + per-account profit summary + print/CSV |

Admin side: **Reseller Recharges** (`/admin/reseller-recharges`) — top-level
reseller-দের recharge request approve/reject.

---

## 2. Hierarchy & balances

* `resellers.parent_id` দিয়ে 3-tier tree: **Admin → Reseller → Sub-Reseller**.
* `Reseller::branch()` = নিজে + সব descendant; `children()` = direct child.
* Per-package pricing থাকে `reseller_selling_packages` pivot-এ:
  `regular_price` (customer price), `buy_price` (child-এর cost), `is_active`.
  Pivot না থাকলে `ResellerService::getResellerCost()` fallback.
* Rules (server-side validated):
  * `buy_price` ≥ নিজের cost,
  * `regular_price` ≥ `buy_price`.
* **Recharge flow**
  * Sub-reseller request → `approver_id` = parent; parent approve করলে parent-এর
    balance থেকে debit হয়ে child-কে credit হয়.
  * Top-level reseller request → `approver_id = null`; ISP admin approve করে.
  * Direct transfer (parent → child) সাথে সাথে approved record হিসেবে save হয়.
* সব balance movement `ResellerService` দিয়ে হয়, তাই `reseller_balances`
  ledger-এ audit trail থাকে.

## 3. Hotspot user creation

`ResellerHotspotUserController::store()` একই transaction-এ:

1. `clients` row (zone, package, router, expiry),
2. `client_invoices` row (`amount` = regular, `cost_amount` = buy,
   `payment_method` = `cash`/`balance`),
3. reseller balance debit (`buy_price`),
4. optional MikroTik binding (`MikroTikService::addHotspotUser`).

* `cash` → invoice **paid**; `balance` (due) → invoice **unpaid**.
* সফল হলে session `hotspot_receipt`-এ receipt data যায় → create page-এ
  print-ready receipt দেখায়.
* Username auto-numbering: `huser` + (max existing number + 1).
* `clients.registered_by` enum-এ `reseller` নেই, তাই reseller-created user
  `admin` হিসেবে save হয় (manual/Fix client হিসেবে গণ্য).

## 4. Access Point / Device Watcher

`access_points` টেবিলে নতুন কলাম:

`reseller_id, server_name, zone, remote_host, remote_port, onu_mac, onu_power,
check_interval_min, port_forward, last_status_change`

* Admin (`/admin/access-points`) আর reseller — দুই panel থেকেই add/edit করা যায়.
* Reseller শুধু নিজের branch-এর (`reseller_id` in branch) device দেখে/এডিট করে.
* Ping = TCP connect probe (`fsockopen`, 1.5s timeout) — আলাদা ICMP permission লাগে না.
  `Ping All` পুরো branch sweep করে এবং `last_checked_at` / `last_status_change` update করে.

## 5. Permissions

`config/saas.php`-এ নতুন module/action যোগ হয়েছে:

```php
'reseller_modules' => [
    'hotspot_users' => 'Hotspot Users',
    'hierarchy'     => 'Manage Users',
    'recharges'     => 'Recharge & Approvals',
    'access_points' => 'Access Points',
    'invoices'      => 'Invoice Reports',
    // ... existing modules
],

'reseller_actions' => [
    'hotspot_users' => ['view', 'create', 'export'],
    'hierarchy'     => ['view', 'create', 'edit', 'transfer'],
    'recharges'     => ['view', 'request', 'approve'],
    'access_points' => ['view', 'create', 'edit', 'delete', 'ping'],
    'invoices'      => ['view', 'export'],
    // ... existing actions
],
```

`permissions` খালি থাকলে সব module allowed। নির্দিষ্ট module list দিলে শুধু
সেগুলোই nav + route-এ available থাকবে (`reseller.module:*` middleware)।

## 6. Files

**Migrations**

* `2026_11_17_000001_add_watcher_fields_to_access_points_table.php`
* `2026_11_17_000002_create_reseller_recharges_table.php`
* `2026_11_17_000003_add_reseller_pricing_and_invoice_fields.php`

**Models** — `ResellerRecharge` (new), `AccessPoint`, `Reseller`, `Client`,
`ClientInvoice` (extended).

**Services** — `ResellerService::transferBalance()`, `approveRecharge()`,
`rejectRecharge()`.

**Controllers**

* `Reseller\ResellerHierarchyController`
* `Reseller\ResellerRechargeController`
* `Reseller\ResellerHotspotUserController`
* `Reseller\ResellerAccessPointController`
* `Reseller\ResellerInvoiceReportController`
* `Reseller\ResellerDashboardController` (rewritten KPIs)
* `Admin\ResellerRechargeController`

**Views** — `resources/views/reseller/{hierarchy,recharges,hotspot-users,access-points,invoices}/`,
`resources/views/reseller/dashboard.blade.php`,
`resources/views/admin/reseller-recharges/index.blade.php`,
`resources/views/admin/access-points/_watcher-fields.blade.php`.
