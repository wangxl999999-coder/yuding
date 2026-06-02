<?php
require_once __DIR__ . '/../../../middleware/auth.php';

class StoreController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function list() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = max(1, min(50, intval($_GET['page_size'] ?? 10)));
        $offset = ($page - 1) * $pageSize;
        $keyword = $_GET['keyword'] ?? '';
        $type = $_GET['type'] ?? '';

        $where = "s.status = 1";
        $params = [];
        if ($keyword) {
            $where .= " AND s.name LIKE ?";
            $params[] = "%{$keyword}%";
        }
        if ($type) {
            $where .= " AND EXISTS (SELECT 1 FROM courts c WHERE c.store_id = s.id AND c.type = ? AND c.status = 1)";
            $params[] = $type;
        }

        $total = $this->db->count('stores s', $where, $params);
        $stores = $this->db->fetchAll(
            "SELECT s.*, (SELECT COUNT(*) FROM courts c WHERE c.store_id = s.id AND c.status = 1) as court_count 
             FROM stores s WHERE {$where} ORDER BY s.id DESC LIMIT {$offset}, {$pageSize}",
            $params
        );

        foreach ($stores as &$store) {
            $store['id'] = (int)$store['id'];
            $store['court_count'] = (int)$store['court_count'];
            $store['images'] = json_decode($store['images'] ?: '[]', true);
            $courts = $this->db->fetchAll("SELECT DISTINCT type FROM courts WHERE store_id = ? AND status = 1", [$store['id']]);
            $store['court_types'] = array_column($courts, 'type');
        }

        return [
            'code' => 0,
            'data' => [
                'list' => $stores,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ];
    }

    public function detail() {
        $id = intval($_GET['id'] ?? 0);
        if (!$id) return ['code' => 400, 'msg' => '缺少店铺ID'];
        $store = $this->db->fetch("SELECT * FROM stores WHERE id = ? AND status = 1", [$id]);
        if (!$store) return ['code' => 404, 'msg' => '店铺不存在'];
        $store['id'] = (int)$store['id'];
        $store['images'] = json_decode($store['images'] ?: '[]', true);
        $courts = $this->db->fetchAll("SELECT * FROM courts WHERE store_id = ? AND status = 1 ORDER BY id", [$id]);
        foreach ($courts as &$court) {
            $court['id'] = (int)$court['id'];
            $court['store_id'] = (int)$court['store_id'];
        }
        $store['courts'] = $courts;
        $courtTypes = $this->db->fetchAll("SELECT DISTINCT type FROM courts WHERE store_id = ? AND status = 1", [$id]);
        $store['court_types'] = array_column($courtTypes, 'type');
        return ['code' => 0, 'data' => $store];
    }

    public function courts() {
        $storeId = intval($_GET['store_id'] ?? 0);
        if (!$storeId) return ['code' => 400, 'msg' => '缺少店铺ID'];
        $type = $_GET['type'] ?? '';
        $where = "store_id = ? AND status = 1";
        $params = [$storeId];
        if ($type) {
            $where .= " AND type = ?";
            $params[] = $type;
        }
        $courts = $this->db->fetchAll("SELECT * FROM courts WHERE {$where} ORDER BY id", $params);
        foreach ($courts as &$court) {
            $court['id'] = (int)$court['id'];
            $court['store_id'] = (int)$court['store_id'];
        }
        return ['code' => 0, 'data' => $courts];
    }

    public function courtPrices() {
        $courtId = intval($_GET['court_id'] ?? 0);
        if (!$courtId) return ['code' => 400, 'msg' => '缺少场地ID'];
        $prices = $this->db->fetchAll("SELECT * FROM court_prices WHERE court_id = ? ORDER BY start_time", [$courtId]);
        foreach ($prices as &$price) {
            $price['id'] = (int)$price['id'];
            $price['court_id'] = (int)$price['court_id'];
            $price['price'] = floatval($price['price']);
        }
        return ['code' => 0, 'data' => $prices];
    }
}
