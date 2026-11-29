# PATCH — "expire → recharge → login হয় না" (billing software end)

Base: `C:\xampp\htdocs\fullisp`
সমস্যা: expire-এ `disabled=yes` বসে, recharge-এ `disabled=no` **ফিরে আসে না**।
Router (50005) end এখন ঠিক — তাই বাকিটা শুধু এই ৫টা প্যাচ।

ক্রম অনুযায়ী করবেন: **P1 → P2 → P3 → P4 → P5**

---

## P1 — `candidateRouters()`: API router বাদ পড়ে (মূল রোগ)

**ফাইল:** `app/Services/ClientDisconnectService.php`
**লাইন:** 202–219 (`candidateRouters`), 137 (`work`)

### কেন

```php
$secondary = Router::where('auth_mode', 'radius')->get()
```

- 50005 **API মোড** → `$secondary`-তে কখনো আসে না।
- `$primary` আসে `client->router_id` / subscription / `HotspotActive` থেকে।
- expire-এর সময় `work()` নিজেই `HotspotActive::where('client_id')->delete()` করে (line 141) → সূত্র হারায়।
- `router_id` খালি/ভুল হলে (import, plan move) → **enable কোনো router-এই হয় না** → user `disabled=yes` পড়ে থাকে → `invalid username or password`।

### আগে (line 214–216)

```php
        $secondary = Router::where('auth_mode', 'radius')->get()
            ->filter(fn (Router $router) => $this->dialable($router) && ! $primary->contains('id', $router->id))
            ->values();
```

### পরে

```php
        // Secondary = every router that could be holding this client's local
        // user. Listing only RADIUS routers meant an API-mode router (the
        // common case) was never asked to re-enable an account whose client
        // row had lost its router_id: the user stayed disabled on the router
        // and the customer could not log in even after paying.
        $secondary = Router::query()
            ->where(function ($q) use ($client) {
                $q->where('auth_mode', 'radius');

                if (filled($client->hotspot_server)) {
                    $q->orWhere('hotspot_server', $client->hotspot_server);
                } else {
                    $q->orWhereNull('auth_mode')
                        ->orWhere('auth_mode', '!=', 'radius');
                }
            })
            ->get()
            ->filter(fn (Router $router) => $this->dialable($router) && ! $primary->contains('id', $router->id))
            ->values();
```

### `work()` — line 137–139

**আগে**

```php
        if (! $report['matched']) {
            $this->purge($client, $usernames, $secondary, $mode, $report);
        }
```

**পরে**

```php
        // Enabling is idempotent and must not depend on "did anything match".
        // A record already enabled on the wrong router would otherwise leave
        // the real router's user disabled forever.
        if ($mode === 'enable' || ! $report['matched']) {
            $this->purge($client, $usernames, $secondary, $mode, $report);
        }
```

> `disable`-এর আচরণ অপরিবর্তিত থাকল (শুধু matched না হলে secondary) — যাতে ordinary disable-এ পুরো এস্টেট dial না হয়।

---

## P2 — push fail হলে চুপচাপ Accept (দ্বিতীয় রোগ)

**ফাইল:** `app/Services/HotspotApiService.php`
**লাইন:** 275–325 (`ensureRouterAccess`), 100 ও 251 (caller)

### কেন

```php
} catch (\Throwable $e) {
    Log::warning("Hotspot API: access push failed ...");
}
```

Panel "Accept" দেয়, router-এ user বসে না → কাস্টমার fail দেখে, panel কিছু জানে না।
"টাকা কেটে নিল কিন্তু নেট নাই" — এখান থেকেই।

### ১. signature + return বদলান (line 275)

**আগে**

```php
    private function ensureRouterAccess(Client $client, Router $router, string $plainPassword): void
    {
        if (! config('hotspot.provision', true)) {
            return;
        }
```

**পরে**

```php
    private function ensureRouterAccess(Client $client, Router $router, string $plainPassword): bool
    {
        if (! config('hotspot.provision', true)) {
            return true;
        }
```

### ২. RADIUS 가지 (line 305)

```php
                return;
            }
```
→
```php
                return true;
            }
```

### ৩. API login নেই (line 308–312)

**আগে**

