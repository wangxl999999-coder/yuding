var api = require('../../utils/api.js');
var app = getApp();

Page({
  data: {
    isLogin: false,
    userInfo: null,
    currentTab: 'profile',
    tabs: [
      { key: 'profile', name: '个人信息' },
      { key: 'order', name: '我的订单' }
    ],
    orders: [],
    orderStatus: 'all',
    statusTabs: [
      { key: 'all', name: '全部' },
      { key: '0', name: '待支付' },
      { key: '1', name: '已支付' },
      { key: '2', name: '已完成' },
      { key: '3', name: '已取消' }
    ],
    page: 1,
    hasMore: true,
    loading: false,
    isAdmin: false
  },

  onLoad: function (options) {
    if (options.tab) {
      this.setData({ currentTab: options.tab });
    }
  },

  onShow: function () {
    if (app.globalData.mineTab) {
      this.setData({ currentTab: app.globalData.mineTab });
      app.globalData.mineTab = null;
    }
    var token = app.getToken();
    var userInfo = app.getUserInfo();
    if (token && userInfo) {
      this.setData({
        isLogin: true,
        userInfo: userInfo,
        isAdmin: userInfo.role === 1
      });
      if (this.data.currentTab === 'order') {
        this.setData({ page: 1, orders: [], hasMore: true });
        this.loadOrders();
      }
    }
  },

  doLogin: function () {
    var that = this;
    wx.login({
      success: function (loginRes) {
        if (loginRes.code) {
          wx.getUserProfile({
            desc: '用于完善用户资料',
            success: function (profileRes) {
              api.post('user.login', {
                code: loginRes.code,
                nickname: profileRes.userInfo.nickName,
                avatar: profileRes.userInfo.avatarUrl
              }, false).then(function (res) {
                app.setToken(res.data.token);
                app.setUserInfo(res.data.user_info);
                that.setData({
                  isLogin: true,
                  userInfo: res.data.user_info,
                  isAdmin: res.data.user_info.role === 1
                });
              });
            },
            fail: function () {
              api.post('user.login', {
                code: loginRes.code,
                nickname: '微信用户',
                avatar: ''
              }, false).then(function (res) {
                app.setToken(res.data.token);
                app.setUserInfo(res.data.user_info);
                that.setData({
                  isLogin: true,
                  userInfo: res.data.user_info,
                  isAdmin: res.data.user_info.role === 1
                });
              });
            }
          });
        }
      }
    });
  },

  onLoginTap: function () {
    this.doLogin();
  },

  onLogoutTap: function () {
    var that = this;
    wx.showModal({
      title: '提示',
      content: '确定退出登录吗？',
      success: function (res) {
        if (res.confirm) {
          app.setToken('');
          app.setUserInfo(null);
          that.setData({
            isLogin: false,
            userInfo: null,
            orders: [],
            isAdmin: false
          });
        }
      }
    });
  },

  onTabTap: function (e) {
    var tab = e.currentTarget.dataset.tab;
    this.setData({ currentTab: tab });
    if (tab === 'order') {
      this.setData({ page: 1, orders: [], hasMore: true });
      this.loadOrders();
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
    api.get('order.list', params).then(function (res) {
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

  onReachBottom: function () {
    if (this.data.hasMore && !this.data.loading && this.data.currentTab === 'order') {
      this.loadOrders();
    }
  },

  onOrderTap: function (e) {
    var id = e.currentTarget.dataset.id;
    wx.navigateTo({ url: '/pages/order/order?id=' + id });
  },

  onAdminTap: function () {
    wx.navigateTo({ url: '/pages/admin/admin' });
  },

  onPhoneInput: function (e) {
    this.setData({ 'userInfo.phone': e.detail.value });
  },

  onSaveProfile: function () {
    var that = this;
    api.post('user.updateProfile', {
      nickname: this.data.userInfo.nickname,
      phone: this.data.userInfo.phone,
      avatar: this.data.userInfo.avatar
    }).then(function () {
      app.setUserInfo(that.data.userInfo);
      wx.showToast({ title: '保存成功', icon: 'success' });
    });
  }
})
