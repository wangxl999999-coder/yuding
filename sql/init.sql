SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `court_booking` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `court_booking`;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `openid` varchar(64) NOT NULL DEFAULT '' COMMENT '微信openid',
  `unionid` varchar(64) NOT NULL DEFAULT '' COMMENT '微信unionid',
  `nickname` varchar(64) NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `phone` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号',
  `role` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0普通用户 1商家',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_openid` (`openid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

DROP TABLE IF EXISTS `stores`;
CREATE TABLE `stores` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL COMMENT '商家用户ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '店铺名称',
  `logo` varchar(255) NOT NULL DEFAULT '' COMMENT '店铺Logo',
  `cover` varchar(255) NOT NULL DEFAULT '' COMMENT '店铺封面图',
  `images` text COMMENT '店铺图片JSON数组',
  `address` varchar(255) NOT NULL DEFAULT '' COMMENT '店铺地址',
  `latitude` decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '纬度',
  `longitude` decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '经度',
  `phone` varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `business_hours_start` time NOT NULL DEFAULT '08:00:00' COMMENT '营业开始时间',
  `business_hours_end` time NOT NULL DEFAULT '22:00:00' COMMENT '营业结束时间',
  `description` text COMMENT '店铺描述',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0下架 1正常',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='店铺表';

DROP TABLE IF EXISTS `courts`;
CREATE TABLE `courts` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `store_id` int(11) unsigned NOT NULL COMMENT '所属店铺ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '场地名称',
  `type` varchar(20) NOT NULL DEFAULT '' COMMENT '场地类型: basketball/football/volleyball/tennis/tabletennis/badminton',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '场地图片',
  `description` text COMMENT '场地描述',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0停用 1正常',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_store_id` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='场地表';

