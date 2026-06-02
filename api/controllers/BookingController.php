<?php
require_once __DIR__ . '/../../../middleware/auth.php';

class BookingController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function timeSlots() {
        $storeId = intval($_GET['store_id'] ?? 0);
        $date = $_GET['date'] ?? '';
        $courtType = $_GET['court_type'] ?? '';
        if (!$storeId || !$date) return ['code' => 400, 'msg' => '缺少必要参数'];

        $store = $this->db->fetch("SELECT * FROM stores WHERE id = ? AND status = 1", [$storeId]);
        if (!$store) return ['code' => 404, 'msg' => '店铺不存在'];

        $courtWhere = "store_id = ? AND status = 1";
        $courtParams = [$storeId];
        if ($courtType) {
            $courtWhere .= " AND type = ?";
            $courtParams[] = $courtType;
        }
        $courts = $this->db->fetchAll("SELECT * FROM courts WHERE {$courtWhere} ORDER BY id", $courtParams);
        if (empty($courts)) return ['code' => 0, 'data' => ['courts' => [], 'time_slots' => []]];

        $courtIds = array_column($courts, 'id');
        $placeholders = implode(',', array_fill(0, count($courtIds), '?'));

        $prices = $this->db->fetchAll(
            "SELECT * FROM court_prices WHERE court_id IN ({$placeholders}) ORDER BY start_time",
            $courtIds
        );

        $timeSlots = [];
        $seenTimes = [];
        foreach ($prices as $p) {
            $key = $p['start_time'] . '-' . $p['end_time'];
            if (!isset($seenTimes[$key])) {
                $seenTimes[$key] = true;
                $timeSlots[] = [
                    'start_time' => $p['start_time'],
                    'end_time' => $p['end_time'],
                ];
            }
        }
        usort($timeSlots, function($a, $b) {
            return strcmp($a['start_time'], $b['start_time']);
        });

        $bookings = $this->db->fetchAll(
            "SELECT * FROM bookings WHERE court_id IN ({$placeholders}) AND date = ?",
            array_merge($courtIds, [$date])
        );
        $bookingMap = [];
        foreach ($bookings as $b) {
            $key = $b['court_id'] . '_' . $b['start_time'] . '_' . $b['end_time'];
            $bookingMap[$key] = $b;
        }

        $result = [];
        foreach ($courts as $court) {
            $courtPrices = [];
            $cpMap = [];
            $courtPriceList = $this->db->fetchAll(
                "SELECT * FROM court_prices WHERE court_id = ? ORDER BY start_time",
                [$court['id']]
            );
            foreach ($courtPriceList as $cp) {
                $cpMap[$cp['start_time'] . '-' . $cp['end_time']] = $cp;
            }

            $slots = [];
            foreach ($timeSlots as $ts) {
                $tsKey = $ts['start_time'] . '-' . $ts['end_time'];
                $cpItem = $cpMap[$tsKey] ?? null;
                $bookKey = $court['id'] . '_' . $ts['start_time'] . '_' . $ts['end_time'];
                $booking = $bookingMap[$bookKey] ?? null;

                $status = 0;
                $price = 0;
                $bookingId = 0;
                if ($cpItem) {
                    $price = floatval($cpItem['price']);
                    if ($booking) {
                        $status = (int)$booking['status'];
                        $bookingId = (int)$booking['id'];
                    }
                } else {
                    $status = -1;
                }

                $slots[] = [
                    'start_time' => $ts['start_time'],
                    'end_time' => $ts['end_time'],
                    'price' => $price,
                    'status' => $status,
                    'booking_id' => $bookingId,
                ];
            }

            $result[] = [
                'court_id' => (int)$court['id'],
                'court_name' => $court['name'],
                'court_type' => $court['type'],
                'slots' => $slots,
            ];
        }

        return [
            'code' => 0,
            'data' => [
                'store' => [
                    'id' => (int)$store['id'],
                    'name' => $store['name'],
                    'business_hours_start' => $store['business_hours_start'],
                    'business_hours_end' => $store['business_hours_end'],
                ],
                'courts' => $result,
            ],
        ];
    }

    public function create() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $input = json_decode(file_get_contents('php://input'), true);
        $storeId = intval($input['store_id'] ?? 0);
        $items = $input['items'] ?? [];
        $remark = $input['remark'] ?? '';

        if (!$storeId || empty($items)) return ['code' => 400, 'msg' => '缺少必要参数'];

        $store = $this->db->fetch("SELECT * FROM stores WHERE id = ? AND status = 1", [$storeId]);
        if (!$store) return ['code' => 404, 'msg' => '店铺不存在'];

        $totalPrice = 0;
        $bookingItems = [];

        foreach ($items as $item) {
            $courtId = intval($item['court_id'] ?? 0);
            $date = $item['date'] ?? '';
            $startTime = $item['start_time'] ?? '';
            $endTime = $item['end_time'] ?? '';
            if (!$courtId || !$date || !$startTime || !$endTime) {
                return ['code' => 400, 'msg' => '预定参数不完整'];
            }
            $court = $this->db->fetch("SELECT * FROM courts WHERE id = ? AND store_id = ? AND status = 1", [$courtId, $storeId]);
            if (!$court) return ['code' => 404, 'msg' => '场地不存在'];

            $existing = $this->db->fetch(
                "SELECT * FROM bookings WHERE court_id = ? AND date = ? AND start_time = ? AND end_time = ? AND status = 1",
                [$courtId, $date, $startTime, $endTime]
            );
            if ($existing) return ['code' => 400, 'msg' => "{$court['name']} {$startTime}-{$endTime} 已被预定"];

            $priceRow = $this->db->fetch(
                "SELECT * FROM court_prices WHERE court_id = ? AND start_time = ? AND end_time = ?",
                [$courtId, $startTime, $endTime]
            );
            $price = $priceRow ? floatval($priceRow['price']) : 0;
            $totalPrice += $price;
            $bookingItems[] = [
                'court_id' => $courtId,
                'court_name' => $court['name'],
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'price' => $price,
            ];
        }

        $orderNo = 'CB' . date('YmdHis') . mt_rand(1000, 9999);
        $orderId = $this->db->insert('orders', [
            'order_no' => $orderNo,
            'user_id' => $userId,
            'store_id' => $storeId,
            'total_price' => $totalPrice,
            'pay_price' => $totalPrice,
            'status' => 0,
            'booking_items' => json_encode($bookingItems, JSON_UNESCAPED_UNICODE),
            'remark' => $remark,
        ]);

        foreach ($bookingItems as $item) {
            $this->db->insert('bookings', [
                'court_id' => $item['court_id'],
                'store_id' => $storeId,
                'date' => $item['date'],
                'start_time' => $item['start_time'],
                'end_time' => $item['end_time'],
                'price' => $item['price'],
                'status' => 1,
                'order_id' => $orderId,
            ]);
        }

        return [
            'code' => 0,
            'msg' => '订单创建成功',
            'data' => [
                'order_id' => (int)$orderId,
                'order_no' => $orderNo,
                'total_price' => $totalPrice,
            ],
        ];
    }
}
