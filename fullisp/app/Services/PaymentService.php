<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    private array $gateways = [
        'bkash' => [
            'base_url' => 'https://tokenized.pay.bka.sh/v1.2.0-beta',
            'app_key' => '',
            'app_secret' => '',
            'username' => '',
            'password' => '',
        ],
        'rocket' => [
            'base_url' => 'https://sandbox.rocketbank.net/api/v1',
            'user_id' => '',
            'user_password' => '',
        ],
        'nagad' => [
            'base_url' => 'https://sandbox.mynagad.com/api/dfs',
            'merchant_id' => '',
            'public_key' => '',
            'private_key' => '',
        ],
        'dgepay' => [
            'base_url' => 'https://apiv2.dgepay.net/dipon/v3',
            'client_id' => '',
            'client_secret' => '',
            'client_api_key' => '',
        ],
        'eps' => [
            'base_url' => 'https://sandboxpgapi.eps.com.bd/v1',
            'username' => '',
            'password' => '',
            'hash_key' => '',
            'merchant_id' => '',
            'store_id' => '',
        ],
        'paystation' => [
            'base_url' => 'https://sandbox.paystation.com.bd',
            'merchant_id' => '',
            'password' => '',
        ],
        'demo' => [],
    ];

    private \Closure $setting;

    public string $callbackPrefix = 'payment.callback';

    public function __construct(?callable $setting = null)
    {
        $this->setting = $setting
            ? \Closure::fromCallable($setting)
            : static fn (string $key, $default = null) => Setting::get($key, $default);

        $get = $this->setting;

        $this->gateways['bkash']['base_url'] = $get('bkash_api_url', config('payment.bkash.base_url', 'https://tokenized.pay.bka.sh/v1.2.0-beta'));
        $this->gateways['bkash']['app_key'] = $get('bkash_app_key', config('payment.bkash.app_key', ''));
        $this->gateways['bkash']['app_secret'] = $get('bkash_app_secret', config('payment.bkash.app_secret', ''));
        $this->gateways['bkash']['username'] = $get('bkash_username', config('payment.bkash.username', ''));
        $this->gateways['bkash']['password'] = $get('bkash_password', config('payment.bkash.password', ''));
        $this->gateways['rocket']['base_url'] = $get('rocket_api_url', config('payment.rocket.base_url', 'https://sandbox.rocketbank.net/api/v1'));
        $this->gateways['rocket']['user_id'] = $get('rocket_user_id', config('payment.rocket.user_id', ''));
        $this->gateways['rocket']['user_password'] = $get('rocket_password', config('payment.rocket.user_password', ''));
        $this->gateways['nagad']['base_url'] = $get('nagad_api_url', config('payment.nagad.base_url', 'https://sandbox.mynagad.com/api/dfs'));
        $this->gateways['nagad']['merchant_id'] = $get('nagad_merchant_id', config('payment.nagad.merchant_id', ''));
        $this->gateways['nagad']['public_key'] = $get('nagad_public_key', config('payment.nagad.public_key', ''));
        $this->gateways['nagad']['private_key'] = $get('nagad_private_key', config('payment.nagad.private_key', ''));
        $this->gateways['dgepay']['base_url'] = $get('dgepay_api_url', 'https://apiv2.dgepay.net/dipon/v3');
        $this->gateways['dgepay']['client_id'] = $get('dgepay_client_id', '');
        $this->gateways['dgepay']['client_secret'] = $get('dgepay_client_secret', '');
        $this->gateways['dgepay']['client_api_key'] = $get('dgepay_client_api_key', '');
        $this->gateways['eps']['base_url'] = $get('eps_api_url', 'https://sandboxpgapi.eps.com.bd/v1');
        $this->gateways['eps']['username'] = $get('eps_username', '');
        $this->gateways['eps']['password'] = $get('eps_password', '');
        $this->gateways['eps']['hash_key'] = $get('eps_hash_key', '');
        $this->gateways['eps']['merchant_id'] = $get('eps_merchant_id', '');
        $this->gateways['eps']['store_id'] = $get('eps_store_id', '');
        $this->gateways['paystation']['base_url'] = $get('paystation_api_url', 'https://sandbox.paystation.com.bd');
        $this->gateways['paystation']['merchant_id'] = $get('paystation_merchant_id', '');
        $this->gateways['paystation']['password'] = $get('paystation_password', '');
    }

    public function isEnabled(string $gateway): bool
    {
        if ($gateway === 'demo') {
            return true;
        }

        return (bool) ($this->setting)($gateway.'_enabled', false);
    }

    public function isConfigured(string $gateway): bool
    {
        if ($gateway === 'demo') {
            return true;
        }

        $required = [
            'bkash' => ['app_key', 'app_secret', 'username', 'password'],
            'rocket' => ['user_id', 'user_password'],
            'nagad' => ['merchant_id', 'public_key', 'private_key'],
            'dgepay' => ['client_id', 'client_secret', 'client_api_key'],
            'eps' => ['username', 'password', 'hash_key', 'merchant_id', 'store_id'],
            'paystation' => ['merchant_id', 'password'],
        ];

        if (! isset($required[$gateway])) {
            return false;
        }

        foreach ($required[$gateway] as $field) {
            if (empty($this->gateways[$gateway][$field])) {
                return false;
            }
        }

        return true;
    }

    public function processPayment(string $gateway, float $amount, string $invoice, string $phone): array
    {
        return match ($gateway) {
            'bkash' => $this->processBkash($amount, $invoice, $phone),
            'rocket' => $this->processRocket($amount, $invoice, $phone),
            'nagad' => $this->processNagad($amount, $invoice, $phone),
            'dgepay' => $this->processDgepay($amount, $invoice, $phone),
            'eps' => $this->processEps($amount, $invoice, $phone),
            'paystation' => $this->processPaystation($amount, $invoice, $phone),
            'demo' => $this->processDemo($amount, $invoice, $phone),
            default => ['success' => false, 'message' => 'Unknown gateway: '.$gateway],
        };
    }

    public function verifyPayment(string $gateway, string $paymentId): array
    {
        return match ($gateway) {
            'bkash' => $this->verifyBkash($paymentId),
            'rocket' => $this->verifyRocket($paymentId),
            'nagad' => $this->verifyNagad($paymentId),
            'dgepay' => $this->verifyDgepay($paymentId),
            'eps' => $this->verifyEps($paymentId),
            'paystation' => $this->verifyPaystation($paymentId),
            'demo' => $this->verifyDemo($paymentId),
            default => ['success' => false, 'message' => 'Unknown gateway: '.$gateway],
        };
    }

    public function callback(string $gateway, array $data): array
    {
        return match ($gateway) {
            'bkash' => $this->callbackBkash($data),
            'rocket' => $this->callbackRocket($data),
            'nagad' => $this->callbackNagad($data),
            'dgepay' => $this->callbackDgepay($data),
            'eps' => $this->callbackEps($data),
            'paystation' => $this->callbackPaystation($data),
            'demo' => $this->verifyDemo($data['payment_id'] ?? ''),
            default => ['success' => false, 'message' => 'Unknown gateway: '.$gateway],
        };
    }

    private function processDemo(float $amount, string $invoice, string $phone): array
    {
        return [
            'success' => true,
            'payment_id' => 'DEMO-'.$invoice,
            'demo' => true,
            'payment_verified' => false,
            'message' => 'Payment initiated (demo mode - confirm manually to simulate the gateway webhook)',
        ];
    }

    private function verifyDemo(string $paymentId): array
    {
        return [
            'success' => true,
            'status' => 'completed',
            'amount' => 0,
            'transaction_id' => $paymentId,
            'demo' => true,
        ];
    }

    private function processBkash(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['bkash'];
            $token = $this->getBkashToken();

            if (! $token) {
                return ['success' => false, 'message' => 'Failed to get bKash token'];
            }

            $callbackUrl = $config['callback_url'] ?? url('/api/payment/bkash/callback');

            $response = Http::withHeaders([
                'Authorization' => $token,
                'X-App-Key' => $config['app_key'],
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/tokenized/checkout/create', [
                'mode' => '0011',
                'payerReference' => $phone,
                'callbackURL' => $callbackUrl,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $invoice,
            ]);

            $result = $response->json();

            if (isset($result['statusCode']) && $result['statusCode'] === '0000') {
                return [
                    'success' => true,
                    'payment_id' => $result['paymentID'] ?? '',
                    'redirect_url' => $result['bkashURL'] ?? '',
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            Log::error('bKash create payment error: '.json_encode($result));

            return [
                'success' => false,
                'message' => $result['statusMessage'] ?? 'bKash payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("bKash processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function getBkashToken(): ?string
    {
        try {
            $config = $this->gateways['bkash'];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'username' => $config['username'],
                'password' => $config['password'],
            ])->post($config['base_url'].'/tokenized/checkout/token/grant', [
                'app_key' => $config['app_key'],
                'app_secret' => $config['app_secret'],
            ]);

            $result = $response->json();

            if (isset($result['id_token'])) {
                return 'Bearer '.$result['id_token'];
            }

            Log::error('bKash token error: '.json_encode($result));

            return null;
        } catch (\Exception $e) {
            Log::error("bKash token error: {$e->getMessage()}");

            return null;
        }
    }

    private function verifyBkash(string $paymentId): array
    {
        try {
            $token = $this->getBkashToken();
            $config = $this->gateways['bkash'];

            $response = Http::withHeaders([
                'Authorization' => $token,
                'X-App-Key' => $config['app_key'],
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/tokenized/checkout/payment/query', [
                'paymentID' => $paymentId,
            ]);

            $result = $response->json();

            if (isset($result['transactionStatus']) && $result['transactionStatus'] === 'Completed') {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $result['amount'] ?? 0,
                    'transaction_id' => $result['trxID'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => strtolower($result['transactionStatus'] ?? 'unknown'),
                'message' => $result['statusMessage'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("bKash verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackBkash(array $data): array
    {
        $paymentId = $data['paymentID'] ?? null;

        if (! $paymentId) {
            return ['success' => false, 'message' => 'Invalid callback data'];
        }

        $executeResult = $this->executeBkash($paymentId);

        if (! empty($executeResult['success'])) {
            return $executeResult;
        }

        return $this->verifyBkash($paymentId);
    }

    private function executeBkash(string $paymentId): array
    {
        try {
            $token = $this->getBkashToken();
            $config = $this->gateways['bkash'];

            $response = Http::withHeaders([
                'Authorization' => $token,
                'X-App-Key' => $config['app_key'],
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
            ]);

            $result = $response->json();

            if (isset($result['transactionStatus']) && $result['transactionStatus'] === 'Completed') {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $result['amount'] ?? 0,
                    'transaction_id' => $result['trxID'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => strtolower($result['transactionStatus'] ?? 'unknown'),
                'message' => $result['statusMessage'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("bKash execute error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Execute error'];
        }
    }

    private function processRocket(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['rocket'];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->getRocketToken(),
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/checkout/charge', [
                'amount' => (string) $amount,
                'currency' => 'BDT',
                'invoice' => $invoice,
                'sender_msisdn' => $phone,
            ]);

            $result = $response->json();

            if (isset($result['statusCode']) && $result['statusCode'] === '0000') {
                return [
                    'success' => true,
                    'payment_id' => $result['payment_ref_id'] ?? '',
                    'redirect_url' => $result['redirect_url'] ?? '',
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'message' => $result['statusMessage'] ?? 'Rocket payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("Rocket processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function getRocketToken(): string
    {
        try {
            $config = $this->gateways['rocket'];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/oauth/token', [
                'user_id' => $config['user_id'],
                'user_password' => $config['user_password'],
            ]);

            $result = $response->json();

            return $result['access_token'] ?? '';
        } catch (\Exception $e) {
            Log::error("Rocket token error: {$e->getMessage()}");

            return '';
        }
    }

    private function verifyRocket(string $paymentId): array
    {
        try {
            $config = $this->gateways['rocket'];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->getRocketToken(),
                'Content-Type' => 'application/json',
            ])->get($config['base_url'].'/checkout/status/'.$paymentId);

            $result = $response->json();

            if (isset($result['statusCode']) && $result['statusCode'] === '0000') {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $result['amount'] ?? 0,
                    'transaction_id' => $result['trx_id'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => 'failed',
                'message' => $result['statusMessage'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("Rocket verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackRocket(array $data): array
    {
        if (isset($data['payment_ref_id'])) {
            return $this->verifyRocket($data['payment_ref_id']);
        }

        return ['success' => false, 'message' => 'Invalid callback data'];
    }

    private function processNagad(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['nagad'];
            $timestamp = now()->format('YmdHis');

            $payload = json_encode([
                'amount' => number_format($amount, 2, '.', ''),
                'invoiceNo' => $invoice,
                'challenge' => $this->generateNagadChallenge(),
            ]);

            $encryptedPayload = $this->nagadEncrypt($payload);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/Checkout/Initiate', [
                'merchantId' => $config['merchant_id'],
                'nagad' => $encryptedPayload,
                'timestamp' => $timestamp,
            ]);

            $result = $response->json();

            if (isset($result['status']) && $result['status'] === 'Success') {
                return [
                    'success' => true,
                    'payment_id' => $result['payment_ref_id'] ?? '',
                    'redirect_url' => $result['payment_redirect_url'] ?? '',
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'message' => $result['reason'] ?? 'Nagad payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("Nagad processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function verifyNagad(string $paymentId): array
    {
        try {
            $config = $this->gateways['nagad'];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->get($config['base_url'].'/Check/Status/'.$paymentId);

            $result = $response->json();

            if (isset($result['status']) && $result['status'] === 'Success') {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $result['amount'] ?? 0,
                    'transaction_id' => $result['transaction_id'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => 'failed',
                'message' => $result['reason'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("Nagad verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackNagad(array $data): array
    {
        if (isset($data['payment_ref_id'])) {
            return $this->verifyNagad($data['payment_ref_id']);
        }

        return ['success' => false, 'message' => 'Invalid callback data'];
    }

    private function generateNagadChallenge(): string
    {
        return strtoupper(md5(uniqid((string) mt_rand(), true)));
    }

    private function nagadEncrypt(string $payload): string
    {
        $config = $this->gateways['nagad'];
        $publicKey = openssl_pkey_get_public($config['public_key']);

        if (! $publicKey) {
            return '';
        }

        openssl_public_encrypt($payload, $encrypted, $publicKey);

        return base64_encode($encrypted);
    }

    // ─────────────────────────────────────────────────────────────
    // DGE Pay (https://apiv2.dgepay.net/dipon/v3)
    // ─────────────────────────────────────────────────────────────

    private function processDgepay(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['dgepay'];
            $token = $this->getDgepayToken();

            if (! $token) {
                return ['success' => false, 'message' => 'Failed to get DGE Pay token'];
            }

            $payload = [
                'amount' => round((float) $amount, 2),
                'customer_token' => null,
                'note' => 'Hotspot payment',
                'payee_information' => null,
                'payment_method' => null,
                'redirect_url' => route($this->callbackPrefix.'.dgepay'),
                'unique_txn_id' => $invoice,
                'meta_data' => null,
                'unique_user_reference' => $phone ?: null,
            ];

            $signature = $this->dgepaySignature($payload);
            $encryptedBody = $this->dgepayEncrypt($payload);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$token,
                'Signature' => $signature,
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/payment_gateway/initiate_payment', $encryptedBody);

            $result = $response->json();

            if (! empty($result['data']['webview_url'])) {
                return [
                    'success' => true,
                    'payment_id' => $result['data']['unique_txn_id'] ?? $invoice,
                    'redirect_url' => $result['data']['webview_url'],
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'message' => $result['error'][0] ?? $result['message'] ?? 'DGE Pay payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("DGE Pay processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function getDgepayToken(): ?string
    {
        try {
            $config = $this->gateways['dgepay'];

            $response = Http::withHeaders([
                'Authorization' => 'Basic '.base64_encode($config['client_id'].':'.$config['client_secret']),
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/payment_gateway/authenticate', [
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
            ]);

            $result = $response->json();

            if (! empty($result['data']['access_token'])) {
                return $result['data']['access_token'];
            }

            return null;
        } catch (\Exception $e) {
            Log::error("DGE Pay token error: {$e->getMessage()}");

            return null;
        }
    }

    private function verifyDgepay(string $paymentId): array
    {
        try {
            $config = $this->gateways['dgepay'];
            $token = $this->getDgepayToken();

            if (! $token) {
                return ['success' => false, 'message' => 'Failed to get DGE Pay token'];
            }

            $payload = ['unique_txn_id' => $paymentId];
            $signature = $this->dgepaySignature($payload);
            $encryptedBody = $this->dgepayEncrypt($payload);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$token,
                'Signature' => $signature,
                'Content-Type' => 'application/json',
            ])->post($config['base_url'].'/payment_gateway/check_transaction_status', $encryptedBody);

            $result = $response->json();
            $data = $result['data'] ?? $result;

            $statusCode = (string) ($data['status_code'] ?? '');
            $status = strtolower($data['status'] ?? '');

            if ($statusCode === '3' || in_array($status, ['1', 'success', 'completed'])) {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $data['amount'] ?? 0,
                    'transaction_id' => $data['txn_number'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => $statusCode === '8' || strpos($status, 'cancel') !== false ? 'cancelled' : 'failed',
                'message' => $data['message'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("DGE Pay verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackDgepay(array $data): array
    {
        $encrypted = $data['data'] ?? null;

        if (! $encrypted) {
            return ['success' => false, 'message' => 'Invalid callback data'];
        }

        $decrypted = $this->dgepayDecrypt(str_replace(' ', '+', (string) $encrypted));

        if (! $decrypted) {
            return ['success' => false, 'message' => 'Callback decryption failed'];
        }

        $id = $decrypted['unique_txn_id'] ?? ($data['unique_txn_id'] ?? null);

        if (! $id) {
            return ['success' => false, 'message' => 'Invalid callback data'];
        }

        $result = $this->verifyDgepay($id);

        if ($result['success']) {
            $result['invoice'] = $id;
        }

        return $result;
    }

    private function dgepaySignature(array $data): string
    {
        $flat = $this->dgepayFlatten($data);
        $flat = str_replace(['{', '}', '"', ':', ' ', ','], '', $flat);

        return base64_encode(hash_hmac('sha256', $flat, $this->gateways['dgepay']['client_api_key'], true));
    }

    private function dgepayFlatten(array $data): string
    {
        ksort($data);

        $result = '';

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result .= $key.$this->dgepayFlatten($value);
            } elseif (is_null($value)) {
                $result .= $key.'null';
            } elseif (is_bool($value)) {
                $result .= $key.($value ? 'true' : 'false');
            } elseif (is_int($value) || is_float($value)) {
                $result .= $key.number_format((float) $value, 1, '.', '');
            } else {
                $result .= $key.(string) $value;
            }
        }

        return $result;
    }

    private function dgepayEncrypt(array $data): string
    {
        return openssl_encrypt(json_encode($data), 'AES-128-ECB', $this->gateways['dgepay']['client_secret'], 0);
    }

    private function dgepayDecrypt(string $data): ?array
    {
        $decrypted = openssl_decrypt($data, 'AES-128-ECB', $this->gateways['dgepay']['client_secret'], 0);

        if ($decrypted === false) {
            $decoded = base64_decode($data, true);
            if ($decoded !== false) {
                $decrypted = openssl_decrypt($decoded, 'AES-128-ECB', $this->gateways['dgepay']['client_secret'], OPENSSL_RAW_DATA);
            }
        }

        if ($decrypted === false || $decrypted === null) {
            return null;
        }

        $parsed = json_decode($decrypted, true);

        return is_array($parsed) ? $parsed : null;
    }

    // ─────────────────────────────────────────────────────────────
    // EPS (Easy Payment System)
    // ─────────────────────────────────────────────────────────────

    private function processEps(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['eps'];
            $token = $this->getEpsToken();

            if (! $token) {
                return ['success' => false, 'message' => 'Failed to get EPS token'];
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'x-hash' => $this->epsHash($invoice),
                'Authorization' => 'Bearer '.$token,
            ])->post($config['base_url'].'/EPSEngine/InitializeEPS', [
                'merchantId' => $config['merchant_id'],
                'storeId' => $config['store_id'],
                'CustomerOrderId' => $invoice,
                'merchantTransactionId' => $invoice,
                'transactionTypeId' => 1,
                'totalAmount' => round((float) $amount, 2),
                'successUrl' => route($this->callbackPrefix.'.eps'),
                'failUrl' => route($this->callbackPrefix.'.eps'),
                'cancelUrl' => route($this->callbackPrefix.'.eps'),
                'customerName' => 'Hotspot Client',
                'customerEmail' => '',
                'customerAddress' => '',
                'customerCity' => '',
                'customerState' => '',
                'customerPostcode' => '',
                'customerCountry' => 'BD',
                'customerPhone' => $phone ?: '',
                'productName' => 'Hotspot Payment',
                'productProfile' => 'general',
                'productCategory' => 'general',
            ]);

            $result = $response->json();

            if (! empty($result['RedirectURL'])) {
                return [
                    'success' => true,
                    'payment_id' => $invoice,
                    'redirect_url' => $result['RedirectURL'],
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'message' => $result['message'] ?? $result['statusDescription'] ?? 'EPS payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("EPS processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function getEpsToken(): ?string
    {
        try {
            $config = $this->gateways['eps'];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'x-hash' => $this->epsHash($config['username']),
            ])->post($config['base_url'].'/Auth/GetToken', [
                'userName' => $config['username'],
                'password' => $config['password'],
            ]);

            $result = $response->json();

            if (! empty($result['token'])) {
                return $result['token'];
            }

            return null;
        } catch (\Exception $e) {
            Log::error("EPS token error: {$e->getMessage()}");

            return null;
        }
    }

    private function verifyEps(string $paymentId): array
    {
        try {
            $config = $this->gateways['eps'];
            $token = $this->getEpsToken();

            if (! $token) {
                return ['success' => false, 'message' => 'Failed to get EPS token'];
            }

            $response = Http::withHeaders([
                'x-hash' => $this->epsHash($paymentId),
                'Authorization' => 'Bearer '.$token,
            ])->get($config['base_url'].'/EPSEngine/CheckMerchantTransactionStatus', [
                'merchantTransactionId' => $paymentId,
            ]);

            $result = $response->json();
            $status = strtoupper(
                $result['transactionStatus']
                ?? $result['status']
                ?? $result['data']['transactionStatus']
                ?? $result['data']['status']
                ?? ''
            );

            if (in_array($status, ['SUCCESS', 'COMPLETED'])) {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $result['totalAmount'] ?? $result['amount'] ?? 0,
                    'transaction_id' => $result['merchantTransactionId'] ?? $paymentId,
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => in_array($status, ['CANCEL', 'CANCELED']) ? 'cancelled' : 'failed',
                'message' => $result['message'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("EPS verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackEps(array $data): array
    {
        $transactionId = $data['MerchantTransactionId'] ?? $data['merchantTransactionId'] ?? null;

        if (! $transactionId) {
            return ['success' => false, 'message' => 'Invalid callback data'];
        }

        $result = $this->verifyEps($transactionId);

        if ($result['success']) {
            $result['invoice'] = $transactionId;
        }

        return $result;
    }

    private function epsHash(string $data): string
    {
        return base64_encode(hash_hmac('sha512', $data, $this->gateways['eps']['hash_key'], true));
    }

    // ─────────────────────────────────────────────────────────────
    // PayStation
    // ─────────────────────────────────────────────────────────────

    private function processPaystation(float $amount, string $invoice, string $phone): array
    {
        try {
            $config = $this->gateways['paystation'];

            $response = Http::asForm()->post($config['base_url'].'/initiate-payment', [
                'merchantId' => $config['merchant_id'],
                'password' => $config['password'],
                'invoice_number' => $invoice,
                'currency' => 'BDT',
                'payment_amount' => round((float) $amount, 2),
                'reference' => 'Hotspot payment',
                'cust_name' => 'Hotspot Client',
                'cust_phone' => $phone ?: '',
                'cust_email' => '',
                'cust_address' => '',
                'callback_url' => route($this->callbackPrefix.'.paystation'),
            ]);

            $result = $response->json();

            if (isset($result['status_code']) && (string) $result['status_code'] === '200' && ! empty($result['payment_url'])) {
                return [
                    'success' => true,
                    'payment_id' => $result['invoice_number'] ?? $invoice,
                    'redirect_url' => $result['payment_url'],
                    'message' => 'Payment initiated',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'message' => $result['message'] ?? 'PayStation payment failed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("PayStation processPayment error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Payment processing error'];
        }
    }

    private function verifyPaystation(string $paymentId): array
    {
        try {
            $config = $this->gateways['paystation'];

            $response = Http::withHeaders([
                'merchantId' => $config['merchant_id'],
            ])->asForm()->post($config['base_url'].'/transaction-status', [
                'invoice_number' => $paymentId,
            ]);

            $result = $response->json();
            $data = $result['data'] ?? [];

            if (isset($result['status_code']) && (string) $result['status_code'] === '200' && ($data['trx_status'] ?? '') === 'Success') {
                return [
                    'success' => true,
                    'status' => 'completed',
                    'amount' => $data['payment_amount'] ?? 0,
                    'transaction_id' => $data['trx_id'] ?? '',
                    'raw' => $result,
                ];
            }

            return [
                'success' => false,
                'status' => 'failed',
                'message' => $data['trx_status'] ?? $result['message'] ?? 'Payment not completed',
                'raw' => $result,
            ];
        } catch (\Exception $e) {
            Log::error("PayStation verify error: {$e->getMessage()}");

            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    private function callbackPaystation(array $data): array
    {
        $invoice = $data['invoice_number'] ?? null;

        if (! $invoice) {
            return ['success' => false, 'message' => 'Invalid callback data'];
        }

        $result = $this->verifyPaystation($invoice);

        if ($result['success']) {
            $result['invoice'] = $invoice;
        }

        return $result;
    }
}