DROP TABLE IF EXISTS `court_prices`;
CREATE TABLE `court_prices` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `court_id` int(11) unsigned NOT NULL COMMENT '场地ID',
  `start_time` time NOT NULL COMMENT '时段开始时间',
  `end_time` time NOT NULL COMMENT '时段结束时间',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '价格',
  `weekday` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0每天 1-7周一到周日',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_court_id` (`court_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='场地价格表';

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `court_id` int(11) unsigned NOT NULL COMMENT '场地ID',
  `store_id` int(11) unsigned NOT NULL COMMENT '店铺ID',
  `date` date NOT NULL COMMENT '预定日期',
  `start_time` time NOT NULL COMMENT '开始时间',
  `end_time` time NOT NULL COMMENT '结束时间',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '单价',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0可预定 1已预定 2已过期',
  `order_id` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '关联订单ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_court_date` (`court_id`, `date`),
  KEY `idx_store_date` (`store_id`, `date`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='预定时段表';

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(32) NOT NULL DEFAULT '' COMMENT '订单编号',
  `user_id` int(11) unsigned NOT NULL COMMENT '用户ID',
  `store_id` int(11) unsigned NOT NULL COMMENT '店铺ID',
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '订单总价',
  `pay_price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '实付金额',
  `pay_time` datetime DEFAULT NULL COMMENT '支付时间',
  `pay_transaction_id` varchar(64) NOT NULL DEFAULT '' COMMENT '微信支付流水号',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0待支付 1已支付 2已完成 3已取消 4已退款',
  `booking_items` text COMMENT '预定明细JSON',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_no` (`order_no`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_store_id` (`store_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表';

INSERT INTO `users` (`id`, `openid`, `nickname`, `avatar`, `phone`, `role`) VALUES
(1, 'test_merchant_openid', '测试商家', '', '13800000001', 1),
(2, 'test_user_openid', '测试用户', '', '13800000002', 0);

INSERT INTO `stores` (`id`, `user_id`, `name`, `logo`, `cover`, `images`, `address`, `latitude`, `longitude`, `phone`, `business_hours_start`, `business_hours_end`, `description`) VALUES
(1, 1, '星光体育馆', '', '', '[]', '北京市朝阳区建国路88号', 39.904200, 116.407394, '010-88888888', '08:00:00', '22:00:00', '专业体育场馆，设施一流，环境优美，欢迎预约！'),
(2, 1, '阳光运动中心', '', '', '[]', '北京市海淀区中关村大街66号', 39.981200, 116.310400, '010-66666666', '07:00:00', '23:00:00', '全新装修运动中心，场地宽敞明亮，停车方便！');

INSERT INTO `courts` (`id`, `store_id`, `name`, `type`, `description`) VALUES
(1, 1, '篮球1号场', 'basketball', '标准篮球场'),
(2, 1, '篮球2号场', 'basketball', '标准篮球场'),
(3, 1, '足球场', 'football', '5人制足球场'),
(4, 1, '羽毛球1号场', 'badminton', '标准羽毛球场地'),
(5, 1, '羽毛球2号场', 'badminton', '标准羽毛球场地'),
(6, 2, '网球1号场', 'tennis', '标准网球场'),
(7, 2, '排球1号场', 'volleyball', '标准排球场'),
(8, 2, '乒乓球1号场', 'tabletennis', '标准乒乓球台');

INSERT INTO `court_prices` (`court_id`, `start_time`, `end_time`, `price`, `weekday`) VALUES
(1, '08:00:00', '10:00:00', 100.00, 0),
(1, '10:00:00', '12:00:00', 120.00, 0),
(1, '12:00:00', '14:00:00', 100.00, 0),
(1, '14:00:00', '17:00:00', 150.00, 0),
(1, '17:00:00', '20:00:00', 200.00, 0),
(1, '20:00:00', '22:00:00', 180.00, 0),
(2, '08:00:00', '10:00:00', 100.00, 0),
(2, '10:00:00', '12:00:00', 120.00, 0),
(2, '12:00:00', '14:00:00', 100.00, 0),
(2, '14:00:00', '17:00:00', 150.00, 0),
(2, '17:00:00', '20:00:00', 200.00, 0),
(2, '20:00:00', '22:00:00', 180.00, 0),
(3, '08:00:00', '10:00:00', 200.00, 0),
(3, '10:00:00', '12:00:00', 250.00, 0),
(3, '12:00:00', '14:00:00', 200.00, 0),
(3, '14:00:00', '17:00:00', 300.00, 0),
(3, '17:00:00', '20:00:00', 350.00, 0),
(3, '20:00:00', '22:00:00', 280.00, 0),
(4, '08:00:00', '10:00:00', 60.00, 0),
(4, '10:00:00', '12:00:00', 80.00, 0),
(4, '12:00:00', '14:00:00', 60.00, 0),
(4, '14:00:00', '17:00:00', 80.00, 0),
(4, '17:00:00', '20:00:00', 100.00, 0),
(4, '20:00:00', '22:00:00', 80.00, 0),
(5, '08:00:00', '10:00:00', 60.00, 0),
(5, '10:00:00', '12:00:00', 80.00, 0),
(5, '12:00:00', '14:00:00', 60.00, 0),
(5, '14:00:00', '17:00:00', 80.00, 0),
(5, '17:00:00', '20:00:00', 100.00, 0),
(5, '20:00:00', '22:00:00', 80.00, 0),
(6, '07:00:00', '09:00:00', 120.00, 0),
(6, '09:00:00', '12:00:00', 150.00, 0),
(6, '12:00:00', '14:00:00', 120.00, 0),
(6, '14:00:00', '17:00:00', 180.00, 0),
(6, '17:00:00', '20:00:00', 220.00, 0),
(6, '20:00:00', '23:00:00', 180.00, 0),
(7, '07:00:00', '09:00:00', 100.00, 0),
(7, '09:00:00', '12:00:00', 120.00, 0),
(7, '12:00:00', '14:00:00', 100.00, 0),
(7, '14:00:00', '17:00:00', 150.00, 0),
(7, '17:00:00', '20:00:00', 180.00, 0),
(7, '20:00:00', '23:00:00', 150.00, 0),
(8, '07:00:00', '09:00:00', 40.00, 0),
(8, '09:00:00', '12:00:00', 50.00, 0),
(8, '12:00:00', '14:00:00', 40.00, 0),
(8, '14:00:00', '17:00:00', 60.00, 0),
(8, '17:00:00', '20:00:00', 80.00, 0),
(8, '20:00:00', '23:00:00', 60.00, 0);

SET FOREIGN_KEY_CHECKS = 1;
