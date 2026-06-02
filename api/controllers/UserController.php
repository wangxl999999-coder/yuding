<?php
require_once __DIR__ . '/../../../middleware/auth.php';

class UserController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function login() {
        $input = json_decode(file_get_contents('php://input'), true);
        $code = $input['code'] ?? '';
        if (empty($code)) {
            return ['code' => 400, 'msg' => '缺少code参数'];
        }
        $config = require __DIR__ . '/../../config.php';
        $url = "https://api.weixin.qq.com/sns/jscode2session?appid={$config['wechat']['app_id']}&secret={$config['wechat']['app_secret']}&js_code={$code}&grant_type=authorization_code";
        $response = json_decode(file_get_contents($url), true);
        if (!isset($response['openid'])) {
            return ['code' => 400, 'msg' => '微信登录失败'];
        }
        $openid = $response['openid'];
        $user = $this->db->fetch("SELECT * FROM users WHERE openid = ?", [$openid]);
        if (!$user) {
            $userId = $this->db->insert('users', [
                'openid' => $openid,
                'unionid' => $response['unionid'] ?? '',
                'nickname' => $input['nickname'] ?? '微信用户',
                'avatar' => $input['avatar'] ?? '',
                'phone' => '',
            ]);
            $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        }
        $token = Auth::generateToken($user['id']);
        return [
            'code' => 0,
            'msg' => '登录成功',
            'data' => [
                'token' => $token,
                'user_info' => [
                    'id' => (int)$user['id'],
                    'nickname' => $user['nickname'],
                    'avatar' => $user['avatar'],
                    'phone' => $user['phone'],
                    'role' => (int)$user['role'],
                ],
            ],
        ];
    }

    public function info() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user) return ['code' => 404, 'msg' => '用户不存在'];
        return [
            'code' => 0,
            'data' => [
                'id' => (int)$user['id'],
                'nickname' => $user['nickname'],
                'avatar' => $user['avatar'],
                'phone' => $user['phone'],
                'role' => (int)$user['role'],
            ],
        ];
    }

    public function updateProfile() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $input = json_decode(file_get_contents('php://input'), true);
        $data = array_filter([
            'nickname' => $input['nickname'] ?? '',
            'avatar' => $input['avatar'] ?? '',
            'phone' => $input['phone'] ?? '',
        ], function($v) { return $v !== ''; });
        if (empty($data)) return ['code' => 400, 'msg' => '没有要更新的数据'];
        $this->db->update('users', $data, 'id = ?', [$userId]);
        return ['code' => 0, 'msg' => '更新成功'];
    }
}