```php
            if (blank($router->username)) {
                Log::warning("Hotspot API: router {$router->name} has no API login; cannot push {$client->username}.");

                return;
            }
```

**পরে**

```php
            if (blank($router->username)) {
                Log::error("Hotspot API: router {$router->name} has no API login; cannot push {$client->username}.");

                return false;
            }
```

### ৪. push ফলাফল (line 314–324)

**আগে**

```php
            $result = $this->hotspot->processHotspotLogin((int) $client->id, (int) $router->id, $plainPassword);

            if (! ($result['success'] ?? false)) {
                Log::warning("Hotspot API: could not push {$client->username} to {$router->name}: ".($result['message'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            // Billing has already decided the client is entitled, so a router
            // hiccup must not turn a valid credential into a rejection. It is
            // logged for the operator, and the next attempt retries the push.
            Log::warning("Hotspot API: access push failed for {$client->username}: ".$e->getMessage());
        }
```

**পরে**

```php
            $result = $this->hotspot->processHotspotLogin((int) $client->id, (int) $router->id, $plainPassword);

            if (! ($result['success'] ?? false)) {
                Log::error("Hotspot API: could not push {$client->username} to {$router->name}: ".($result['message'] ?? 'unknown'));

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            // Never hand out an "Accept" for a grant the router did not
            // receive: the customer would pay, be told "OK", and then watch
            // the router reject the login.
            Log::error("Hotspot API: access push failed for {$client->username}: ".$e->getMessage());

            return false;
        }
```

### ৫. caller — `authenticate()` line 99–101

**আগে**

```php
        if ($router) {
            $this->ensureRouterAccess($client, $router, $password);
        }
```

**পরে**

```php
        if ($router) {
            if (! $this->ensureRouterAccess($client, $router, $password)) {
                return $this->reject('Router not reachable, please try again');
            }
        }
```

### ৬. caller — `acceptVoucher()` line 251

একই প্যাটার্ন বসান:

```php
            if (! $this->ensureRouterAccess($client, $router, $password)) {
                return $this->reject('Router not reachable, please try again');
            }
```

> বিকল্প (নরম): `config('hotspot.strict_provision', true)` দিয়ে টগল রাখা — false হলে শুধু log করে Accept।
> শুরুতে **কড়া** রাখাই ভালো, কারণ চুপচাপ Accept-ই আজকের বিভ্রান্তির কারণ।

---

## P3 — `server` DB থেকে নেওয়া হয়, request থেকে নয়

**ফাইল:** `app/Services/HotspotService.php` line 266, 278 · `app/Services/HotspotApiService.php` line 43

### কেন

```php
$server = $client->hotspot_server ?? $router->hotspot_server ?? '';
```

দুই VLAN-এর সেটআপে (`hs-vlan601_HS2`, `hs-vlan602_HS`) `client->hotspot_server` পুরনো/ভুল হলে user **ভুল VLAN-এ বাঁধা** পড়ে → ওই VLAN-এর কাস্টমার ঢুকতে পারে না।

### ১. signature (line 266)

**আগে**

```php
    public function processHotspotLogin(int $clientId, int $routerId, ?string $plainPassword = null): array
```

**পরে**

```php
    public function processHotspotLogin(int $clientId, int $routerId, ?string $plainPassword = null, ?string $serverName = null): array
```

### ২. server নির্বাচন (line 278)

**আগে**

```php
        $server = $client->hotspot_server ?? $router->hotspot_server ?? '';
```

**পরে**

```php
        // The router serving THIS login knows its own server name
        // ($(server-name) in the hotspot page). Prefer it: the client row goes
        // stale whenever a plan or router is moved, and a wrong binding makes
        // the login fail on the VLAN the customer is actually on.
        $server = $serverName ?: ($client->hotspot_server ?? $router->hotspot_server ?? '');
```

> নিচের `in_array($server, $serverNames)` ভ্যালিডেশন আগের মতোই থাক — ভুল নাম এলে প্রথম server-এ fallback করবে।

### ৩. `HotspotApiService::authenticate()` — line 43-এর পরে

```php
        $serverName = trim((string) ($input['server'] ?? $input['server-name'] ?? ''));
```

### ৪. দুই কল-এই ৪র্থ আর্গুমেন্ট

