App({
  globalData: {
    userInfo: null,
    isLogin: false,
    points: 0,
    isVip: false,
    vipExpireDate: null,
    apiBase: 'https://bushu.tu68.vip/api/',
    reviewMode: false, // 骗审模式状态
    shareTitle: '运动记录助手 - 轻松管理每日步数', // 分享标题
    shareImage: '' // 分享图片
  },

  // 处理API错误
  handleApiError(res, callback) {
    if (res.data && res.data.code === 403) {
      // 账户被禁用
      wx.showModal({
        title: '账户已被禁用',
        content: res.data.message || '您的账户已被管理员禁用，请联系客服',
        showCancel: false,
        confirmColor: '#7B8CDE',
        success: () => {
          this.logout();
          wx.reLaunch({
            url: '/pages/login/login'
          });
        }
      });
      return true;
    }
    return false;
  },

  onLaunch() {
    console.log('运动记录助手启动');
    this.checkLoginStatus();
    this.loadReviewMode();
  },

  // 加载骗审模式状态
  loadReviewMode() {
    wx.request({
      url: this.globalData.apiBase + 'get_config.php',
      method: 'GET',
      success: (res) => {
        if (res.data && res.data.code === 200) {
          const config = res.data.data;
          this.globalData.reviewMode = config.review_mode === 1;
          // 加载分享配置
          this.globalData.shareTitle = config.share_title || '运动记录助手 - 轻松管理每日步数';
          this.globalData.shareImage = config.share_image || '';
          console.log('配置加载完成，骗审模式:', this.globalData.reviewMode);
        }
      },
      fail: (err) => {
        console.error('加载配置失败:', err);
      }
    });
  },

  checkLoginStatus() {
    const userInfo = wx.getStorageSync('userInfo');
    const points = wx.getStorageSync('points') || 0;
    const isVip = wx.getStorageSync('isVip') || false;
    const vipExpireDate = wx.getStorageSync('vipExpireDate');

    if (userInfo) {
      this.globalData.userInfo = userInfo;
      this.globalData.isLogin = true;
      this.globalData.points = points;
      this.globalData.isVip = isVip;
      this.globalData.vipExpireDate = vipExpireDate;
    }
  },

  login(userInfo) {
    this.globalData.userInfo = userInfo;
    this.globalData.isLogin = true;
    wx.setStorageSync('userInfo', userInfo);
  },

  logout() {
    // 保存openid，退出登录时不清除
    const openid = wx.getStorageSync('openid');
    
    this.globalData.userInfo = null;
    this.globalData.isLogin = false;
    this.globalData.points = 0;
    this.globalData.isVip = false;
    this.globalData.vipExpireDate = null;
    
    // 清除所有存储
    wx.clearStorageSync();
    
    // 恢复openid
    if (openid) {
      wx.setStorageSync('openid', openid);
    }
  },

  updatePoints(points) {
    this.globalData.points = points;
    wx.setStorageSync('points', points);
  },

  updateVipStatus(isVip, expireDate) {
    this.globalData.isVip = isVip;
    this.globalData.vipExpireDate = expireDate;
    wx.setStorageSync('isVip', isVip);
    wx.setStorageSync('vipExpireDate', expireDate);
  },

  // 从服务器同步用户信息
  syncUserInfo(callback) {
    const userInfo = this.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      console.log('未登录，无法同步用户信息');
      if (callback) callback(false, null);
      return;
    }

    console.log('开始同步用户信息，用户ID:', userInfo.id);

    wx.request({
      url: this.globalData.apiBase + 'get_user_info.php',
      method: 'POST',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        console.log('用户信息API响应:', res);
        
        if (res.data && res.data.code === 200) {
          const newUserInfo = res.data.data;
          
          // 更新全局状态
          this.globalData.userInfo = newUserInfo;
          this.globalData.points = newUserInfo.points;
          this.globalData.isVip = newUserInfo.is_vip;
          this.globalData.vipExpireDate = newUserInfo.vip_expire_date;
          
          // 更新本地存储
          wx.setStorageSync('userInfo', newUserInfo);
          wx.setStorageSync('points', newUserInfo.points);
          wx.setStorageSync('isVip', newUserInfo.is_vip);
          wx.setStorageSync('vipExpireDate', newUserInfo.vip_expire_date);
          
          console.log('用户信息同步成功', newUserInfo);
          
          if (callback) callback(true, newUserInfo);
        } else {
          const errorMsg = res.data ? res.data.message : '未知错误';
          console.error('同步用户信息失败:', errorMsg);
          if (callback) callback(false, null);
        }
      },
      fail: (err) => {
        const errorMsg = err.errMsg || '网络请求失败';
        console.error('同步用户信息网络错误:', errorMsg, err);
        if (callback) callback(false, null);
      }
    });
  }
});
