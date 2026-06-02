var api = require('../../utils/api.js');
var app = getApp();

Page({
  data: {
    currentTab: 'orders',
    tabs: [
      { key: 'orders', name: '订单管理' },
      { key: 'report', name: '经营报表' }
    ],
    orders: [],
    orderStatus: 'all',
    statusTabs: [
      { key: 'all', name: '全部' },
      { key: '0', name: '待支付' },
      { key: '1', name: '已支付' },
      { key: '2', name: '已完成' }
    ],
    page: 1,
    hasMore: true,
    loading: false,
    report: null,
    startDate: '',
    endDate: ''
  },

  onLoad: function () {
    var now = new Date();
    var startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
    this.setData({
      startDate: this.formatDate(startOfMonth),
      endDate: this.formatDate(now)
    });
    this.loadOrders();
  },

  formatDate: function (date) {
    var y = date.getFullYear();
    var m = date.getMonth() + 1;
    var d = date.getDate();
    return y + '-' + (m < 10 ? '0' + m : m) + '-' + (d < 10 ? '0' + d : d);
  },

  onTabTap: function (e) {
    var tab = e.currentTarget.dataset.tab;
    this.setData({ currentTab: tab });
    if (tab === 'orders') {
      this.setData({ page: 1, orders: [], hasMore: true });
      this.loadOrders();
    } else if (tab === 'report') {
      this.loadReport();
    }
  },

  onStatusTabTap: function (e) {
    var status = e.currentTarget.dataset.status;
    this.setData({ orderStatus: status, page: 1, orders: [], hasMore: true });
    this.loadOrders();
  },

  loadOrders: function () {
    var that = this;
    if (this.data.loading) return;
    this.setData({ loading: true });
    var params = {
      page: this.data.page,
      page_size: 10
    };
    if (this.data.orderStatus !== 'all') {
      params.status = this.data.orderStatus;
    }
    api.get('order.merchantOrders', params).then(function (res) {
      var list = res.data.list || [];
      that.setData({
        orders: that.data.orders.concat(list),
        hasMore: list.length >= 10,
        page: that.data.page + 1,
        loading: false
      });
    }).catch(function () {
      that.setData({ loading: false });
    });
  },

  loadReport: function () {
    var that = this;
    api.get('order.report', {
      start_date: this.data.startDate,
      end_date: this.data.endDate
    }).then(function (res) {
      that.setData({ report: res.data });
    });
  },

  onStartDateChange: function (e) {
    this.setData({ startDate: e.detail.value });
  },

  onEndDateChange: function (e) {
    this.setData({ endDate: e.detail.value });
  },

  onSearchReport: function () {
    this.loadReport();
  },

  onCompleteOrder: function (e) {
    var id = e.currentTarget.dataset.id;
    var that = this;
    wx.showModal({
      title: '确认完成',
      content: '确定将该订单标记为已完成吗？',
      success: function (res) {
        if (res.confirm) {
          api.post('order.handleOrder', { id: id, action: 'complete' }).then(function () {
            wx.showToast({ title: '操作成功', icon: 'success' });
            that.setData({ page: 1, orders: [], hasMore: true });
            that.loadOrders();
          });
        }
      }
    });
  },

  onRefundOrder: function (e) {
    var id = e.currentTarget.dataset.id;
    var that = this;
    wx.showModal({
      title: '确认退款',
      content: '确定对该订单进行退款吗？退款后时段将被释放。',
      success: function (res) {
        if (res.confirm) {
          api.post('order.handleOrder', { id: id, action: 'refund' }).then(function () {
            wx.showToast({ title: '已退款', icon: 'success' });
            that.setData({ page: 1, orders: [], hasMore: true });
            that.loadOrders();
          });
        }
      }
    });
  },

  onReachBottom: function () {
    if (this.data.hasMore && !this.data.loading && this.data.currentTab === 'orders') {
      this.loadOrders();
    }
  }
})
