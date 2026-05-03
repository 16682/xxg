const app = getApp();

Page({
  data: {
    inviteCode: '',
    inviteCount: 0,
    totalEarned: 0,
    invitePoints: 50,
    inviteList: [],
    loading: true
  },

  onLoad() {
    this.checkLogin();
  },

  onShow() {
    if (app.globalData.isLogin) {
      this.loadInviteData();
    }
  },

  checkLogin() {
    if (!app.globalData.isLogin) {
      wx.showModal({
        title: '需要登录',
        content: '请先登录后查看邀请信息',
        showCancel: false,
        confirmText: '去登录',
        confirmColor: '#7B8CDE',
        success: () => {
          wx.redirectTo({
            url: '/pages/login/login'
          });
        }
      });
    }
  },

  loadInviteData() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      this.setData({ loading: false });
      return;
    }

    console.log('加载邀请数据，用户ID:', userInfo.id);

    wx.request({
      url: app.globalData.apiBase + 'invite.php',
      method: 'POST',
      header: {
        'content-type': 'application/x-www-form-urlencoded'
      },
      data: {
        action: 'get_invite_info',
        user_id: userInfo.id
      },
      success: (res) => {
        console.log('邀请API响应:', res.data);
        this.setData({ loading: false });
        
        if (res.data && res.data.code === 200) {
          const data = res.data.data;
          this.setData({
            inviteCode: data.invite_code || '',
            inviteCount: data.invite_count || 0,
            totalEarned: data.total_earned || 0,
            invitePoints: data.invite_points || 50,
            inviteList: data.invite_list || []
          });
        } else {
          console.error('邀请API错误:', res.data);
          wx.showToast({ title: res.data?.message || '加载失败', icon: 'none' });
        }
      },
      fail: (err) => {
        console.error('邀请API请求失败:', err);
        this.setData({ loading: false });
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  },

  // 复制邀请码
  copyInviteCode() {
    if (!this.data.inviteCode) {
      wx.showToast({ title: '邀请码获取中', icon: 'none' });
      return;
    }
    
    wx.setClipboardData({
      data: this.data.inviteCode,
      success: () => {
        wx.showToast({ title: '邀请码已复制', icon: 'success' });
      }
    });
  },

  // 分享给好友
  onShareAppMessage() {
    const userInfo = app.globalData.userInfo;
    const shareTitle = app.globalData.shareTitle || '运动记录助手 - 轻松管理每日步数';
    const shareImage = app.globalData.shareImage || '';
    
    let path = '/pages/login/login';
    if (userInfo && userInfo.id) {
      path = `/pages/login/login?inviter=${userInfo.id}`;
    }

    const shareConfig = {
      title: `${shareTitle}，邀请码：${this.data.inviteCode}`,
      path: path
    };
    
    if (shareImage) {
      shareConfig.imageUrl = shareImage;
    }
    
    return shareConfig;
  },

  // 刷新数据
  onRefresh() {
    this.setData({ loading: true });
    this.loadInviteData();
  }
});
