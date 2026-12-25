<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

function registration_title_codes(): array
{
    return ['mr', 'mrs', 'ms', 'dr', 'asst_prof', 'assoc_prof', 'prof', 'other'];
}

function registration_title_options(): array
{
    return [
        'mr'         => t('นาย', 'Mr.'),
        'mrs'        => t('นาง', 'Mrs.'),
        'ms'         => t('นางสาว', 'Ms.'),
        'dr'         => t('ดร.', 'Dr.'),
        'asst_prof'  => t('ผศ.', 'Asst. Prof.'),
        'assoc_prof' => t('รศ.', 'Assoc. Prof.'),
        'prof'       => t('ศ.', 'Prof.'),
        'other'      => t('อื่น ๆ', 'Other'),
    ];
}

function registration_title_label(string $value): string
{
    return registration_title_options()[$value] ?? $value;
}

function registration_card_types(): array
{
    // ลำดับการ์ดในหน้าลงทะเบียน: ประกวด, รายบุคคล, แบบกลุ่ม, ผู้จัดบูธ
    return [0 => 'presenter', 1 => 'individual', 2 => 'group', 3 => 'booth'];
}

function registration_type_label(string $code): string
{
    $labels = [
        'presenter'  => t('ผู้นำเสนอผลงาน / ผู้ประกวด', 'Presenter / competitor'),
        'individual' => t('ผู้เข้าร่วม (รายบุคคล)', 'Participant (individual)'),
        'group'      => t('ผู้เข้าร่วม (แบบกลุ่ม)', 'Participant (group)'),
        'booth'      => t('ผู้จัดบูธ / นิทรรศการ', 'Booth / exhibitor'),
    ];
    return $labels[$code] ?? '';
}

function registration_participant_categories(): array
{
    return [
        'researcher'     => t('นักวิจัย/นักวิชาการ', 'Researcher / academic'),
        'lecturer'       => t('อาจารย์', 'Lecturer'),
        'university'     => t('นิสิต/นักศึกษา', 'University student'),
        'private_sector' => t('ภาคเอกชน/ผู้ประกอบการ', 'Private sector / entrepreneur'),
        'government'     => t('หน่วยงานภาครัฐ', 'Government agency'),
        'school_student' => t('นักเรียน', 'School student'),
        'general_public' => t('ประชาชนทั่วไป', 'General public'),
    ];
}

function registration_day_options(): array
{
    return [
        '2027-02-13' => t('13 กุมภาพันธ์ 2570', '13 February 2027'),
        '2027-02-14' => t('14 กุมภาพันธ์ 2570', '14 February 2027'),
        '2027-02-15' => t('15 กุมภาพันธ์ 2570', '15 February 2027'),
        '2027-02-16' => t('16 กุมภาพันธ์ 2570', '16 February 2027'),
        'all'        => t('ตลอดทั้ง 4 วัน', 'All 4 days'),
    ];
}

function registration_policy_text(): string
{
    return setting_local('privacy_policy');
}

function registration_policy_hash(): string
{
    return hash('sha256', registration_policy_text());
}

/** สร้างตารางที่จำเป็นแบบ idempotent เผื่อฐานข้อมูลยังไม่เคย seed เนื้อหาเว็บไซต์ */
function registration_ensure_schema(): void
{
    if (db() === null) {
        throw new RuntimeException('database unavailable');
    }
    $tail = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db_query("CREATE TABLE IF NOT EXISTS event_registrations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        registration_mode VARCHAR(20) NOT NULL DEFAULT 'individual',
        auth_provider VARCHAR(20) NOT NULL,
        provider_subject VARCHAR(191) NULL,
        email VARCHAR(190) NOT NULL,
        email_verified TINYINT(1) NOT NULL DEFAULT 0,
        password_hash VARCHAR(255) NULL,
        title_code VARCHAR(30) NOT NULL DEFAULT '',
        first_name_th VARCHAR(100) NOT NULL,
        last_name_th VARCHAR(100) NOT NULL,
        first_name_en VARCHAR(100) NOT NULL,
        last_name_en VARCHAR(100) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        participant_type VARCHAR(30) NOT NULL,
        participant_category VARCHAR(60) NOT NULL DEFAULT '',
        member_type VARCHAR(60) NOT NULL DEFAULT '',
        attendance_day VARCHAR(20) NOT NULL,
        organization VARCHAR(255) NOT NULL DEFAULT '',
        province VARCHAR(100) NOT NULL DEFAULT '',
        privacy_policy_hash CHAR(64) NOT NULL,
        privacy_policy_locale VARCHAR(8) NOT NULL DEFAULT 'th',
        privacy_policy_text MEDIUMTEXT NOT NULL,
        privacy_acknowledged_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_registration_email (email),
        UNIQUE KEY uq_registration_provider_subject (auth_provider, provider_subject),
        KEY idx_registration_type (participant_type),
        KEY idx_registration_created (created_at)
    ) $tail");
    $registrationColumns = array_column(db_all('SHOW COLUMNS FROM event_registrations'), 'Field');
    if (!in_array('participant_category', $registrationColumns, true)) {
        db_query("ALTER TABLE event_registrations ADD COLUMN participant_category VARCHAR(60) NOT NULL DEFAULT '' AFTER participant_type");
    }
    db_query("CREATE TABLE IF NOT EXISTS event_registration_members (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        registration_id BIGINT UNSIGNED NOT NULL,
        title_code VARCHAR(30) NOT NULL DEFAULT '',
        full_name VARCHAR(150) NOT NULL,
        level VARCHAR(60) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_registration_members (registration_id),
        CONSTRAINT fk_registration_members_parent FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE CASCADE
    ) $tail");
    db_query("CREATE TABLE IF NOT EXISTS event_registration_rate_limits (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        ip_hash CHAR(64) NOT NULL,
        stage VARCHAR(12) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_reg_rate_ip_stage_created (ip_hash, stage, created_at)
    ) $tail");
}

