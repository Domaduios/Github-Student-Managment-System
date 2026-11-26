<?php
if (!function_exists('app_session_cookie_name')) {
    function app_session_cookie_name(): string {
        return getenv('APP_COOKIE_NAME') ?: 'app_demo_sess';
    }

    function app_session_secret(): string {
        return getenv('APP_SESSION_SECRET') ?: 'local-dev-secret-change-in-prod';
    }

    function app_is_serverless(): bool {
        return (bool)(getenv('VERCEL') || getenv('DATABASE_URL'));
    }

    function app_start_session(): void {
        if (!app_is_serverless()) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            return;
        }
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        $name = app_session_cookie_name();
        $raw = $_COOKIE[$name] ?? '';
        if ($raw && str_contains($raw, '.')) {
            [$b64, $sig] = explode('.', $raw, 2);
            $expected = hash_hmac('sha256', $b64, app_session_secret());
            if (hash_equals($expected, $sig)) {
                $data = json_decode(base64_decode(strtr($b64, '-_', '+/')), true);
                if (is_array($data) && (!isset($data['_exp']) || $data['_exp'] > time())) {
                    unset($data['_exp']);
                    $_SESSION = $data;
                }
            }
        }
    }

    function app_save_session(): void {
        if (!app_is_serverless()) {
            return;
        }
        $name = app_session_cookie_name();
        $payload = $_SESSION ?? [];
        if (empty($payload)) {
            setcookie($name, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            return;
        }
        $payload['_exp'] = time() + 86400;
        $b64 = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, app_session_secret());
        setcookie($name, $b64 . '.' . $sig, [
            'expires' => time() + 86400,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    function app_destroy_session(): void {
        $_SESSION = [];
        if (app_is_serverless()) {
            app_save_session();
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
