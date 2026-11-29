<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * A minimal RADIUS client for the auth (1812) and accounting (1813) ports.
 *
 * The packet handling follows RFC 2865: a single Request Authenticator is
 * generated per packet and is both placed in the header and used to encrypt the
 * User-Password, and every reply is verified against the shared secret before
 * it is believed.
 */
class RadiusService
{
    private const CODE_ACCESS_REQUEST = 1;

    private const CODE_ACCESS_ACCEPT = 2;

    private const CODE_ACCESS_REJECT = 3;

    private const CODE_ACCOUNTING_REQUEST = 4;

    private const CODE_ACCOUNTING_RESPONSE = 11;

    /** Attribute types used here. */
    private const ATTR_USER_NAME = 1;

    private const ATTR_USER_PASSWORD = 2;

    private const ATTR_NAS_IP_ADDRESS = 4;

    private const ATTR_NAS_PORT = 5;

    private const ATTR_NAS_IDENTIFIER = 32;

    private const ATTR_FRAMED_IP_ADDRESS = 8;

    private const ATTR_CALLING_STATION_ID = 31;

    private const ATTR_ACCT_STATUS_TYPE = 40;

    private const ATTR_ACCT_TERMINATE_CAUSE = 49;

    private const ACCT_STATUS_TYPE_START = 1;

    private const ACCT_STATUS_TYPE_STOP = 2;

    private const ATTR_ACCT_INPUT_OCTETS = 42;

    private const ATTR_ACCT_OUTPUT_OCTETS = 43;

    private const ATTR_ACCT_SESSION_TIME = 46;

    private const ATTR_ACCT_SESSION_ID = 44;

    private string $serverIp;

    private int $authPort;

    private int $acctPort;

    private string $secret;

    private int $timeout;

    private bool $enabled;