const REGISTRATION_RATE_LIMIT_PER_IP_PER_HOUR = 1200;

function registration_type_is_open(int $cardIndex): bool
{
    if (!array_key_exists($cardIndex, registration_card_types())) {
        return false;
    }
    $content = expo_data();
    $items = is_array($content['registration'] ?? null) ? $content['registration'] : [];
    foreach (array_values($items) as $i => $item) {
        // slot = แบบฟอร์มที่ผูกกับการ์ด · ข้อมูลสำรองจาก JSON ไม่มี slot จึงใช้ลำดับ
        $slot = is_array($item) && array_key_exists('slot', $item) ? $item['slot'] : $i;
        if ($slot === $cardIndex && is_array($item) && trim((string) ($item['url'] ?? '')) !== '') {
            return true;
        }
    }
    return false;
}

function registration_rate_limit_allows(string $stage): bool
{
    if (!in_array($stage, ['start', 'submit'], true)) {
        throw new InvalidArgumentException('invalid registration rate-limit stage');
    }
    if (db() === null) {
        throw new RuntimeException('database unavailable');
    }
    $ipHash = hash('sha256', client_ip());
    $recent = (int) db_value(
        'SELECT COUNT(*) FROM event_registration_rate_limits WHERE ip_hash = ? AND stage = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)',
        [$ipHash, $stage]
    );
    if ($recent >= REGISTRATION_RATE_LIMIT_PER_IP_PER_HOUR) {
        return false;
    }
    db_query('INSERT INTO event_registration_rate_limits (ip_hash, stage) VALUES (?, ?)', [$ipHash, $stage]);
    db_query('DELETE FROM event_registration_rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    return true;
}

function registration_flow(): ?array
{
    $flow = $_SESSION['registration_flow'] ?? null;
    if (!is_array($flow) || (int) ($flow['created_at'] ?? 0) < time() - 1800) {
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity'], $_SESSION['registration_oauth']);
        return null;
    }
    $card = (int) ($flow['card_index'] ?? -1);
    if (!array_key_exists($card, registration_card_types())) {
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity'], $_SESSION['registration_oauth']);
        return null;
    }
    return $flow;
}

/** ผู้สมัครกดรับทราบประกาศความเป็นส่วนตัวแล้วหรือยัง (คนที่มาจากหน้า login ด้วย Google จะยังไม่ได้กด) */
function registration_flow_acknowledged(array $flow): bool
{
    return (string) ($flow['acknowledged_at'] ?? '') !== '';
}

function registration_form_value(string $key, array $old, array $identity, string $default = ''): string
{
    if (array_key_exists($key, $old) && is_string($old[$key])) {
        return $old[$key];
    }
    if (isset($identity[$key]) && is_string($identity[$key])) {
        return $identity[$key];
    }
    return $default;
}

function registration_notice_set(string $message, string $kind = 'error'): void
{
    $_SESSION['registration_notice'] = [$kind, $message];
}

function registration_redirect_start(int $cardIndex, string $lang = ''): never
{
    $params = ['type' => (string) $cardIndex];
    if (in_array($lang, ['en', 'zh'], true)) {
        $params['lang'] = $lang;
    }
    header('Location: ' . page_url('register-start', $params));
    exit;
}

function registration_redirect_form(array $flow): never
{
    $params = ['type' => (string) ((int) ($flow['card_index'] ?? 0))];
    if (in_array((string) ($flow['lang'] ?? ''), ['en', 'zh'], true)) {
        $params['lang'] = (string) $flow['lang'];
    }
    header('Location: ' . page_url('register-form', $params));
    exit;
}

function registration_current_callback_uri(string $provider): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if ($host === '' || $script === '' || preg_match('/[\r\n\\\\]/', $host . $script)) {
        return '';
    }
    $scheme = is_https() ? 'https' : 'http';
    return $scheme . '://' . $host . $script . '?page=register-oauth&provider=' . rawurlencode($provider);
}

function registration_oauth_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = dirname(__DIR__) . '/config/oauth.local.php';
    if (!is_file($path)) {
        return $config = [];
    }
    try {
        $loaded = require $path;
        $config = is_array($loaded) ? $loaded : [];
    } catch (Throwable $e) {
        error_log('[expo] OAuth config could not be loaded: ' . $e->getMessage());
        $config = [];
    }
    return $config;
}

