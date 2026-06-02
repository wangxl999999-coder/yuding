App({
  globalData: {
    baseUrl: 'http://localhost/api/index.php',
    token: '',
    userInfo: null
  },
  onLaunch: function () {
    var token = wx.getStorageSync('token');
    if (token) {
      this.globalData.token = token;
    }
  },
  getToken: function () {
    return this.globalData.token || wx.getStorageSync('token');
  },
  setToken: function (token) {
    this.globalData.token = token;
    wx.setStorageSync('token', token);
  },
  getUserInfo: function () {
    return this.globalData.userInfo || wx.getStorageSync('userInfo');
  },
  setUserInfo: function (info) {
    this.globalData.userInfo = info;
    wx.setStorageSync('userInfo', info);
  },
  checkLogin: function () {
    if (!this.getToken()) {
      wx.showModal({
        title: '提示',
        content: '请先登录后再进行预定',
        confirmText: '去登录',
        success: function (res) {
          if (res.confirm) {
            wx.switchTab({ url: '/pages/mine/mine' });
          }
        }
      });
      return false;
    }
    return true;
  }
})