    public function __construct()
    {
        $this->enabled = (bool) config('radius.enabled', false);
        $this->serverIp = (string) RadiusConfig::get('server', '127.0.0.1');
        $this->authPort = (int) config('radius.auth_port', 1812);
        $this->acctPort = (int) config('radius.acct_port', 1813);
        $this->secret = (string) RadiusConfig::get('secret', 'testingsecret');
        $this->timeout = (int) config('radius.timeout', 5);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function server(): string
    {
        return $this->serverIp;
    }

    public function authPort(): int
    {
        return $this->authPort;
    }

    public function acctPort(): int
    {
        return $this->acctPort;
    }

    public function secret(): string
    {
        return $this->secret;
    }

    /**
     * RADIUS needs raw UDP sockets, which live in the optional `sockets`
     * extension. Without it every call would raise an undefined-function
     * error, so it is reported once and the calls fail quietly instead.
     */
    public function isSupported(): bool
    {
        return function_exists('socket_create');
    }

    /**
     * Placeholders that ship in `.env.example`. Using one against a live
     * daemon either fails every login with no explanation, or worse, matches a
     * server that was left with the same placeholder.
     */
    private const PLACEHOLDER_SECRETS = [
        'change-me-radius-secret',
        'changeme',
        'secret',
    ];

    /**
     * True when RADIUS is enabled and actually pointed at a usable server.
     */
    public function isConfigured(): bool
    {
        if (! $this->enabled) {
            return false;
        }

        return $this->serverIp !== ''
            && $this->secret !== ''
            && ! in_array(strtolower($this->secret), self::PLACEHOLDER_SECRETS, true);
    }

    public function configurationProblem(): ?string
    {
        if (! $this->enabled) {
            return 'RADIUS is disabled (RADIUS_ENABLED=false).';
        }

        if ($this->serverIp === '') {
            return 'No RADIUS server is set (RADIUS_SERVER is empty).';
        }

        if ($this->secret === '') {
            return 'No RADIUS shared secret is set (RADIUS_SECRET is empty).';
        }

        if (in_array(strtolower($this->secret), self::PLACEHOLDER_SECRETS, true)) {
            return 'RADIUS_SECRET still holds the placeholder from .env.example; set a real shared secret.';
        }

        return null;
    }

    private function ensureConfigured(): bool
    {
        $problem = $this->configurationProblem();

        if ($problem === null) {
            return true;
        }

        Log::error('RADIUS: '.$problem);

        return false;
    }

    private function ensureSupported(): bool
    {
        if ($this->isSupported()) {
            return true;
        }

        Log::error(
            'RADIUS: the PHP "sockets" extension is not enabled, so no RADIUS packet '
            .'can be sent. Enable extension=sockets in php.ini.'
        );

        return false;
    }

    public function authenticate(string $username, string $password): bool
    {
        if (! $this->enabled || ! $this->ensureConfigured() || ! $this->ensureSupported()) {
            return false;
        }

        try {
            $response = $this->transact(
                $this->authPort,
                self::CODE_ACCESS_REQUEST,
                fn (string $requestAuth) => $this->accessRequestAttributes($username, $password, $requestAuth)
            );

            return $response !== null && $response['code'] === self::CODE_ACCESS_ACCEPT;
        } catch (\Throwable $e) {
            Log::error("RADIUS authenticate error: {$e->getMessage()}");

            return false;
        }
    }

    public function startAccounting(string $username, string $sessionId, array $attrs = []): bool
    {
        return $this->accounting($username, $sessionId, $attrs, self::ACCT_STATUS_TYPE_START);
    }

    public function stopAccounting(string $username, string $sessionId, array $attrs = []): bool
    {
        return $this->accounting($username, $sessionId, $attrs, self::ACCT_STATUS_TYPE_STOP);
    }

    private function accounting(string $username, string $sessionId, array $attrs, int $statusType): bool
    {
        if (! $this->enabled || ! $this->ensureConfigured() || ! $this->ensureSupported()) {
            return false;
        }

        try {
            // Accounting always goes to port 1813, never the auth port.
            $response = $this->transact(
                $this->acctPort,
                self::CODE_ACCOUNTING_REQUEST,
                fn (string $requestAuth) => $this->accountingAttributes($username, $sessionId, $attrs, $statusType)
            );

            return $response !== null;
        } catch (\Throwable $e) {
            Log::error("RADIUS accounting error: {$e->getMessage()}");

            return false;
        }
    }

    private function accessRequestAttributes(string $username, string $password, string $requestAuth): array
    {
        return [
            self::ATTR_USER_NAME => $username,
            self::ATTR_USER_PASSWORD => $this->encodePapPassword($password, $requestAuth, $this->secret),
            self::ATTR_NAS_IP_ADDRESS => inet_pton('127.0.0.1') ?: pack('N', 0),
            self::ATTR_NAS_PORT => pack('n', 1),
            self::ATTR_NAS_IDENTIFIER => 'fullisp',
        ];
    }

    private function accountingAttributes(string $username, string $sessionId, array $attrs, int $statusType): array
    {
        $framedIp = inet_pton((string) ($attrs['framed_ip'] ?? ''));
        $mac = (string) ($attrs['mac_address'] ?? '');

        $attributes = [
            self::ATTR_ACCT_STATUS_TYPE => pack('N', $statusType),
            self::ATTR_USER_NAME => $username,
            self::ATTR_ACCT_SESSION_ID => $sessionId,
            self::ATTR_NAS_IP_ADDRESS => inet_pton('127.0.0.1') ?: pack('N', 0),
            self::ATTR_ACCT_INPUT_OCTETS => pack('N', (int) ($attrs['acct_input_octets'] ?? 0)),
            self::ATTR_ACCT_OUTPUT_OCTETS => pack('N', (int) ($attrs['acct_output_octets'] ?? 0)),
            self::ATTR_ACCT_SESSION_TIME => pack('N', (int) ($attrs['acct_session_time'] ?? 0)),
        ];

        // A zero-length attribute still has the two-byte header, so sending one
        // for an address we do not have writes an empty column instead of
        // leaving the column alone.
        if ($framedIp !== false) {
            $attributes[self::ATTR_FRAMED_IP_ADDRESS] = $framedIp;
        }

        if ($mac !== '') {
            $attributes[self::ATTR_CALLING_STATION_ID] = $mac;
        }

        if ($statusType === self::ACCT_STATUS_TYPE_STOP && isset($attrs['terminate_cause'])) {
            $attributes[self::ATTR_ACCT_TERMINATE_CAUSE] = pack('N', (int) $attrs['terminate_cause']);
        }

        return $attributes;
    }

    /**
     * RFC 2865 5.2: the password is zero-padded to a multiple of 16, then each
     * byte is XORed with the MD5 of the secret + Request Authenticator.
     *
     * The Request Authenticator is key material only. It must NOT be
     * prepended to the attribute value, because the server XORs the whole
     * value with the same key stream rather than skipping a leading block.
     * Prepending it makes the first 16 bytes decode to noise and shifts the
     * real password into the second block, which the daemon reports as
     * "Crypt digest does not match" plus "Unprintable characters in the
     * password. Double-check the shared secret" - even though the secret is
     * correct. radtest sends the ciphertext alone for the same reason.
     */
    private function encodePapPassword(string $password, string $requestAuth, string $secret): string
    {
        $md5 = md5($secret.$requestAuth, true);

        $remainder = strlen($password) % 16;

        if ($remainder !== 0) {
            $password .= str_repeat("\0", 16 - $remainder);
        }

        $encoded = '';

        for ($i = 0, $length = strlen($password); $i < $length; $i++) {
            $encoded .= $password[$i] ^ $md5[$i % 16];
        }

        return $encoded;
    }

    /**
     * @param  callable(string):array<int|string,string>  $buildAttributes
     * @return array{code:int,identifier:int,authenticator:string,attributes:array<int,string>}|null
     */
    private function transact(int $port, int $code, callable $buildAttributes): ?array
    {
        $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);

        if (! $socket) {
            Log::error('RADIUS: Failed to create UDP socket');

            return null;
        }

        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
        socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

        $identifier = random_int(0, 255);

        // One authenticator for the whole packet: it goes in the header and it
        // is the key that encrypts the password. Generating a second one would
        // leave the server decrypting with a key that was never used.
        $requestAuth = random_bytes(16);

        $attributes = $this->encodeAttributes($buildAttributes($requestAuth));

        $packet = chr($code).chr($identifier)."\x00\x00".$requestAuth.$attributes;

        $packet = substr($packet, 0, 2).pack('n', strlen($packet)).substr($packet, 4);

        if ($code === self::CODE_ACCOUNTING_REQUEST) {
            // RFC 2866 leaves the Request Authenticator of an Accounting-Request
            // as sixteen zero octets, but FreeRADIUS 3.2.x (BlastRADIUS) signs
            // it instead and silently discards anything else, with an error that
            // blames the shared secret. The signature covers the packet with the
            // authenticator zeroed, then the secret, exactly like a reply.
            $requestAuth = md5(substr($packet, 0, 4).str_repeat("\0", 16).$attributes.$this->secret, true);

            $packet = substr($packet, 0, 4).$requestAuth.substr($packet, 20);
        }

        if (@socket_sendto($socket, $packet, strlen($packet), 0, $this->serverIp, $port) === false) {
            socket_close($socket);
            Log::error("RADIUS: Failed to send packet to {$this->serverIp}:{$port}");

            return null;
        }

        $buffer = '';
        $from = '';
        $fromPort = 0;
        $bytes = @socket_recvfrom($socket, $buffer, 65535, 0, $from, $fromPort);
        socket_close($socket);

        if ($bytes === false || $bytes < 20) {
            Log::error("RADIUS: No response from {$this->serverIp}:{$port}");

            return null;
        }

        // A reply has to come from the host we asked, or it is someone else.
        if (! $this->isSameHost($from, $this->serverIp)) {
            Log::error("RADIUS: Ignoring response from unexpected host {$from}");

            return null;
        }

        $response = $this->parseResponse($buffer);

        if ($response === null) {
            Log::error('RADIUS: Malformed response');

            return null;
        }

        // The identifier ties a reply to our request; anything else is stale.
        if ($response['identifier'] !== $identifier) {
            Log::error("RADIUS: Ignoring response with mismatched identifier {$response['identifier']}");

            return null;
        }

        // RFC 2865 s3: the reply authenticator covers every reply that carries
        // one, which includes Accounting-Response (11) and not just the
        // Access-Accept/Reject pair.
        if (in_array($response['code'], [
            self::CODE_ACCESS_ACCEPT,
            self::CODE_ACCESS_REJECT,
            self::CODE_ACCOUNTING_RESPONSE,
        ], true) && ! $this->verifyResponseAuthenticator($buffer, $requestAuth)) {
            Log::error('RADIUS: Response authenticator did not verify; treating as no response');

            return null;
        }

        return $response;
    }