function registration_oauth_ready(string $provider): bool
{
    if ($provider !== 'google') {
        return false;
    }
    $item = registration_oauth_config()[$provider] ?? null;
    if (!is_array($item)) {
        return false;
    }
    foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
        if (!is_string($item[$key] ?? null) || trim($item[$key]) === '') {
            return false;
        }
    }
    $uri = (string) $item['redirect_uri'];
    $parts = parse_url($uri);
    if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true) || empty($parts['host'])) {
        return false;
    }
    if (($parts['scheme'] ?? '') !== 'https' && !in_array(strtolower((string) $parts['host']), ['localhost', '127.0.0.1', '::1'], true)) {
        return false;
    }
    if (!hash_equals(registration_current_callback_uri($provider), $uri)) {
        return false;
    }

    return true;
}

function registration_base64url_decode(string $value): string|false
{
    $value = strtr($value, '-_', '+/');
    $pad = strlen($value) % 4;
    if ($pad !== 0) {
        $value .= str_repeat('=', 4 - $pad);
    }
    return base64_decode($value, true);
}

function registration_base64url_encode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function registration_random_token(int $bytes = 32): string
{
    return registration_base64url_encode(random_bytes($bytes));
}

function registration_oauth_begin(string $provider): never
{
    if (!registration_oauth_ready($provider)) {
        throw new RuntimeException('ผู้ให้บริการยังไม่ได้ตั้งค่า OAuth Client ID/Secret และ Callback URL');
    }
    $flow = registration_flow();
    if ($flow === null || (string) ($flow['method'] ?? '') !== $provider) {
        throw new RuntimeException('ไม่พบขั้นตอนการลงทะเบียนที่ถูกต้อง');
    }
    $config = registration_oauth_config()[$provider];
    $state = registration_random_token(32);
    $nonce = registration_random_token(32);
    $verifier = registration_random_token(48);
    $_SESSION['registration_oauth'] = [
        'provider' => $provider,
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
        'created_at' => time(),
    ];
    $endpoint = 'https://accounts.google.com/o/oauth2/v2/auth';
    $query = [
        'client_id' => (string) $config['client_id'],
        'redirect_uri' => (string) $config['redirect_uri'],
        'response_type' => 'code',
        'response_mode' => 'query',
        'scope' => 'openid profile email',
        'state' => $state,
        'nonce' => $nonce,
        'code_challenge' => registration_base64url_encode(hash('sha256', $verifier, true)),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ];
    header('Location: ' . $endpoint . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    exit;
}

function registration_ca_bundle(): ?string
{
    $candidates = [];
    $config = registration_oauth_config();
    $configured = $config['ca_bundle'] ?? ($config['google']['ca_bundle'] ?? '');
    if (is_string($configured) && trim($configured) !== '') {
        $candidates[] = trim($configured);
    }
    $candidates[] = dirname(__DIR__) . '/config/cacert.pem';

    foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile')] as $iniPath) {
        if (is_string($iniPath) && trim($iniPath) !== '') {
            $candidates[] = trim($iniPath);
        }
    }
    foreach ([
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/ca-bundle.pem',
        '/etc/ssl/cert.pem',
        '/usr/local/etc/openssl/cert.pem',
    ] as $systemBundle) {
        $candidates[] = $systemBundle;
    }

    foreach ($candidates as $path) {
        if (is_file($path) && is_readable($path)) {
            return $path;
        }
    }
    return null;
}

function registration_http_json(string $url, string $method = 'GET', array $post = []): array
{
    if (!extension_loaded('curl') || !str_starts_with($url, 'https://')) {
        throw new RuntimeException('ไม่สามารถเชื่อมต่อผู้ให้บริการได้');
    }
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('ไม่สามารถเชื่อมต่อผู้ให้บริการได้');
    }
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 18,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ];
    $caBundle = registration_ca_bundle();
    if ($caBundle !== null) {
        $options[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($ch, $options);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&', PHP_QUERY_RFC3986));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded']);
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        error_log('[expo] OAuth HTTP failure (' . $status . '): ' . $curlError);
        throw new RuntimeException('เชื่อมต่อผู้ให้บริการไม่สำเร็จ กรุณาลองใหม่');
    }
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('ผู้ให้บริการส่งข้อมูลกลับมาในรูปแบบที่ไม่ถูกต้อง');
    }
    return $decoded;
}

function registration_der_length(int $length): string
{
    if ($length < 128) {
        return chr($length);
    }
    $bytes = '';
    while ($length > 0) {
        $bytes = chr($length & 0xff) . $bytes;
        $length >>= 8;
    }
    return chr(0x80 | strlen($bytes)) . $bytes;
}

function registration_der_integer(string $value): string
{
    $value = ltrim($value, "\0");
    if ($value === '') {
        $value = "\0";
    }
    if ((ord($value[0]) & 0x80) !== 0) {
        $value = "\0" . $value;
    }
    return "\x02" . registration_der_length(strlen($value)) . $value;
}

