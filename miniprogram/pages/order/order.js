var api = require('../../utils/api.js');
var app = getApp();

Page({
  data: {
    storeId: 0,
    storeName: '',
    items: [],
    totalPrice: 0,
    remark: '',
    orderId: 0,
    orderNo: '',
    paying: false,
    fromOrderDetail: false,
    orderDetail: null
  },

  onLoad: function (options) {
    if (options.id) {
      this.setData({ fromOrderDetail: true });
      this.loadOrderDetail(options.id);
    } else {
      var storeId = options.storeId || 0;
      var storeName = decodeURIComponent(options.storeName || '');
      var items = JSON.parse(decodeURIComponent(options.items || '[]'));
      var totalPrice = 0;
      items.forEach(function (item) {
        totalPrice += (item.price || 0);
      });
      this.setData({
        storeId: storeId,
        storeName: storeName,
        items: items,
        totalPrice: totalPrice
      });
    }
  },

  loadOrderDetail: function (orderId) {
    var that = this;
    api.get('order.detail', { id: orderId }).then(function (res) {
      var order = res.data;
      that.setData({
        orderId: order.id,
        orderNo: order.order_no,
        orderDetail: order,
        storeName: order.store_name,
        items: order.booking_items || [],
        totalPrice: order.pay_price
      });
    });
  },

  onRemarkInput: function (e) {
    this.setData({ remark: e.detail.value });
  },

  onSubmitOrder: function () {
    var that = this;
    if (this.data.paying) return;

    this.setData({ paying: true });
    api.post('booking.create', {
      store_id: this.data.storeId,
      items: this.data.items,
      remark: this.data.remark
    }).then(function (res) {
      that.setData({
        orderId: res.data.order_id,
        orderNo: res.data.order_no,
        totalPrice: res.data.total_price
      });
      that.doPay();
    }).catch(function () {
      that.setData({ paying: false });
    });
  },

  doPay: function () {
    var that = this;
    api.post('pay.prepay', {
      order_id: this.data.orderId
    }).then(function (res) {
      var payParams = res.data;
      wx.requestPayment({
        timeStamp: payParams.timeStamp,
        nonceStr: payParams.nonceStr,
        package: payParams.package,
        signType: payParams.signType,
        paySign: payParams.paySign,
        success: function () {
          wx.showToast({ title: '支付成功', icon: 'success' });
          that.setData({ paying: false });
          setTimeout(function () {
            app.globalData.mineTab = 'order';
            wx.switchTab({ url: '/pages/mine/mine' });
          }, 1500);
        },
        fail: function (err) {
          if (err.errMsg.indexOf('cancel') > -1) {
            wx.showToast({ title: '已取消支付', icon: 'none' });
          } else {
            wx.showToast({ title: '支付失败', icon: 'none' });
          }
          that.setData({ paying: false });
        }
      });
    }).catch(function () {
      that.setData({ paying: false });
    });
  },

  onPayAgain: function () {
    this.doPay();
  },

  onCancelOrder: function () {
    var that = this;
    wx.showModal({
      title: '提示',
      content: '确定取消该订单吗？',
      success: function (res) {
        if (res.confirm) {
          api.post('order.cancel', { id: that.data.orderId }).then(function () {
            wx.showToast({ title: '已取消', icon: 'success' });
            setTimeout(function () {
              wx.navigateBack();
            }, 1500);
          });
        }
      }
    });
  },

  onBackHome: function () {
    wx.switchTab({ url: '/pages/index/index' });
  }
})
