<?php

// A stand-in RADIUS daemon, run as a separate process so the test can act as
// the client while this blocks on recvfrom. It decodes the Access-Request with
// the shared secret and answers the way a real daemon would.
//
// Usage: php fake_radius_server.php <secret> <mode> <resultFile> [json]
// Prints the bound port on stdout, then the decoded request as JSON.

$secret = $argv[1] ?? 'testingsecret';
$mode = $argv[2] ?? 'accept';
$resultFile = $argv[3] ?? (sys_get_temp_dir().'/radius_result.json');

$socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);

if (! $socket) {
    fwrite(STDERR, "socket_create failed\n");
    exit(2);
}

socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);

if (! @socket_bind($socket, '127.0.0.1', 0)) {
    fwrite(STDERR, "bind failed\n");
    exit(2);
}

socket_getsockname($socket, $name, $port);
socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 5, 'usec' => 0]);

// The parent reads this line to learn where to send.
echo $port."\n";
flush();

$request = '';
$from = '';
$fromPort = 0;
$bytes = @socket_recvfrom($socket, $request, 65535, 0, $from, $fromPort);

if ($bytes === false || $bytes < 20) {
    file_put_contents($resultFile, json_encode(['error' => 'no request received']));
    exit(3);
}

$declared = unpack('n', substr($request, 2, 2))[1];
$code = ord($request[0]);
$identifier = $request[1];
$requestAuth = substr($request, 4, 16);

// Walk the attributes the way a daemon does.
$attributes = [];
$offset = 20;

while ($offset < $declared) {
    $type = ord($request[$offset]);
    $attrLength = ord($request[$offset + 1]);
    $attributes[$type] = substr($request, $offset + 2, $attrLength - 2);
    $offset += $attrLength;
}

$result = [
    'code' => $code,
    'identifier' => ord($identifier),
    'request_auth_hex' => bin2hex($requestAuth),
    'declared_length' => $declared,
    'actual_length' => $bytes,
    'user_name' => $attributes[1] ?? null,
    'nas_ip_hex' => isset($attributes[4]) ? bin2hex($attributes[4]) : null,
    'acct_status_type_hex' => isset($attributes[40]) ? bin2hex($attributes[40]) : null,
    'request_auth_signed' => $code === 4
        ? md5(substr($request, 0, 4).str_repeat("\0", 16).substr($request, 20, $declared - 20).$secret, true) === $requestAuth
        : null,
    'raw' => base64_encode($request),
];

// Decode the User-Password exactly as FreeRADIUS's pap module would: the
// whole attribute value is the cipher text, XORed with MD5(secret + Request
// Authenticator). The Request Authenticator is key material only and is not
// repeated inside the attribute, so nothing is skipped here.
if (isset($attributes[2])) {
    $md5 = md5($secret.$requestAuth, true);
    $cipher = $attributes[2];
    $out = '';

    for ($i = 0, $n = strlen($cipher); $i < $n; $i++) {
        $out .= $cipher[$i] ^ $md5[$i % 16];
    }

    $result['decoded_password'] = rtrim($out, "\0");
    $result['password_attribute_length'] = strlen($cipher);
    $result['password_blocks'] = strlen($cipher) / 16;
}

if ($mode !== 'silent') {
    // An Accounting-Request (4) is answered with Accounting-Response (11);
    // an Access-Request (1) with Accept (2) or Reject (3).
    $isAccounting = $code === 4;
    $replyCode = $mode === 'reject' ? 3 : ($isAccounting ? 11 : 2);
    $body = '';

    if ($mode === 'accept' && ! $isAccounting && isset($attributes[1])) {
        $sessionTimeout = pack('N', 3600);
        $body .= chr(18).chr(strlen($sessionTimeout) + 2).$sessionTimeout;
    }

    if ($mode === 'accept' && $isAccounting) {
        $body .= chr(53).chr(6).pack('N', 0);
    }

    $header = chr($replyCode).$identifier.pack('n', 20 + strlen($body));
    $authenticator = md5($header.$requestAuth.$body.$secret, true);

    if ($mode === 'spoof') {
        // Not what the secret produces.
        $authenticator = str_repeat("\xAA", 16);
    }

    if ($mode === 'bad-id') {
        $identifier = chr((ord($request[1]) + 1) % 256);
        $header = chr($replyCode).$identifier.pack('n', 20 + strlen($body));
    }

    // Layout is code(1) + id(1) + length(2) + Response Authenticator(16) + attrs.
    @socket_sendto($socket, $header.$authenticator.$body, 20 + strlen($body), 0, $from, $fromPort);
}

file_put_contents($resultFile, json_encode($result));
socket_close($socket);

exit(0);
