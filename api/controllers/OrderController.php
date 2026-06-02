<?php
require_once __DIR__ . '/../../../middleware/auth.php';

class OrderController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function list() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $status = $_GET['status'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = max(1, min(50, intval($_GET['page_size'] ?? 10)));
        $offset = ($page - 1) * $pageSize;

        $where = "o.user_id = ?";
        $params = [$userId];
        if ($status !== '' && $status !== 'all') {
            $where .= " AND o.status = ?";
            $params[] = intval($status);
        }

        $total = $this->db->count('orders o', $where, $params);
        $orders = $this->db->fetchAll(
            "SELECT o.*, s.name as store_name FROM orders o LEFT JOIN stores s ON o.store_id = s.id WHERE {$where} ORDER BY o.id DESC LIMIT {$offset}, {$pageSize}",
            $params
        );

        foreach ($orders as &$order) {
            $order['id'] = (int)$order['id'];
            $order['user_id'] = (int)$order['user_id'];
            $order['store_id'] = (int)$order['store_id'];
            $order['total_price'] = floatval($order['total_price']);
            $order['pay_price'] = floatval($order['pay_price']);
            $order['status'] = (int)$order['status'];
            $order['booking_items'] = json_decode($order['booking_items'] ?: '[]', true);
        }

        return [
            'code' => 0,
            'data' => [
                'list' => $orders,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ];
    }

    public function detail() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $id = intval($_GET['id'] ?? 0);
        if (!$id) return ['code' => 400, 'msg' => '缺少订单ID'];

        $order = $this->db->fetch(
            "SELECT o.*, s.name as store_name, s.address as store_address, s.phone as store_phone FROM orders o LEFT JOIN stores s ON o.store_id = s.id WHERE o.id = ? AND o.user_id = ?",
            [$id, $userId]
        );
        if (!$order) return ['code' => 404, 'msg' => '订单不存在'];

        $order['id'] = (int)$order['id'];
        $order['total_price'] = floatval($order['total_price']);
        $order['pay_price'] = floatval($order['pay_price']);
        $order['status'] = (int)$order['status'];
        $order['booking_items'] = json_decode($order['booking_items'] ?: '[]', true);
        $order['bookings'] = $this->db->fetchAll("SELECT * FROM bookings WHERE order_id = ?", [$id]);

        return ['code' => 0, 'data' => $order];
    }

    public function cancel() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $input = json_decode(file_get_contents('php://input'), true);
        $id = intval($input['id'] ?? 0);
        if (!$id) return ['code' => 400, 'msg' => '缺少订单ID'];

        $order = $this->db->fetch("SELECT * FROM orders WHERE id = ? AND user_id = ?", [$id, $userId]);
        if (!$order) return ['code' => 404, 'msg' => '订单不存在'];
        if ($order['status'] != 0 && $order['status'] != 1) return ['code' => 400, 'msg' => '当前订单状态不可取消'];

        $this->db->update('orders', ['status' => 3], 'id = ?', [$id]);
        $this->db->update('bookings', ['status' => 0], 'order_id = ?', [$id]);

        return ['code' => 0, 'msg' => '订单已取消'];
    }

    public function merchantOrders() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user || $user['role'] != 1) return ['code' => 403, 'msg' => '无权限'];

        $status = $_GET['status'] ?? '';
        $storeId = intval($_GET['store_id'] ?? 0);
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = max(1, min(50, intval($_GET['page_size'] ?? 10)));
        $offset = ($page - 1) * $pageSize;

        $where = "1=1";
        $params = [];
        if ($status !== '' && $status !== 'all') {
            $where .= " AND o.status = ?";
            $params[] = intval($status);
        }
        if ($storeId) {
            $where .= " AND o.store_id = ?";
            $params[] = $storeId;
        } else {
            $storeIds = $this->db->fetchAll("SELECT id FROM stores WHERE user_id = ?", [$userId]);
            if (empty($storeIds)) return ['code' => 0, 'data' => ['list' => [], 'total' => 0]];
            $ids = array_column($storeIds, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where .= " AND o.store_id IN ({$placeholders})";
            $params = array_merge($params, $ids);
        }

        $total = $this->db->count('orders o', $where, $params);
        $orders = $this->db->fetchAll(
            "SELECT o.*, s.name as store_name, u.nickname as user_nickname, u.phone as user_phone FROM orders o LEFT JOIN stores s ON o.store_id = s.id LEFT JOIN users u ON o.user_id = u.id WHERE {$where} ORDER BY o.id DESC LIMIT {$offset}, {$pageSize}",
            $params
        );

        foreach ($orders as &$order) {
            $order['id'] = (int)$order['id'];
            $order['total_price'] = floatval($order['total_price']);
            $order['pay_price'] = floatval($order['pay_price']);
            $order['status'] = (int)$order['status'];
            $order['booking_items'] = json_decode($order['booking_items'] ?: '[]', true);
        }

        return [
            'code' => 0,
            'data' => [
                'list' => $orders,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ];
    }

    public function handleOrder() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user || $user['role'] != 1) return ['code' => 403, 'msg' => '无权限'];

        $input = json_decode(file_get_contents('php://input'), true);
        $id = intval($input['id'] ?? 0);
        $action = $input['action'] ?? '';
        if (!$id || !$action) return ['code' => 400, 'msg' => '缺少必要参数'];

        $order = $this->db->fetch("SELECT * FROM orders WHERE id = ?", [$id]);
        if (!$order) return ['code' => 404, 'msg' => '订单不存在'];

        if ($action === 'complete') {
            $this->db->update('orders', ['status' => 2], 'id = ?', [$id]);
            $this->db->update('bookings', ['status' => 2], 'order_id = ?', [$id]);
            return ['code' => 0, 'msg' => '订单已完成'];
        } elseif ($action === 'refund') {
            $this->db->update('orders', ['status' => 4], 'id = ?', [$id]);
            $this->db->update('bookings', ['status' => 0], 'order_id = ?', [$id]);
            return ['code' => 0, 'msg' => '已退款'];
        }

        return ['code' => 400, 'msg' => '无效操作'];
    }

    public function report() {
        $userId = Auth::getUserId();
        if (!$userId) return ['code' => 401, 'msg' => '请先登录'];
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user || $user['role'] != 1) return ['code' => 403, 'msg' => '无权限'];

        $storeId = intval($_GET['store_id'] ?? 0);
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');

        $storeWhere = "user_id = ?";
        $storeParams = [$userId];
        if ($storeId) {
            $storeWhere .= " AND id = ?";
            $storeParams[] = $storeId;
        }
        $stores = $this->db->fetchAll("SELECT id FROM stores WHERE {$storeWhere}", $storeParams);
        if (empty($stores)) return ['code' => 0, 'data' => []];
        $storeIds = array_column($stores, 'id');
        $placeholders = implode(',', array_fill(0, count($storeIds), '?'));

        $totalRevenue = $this->db->fetch(
            "SELECT COALESCE(SUM(pay_price), 0) as total FROM orders WHERE store_id IN ({$placeholders}) AND status = 1 AND pay_time BETWEEN ? AND ?",
            array_merge($storeIds, [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
        );
        $orderCount = $this->db->count('orders', "store_id IN ({$placeholders}) AND status IN (1,2) AND pay_time BETWEEN ? AND ?",
            array_merge($storeIds, [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
        );
        $pendingCount = $this->db->count('orders', "store_id IN ({$placeholders}) AND status = 0",
            array_merge($storeIds)
        );

        $dailyStats = $this->db->fetchAll(
            "SELECT DATE(pay_time) as date, COUNT(*) as order_count, COALESCE(SUM(pay_price), 0) as revenue FROM orders WHERE store_id IN ({$placeholders}) AND status IN (1,2) AND pay_time BETWEEN ? AND ? GROUP BY DATE(pay_time) ORDER BY date",
            array_merge($storeIds, [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
        );
        foreach ($dailyStats as &$stat) {
            $stat['order_count'] = (int)$stat['order_count'];
            $stat['revenue'] = floatval($stat['revenue']);
        }

        $courtStats = $this->db->fetchAll(
            "SELECT c.name as court_name, c.type, COUNT(b.id) as booking_count FROM bookings b LEFT JOIN courts c ON b.court_id = c.id WHERE b.store_id IN ({$placeholders}) AND b.date BETWEEN ? AND ? AND b.status = 1 GROUP BY b.court_id ORDER BY booking_count DESC",
            array_merge($storeIds, [$startDate, $endDate])
        );
        foreach ($courtStats as &$stat) {
            $stat['booking_count'] = (int)$stat['booking_count'];
        }

        return [
            'code' => 0,
            'data' => [
                'total_revenue' => floatval($totalRevenue['total']),
                'order_count' => (int)$orderCount,
                'pending_count' => (int)$pendingCount,
                'daily_stats' => $dailyStats,
                'court_stats' => $courtStats,
            ],
        ];
    }
}
