const app = getApp();

Page({
  data: {
    points: 0,
    todayEarned: 0,
    hasSignedToday: false,
    signDays: 0,
    adWatchCount: 0,
    adDailyLimit: 3,
    shareCount: 0,
    shareDailyLimit: 3,
    hasFirstModify: false,
    inviteCount: 0,
    inviteCode: '',
    rewards: {
      sign_points: 20,
      ad_points: 20,
      invite_points: 50,
      share_points: 10,
      first_modify_points: 30,
      register_points: 100
    }
  },

  onLoad() {
    this.checkLogin();
    this.loadData();
  },

  onShow() {
    this.checkLogin();
    this.loadData();
    this.syncUserInfo();
  },

  checkLogin() {
    // 先从本地存储检查登录状态
    const userInfo = wx.getStorageSync('userInfo');
    
    if (!userInfo) {
      // 如果本地没有用户信息，跳转到登录页
      wx.redirectTo({
        url: '/pages/login/login'
      });
      return;
    }
    
    // 如果本地有用户信息，但全局状态没有，则恢复全局状态
    if (!app.globalData.isLogin) {
      app.globalData.userInfo = userInfo;
      app.globalData.isLogin = true;
      app.globalData.points = wx.getStorageSync('points') || 0;
      app.globalData.isVip = wx.getStorageSync('isVip') || false;
      app.globalData.vipExpireDate = wx.getStorageSync('vipExpireDate');
    }
  },

  // 从服务器同步用户信息
  syncUserInfo() {
    app.syncUserInfo((success, userInfo) => {
      if (success) {
        // 更新页面显示
        this.loadData();
      }
    });
  },

  loadData() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      return;
    }

    // 从后端获取任务状态
    wx.request({
      url: app.globalData.apiBase + 'get_task_status.php',
      method: 'GET',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        if (res.data.code === 200) {
          const data = res.data.data;
          this.setData({
            points: data.points,
            todayEarned: data.today_earned,
            hasSignedToday: data.has_signed,
            signDays: data.sign_days,
            adWatchCount: data.ad_watch_count,
            adDailyLimit: data.ad_daily_limit,
            shareCount: data.share_count,
            shareDailyLimit: data.share_daily_limit,
            hasFirstModify: data.has_first_modify,
            inviteCount: data.invite_count,
            rewards: data.rewards || this.data.rewards
          });
        }
      },
      fail: (err) => {
        console.error('获取任务状态失败:', err);
      }
    });
  },

  onSign() {
    if (this.data.hasSignedToday) {
      wx.showToast({
        title: '今日已签到',
        icon: 'none'
      });
      return;
    }

    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      wx.showToast({
        title: '请先登录',
        icon: 'none'
      });
      return;
    }

    wx.showLoading({
      title: '签到中...'
    });

    wx.request({
      url: app.globalData.apiBase + 'sign.php',
      method: 'POST',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        wx.hideLoading();
        
        // 检查账户状态
        if (app.handleApiError(res)) {
          return;
        }
        
        if (res.data.code === 200) {
          const data = res.data.data;
          
          // 更新积分
          app.updatePoints(data.new_balance);
          
          this.setData({
            points: data.new_balance,
            todayEarned: this.data.todayEarned + data.points_earned,
            hasSignedToday: true,
            signDays: data.sign_days
          });

          wx.showModal({
            title: '签到成功',
            content: `恭喜获得${data.points_earned}积分！\n\n已连续签到${data.sign_days}天`,
            showCancel: false,
            confirmColor: '#7B8CDE'
          });
        } else {
          wx.showToast({
            title: res.data.message || '签到失败',
            icon: 'none'
          });
        }
      },
      fail: (err) => {
        wx.hideLoading();
        console.error('签到失败:', err);
        wx.showToast({
          title: '网络错误',
          icon: 'none'
        });
      }
    });
  },

  watchAd() {
    if (this.data.adWatchCount >= this.data.adDailyLimit) {
      wx.showToast({
        title: '今日观看次数已达上限',
        icon: 'none'
      });
      return;
    }

    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      wx.showToast({
        title: '请先登录',
        icon: 'none'
      });
      return;
    }

    wx.showModal({
      title: '观看广告',
      content: '观看完整广告可获得积分，是否继续？',
      confirmColor: '#7B8CDE',
      success: (res) => {
        if (res.confirm) {
          wx.showLoading({
            title: '加载广告中...'
          });

          // 模拟观看广告，实际应该调用微信广告API
          setTimeout(() => {
            // 调用后端接口
            wx.request({
              url: app.globalData.apiBase + 'watch_ad.php',
              method: 'POST',
              data: {
                user_id: userInfo.id
              },
              success: (res) => {
                wx.hideLoading();
                
                // 检查账户状态
                if (app.handleApiError(res)) {
                  return;
                }
                
                if (res.data.code === 200) {
                  const data = res.data.data;
                  
                  // 更新积分
                  app.updatePoints(data.new_balance);
                  
                  this.setData({
                    points: data.new_balance,
                    todayEarned: this.data.todayEarned + data.points_earned,
                    adWatchCount: data.today_count
                  });

                  wx.showModal({
                    title: '观看成功',
                    content: `恭喜获得${data.points_earned}积分！\n\n今日已观看${data.today_count}/${data.limit}次`,
                    showCancel: false,
                    confirmColor: '#7B8CDE'
                  });
                } else {
                  wx.showToast({
                    title: res.data.message || '观看失败',
                    icon: 'none'
                  });
                }
              },
              fail: (err) => {
                wx.hideLoading();
                console.error('观看广告失败:', err);
                wx.showToast({
                  title: '网络错误',
                  icon: 'none'
                });
              }
            });
          }, 2000);
        }
      }
    });
  },

  inviteFriend() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      wx.showToast({
        title: '请先登录',
        icon: 'none'
      });
      return;
    }

    // 生成邀请码（使用用户ID）
    const inviteCode = `INV${userInfo.id}`;
    
    wx.showModal({
      title: '邀请好友',
      content: `邀请好友注册并使用可获得${this.data.rewards.invite_points}积分\n\n您的邀请码：${inviteCode}\n\n已邀请：${this.data.inviteCount}人`,
      confirmText: '复制邀请码',
      confirmColor: '#7B8CDE',
      success: (res) => {
        if (res.confirm) {
          wx.setClipboardData({
            data: inviteCode,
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
  },

  goToHome() {
    wx.switchTab({
      url: '/pages/index/index'
    });
  },

  onShareAppMessage() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      return {
        title: '运动记录助手',
        path: '/pages/login/login'
      };
    }

    // 如果今日未达到分享上限，调用后端接口记录
    if (this.data.shareCount < this.data.shareDailyLimit) {
      wx.request({
        url: app.globalData.apiBase + 'share.php',
        method: 'POST',
        data: {
          user_id: userInfo.id
        },
        success: (res) => {
          // 检查账户状态
          if (app.handleApiError(res)) {
            return;
          }
          
          if (res.data.code === 200) {
            const data = res.data.data;
            
            // 更新积分
            app.updatePoints(data.new_balance);
            
            this.setData({
              points: data.new_balance,
              todayEarned: this.data.todayEarned + data.points_earned,
              shareCount: data.today_count
            });

            setTimeout(() => {
              wx.showModal({
                title: '分享成功',
                content: `恭喜获得${data.points_earned}积分！\n\n今日已分享${data.today_count}/${data.limit}次`,
                showCancel: false,
                confirmColor: '#7B8CDE'
              });
            }, 500);
          }
        },
        fail: (err) => {
          console.error('分享记录失败:', err);
        }
      });
    }

    return {
      title: '微信步数修改小程序 - 轻松修改步数',
      path: `/pages/login/login?inviter=${userInfo.id}`,
      imageUrl: '' // 可以设置分享图片
    };
  }
});
