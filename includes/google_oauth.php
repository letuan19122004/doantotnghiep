<?php
/**
 * Google OAuth 2.0 helpers — khong can Composer, chi can curl + session.
 */
function googleOAuthConfig() {
    return [
        'client_id'     => defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '',
        'client_secret' => defined('GOOGLE_CLIENT_SECRET') ? GOOGLE_CLIENT_SECRET : '',
        'redirect_uri'  => defined('GOOGLE_REDIRECT_URI') ? GOOGLE_REDIRECT_URI : (SITE_URL . '/khachhang/google_callback.php'),
        'auth_url'      => 'https://accounts.google.com/o/oauth2/v2/auth',
        'token_url'     => 'https://oauth2.googleapis.com/token',
        'userinfo_url'  => 'https://www.googleapis.com/oauth2/v2/userinfo',
        'scopes'        => 'openid email profile',
    ];
}
function googleIsConfigured() {
    $c = googleOAuthConfig();
    return $c['client_id'] !== '' && $c['client_secret'] !== '' && $c['client_id'] !== 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com';
}
function googleBuildAuthUrl() {
    $c = googleOAuthConfig();
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    if (!empty($_GET['redirect'])) {
        $_SESSION['google_oauth_redirect'] = $_GET['redirect'];
    } elseif (!empty($_GET['next'])) {
        $_SESSION['google_oauth_redirect'] = $_GET['next'];
    }
    $params = http_build_query([
        'client_id'     => $c['client_id'],
        'redirect_uri'  => $c['redirect_uri'],
        'response_type' => 'code',
        'scope'         => $c['scopes'],
        'state'         => $state,
        'access_type'   => 'offline',
        'prompt'        => 'select_account',
    ]);
    return $c['auth_url'] . '?' . $params;
}
function googleExchangeCode($code) {
    $c = googleOAuthConfig();
    $post = http_build_query([
        'code'          => $code,
        'client_id'     => $c['client_id'],
        'client_secret' => $c['client_secret'],
        'redirect_uri'  => $c['redirect_uri'],
        'grant_type'    => 'authorization_code',
    ]);
    $ch = curl_init($c['token_url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $post,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http !== 200 || !$resp) return null;
    $data = json_decode($resp, true);
    return !empty($data['access_token']) ? $data : null;
}
function googleFetchUserInfo($accessToken) {
    $c = googleOAuthConfig();
    $ch = curl_init($c['userinfo_url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http !== 200 || !$resp) return null;
    $data = json_decode($resp, true);
    if (empty($data['email'])) return null;
    return $data;
}
function googleFindOrCreateCustomer(PDO $pdo, array $gUser) {
    $googleId = (string) ($gUser['id'] ?? '');
    $email    = trim(strtolower($gUser['email'] ?? ''));
    $name     = trim($gUser['name'] ?? $gUser['given_name'] ?? 'Khach Google');
    $avatar   = $gUser['picture'] ?? null;
    if ($email === '' || $googleId === '') return null;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE google_id = ? LIMIT 1");
    $stmt->execute([$googleId]);
    $row = $stmt->fetch();
    if ($row) {
        if (($row['status'] ?? 'active') === 'blocked') return ['blocked' => true];
        if ($avatar && empty($row['avatar'])) {
            $pdo->prepare("UPDATE customers SET avatar = ? WHERE id = ?")->execute([$avatar, $row['id']]);
            $row['avatar'] = $avatar;
        }
        return $row;
    }
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if ($row) {
        if (($row['status'] ?? 'active') === 'blocked') return ['blocked' => true];
        try {
            $pdo->prepare("UPDATE customers SET google_id = ?, avatar = COALESCE(avatar, ?) WHERE id = ?")->execute([$googleId, $avatar, $row['id']]);
        } catch (PDOException $e) {
            error_log('google link error: ' . $e->getMessage());
        }
        $row['google_id'] = $googleId;
        if ($avatar && empty($row['avatar'])) $row['avatar'] = $avatar;
        return $row;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, google_id, avatar, phone, password, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$name, $email, $googleId, $avatar, null, null]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("INSERT INTO customers (full_name, email, google_id, avatar, phone, password, status) VALUES (?, ?, ?, ?, '', '', 'active')");
        $stmt->execute([$name, $email, $googleId, $avatar]);
    }
    $id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    $row['is_new_user'] = true;
    return $row;
}
function googleCompleteLogin($customer) {
    $_SESSION['customer_id']   = $customer['id'];
    $_SESSION['customer_name'] = $customer['full_name'];
    unset($_SESSION['google_oauth_state']);
    $redirect = safeRedirectUrl(
        $_SESSION['google_oauth_redirect'] ?? '',
        SITE_URL . '/khachhang/taikhoan.php'
    );
    unset($_SESSION['google_oauth_redirect']);
    redirect($redirect);
}
