var app = getApp();

function request(url, method, data, needAuth) {
  return new Promise(function (resolve, reject) {
    var header = { 'content-type': 'application/json' };
    if (needAuth !== false) {
      var token = app.getToken();
      if (token) {
        header['Authorization'] = 'Bearer ' + token;
      }
    }
    wx.request({
      url: url,
      method: method || 'GET',
      data: data,
      header: header,
      success: function (res) {
        if (res.statusCode === 200) {
          if (res.data.code === 0) {
            resolve(res.data);
          } else if (res.data.code === 401) {
            wx.showModal({
              title: '提示',
              content: '请先登录',
              confirmText: '去登录',
              success: function (r) {
                if (r.confirm) {
                  wx.switchTab({ url: '/pages/mine/mine' });
                }
              }
            });
            reject(res.data);
          } else {
            wx.showToast({ title: res.data.msg || '请求失败', icon: 'none' });
            reject(res.data);
          }
        } else {
          wx.showToast({ title: '网络错误', icon: 'none' });
          reject(res);
        }
      },
      fail: function (err) {
        wx.showToast({ title: '网络连接失败', icon: 'none' });
        reject(err);
      }
    });
  });
}

function get(action, data, needAuth) {
  var url = app.globalData.baseUrl + '?action=' + action;
  if (data) {
    var params = [];
    for (var key in data) {
      if (data.hasOwnProperty(key) && data[key] !== undefined && data[key] !== '') {
        params.push(key + '=' + encodeURIComponent(data[key]));
      }
    }
    if (params.length > 0) {
      url += '&' + params.join('&');
    }
  }
  return request(url, 'GET', null, needAuth);
}

function post(action, data, needAuth) {
  var url = app.globalData.baseUrl + '?action=' + action;
  return request(url, 'POST', data, needAuth);
}

function formatDate(date) {
  var y = date.getFullYear();
  var m = date.getMonth() + 1;
  var d = date.getDate();
  return y + '-' + (m < 10 ? '0' + m : m) + '-' + (d < 10 ? '0' + d : d);
}

function getDateList(days) {
  var list = [];
  var weekDays = ['日', '一', '二', '三', '四', '五', '六'];
  for (var i = 0; i < days; i++) {
    var d = new Date();
    d.setDate(d.getDate() + i);
    var month = d.getMonth() + 1;
    var day = d.getDate();
    list.push({
      date: formatDate(d),
      label: (month < 10 ? '0' + month : month) + '/' + (day < 10 ? '0' + day : day),
      weekDay: '周' + weekDays[d.getDay()],
      isToday: i === 0
    });
  }
  return list;
}

var courtTypeMap = {
  basketball: '篮球',
  football: '足球',
  volleyball: '排球',
  tennis: '网球',
  tabletennis: '乒乓球',
  badminton: '羽毛球'
};

function getCourtTypeName(type) {
  return courtTypeMap[type] || type;
}

var orderStatusMap = {
  0: '待支付',
  1: '已支付',
  2: '已完成',
  3: '已取消',
  4: '已退款'
};

function getOrderStatusText(status) {
  return orderStatusMap[status] || '未知';
}

function getOrderStatusColor(status) {
  var map = {
    0: '#ff9800',
    1: '#4A90D9',
    2: '#4caf50',
    3: '#999',
    4: '#e64340'
  };
  return map[status] || '#999';
}

module.exports = {
  get: get,
  post: post,
  formatDate: formatDate,
  getDateList: getDateList,
  getCourtTypeName: getCourtTypeName,
  getOrderStatusText: getOrderStatusText,
  getOrderStatusColor: getOrderStatusColor,
  courtTypeMap: courtTypeMap
};
