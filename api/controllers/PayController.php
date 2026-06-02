<?php
require_once __DIR__ . '/../../../middleware/auth.php';

class PayController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function prepay() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $input = json_decode(file_get_contents('php://input'), true);
        $orderId = intval($input['order_id'] ?? 0);
        if (!$orderId) return ['code' => 400, 'msg' => '缺少订单ID'];

        $order = $this->db->fetch("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 0", [$orderId, $userId]);
        if (!$order) return ['code' => 404, 'msg' => '订单不存在或已支付'];

        $config = require __DIR__ . '/../../config.php';
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);

        $params = [
            'appid' => $config['wechat']['app_id'],
            'mch_id' => $config['wechat']['mch_id'],
            'nonce_str' => $this->getNonceStr(),
            'body' => '球场预定-' . $order['order_no'],
            'out_trade_no' => $order['order_no'],
            'total_fee' => intval(floatval($order['pay_price']) * 100),
            'spbill_create_ip' => $_SERVER['REMOTE_ADDR'],
            'notify_url' => $config['wechat']['notify_url'],
            'trade_type' => 'JSAPI',
            'openid' => $user['openid'],
        ];
        $params['sign'] = $this->makeSign($params, $config['wechat']['mch_key']);

        $xml = $this->arrayToXml($params);
        $response = $this->postXmlCurl('https://api.mch.weixin.qq.com/pay/unifiedorder', $xml);
        $result = $this->xmlToArray($response);

        if (!isset($result['return_code']) || $result['return_code'] !== 'SUCCESS' || !isset($result['prepay_id'])) {
            return ['code' => 500, 'msg' => '微信支付下单失败', 'data' => $result];
        }

        $jsapiParams = [
            'appId' => $config['wechat']['app_id'],
            'timeStamp' => (string)time(),
            'nonceStr' => $this->getNonceStr(),
            'package' => 'prepay_id=' . $result['prepay_id'],
            'signType' => 'MD5',
        ];
        $jsapiParams['paySign'] = $this->makeSign($jsapiParams, $config['wechat']['mch_key']);

        return [
            'code' => 0,
            'msg' => '预支付成功',
            'data' => $jsapiParams,
        ];
    }

    public function notify() {
        $xml = file_get_contents('php://input');
        $data = $this->xmlToArray($xml);
        $config = require __DIR__ . '/../../config.php';

        if (!isset($data['return_code']) || $data['return_code'] !== 'SUCCESS') {
            echo '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[参数错误]]></return_msg></xml>';
            return;
        }

        $sign = $data['sign'];
        unset($data['sign']);
        $expectedSign = $this->makeSign($data, $config['wechat']['mch_key']);
        if ($sign !== $expectedSign) {
            echo '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[签名错误]]></return_msg></xml>';
            return;
        }

        $outTradeNo = $data['out_trade_no'];
        $transactionId = $data['transaction_id'];
        $order = $this->db->fetch("SELECT * FROM orders WHERE order_no = ? AND status = 0", [$outTradeNo]);
        if ($order) {
            $this->db->update('orders', [
                'status' => 1,
                'pay_time' => date('Y-m-d H:i:s'),
                'pay_transaction_id' => $transactionId,
            ], 'id = ?', [$order['id']]);
        }

        echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
    }

    public function queryStatus() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $orderId = intval($_GET['order_id'] ?? 0);
        if (!$orderId) return ['code' => 400, 'msg' => '缺少订单ID'];
        $order = $this->db->fetch("SELECT id, order_no, status, pay_time FROM orders WHERE id = ? AND user_id = ?", [$orderId, $userId]);
        if (!$order) return ['code' => 404, 'msg' => '订单不存在'];
        return [
            'code' => 0,
            'data' => [
                'id' => (int)$order['id'],
                'order_no' => $order['order_no'],
                'status' => (int)$order['status'],
                'pay_time' => $order['pay_time'],
            ],
        ];
    }

    private function makeSign($params, $key) {
        ksort($params);
        $str = '';
        foreach ($params as $k => $v) {
            if ($v === '' || $k === 'sign') continue;
            $str .= "{$k}={$v}&";
        }
        $str .= "key={$key}";
        return strtoupper(md5($str));
    }

    private function getNonceStr($length = 32) {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return $str;
    }

    private function arrayToXml($params) {
        $xml = '<xml>';
        foreach ($params as $k => $v) {
            if (is_numeric($v)) {
                $xml .= "<{$k}>{$v}</{$k}>";
            } else {
                $xml .= "<{$k}><![CDATA[{$v}]]></{$k}>";
            }
        }
        $xml .= '</xml>';
        return $xml;
    }

    private function xmlToArray($xml) {
        libxml_disable_entity_loader(true);
        return json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
    }

    private function postXmlCurl($url, $xml) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
}