function registration_jwk_pem(array $jwk): string
{
    if (is_array($jwk['x5c'] ?? null) && is_string($jwk['x5c'][0] ?? null)) {
        $cert = chunk_split($jwk['x5c'][0], 64, "\n");
        return "-----BEGIN CERTIFICATE-----\n" . $cert . "-----END CERTIFICATE-----\n";
    }
    $n = registration_base64url_decode((string) ($jwk['n'] ?? ''));
    $e = registration_base64url_decode((string) ($jwk['e'] ?? ''));
    if (!is_string($n) || !is_string($e)) {
        throw new RuntimeException('กุญแจตรวจสอบ token ไม่ถูกต้อง');
    }
    $rsa = registration_der_integer($n) . registration_der_integer($e);
    $rsa = "\x30" . registration_der_length(strlen($rsa)) . $rsa;
    $algorithm = hex2bin('300d06092a864886f70d0101010500');
    $bitString = "\x03" . registration_der_length(strlen($rsa) + 1) . "\0" . $rsa;
    $spki = $algorithm . $bitString;
    $spki = "\x30" . registration_der_length(strlen($spki)) . $spki;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function registration_oidc_discovery(string $provider, array $config): array
{
    if ($provider !== 'google') {
        throw new RuntimeException('OAuth provider is not supported');
    }
    return registration_http_json('https://accounts.google.com/.well-known/openid-configuration');
}

function registration_provider_url_allowed(string $provider, string $url): bool
{
    if ($provider !== 'google' || !str_starts_with($url, 'https://')) {
        return false;
    }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    return in_array($host, ['accounts.google.com', 'oauth2.googleapis.com', 'www.googleapis.com', 'openidconnect.googleapis.com'], true);
}

function registration_validate_id_token(string $provider, string $idToken, array $metadata, string $clientId, string $nonce): array
{
    if ($provider !== 'google') {
        throw new RuntimeException('OAuth provider is not supported');
    }
    if (strlen($idToken) > 20000) {
        throw new RuntimeException('ID token มีขนาดไม่ถูกต้อง');
    }
    $parts = explode('.', $idToken);
    if (count($parts) !== 3) {
        throw new RuntimeException('ID token ไม่ถูกต้อง');
    }
    $headRaw = registration_base64url_decode($parts[0]);
    $bodyRaw = registration_base64url_decode($parts[1]);
    $signature = registration_base64url_decode($parts[2]);
    $head = is_string($headRaw) ? json_decode($headRaw, true) : null;
    $claims = is_string($bodyRaw) ? json_decode($bodyRaw, true) : null;
    if (!is_array($head) || !is_array($claims) || !is_string($signature) || ($head['alg'] ?? '') !== 'RS256' || !is_string($head['kid'] ?? null)) {
        throw new RuntimeException('ID token ไม่ถูกต้อง');
    }
    $jwksUri = (string) ($metadata['jwks_uri'] ?? '');
    if (!registration_provider_url_allowed($provider, $jwksUri)) {
        throw new RuntimeException('ที่อยู่กุญแจตรวจสอบ token ไม่ถูกต้อง');
    }
    $jwks = registration_http_json($jwksUri);
    $key = null;
    foreach (($jwks['keys'] ?? []) as $candidate) {
        if (is_array($candidate) && ($candidate['kid'] ?? '') === $head['kid'] && ($candidate['kty'] ?? '') === 'RSA') {
            $key = $candidate;
            break;
        }
    }
    if ($key === null) {
        throw new RuntimeException('ไม่พบกุญแจตรวจสอบ ID token');
    }
    $publicKey = openssl_pkey_get_public(registration_jwk_pem($key));
    if ($publicKey === false || openssl_verify($parts[0] . '.' . $parts[1], $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
        throw new RuntimeException('ลายเซ็น ID token ไม่ถูกต้อง');
    }
    $aud = $claims['aud'] ?? null;
    $audienceOk = is_string($aud) ? hash_equals($clientId, $aud) : (is_array($aud) && in_array($clientId, $aud, true));
    if (!$audienceOk || (is_array($aud) && !hash_equals($clientId, (string) ($claims['azp'] ?? '')))) {
        throw new RuntimeException('ID token ไม่ได้ออกให้กับเว็บไซต์นี้');
    }
    $now = time();
    if (!is_numeric($claims['exp'] ?? null) || (int) $claims['exp'] <= $now || (isset($claims['nbf']) && (int) $claims['nbf'] > $now + 60)) {
        throw new RuntimeException('ID token หมดอายุหรือยังไม่สามารถใช้ได้');
    }
    if (!is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) {
        throw new RuntimeException('nonce ของ ID token ไม่ตรงกับคำขอ');
    }
    if (!in_array((string) ($claims['iss'] ?? ''), ['https://accounts.google.com', 'accounts.google.com'], true)) {
        throw new RuntimeException('ผู้ออก ID token ของ Google ไม่ถูกต้อง');
    }
    if (!is_string($claims['sub'] ?? null) || trim($claims['sub']) === '') {
        throw new RuntimeException('ไม่พบรหัสผู้ใช้จากผู้ให้บริการ');
    }
    return $claims;
}

function registration_oauth_callback(): never
{
    $provider = query_str('provider');
    $oauth = $_SESSION['registration_oauth'] ?? null;
    $flow = registration_flow();
    if (!is_array($oauth) || $flow === null || $provider !== 'google'
        || ($oauth['provider'] ?? '') !== $provider || ($flow['method'] ?? '') !== $provider
        || (int) ($oauth['created_at'] ?? 0) < time() - 600) {
        registration_notice_set('ขั้นตอนเชื่อมต่อหมดอายุหรือไม่ตรงกัน กรุณาเลือกวิธีลงทะเบียนใหม่');
        unset($_SESSION['registration_oauth'], $_SESSION['registration_flow']);
        registration_redirect_start((int) ($flow['card_index'] ?? 1), (string) ($flow['lang'] ?? ''));
    }
    if (query_str('error') !== '') {
        registration_notice_set('ยกเลิกหรือไม่สามารถยืนยันตัวตนกับผู้ให้บริการได้ กรุณาลองใหม่หรือเลือกสร้างบัญชีเอง');
        unset($_SESSION['registration_oauth'], $_SESSION['registration_flow']);
        registration_redirect_start((int) $flow['card_index'], (string) ($flow['lang'] ?? ''));
    }
    $state = query_str('state');
    $code = query_str('code');
    if ($code === '' || !is_string($oauth['state'] ?? null) || !hash_equals($oauth['state'], $state)) {
        throw new RuntimeException('การยืนยันตัวตนไม่ผ่านการตรวจสอบ state');
    }
    if (!registration_oauth_ready($provider)) {
        throw new RuntimeException('การตั้งค่า OAuth ไม่ตรงกับ URL ปัจจุบัน');
    }
    $config = registration_oauth_config()[$provider];
    $metadata = registration_oidc_discovery($provider, $config);
    $tokenEndpoint = (string) ($metadata['token_endpoint'] ?? '');
    if (!registration_provider_url_allowed($provider, $tokenEndpoint)) {
        throw new RuntimeException('ที่อยู่ token endpoint ไม่ถูกต้อง');
    }
    $tokens = registration_http_json($tokenEndpoint, 'POST', [
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => (string) $config['redirect_uri'],
        'client_id' => (string) $config['client_id'],
        'client_secret' => (string) $config['client_secret'],
        'code_verifier' => (string) ($oauth['verifier'] ?? ''),
    ]);
    $idToken = (string) ($tokens['id_token'] ?? '');
    if ($idToken === '') {
        throw new RuntimeException('ผู้ให้บริการไม่ได้ส่ง ID token กลับมา');
    }
    $claims = registration_validate_id_token($provider, $idToken, $metadata, (string) $config['client_id'], (string) $oauth['nonce']);
    $email = trim((string) ($claims['email'] ?? ''));

    $givenName = clean_text($claims['given_name'] ?? '', 100);
    $familyName = clean_text($claims['family_name'] ?? '', 100);
    if (($givenName === '' || $familyName === '') && is_string($claims['name'] ?? null)) {
        $displayName = trim(clean_text($claims['name'], 201));
        $splitAt = strrpos($displayName, ' ');
        if ($splitAt !== false) {
            $givenName = $givenName !== '' ? $givenName : clean_text(substr($displayName, 0, $splitAt), 100);
            $familyName = $familyName !== '' ? $familyName : clean_text(substr($displayName, $splitAt + 1), 100);
        } elseif ($givenName === '') {
            $givenName = clean_text($displayName, 100);
        }
    }
    $identity = [
        'provider' => $provider,
        'subject' => (string) $claims['sub'],
        'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190, 'UTF-8') : '',
        'email_verified' => ($claims['email_verified'] ?? false) === true,
        'first_name_en' => $givenName,
        'last_name_en' => $familyName,
        'phone' => clean_text($claims['phone_number'] ?? '', 30),
        'org' => clean_text($claims['organization'] ?? '', 255),
    ];
    session_regenerate_id(true);
    unset($_SESSION['_csrf'], $_SESSION['registration_oauth']);
    $_SESSION['registration_identity'] = $identity;
    registration_redirect_form($flow);
}

function registration_start_from_post(): never
{
    $typeRaw = $_POST['type'] ?? null;
    $cardIndex = is_string($typeRaw) && preg_match('/^[0-3]$/', $typeRaw) ? (int) $typeRaw : -1;
    $langPost = post_str('lang');
    $lang = in_array($langPost, ['en', 'zh'], true) ? $langPost : (in_array(query_str('lang'), ['en', 'zh'], true) ? query_str('lang') : '');
    if (!csrf_valid()) {
        registration_notice_set('คำขอหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่');
        registration_redirect_start($cardIndex >= 0 ? $cardIndex : 1, $lang);
    }
    if (!array_key_exists($cardIndex, registration_card_types())) {
        registration_notice_set('กรุณาเลือกประเภทการลงทะเบียนก่อน');
        header('Location: ' . page_url('register'));
        exit;
    }
    if (!registration_type_is_open($cardIndex)) {
        registration_notice_set('ขออภัย ประเภทการลงทะเบียนนี้ปิดรับสมัครแล้ว');
        registration_redirect_start($cardIndex, $lang);
    }
    if (post_str('ack_privacy') !== '1' || !hash_equals(registration_policy_hash(), post_str('policy_hash'))) {
        registration_notice_set('กรุณาอ่านและรับทราบประกาศความเป็นส่วนตัวฉบับปัจจุบันก่อนดำเนินการ');
        registration_redirect_start($cardIndex, $lang);
    }
    try {
        registration_ensure_schema();
    } catch (Throwable $e) {
        error_log('[expo] registration schema unavailable: ' . $e->getMessage());
        registration_notice_set('ระบบจัดเก็บข้อมูลยังไม่พร้อม กรุณาติดต่อผู้ดูแลระบบ');
        registration_redirect_start($cardIndex, $lang);
    }
    $method = post_str('method');
    if (!in_array($method, ['create', 'google'], true)) {
        registration_notice_set('กรุณาเลือกวิธีลงทะเบียน');
        registration_redirect_start($cardIndex, $lang);
    }
    if (!registration_rate_limit_allows('start')) {
        registration_notice_set('มีคำขอลงทะเบียนจากเครือข่ายนี้จำนวนมากเกินไป กรุณารอสักครู่ก่อนลองใหม่');
        registration_redirect_start($cardIndex, $lang);
    }
    $_SESSION['registration_flow'] = [
        'card_index' => $cardIndex,
        'participant_type' => registration_card_types()[$cardIndex],
        'method' => $method,
        'policy_hash' => registration_policy_hash(),
        'policy_text' => registration_policy_text(),
        'policy_locale' => in_array($lang, ['en', 'zh'], true) ? $lang : 'th',
        'acknowledged_at' => date('Y-m-d H:i:s'),
        'created_at' => time(),
        'lang' => $lang,
    ];
    unset($_SESSION['registration_identity'], $_SESSION['registration_oauth'], $_SESSION['registration_form_old'], $_SESSION['registration_form_errors']);
    if ($method === 'create') {
        registration_redirect_form($_SESSION['registration_flow']);
    }
    if (!registration_oauth_ready($method)) {
        unset($_SESSION['registration_flow']);
        registration_notice_set('Google ยังไม่พร้อมใช้งาน: ผู้ดูแลระบบต้องตั้งค่า OAuth Client ID, Client Secret และ Callback URL ก่อน');
        registration_redirect_start($cardIndex, $lang);
    }
    registration_oauth_begin($method);
}

function registration_submit_fail(array $flow, array $errors, array $old): never
{
    $_SESSION['registration_form_errors'] = $errors;
    $_SESSION['registration_form_old'] = $old;
    registration_redirect_form($flow);
}

/**
 * ตรวจข้อมูลผู้สมัคร ใช้ร่วมกันทั้งตอนลงทะเบียนและตอนแก้ไขที่หน้าโปรไฟล์ (ตรวจอีเมลเฉพาะเมื่อมีคีย์ email)
 *
 * @param array<string, string> $v
 * @return array<string, string> ชื่อช่อง => ข้อความ
 */
function registration_person_errors(array $v, bool $isGroup): array
{
    $errors = [];
    if ($v['title'] === '') {
        $errors['title'] = 'กรุณากรอกคำนำหน้า';
    }
    if (!array_key_exists($v['participant_category'], registration_participant_categories())) {
        $errors['participant_category'] = 'กรุณาเลือกประเภทผู้เข้าร่วม';
    }
    foreach (['first_name_th' => 'ชื่อภาษาไทย', 'last_name_th' => 'นามสกุลภาษาไทย', 'first_name_en' => 'ชื่อภาษาอังกฤษ', 'last_name_en' => 'นามสกุลภาษาอังกฤษ'] as $key => $label) {
        if ($v[$key] === '') {
            $errors[$key] = 'กรุณากรอก' . $label;
        }
    }
    if (array_key_exists('email', $v) && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'กรุณากรอกอีเมลที่ถูกต้อง';
    }
    $digits = preg_replace('/\D/', '', $v['phone']) ?? '';
    if (!preg_match('/^[0-9+() .-]{8,30}$/', $v['phone']) || strlen($digits) < 9 || strlen($digits) > 12) {
        $errors['phone'] = 'กรุณากรอกเบอร์โทรศัพท์ที่มีตัวเลข 9–12 หลัก';
    }
    if (!array_key_exists($v['day'], registration_day_options())) {
        $errors['day'] = 'กรุณาเลือกวันที่เข้าร่วม';
    }
    if ($isGroup && $v['org'] === '') {
        $errors['org'] = 'กรุณากรอกสถานศึกษา/หน่วยงาน';
    }
    return $errors;
}

function registration_submit(): never
{
    $flow = registration_flow();
    if ($flow === null) {
        registration_notice_set('ขั้นตอนลงทะเบียนหมดอายุ กรุณาเริ่มใหม่');
        registration_redirect_start(1);
    }
    if (!csrf_valid()) {
        registration_submit_fail($flow, ['คำขอหมดอายุหรือไม่ถูกต้อง กรุณาตรวจสอบข้อมูลแล้วส่งอีกครั้ง'], []);
    }
    $cardIndex = (int) ($flow['card_index'] ?? -1);
    if (!registration_type_is_open($cardIndex)) {
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity'], $_SESSION['registration_oauth']);
        registration_notice_set('ขออภัย ประเภทการลงทะเบียนนี้ปิดรับสมัครแล้ว');
        registration_redirect_start($cardIndex, (string) ($flow['lang'] ?? ''));
    }
    if (!hash_equals((string) ($flow['policy_hash'] ?? ''), registration_policy_hash())) {
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity']);
        registration_notice_set('นโยบายมีการปรับปรุง กรุณาอ่านและรับทราบฉบับปัจจุบันอีกครั้ง');
        registration_redirect_start((int) $flow['card_index'], (string) ($flow['lang'] ?? ''));
    }
    $expectedMode = ($flow['participant_type'] ?? '') === 'group' ? 'group' : 'individual';
    if (post_str('mode') !== $expectedMode) {
        registration_submit_fail($flow, ['ประเภทแบบฟอร์มไม่ถูกต้อง กรุณาเริ่มลงทะเบียนใหม่'], []);
    }
    $identity = is_array($_SESSION['registration_identity'] ?? null) ? $_SESSION['registration_identity'] : [];
    $method = (string) ($flow['method'] ?? '');
    if (!in_array($method, ['create', 'google'], true)
        || ($method !== 'create' && ($identity['provider'] ?? '') !== $method)) {
        registration_submit_fail($flow, ['ไม่พบข้อมูลยืนยันตัวตน กรุณาเริ่มลงทะเบียนใหม่'], []);
    }

    $old = [];
    $errors = [];
    $read = static function (string $key, int $max) use (&$old): string {
        $value = clean_text($_POST[$key] ?? '', $max);
        $old[$key] = $value;
        return $value;
    };
    if (!registration_flow_acknowledged($flow)) {
        if (post_str('ack_privacy') === '1' && hash_equals((string) ($flow['policy_hash'] ?? ''), post_str('policy_hash'))) {
            // บันทึกเวลาที่กดรับทราบจริง และจำไว้ถ้าต้องกลับไปแก้ช่องอื่น
            $flow['acknowledged_at'] = date('Y-m-d H:i:s');
            $_SESSION['registration_flow'] = $flow;
        } else {
            $errors[] = 'กรุณาอ่านและทำเครื่องหมายรับทราบประกาศความเป็นส่วนตัวก่อนลงทะเบียน';
        }
    }
    $title = $read('title', 30);
    $firstTh = $read('first_name_th', 100);
    $lastTh = $read('last_name_th', 100);
    $firstEn = $read('first_name_en', 100);
    $lastEn = $read('last_name_en', 100);
    $email = mb_strtolower($read('email', 190), 'UTF-8');
    $phone = $read('phone', 30);
    $organization = $read('org', 255);
    $province = $read('province', 100);
    $day = $read('day', 20);
    $participantCategory = $read('participant_category', 60);
    $memberType = $read('member_type', 60);

    array_push($errors, ...array_values(registration_person_errors(array_replace($old, ['email' => $email]), $expectedMode === 'group')));
    $memberTypeOptions = ['student', 'university', 'teacher', 'general'];
    if ($expectedMode === 'group' && !in_array($memberType, $memberTypeOptions, true)) {
        $errors[] = 'กรุณาเลือกประเภทสมาชิก';
    }

    $members = [];
    if ($expectedMode === 'group') {
        $titles = post_list('member_title');
        $names = post_list('member_name');
        $levels = post_list('member_level');
        $count = max(count($titles), count($names), count($levels));
        if ($count > 200) {
            $errors[] = 'เพิ่มรายชื่อสมาชิกได้ไม่เกิน 200 คนต่อครั้ง';
        } else {
            for ($i = 0; $i < $count; $i++) {
                $name = clean_text($names[$i] ?? '', 150);
                if ($name === '') {
                    continue;
                }
                $memberTitle = clean_text($titles[$i] ?? '', 30);
                $level = clean_text($levels[$i] ?? '', 60);
                $members[] = ['title' => $memberTitle, 'name' => $name, 'level' => $level];
            }
        }
        if ($members === []) {
            $errors[] = 'กรุณาเพิ่มรายชื่อสมาชิกอย่างน้อย 1 คน';
        }
        $old['member_title'] = $titles;
        $old['member_name'] = $names;
        $old['member_level'] = $levels;
    }

    $passwordHash = null;
    if ($method === 'create') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        if (mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72) {
            $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษรและไม่เกิน 72 ไบต์';
        }
        if (!hash_equals($password, $passwordConfirm)) {
            $errors[] = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
        }
        if ($errors === []) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if (!is_string($passwordHash)) {
                $errors[] = 'ไม่สามารถสร้างบัญชีได้ในขณะนี้';
            }
        }
    }
    if ($errors !== []) {
        registration_submit_fail($flow, $errors, $old);
    }
    $providerSubject = $method === 'create' ? null : (string) ($identity['subject'] ?? '');
    if ($method !== 'create' && $providerSubject === '') {
        registration_submit_fail($flow, ['ไม่พบรหัสผู้ใช้จากผู้ให้บริการ กรุณาเริ่มใหม่'], $old);
    }
    $emailVerified = $method !== 'create' && ($identity['email_verified'] ?? false) === true
        && mb_strtolower((string) ($identity['email'] ?? ''), 'UTF-8') === $email ? 1 : 0;
    $policyText = (string) ($flow['policy_text'] ?? '');
    $policyHash = (string) ($flow['policy_hash'] ?? '');
    if ($policyText === '' || !hash_equals(hash('sha256', $policyText), $policyHash)) {
        registration_submit_fail($flow, ['ไม่สามารถตรวจสอบฉบับนโยบายที่รับทราบได้ กรุณาเริ่มใหม่'], $old);
    }

    try {
        registration_ensure_schema();
        if (!registration_rate_limit_allows('submit')) {
            registration_submit_fail($flow, ['มีคำขอลงทะเบียนจากเครือข่ายนี้จำนวนมากเกินไป กรุณารอสักครู่ก่อนลองใหม่'], $old);
        }
        $pdo = db();
        if ($pdo === null) {
            throw new RuntimeException('database unavailable');
        }
        $pdo->beginTransaction();
        db_query(
            'INSERT INTO event_registrations (registration_mode, auth_provider, provider_subject, email, email_verified, password_hash, title_code, first_name_th, last_name_th, first_name_en, last_name_en, phone, participant_type, participant_category, member_type, attendance_day, organization, province, privacy_policy_hash, privacy_policy_locale, privacy_policy_text, privacy_acknowledged_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $expectedMode, $method, $providerSubject, $email, $emailVerified, $passwordHash, $title,
                $firstTh, $lastTh, $firstEn, $lastEn, $phone, (string) $flow['participant_type'], $participantCategory,
                $expectedMode === 'group' ? $memberType : '', $day, $organization, $province, $policyHash,
                (string) ($flow['policy_locale'] ?? 'th'), $policyText,
                (string) $flow['acknowledged_at'],
            ]
        );
        $id = (int) $pdo->lastInsertId();
        foreach ($members as $member) {
            db_query('INSERT INTO event_registration_members (registration_id, title_code, full_name, level) VALUES (?, ?, ?, ?)', [$id, $member['title'], $member['name'], $member['level']]);
        }
        $pdo->commit();
        $_SESSION['registration_success_id'] = $id;
        $_SESSION['registration_success_lang'] = (string) ($flow['lang'] ?? '');
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity'], $_SESSION['registration_oauth'], $_SESSION['registration_form_old'], $_SESSION['registration_form_errors']);
        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        $params = [];
        if (in_array((string) ($_SESSION['registration_success_lang'] ?? ''), ['en', 'zh'], true)) {
            $params['lang'] = $_SESSION['registration_success_lang'];
        }
        header('Location: ' . page_url('register-success', $params));
        exit;
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $e->getCode() === '23000') {
            registration_submit_fail($flow, ['อีเมลหรือบัญชีผู้ให้บริการนี้ลงทะเบียนแล้ว'], $old);
        }
        error_log('[expo] registration insert failed: ' . $e->getMessage());
        registration_submit_fail($flow, ['บันทึกข้อมูลไม่สำเร็จ กรุณาลองใหม่อีกครั้งหรือติดต่อผู้ดูแลระบบ'], $old);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[expo] registration submit failed: ' . $e->getMessage());
        registration_submit_fail($flow, ['ระบบบันทึกข้อมูลยังไม่พร้อม กรุณาติดต่อผู้ดูแลระบบ'], $old);
    }
}

function registration_success_record(): ?array
{
    $id = (int) ($_SESSION['registration_success_id'] ?? 0);
    if ($id <= 0 || db() === null) {
        return null;
    }
    try {
        return db_row('SELECT id, registration_mode, auth_provider, email, email_verified, title_code, first_name_th, last_name_th, first_name_en, last_name_en, phone, participant_type, participant_category, member_type, attendance_day, organization, province, created_at FROM event_registrations WHERE id = ? LIMIT 1', [$id]);
    } catch (Throwable $e) {
        error_log('[expo] registration summary failed: ' . $e->getMessage());
        return null;
    }
}

function registration_success_members(int $registrationId): array
{
    try {
        return db_all('SELECT title_code, full_name, level FROM event_registration_members WHERE registration_id = ? ORDER BY id', [$registrationId]);
    } catch (Throwable $e) {
        error_log('[expo] registration members query failed: ' . $e->getMessage());
        return [];
    }
}
