<?php
declare(strict_types=1);

const MEMBER_LOGIN_WINDOW_MINUTES = 15;
const MEMBER_AUTH_IDLE_TIMEOUT_SECONDS = 600;
const MEMBER_LOGIN_MAX_IP_ATTEMPTS = 20;
const MEMBER_LOGIN_MAX_ACCOUNT_ATTEMPTS = 8;
const MEMBER_LOGIN_DUMMY_HASH = '$2y$12$WSY2bgDAd2sZFLje7VnRCekkCMSetSkX0b4Z7ANlKYmLFDh/kcrOO';

function member_auth_ensure_schema(): void
{
    if (db() === null) {
        throw new RuntimeException('database unavailable');
    }
    registration_ensure_schema();
    db_query("CREATE TABLE IF NOT EXISTS member_login_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        account_key CHAR(64) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_member_login_ip_created (ip, created_at),
        KEY idx_member_login_account_created (account_key, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function member_auth_account_key(string $email): string
{
    return hash('sha256', "rajabhat-expo-member\0" . mb_strtolower(trim($email), 'UTF-8'));
}

function member_auth_login_is_limited(string $ip, string $accountKey): bool
{
    $ipAttempts = (int) db_value(
        'SELECT COUNT(*) FROM member_login_attempts WHERE ip = ? AND created_at >= (NOW() - INTERVAL ' . MEMBER_LOGIN_WINDOW_MINUTES . ' MINUTE)',
        [$ip]
    );
    $accountAttempts = (int) db_value(
        'SELECT COUNT(*) FROM member_login_attempts WHERE account_key = ? AND created_at >= (NOW() - INTERVAL ' . MEMBER_LOGIN_WINDOW_MINUTES . ' MINUTE)',
        [$accountKey]
    );
    return $ipAttempts >= MEMBER_LOGIN_MAX_IP_ATTEMPTS || $accountAttempts >= MEMBER_LOGIN_MAX_ACCOUNT_ATTEMPTS;
}

function member_auth_record_failure(string $ip, string $accountKey): void
{
    db_query('INSERT INTO member_login_attempts (ip, account_key) VALUES (?, ?)', [$ip, $accountKey]);
    db_query('DELETE FROM member_login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
}

function member_auth_post_login_url(): string
{
    $pending = $_SESSION['pending_checkin_code'] ?? null;
    if (is_string($pending) && trim($pending) !== '') {
        unset($_SESSION['pending_checkin_code']);
        return page_url('checkin', ['code' => trim($pending)]);
    }
    return page_url('profile');
}

function member_auth_redirect(string $message): never
{
    $_SESSION['member_auth_message'] = $message;
    header('Location: ' . page_url('login'));
    exit;
}

function member_auth_handle_post(): void
{
    $action = post_str('member_action');
    if ($action === 'logout') {
        if (!csrf_valid()) {
            member_auth_redirect('invalid');
        }
        unset($_SESSION['member_auth']);
        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        $_SESSION['member_auth_email'] = '';
        member_auth_redirect('signed_out');
    }
    if ($action === 'oauth') {
        if (!csrf_valid()) {
            member_auth_redirect('invalid');
        }
        try {
            member_auth_oauth_begin(post_str('provider'));
        } catch (Throwable $e) {
            error_log('[expo] member OAuth start failed: ' . $e->getMessage());
            member_auth_redirect('oauth_unavailable');
        }
    }
    member_auth_login_submit();
}

function member_auth_login_submit(): never
{
    $emailRaw = $_POST['email'] ?? '';
    $email = mb_strtolower(clean_text($emailRaw, 190), 'UTF-8');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $_SESSION['member_auth_email'] = $email;

    if (!csrf_valid()) {
        member_auth_redirect('invalid');
    }

    $emailValid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    $passwordValid = $password !== '' && strlen($password) <= 72;
    $accountKey = member_auth_account_key($email);
    $ip = client_ip();

    try {
        member_auth_ensure_schema();
        db_query('DELETE FROM member_login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        if (member_auth_login_is_limited($ip, $accountKey)) {
            password_verify('', MEMBER_LOGIN_DUMMY_HASH);
            member_auth_redirect('invalid');
        }

        $row = $emailValid
            ? db_row('SELECT id, auth_provider, password_hash FROM event_registrations WHERE email = ? LIMIT 1', [$email])
            : null;
        $storedHash = is_array($row) && is_string($row['password_hash'] ?? null) && $row['password_hash'] !== ''
            ? $row['password_hash']
            : MEMBER_LOGIN_DUMMY_HASH;
        $candidatePassword = $passwordValid ? $password : '';
        $passwordMatches = password_verify($candidatePassword, $storedHash);
        $authenticated = $passwordMatches
            && $row !== null
            && $emailValid
            && $passwordValid
            && ($row['auth_provider'] ?? '') === 'create';

        if (!$authenticated) {
            member_auth_record_failure($ip, $accountKey);
            member_auth_redirect('invalid');
        }

        if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            if (is_string($newHash)) {
                db_query('UPDATE event_registrations SET password_hash = ? WHERE id = ? AND auth_provider = \'create\'', [$newHash, (int) $row['id']]);
                $storedHash = $newHash;
            }
        }
        db_query('DELETE FROM member_login_attempts WHERE account_key = ?', [$accountKey]);

        session_regenerate_id(true);
        unset($_SESSION['_csrf'], $_SESSION['member_auth_email']);
        $_SESSION['member_auth'] = [
            'id' => (int) $row['id'],
            'authenticated_at' => time(),
            'last_activity' => time(),
            'auth_provider' => 'create',
            'pw_key' => hash('sha256', $storedHash),   // รหัสผ่านถูกเปลี่ยน = session นี้หลุด
        ];
        $_SESSION['member_auth_message'] = 'signed_in';
        header('Location: ' . member_auth_post_login_url());
        exit;
    } catch (Throwable $e) {
        error_log('[expo] member login failed: ' . $e->getMessage());
        member_auth_redirect('unavailable');
    }
}

function member_auth_oauth_pending(): bool
{
    return is_array($_SESSION['member_oauth'] ?? null);
}

function member_auth_oauth_redirect(string $message): never
{
    unset($_SESSION['member_oauth']);
    $_SESSION['member_auth_message'] = $message;
    header('Location: ' . page_url('login'));
    exit;
}

function member_auth_oauth_begin(string $provider): never
{
    if ($provider !== 'google' || !registration_oauth_ready($provider)) {
        throw new RuntimeException('OAuth provider is not configured for the current callback URL');
    }
    $config = registration_oauth_config()[$provider];
    $state = registration_random_token(32);
    $nonce = registration_random_token(32);
    $verifier = registration_random_token(48);
    $lang = in_array(content_lang(), ['en', 'zh'], true) ? content_lang() : '';
    $_SESSION['member_oauth'] = [
        'provider' => $provider,
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
        'lang' => $lang,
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

function member_auth_oauth_callback(): never
{
    $provider = query_str('provider');
    $oauth = $_SESSION['member_oauth'] ?? null;
    if (!is_array($oauth)
        || $provider !== 'google'
        || ($oauth['provider'] ?? '') !== $provider
        || !is_string($oauth['state'] ?? null)
        || !is_string($oauth['nonce'] ?? null)
        || !is_string($oauth['verifier'] ?? null)
        || (int) ($oauth['created_at'] ?? 0) < time() - 600
        || (int) ($oauth['created_at'] ?? 0) > time() + 60) {
        member_auth_oauth_redirect('oauth_invalid');
    }
    if (query_str('error') !== '') {
        member_auth_oauth_redirect('oauth_cancelled');
    }
    $state = query_str('state');
    $code = query_str('code');
    if ($code === '' || strlen($code) > 8192 || !hash_equals($oauth['state'], $state)) {
        member_auth_oauth_redirect('oauth_invalid');
    }

    try {
        if (!registration_oauth_ready($provider)) {
            throw new RuntimeException('OAuth config does not match the current callback URL');
        }
        $config = registration_oauth_config()[$provider];
        $metadata = registration_oidc_discovery($provider, $config);
        $tokenEndpoint = (string) ($metadata['token_endpoint'] ?? '');
        if (!registration_provider_url_allowed($provider, $tokenEndpoint)) {
            throw new RuntimeException('OAuth token endpoint is not trusted');
        }
        $tokens = registration_http_json($tokenEndpoint, 'POST', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => (string) $config['redirect_uri'],
            'client_id' => (string) $config['client_id'],
            'client_secret' => (string) $config['client_secret'],
            'code_verifier' => $oauth['verifier'],
        ]);
        $idToken = (string) ($tokens['id_token'] ?? '');
        if ($idToken === '') {
            throw new RuntimeException('OAuth provider did not return an ID token');
        }
        $claims = registration_validate_id_token(
            $provider,
            $idToken,
            $metadata,
            (string) $config['client_id'],
            $oauth['nonce']
        );

        // Match the stable provider subject only. Never auto-link by email or create a new account here.
        member_auth_ensure_schema();
        $row = db_row(
            'SELECT id, auth_provider, provider_subject FROM event_registrations WHERE auth_provider = ? AND provider_subject = ? LIMIT 1',
            [$provider, (string) $claims['sub']]
        );
        if ($row === null || ($row['auth_provider'] ?? '') !== $provider || !is_string($row['provider_subject'] ?? null)) {
            $cardTypes = registration_card_types();
            $cardIndex = -1;
            foreach ([1, 0, 2, 3] as $candidate) {
                if (array_key_exists($candidate, $cardTypes) && registration_type_is_open($candidate)) {
                    $cardIndex = $candidate;
                    break;
                }
            }
            if ($cardIndex < 0) {
                unset($_SESSION['member_oauth']);
                registration_notice_set(t(
                    'ยังไม่พบบัญชี Google นี้ในระบบ และขณะนี้ปิดรับลงทะเบียนทุกประเภทแล้ว',
                    'No registered account was found for this Google account, and all registration types are currently closed.'
                ));
                header('Location: ' . page_url('register'));
                exit;
            }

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

            $oauthLang = is_string($oauth['lang'] ?? null) && in_array($oauth['lang'], ['en', 'zh'], true) ? $oauth['lang'] : '';
            session_regenerate_id(true);
            unset(
                $_SESSION['_csrf'],
                $_SESSION['member_oauth'],
                $_SESSION['registration_oauth'],
                $_SESSION['registration_form_old'],
                $_SESSION['registration_form_errors']
            );
            $_SESSION['registration_flow'] = [
                'card_index' => $cardIndex,
                'participant_type' => $cardTypes[$cardIndex],
                'method' => $provider,
                'policy_hash' => registration_policy_hash(),
                'policy_text' => registration_policy_text(),
                'policy_locale' => $oauthLang !== '' ? $oauthLang : 'th',
                // ทางนี้ไม่ผ่านหน้า register-start ผู้สมัครจึงยังไม่ได้กดรับทราบ: ให้ติ๊กในแบบฟอร์มแทน
                'acknowledged_at' => '',
                'created_at' => time(),
                'lang' => $oauthLang,
            ];
            $_SESSION['registration_identity'] = [
                'provider' => $provider,
                'subject' => (string) $claims['sub'],
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190, 'UTF-8') : '',
                'email_verified' => ($claims['email_verified'] ?? false) === true,
                'first_name_en' => $givenName,
                'last_name_en' => $familyName,
                'phone' => clean_text($claims['phone_number'] ?? '', 30),
                'org' => clean_text($claims['organization'] ?? '', 255),
            ];
            registration_notice_set(t(
                'ยังไม่พบบัญชี Google นี้ในระบบ กรุณากรอกข้อมูลด้านล่างเพื่อลงทะเบียนให้เสร็จสิ้น (หากต้องการเปลี่ยนประเภท สามารถกดเมนู "ลงทะเบียน" ด้านบนได้)',
                'No registered account was found for this Google account. Please complete the form below to register (or click "Register" above to choose a different type).'
            ));
            registration_redirect_form($_SESSION['registration_flow']);
        }

        session_regenerate_id(true);
        unset($_SESSION['_csrf'], $_SESSION['member_auth_email'], $_SESSION['member_oauth']);
        $_SESSION['member_auth'] = [
            'id' => (int) $row['id'],
            'authenticated_at' => time(),
            'last_activity' => time(),
            'auth_provider' => $provider,
        ];
        $_SESSION['member_auth_message'] = 'signed_in';
        header('Location: ' . member_auth_post_login_url());
        exit;
    } catch (Throwable $e) {
        error_log('[expo] member OAuth callback failed: ' . $e->getMessage());
        member_auth_oauth_redirect('oauth_unavailable');
    }
}

function member_auth_current_user(): ?array
{
    $id = (int) ($_SESSION['member_auth']['id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    try {
        $row = db_row(
            'SELECT id, auth_provider, provider_subject, (password_hash IS NOT NULL AND password_hash <> \'\') AS has_password, SHA2(COALESCE(password_hash, \'\'), 256) AS pw_key, email, title_code, first_name_th, last_name_th, first_name_en, last_name_en, phone, participant_type, participant_category, attendance_day, registration_mode, organization, province, created_at FROM event_registrations WHERE id = ? LIMIT 1',
            [$id]
        );
        $provider = (string) ($row['auth_provider'] ?? '');
        $validCreateAccount = $provider === 'create' && (int) ($row['has_password'] ?? 0) === 1
            && hash_equals((string) $row['pw_key'], (string) ($_SESSION['member_auth']['pw_key'] ?? ''));
        $validOAuthAccount = in_array($provider, ['google', 'microsoft'], true)
            && is_string($row['provider_subject'] ?? null)
            && trim($row['provider_subject']) !== '';
        if ($row === null || (!$validCreateAccount && !$validOAuthAccount)) {
            unset($_SESSION['member_auth']);
            $_SESSION['member_auth_message'] = 'signed_out';
            return null;
        }
        unset($row['pw_key']);
        return $row;
    } catch (Throwable $e) {
        error_log('[expo] member session lookup failed: ' . $e->getMessage());
        $_SESSION['member_auth_message'] = 'unavailable';
        return null;
    }
}