    private function encodeAttributes(array $attributes): string
    {
        $encoded = '';

        foreach ($attributes as $type => $value) {
            $value = (string) $value;
            $length = strlen($value) + 2;

            if ($length > 255) {
                $value = substr($value, 0, 253);
                $length = 255;
            }

            $encoded .= chr((int) $type).chr($length).$value;
        }

        return $encoded;
    }

    /**
     * @return array{code:int,identifier:int,authenticator:string,attributes:array<int,string>}|null
     */
    private function parseResponse(string $packet): ?array
    {
        $declared = unpack('n', substr($packet, 2, 2))[1];

        if ($declared < 20 || $declared > strlen($packet)) {
            return null;
        }

        $attributes = [];
        $offset = 20;

        while ($offset < $declared) {
            if ($offset + 2 > $declared) {
                return null;
            }

            $attrType = ord($packet[$offset]);
            $attrLength = ord($packet[$offset + 1]);

            if ($attrLength < 2 || $offset + $attrLength > $declared) {
                return null;
            }

            $attributes[$attrType] = substr($packet, $offset + 2, $attrLength - 2);
            $offset += $attrLength;
        }

        return [
            'code' => ord($packet[0]),
            'identifier' => ord($packet[1]),
            'authenticator' => substr($packet, 4, 16),
            'attributes' => $attributes,
        ];
    }

    /**
     * RFC 2865 3: Response Authenticator = MD5(Code + ID + Length +
     * Request Authenticator + Attributes + Secret).
     */
    private function verifyResponseAuthenticator(string $packet, string $requestAuth): bool
    {
        $expected = md5(
            substr($packet, 0, 4).$requestAuth.substr($packet, 20).$this->secret,
            true
        );

        return hash_equals($expected, substr($packet, 4, 16));
    }

    private function isSameHost(string $from, string $server): bool
    {
        return gethostbyname($from) === gethostbyname($server);
    }
}
