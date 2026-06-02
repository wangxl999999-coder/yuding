App({
  globalData: {
    baseUrl: 'https://yourdomain.com/api/index.php',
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
      wx.navigateTo({ url: '/pages/mine/mine?needLogin=1' });
      return false;
    }
    return true;
  }
})
