var api = require('../../utils/api.js');
var app = getApp();

Page({
  data: {
    storeId: 0,
    store: null,
    dateList: [],
    currentDate: '',
    courtType: '',
    courtTypes: [],
    courts: [],
    selectedSlots: [],
    totalPrice: 0,
    loading: true
  },

  onLoad: function (options) {
    var storeId = options.id || 0;
    if (!storeId) {
      wx.showToast({ title: '参数错误', icon: 'none' });
      return;
    }
    var dateList = api.getDateList(7);
    this.setData({
      storeId: storeId,
      dateList: dateList,
      currentDate: dateList[0].date
    });
    this.loadStore();
  },

  loadStore: function () {
    var that = this;
    api.get('store.detail', { id: this.data.storeId }, false).then(function (res) {
      var store = res.data;
      var types = store.court_types || [];
      var courtTypes = [{ key: '', name: '全部' }];
      types.forEach(function (t) {
        courtTypes.push({ key: t, name: api.getCourtTypeName(t) });
      });
      that.setData({
        store: store,
        courtTypes: courtTypes
      });
      that.loadTimeSlots();
    });
  },

  loadTimeSlots: function () {
    var that = this;
    this.setData({ loading: true, selectedSlots: [], totalPrice: 0 });
    api.get('booking.timeSlots', {
      store_id: this.data.storeId,
      date: this.data.currentDate,
      court_type: this.data.courtType
    }, false).then(function (res) {
      var courts = res.data.courts || [];
      that.setData({
        courts: courts,
        loading: false
      });
    }).catch(function () {
      that.setData({ loading: false });
    });
  },

  onDateTap: function (e) {
    var date = e.currentTarget.dataset.date;
    this.setData({ currentDate: date });
    this.loadTimeSlots();
  },

  onCourtTypeTap: function (e) {
    var type = e.currentTarget.dataset.type;
    this.setData({ courtType: type });
    this.loadTimeSlots();
  },

  onSlotTap: function (e) {
    var courtId = e.currentTarget.dataset.courtId;
    var slotIndex = e.currentTarget.dataset.slotIndex;
    var courts = this.data.courts;
    var court = courts.find(function (c) { return c.court_id === courtId; });
    if (!court) return;
    var slot = court.slots[slotIndex];
    if (!slot || slot.status !== 0) return;

    var selectedSlots = this.data.selectedSlots.slice();
    var existIndex = -1;
    for (var i = 0; i < selectedSlots.length; i++) {
      if (selectedSlots[i].court_id === courtId &&
        selectedSlots[i].start_time === slot.start_time &&
        selectedSlots[i].end_time === slot.end_time) {
        existIndex = i;
        break;
      }
    }

    if (existIndex >= 0) {
      selectedSlots.splice(existIndex, 1);
    } else {
      selectedSlots.push({
        court_id: courtId,
        court_name: court.court_name,
        date: this.data.currentDate,
        start_time: slot.start_time,
        end_time: slot.end_time,
        price: slot.price
      });
    }

    var totalPrice = 0;
    selectedSlots.forEach(function (s) { totalPrice += s.price; });

    this.setData({
      selectedSlots: selectedSlots,
      totalPrice: totalPrice
    });
  },

  isSlotSelected: function (courtId, startTime, endTime) {
    var slots = this.data.selectedSlots;
    for (var i = 0; i < slots.length; i++) {
      if (slots[i].court_id === courtId &&
        slots[i].start_time === startTime &&
        slots[i].end_time === endTime) {
        return true;
      }
    }
    return false;
  },

  onBookNow: function () {
    if (!app.checkLogin()) return;
    if (this.data.selectedSlots.length === 0) {
      wx.showToast({ title: '请选择预定时段', icon: 'none' });
      return;
    }
    var items = this.data.selectedSlots.map(function (s) {
      return {
        court_id: s.court_id,
        date: s.date,
        start_time: s.start_time,
        end_time: s.end_time
      };
    });
    var store = this.data.store;
    wx.navigateTo({
      url: '/pages/order/order?storeId=' + this.data.storeId +
        '&storeName=' + encodeURIComponent(store.name) +
        '&items=' + encodeURIComponent(JSON.stringify(items))
    });
  },

  onNavigateTap: function () {
    var store = this.data.store;
    if (store && store.latitude && store.longitude) {
      wx.openLocation({
        latitude: parseFloat(store.latitude),
        longitude: parseFloat(store.longitude),
        name: store.name,
        address: store.address,
        scale: 15
      });
    }
  },

  onCallTap: function () {
    var store = this.data.store;
    if (store && store.phone) {
      wx.makePhoneCall({ phoneNumber: store.phone });
    }
  }
})
