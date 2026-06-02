var api = require('../../utils/api.js');

Page({
  data: {
    keyword: '',
    currentType: '',
    types: [
      { key: '', name: '全部' },
      { key: 'basketball', name: '篮球' },
      { key: 'football', name: '足球' },
      { key: 'volleyball', name: '排球' },
      { key: 'tennis', name: '网球' },
      { key: 'tabletennis', name: '乒乓球' },
      { key: 'badminton', name: '羽毛球' }
    ],
    stores: [],
    page: 1,
    hasMore: true,
    loading: false
  },

  onLoad: function () {
    this.loadStores();
  },

  onPullDownRefresh: function () {
    this.setData({ page: 1, hasMore: true, stores: [] });
    this.loadStores(function () {
      wx.stopPullDownRefresh();
    });
  },

  onReachBottom: function () {
    if (this.data.hasMore && !this.data.loading) {
      this.loadStores();
    }
  },

  loadStores: function (callback) {
    var that = this;
    if (this.data.loading) return;
    this.setData({ loading: true });
    api.get('store.list', {
      page: this.data.page,
      page_size: 10,
      keyword: this.data.keyword,
      type: this.data.currentType
    }, false).then(function (res) {
      var list = res.data.list || [];
      list.forEach(function (store) {
        store.typeNames = (store.court_types || []).map(function (t) {
          return api.getCourtTypeName(t);
        }).join('、');
      });
      that.setData({
        stores: that.data.stores.concat(list),
        hasMore: list.length >= 10,
        page: that.data.page + 1,
        loading: false
      });
      if (callback) callback();
    }).catch(function () {
      that.setData({ loading: false });
      if (callback) callback();
    });
  },

  onSearchInput: function (e) {
    this.setData({ keyword: e.detail.value });
  },

  onSearch: function () {
    this.setData({ page: 1, hasMore: true, stores: [] });
    this.loadStores();
  },

  onTypeTap: function (e) {
    var type = e.currentTarget.dataset.type;
    this.setData({ currentType: type, page: 1, hasMore: true, stores: [] });
    this.loadStores();
  },

  onStoreTap: function (e) {
    var id = e.currentTarget.dataset.id;
    wx.navigateTo({ url: '/pages/store/store?id=' + id });
  },

  onNavigateTap: function (e) {
    var store = e.currentTarget.dataset.store;
    if (store.latitude && store.longitude) {
      wx.openLocation({
        latitude: parseFloat(store.latitude),
        longitude: parseFloat(store.longitude),
        name: store.name,
        address: store.address,
        scale: 15
      });
    }
  }
})