```php
$this->hotspot->processHotspotLogin((int) $client->id, (int) $router->id, $plainPassword, $serverName);
```

(`ensureRouterAccess`-এ `$serverName` পাস করতে হলে ওর signature-ও একইভাবে বাড়াতে হবে — অথবা `$client`-এ বসিয়ে দিন।)

---

## P4 — `removeHotspotUser()` শুধু প্রথমটা মোছে

**ফাইল:** `app/Services/MikroTikService.php` line 416–434

### কেন

RouterOS-এ একই নামে একাধিক local user থাকা বৈধ (failed re-push-এর পর সাধারণত হয়)। `remove` শুধু `$users[0]` মোছে → পুরনোটা পড়ে থাকে → পরের `add` collide করে → push চুপচাপ fail।

### আগে

```php
    public function removeHotspotUser(string $username): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $id = $users[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/user/remove', [
            '=.id='.$id,
        ]);
    }
```

### পরে

```php
    public function removeHotspotUser(string $username): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $removed = false;

        // Duplicate local users with the same name are legal in RouterOS and
        // appear after a failed re-push. Removing only the first one leaves the
        // stale record behind, so the following add() collides and the push
        // fails silently.
        foreach ($users as $user) {
            $id = $user['.id'] ?? null;

            if (! $id) {
                continue;
            }

            if ($this->sendCommand('/ip/hotspot/user/remove', ['=.id='.$id]) !== false) {
                $removed = true;
            }
        }

        return $removed;
    }
```

---

## P5 — PIN আর password দুইটা আলাদা credential

**ফাইল:** `app/Services/HotspotService.php` line 311 · `app/Services/HotspotApiService.php` line 79–85

### কেন

`authenticate()` router-এ **যেটা টাইপ হয়েছে সেটাই** বসায়:

```php
$mikrotikPassword = $plainPassword ?: $client->password;
```

কেউ PIN দিয়ে ঢুকলে router-এ **PIN** বসে, পরে phone/password দিয়ে ঢুকলে fail → "credential drift"।

**বোনাস বাগ:** `$client->password` model-এ **hashed** থাকে, তাই `$plainPassword` null হলে router-এ hash-টা password হয়ে যেতে পারে।

### সমাধান (সহজ ও নিরাপদ) — এক credential

PIN সেট করার সময় `password`-ও একই সেট করুন, অর্থাৎ `pin === password`।
তাহলে যেটাই টাইপ হোক, router-এ একই মান যাবে।

`HotspotService` line 311-এ safety guard যোগ করুন:

```php
        // Never push a hashed value to RouterOS: it would become the literal
        // password and every login would fail.
        $mikrotikPassword = $plainPassword ?: (string) $client->password;

        if ($mikrotikPassword === '' || \Illuminate\Support\Facades\Hash::isHashed($mikrotikPassword)) {
            return ['success' => false, 'message' => 'No plain password available to push'];
        }
```

---

## Deploy করার পর

```bash
php artisan config:clear
php artisan cache:clear
php artisan queue:restart      # queue worker থাকলে বাধ্যতামূলক
```

## টেস্ট চেকলিস্ট

1. একটা টেস্ট client নিন (আসল কাস্টমার নয়)।
2. Panel থেকে expire করুন → router-এ `disabled=yes` দেখুন।
3. Panel থেকে recharge/enable করুন → `disabled=no` **হয়েছে কি না** দেখুন:
   ```
   /ip hotspot user print detail where name=<user>
   ```
4. `router_id` খালি করে ৩ নম্বর আবার করুন → **এখনও** `disabled=no` হওয়া চাই (P1-এর পরীক্ষা)।
5. Router API বন্ধ/ভুল password করে দেখুন → panel **Reject** দিচ্ছে কি না (P2-এর পরীক্ষা), চুপচাপ Accept নয়।
6. দুই VLAN-এ একই username দিয়ে টেস্ট → সঠিক `server` বাঁধছে কি না (P3)।

## রোলব্যাক

কোড git-এ না থাকলে আগে কপি রাখুন:

```bash
cp app/Services/ClientDisconnectService.php  /backup/
cp app/Services/HotspotApiService.php        /backup/
cp app/Services/HotspotService.php           /backup/
cp app/Services/MikroTikService.php          /backup/
```
