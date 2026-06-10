<?php
function totp_generate_secret(int $length = 16): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[random_int(0, 31)];
    }
    return $secret;
}

function totp_base32_decode(string $input): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $input = strtoupper(rtrim($input, '='));
    $output = '';
    $v = 0;
    $vbits = 0;
    $len = strlen($input);
    for ($i = 0; $i < $len; $i++) {
        $idx = strpos($alphabet, $input[$i]);
        if ($idx === false) continue;
        $v = ($v << 5) | $idx;
        $vbits += 5;
        if ($vbits >= 8) {
            $vbits -= 8;
            $output .= chr(($v >> $vbits) & 0xFF);
        }
    }
    return $output;
}

function totp_get_code(string $secret, ?int $timeSlice = null, int $digits = 6, int $period = 30): string {
    if ($timeSlice === null) {
        $timeSlice = (int) floor(time() / $period);
    }
    $secretKey = totp_base32_decode($secret);

    $time = chr(0) . chr(0) . chr(0) . chr(0) . pack('N*', $timeSlice);
    $hm = hash_hmac('sha1', $time, $secretKey, true);
    $offset = ord(substr($hm, -1)) & 0x0F;
    $hashpart = substr($hm, $offset, 4);
    $value = unpack('N', $hashpart);
    $value = $value[1] & 0x7FFFFFFF;
    $modulo = 10 ** $digits;
    return str_pad((string) ($value % $modulo), $digits, '0', STR_PAD_LEFT);
}

function totp_verify_code(string $secret, string $code, int $tolerance = 1): bool {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return false;
    $timeSlice = (int) floor(time() / 30);
    for ($i = -$tolerance; $i <= $tolerance; $i++) {
        if (hash_equals(totp_get_code($secret, $timeSlice + $i), $code)) {
            return true;
        }
    }
    return false;
}

function totp_build_uri(string $secret, string $accountName, string $issuer): string {
    $label = rawurlencode($issuer) . ':' . rawurlencode($accountName);
    $params = http_build_query([
        'secret' => $secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ]);
    return 'otpauth://totp/' . $label . '?' . $params;
}

function totp_qr_url(string $otpauthUri, int $size = 220): string {
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
        . '&data=' . rawurlencode($otpauthUri);
}
