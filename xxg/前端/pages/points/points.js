const app = getApp();

Page({
  data: {
    points: 0,
    hasSignedToday: false,
    signDays: 0,
    history: [],
    rewards: {
      sign_points: 20,
      ad_points: 20,
      invite_points: 50
    }
  },

  onLoad() {
    this.loadConfig();
  },

  onShow() {
    this.loadData();
  },

  // 加载配置
  loadConfig() {
    wx.request({
      url: app.globalData.apiBase + 'get_config.php',
      method: 'GET',
      success: (res) => {
        if (res.data && res.data.code === 200) {
          const config = res.data.data;
          this.setData({
            rewards: {
              sign_points: parseInt(config.sign_points) || 20,
              ad_points: parseInt(config.ad_points) || 20,
              invite_points: parseInt(config.invite_points) || 50
            }
          });
        }
      },
      fail: (err) => {
        console.error('加载配置失败:', err);
      }
    });
  },

  loadData() {
    const points = app.globalData.points || 0;
    const signDays = wx.getStorageSync('signDays') || 0;
    const lastSignDate = wx.getStorageSync('lastSignDate');
    const today = new Date().toDateString();
    
    this.setData({
      points: points,
      hasSignedToday: lastSignDate === today,
      signDays: signDays,
      history: this.getHistory()
    });
  },

  getHistory() {
    // 模拟积分记录
    return [
      { title: '每日签到', time: '2026-01-04 10:30', points: 20, type: 'add' },
      { title: '更新记录', time: '2026-01-04 09:15', points: 10, type: 'minus' },
      { title: '观看广告', time: '2026-01-03 18:20', points: 20, type: 'add' },
      { title: '首次登录', time: '2026-01-03 15:00', points: 100, type: 'add' }
    ];
  },

  onSign() {
    if (this.data.hasSignedToday) {
      wx.showToast({
        title: '今日已签到',
        icon: 'none'
      });
      return;
    }

    wx.showLoading({
      title: '签到中...'
    });

    setTimeout(() => {
      wx.hideLoading();
      
      const signPoints = this.data.rewards.sign_points;
      const newPoints = this.data.points + signPoints;
      const newSignDays = this.data.signDays + 1;
      
      app.updatePoints(newPoints);
      
      const today = new Date().toDateString();
      wx.setStorageSync('lastSignDate', today);
      wx.setStorageSync('signDays', newSignDays);
      
      this.setData({
        points: newPoints,
        hasSignedToday: true,
        signDays: newSignDays
      });

      wx.showToast({
        title: `签到成功，获得${signPoints}积分`,
        icon: 'success',
        duration: 2000
      });
    }, 500);
  },

  watchAd() {
    wx.showModal({
      title: '观看广告',
      content: `观看完整广告可获得${this.data.rewards.ad_points}积分，是否继续？`,
      success: (res) => {
        if (res.confirm) {
          wx.showLoading({
            title: '加载广告中...'
          });

          setTimeout(() => {
            wx.hideLoading();
            
            const adPoints = this.data.rewards.ad_points;
            const newPoints = this.data.points + adPoints;
            app.updatePoints(newPoints);
            
            this.setData({
              points: newPoints
            });

            wx.showToast({
              title: `获得${adPoints}积分`,
              icon: 'success'
            });
          }, 2000);
        }
      }
    });
  },

  inviteFriend() {
    wx.showModal({
      title: '邀请好友',
      content: `邀请好友注册并使用可获得${this.data.rewards.invite_points}积分\n\n邀请码：ABC123`,
      confirmText: '复制邀请码',
      success: (res) => {
        if (res.confirm) {
          wx.setClipboardData({
            data: 'ABC123',
            success: () => {
              wx.showToast({
                title: '邀请码已复制',
                icon: 'success'
              });
            }
          });
        }
      }
    });
  }
});
