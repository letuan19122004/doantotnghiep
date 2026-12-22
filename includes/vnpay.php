<?php
/**
 * Ký / xác thực gói tin VNPay (HMAC SHA512).
 */

function vnpayClientIp() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if ($ip === '::1' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return '127.0.0.1';
    }
    return $ip;
}

function vnpayHashData(array $data) {
    unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);
    ksort($data);
    $parts = [];
    foreach ($data as $key => $value) {
        if ($value === '' || $value === null) continue;
        $parts[] = urlencode((string) $key) . '=' . urlencode((string) $value);
    }
    return implode('&', $parts);
}

function vnpaySign(array $data) {
    return hash_hmac('sha512', vnpayHashData($data), VNPAY_HASH_SECRET);
}

function vnpayVerify(array $data) {
    $secureHash = $data['vnp_SecureHash'] ?? '';
    if ($secureHash === '') return false;
    if (VNPAY_MODE !== 'mock' && VNPAY_HASH_SECRET === '') return false;
    return hash_equals(vnpaySign($data), $secureHash);
}

function vnpayBuildPayUrl(array $data) {
    $query = vnpayHashData($data);
    return VNPAY_URL . '?' . $query . '&vnp_SecureHash=' . vnpaySign($data);
}
