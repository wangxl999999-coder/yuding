<?php
class Auth {
    private static $secret = '';
    private static $expire = 0;

    public static function init() {
        $config = require __DIR__ . '/config.php';
        self::$secret = $config['jwt_secret'];
        self::$expire = $config['jwt_expire'];
    }

    public static function generateToken($userId) {
        self::init();
        $payload = [
            'iss' => 'court_booking',
            'iat' => time(),
            'exp' => time() + self::$expire,
            'uid' => $userId,
        ];
        $header = self::base64Encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payloadStr = self::base64Encode(json_encode($payload));
        $signature = self::base64Encode(hash_hmac('sha256', "{$header}.{$payloadStr}", self::$secret, true));
        return "{$header}.{$payloadStr}.{$signature}";
    }

    public static function verifyToken($token) {
        self::init();
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        list($header, $payload, $signature) = $parts;
        $expectedSignature = self::base64Encode(hash_hmac('sha256', "{$header}.{$payload}", self::$secret, true));
        if (!hash_equals($expectedSignature, $signature)) return false;
        $data = json_decode(self::base64Decode($payload), true);
        if (!$data || !isset($data['exp']) || $data['exp'] < time()) return false;
        return $data['uid'];
    }

    public static function getUserId() {
        $token = '';
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $token = str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
        } elseif (isset($_GET['token'])) {
            $token = $_GET['token'];
        }
        if (empty($token)) return 0;
        return self::verifyToken($token) ?: 0;
    }

    private static function base64Encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64Decode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
