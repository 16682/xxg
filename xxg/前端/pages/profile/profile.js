const app = getApp();

let rewardedVideoAd = null; // 激励视频广告实例

Page({
  data: {
    userInfo: {},
    points: 0,
    totalEarned: 0,
    isVip: false,
    vipExpireDate: '',
    reviewMode: false, // 骗审模式
    // 任务相关数据
    todayEarned: 0,
    hasSignedToday: false,
    signDays: 0,
    adWatchCount: 0,
    adDailyLimit: 3,
    shareCount: 0,
    shareDailyLimit: 3,
    inviteCount: 0,
    rewards: {
      sign_points: 20,
      ad_points: 20,
      invite_points: 50,
      share_points: 10
    },
    costPoints: 10, // 普通用户消耗积分
    rewardedAdId: '', // 激励视频广告ID
    // 卡密兑换
    showCardModal: false,
    cardNo: '',
    cardLoading: false
  },

  onLoad() {
    // 允许游客模式浏览
  },

  onUnload() {
    // 页面卸载时清理广告实例
    if (rewardedVideoAd) {
      rewardedVideoAd.offLoad();
      rewardedVideoAd.offError();
      rewardedVideoAd.offClose();
      rewardedVideoAd = null;
    }
  },

  onShow() {
    if (app.globalData.isLogin) {
      this.loadUserData();
      this.loadTaskData();
      this.syncUserInfo();
    } else {
      // 游客模式，显示默认信息
      this.setData({
        userInfo: {
          nickname: '游客',
          avatar: 'https://mmbiz.qpic.cn/mmbiz/icTdbqWNOwNRna42FI242Lcia07jQodd2FJGIYQfG0LAJGFxM4FbnQP6yfMxBgJ0F3YRqJCJ1aPAK2dQagdusBZg/0'
        },
        points: 0,
        isVip: false
      });
    }
    // 加载骗审模式状态
    this.setData({
      reviewMode: app.globalData.reviewMode
    });
  },

  // 检查是否需要登录
  checkNeedLogin() {
    if (!app.globalData.isLogin) {
      wx.showModal({
        title: '需要登录',
        content: '请先登录后再使用此功能',
        confirmText: '去登录',
        confirmColor: '#7B8CDE',
        success: (res) => {
          if (res.confirm) {
            wx.navigateTo({
              url: '/pages/login/login'
            });
          }
        }
      });
      return false;
    }
    return true;
  },

  // 从服务器同步用户信息
  syncUserInfo() {
    app.syncUserInfo((success, userInfo) => {
      if (success) {
        // 更新页面显示
        this.loadUserData();
      }
    });
  },

  // 手动刷新用户信息
  onRefresh() {
    wx.showLoading({
      title: '刷新中...'
    });

    // 同时刷新用户信息和任务数据
    Promise.all([
      new Promise((resolve) => {
        app.syncUserInfo((success) => {
          resolve(success);
        });
      }),
      new Promise((resolve) => {
        this.loadTaskData();
        resolve(true);
      })
    ]).then(() => {
      wx.hideLoading();
      this.loadUserData();
      wx.showToast({
        title: '刷新成功',
        icon: 'success'
      });
    }).catch(() => {
      wx.hideLoading();
      wx.showToast({
        title: '刷新失败',
        icon: 'none'
      });
    });
  },

  loadUserData() {
    const points = app.globalData.points || 0;
    const totalEarned = wx.getStorageSync('totalEarned') || points;
    const userInfo = app.globalData.userInfo || {};
    const isVip = app.globalData.isVip || false;
    let vipExpireDate = app.globalData.vipExpireDate || '';
    
    // 格式化VIP到期时间
    if (vipExpireDate && isVip) {
      // 如果是完整的日期时间格式，只取日期部分
      if (vipExpireDate.includes(' ')) {
        vipExpireDate = vipExpireDate.split(' ')[0];
      }
    }
    
    this.setData({
      userInfo: userInfo,
      points: points,
      totalEarned: totalEarned,
      isVip: isVip,
      vipExpireDate: vipExpireDate
    });
  },

  // 加载任务数据
  loadTaskData() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      console.log('用户未登录，跳过加载任务数据');
      return;
    }

    console.log('开始加载任务数据，用户ID:', userInfo.id);

    wx.request({
      url: app.globalData.apiBase + 'get_task_status.php',
      method: 'GET',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        console.log('任务API响应:', res);
        
        if (app.handleApiError(res)) {
          return;
        }
        
        if (res.data && res.data.code === 200) {
          const data = res.data.data;
          console.log('任务数据加载成功:', data);
          console.log('奖励配置:', data.rewards);
          
          this.setData({
            todayEarned: data.today_earned || 0,
            hasSignedToday: data.has_signed || false,
            signDays: data.sign_days || 0,
            adWatchCount: data.ad_watch_count || 0,
            adDailyLimit: data.ad_daily_limit || 3,
            shareCount: data.share_count || 0,
            shareDailyLimit: data.share_daily_limit || 3,
            inviteCount: data.invite_count || 0,
            rewards: data.rewards || this.data.rewards
          });
          
          // 同时加载消耗积分配置
          this.loadCostConfig();
        } else {
          const errorMsg = res.data ? res.data.message : '未知错误';
          console.error('获取任务状态失败:', errorMsg);
        }
      },
      fail: (err) => {
        const errorMsg = err.errMsg || '网络请求失败';
        console.error('获取任务状态网络错误:', errorMsg, err);
      }
    });
  },

  // 加载消耗积分配置
  loadCostConfig() {
    wx.request({
      url: app.globalData.apiBase + 'get_config.php',
      method: 'GET',
      success: (res) => {
        if (res.data && res.data.code === 200) {
          const config = res.data.data;
          this.setData({
            costPoints: parseInt(config.modify_cost_normal) || 10,
            reviewMode: config.review_mode === 1,
            rewardedAdId: config.rewarded_ad_id || ''
          });
          // 同步到全局
          app.globalData.reviewMode = config.review_mode === 1;
          
          // 初始化激励视频广告
          if (config.rewarded_ad_id) {
            this.initRewardedVideoAd(config.rewarded_ad_id);
          }
        }
      },
      fail: (err) => {
        console.error('加载消耗积分配置失败:', err);
      }
    });
  },

  // 初始化激励视频广告
  initRewardedVideoAd(adUnitId) {
    if (!wx.createRewardedVideoAd) {
      console.log('当前微信版本不支持激励视频广告');
      return;
    }

    // 如果已存在实例，先销毁
    if (rewardedVideoAd) {
      rewardedVideoAd.offLoad();
      rewardedVideoAd.offError();
      rewardedVideoAd.offClose();
      rewardedVideoAd = null;
    }

    rewardedVideoAd = wx.createRewardedVideoAd({
      adUnitId: adUnitId
    });

    rewardedVideoAd.onLoad(() => {
      console.log('激励视频广告加载成功');
    });

    rewardedVideoAd.onError((err) => {
      console.error('激励视频广告加载失败:', err);
    });

    // 监听广告关闭事件
    rewardedVideoAd.onClose((res) => {
      if (res && res.isEnded) {
        // 用户完整观看了广告，发放奖励
        this.grantAdReward();
      } else {
        // 用户中途退出，不发放奖励
        wx.showToast({
          title: '需要看完广告才能获得奖励',
          icon: 'none'
        });
      }
    });
  },

  // 发放广告奖励
  grantAdReward() {
    const userInfo = app.globalData.userInfo;
    
    wx.showLoading({
      title: '领取奖励中...'
    });

    wx.request({
      url: app.globalData.apiBase + 'watch_ad.php',
      method: 'POST',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        wx.hideLoading();
        
        if (app.handleApiError(res)) {
          return;
        }
        
        if (res.data.code === 200) {
          const data = res.data.data;
          
          app.updatePoints(data.new_balance);
          
          this.setData({
            points: data.new_balance,
            todayEarned: this.data.todayEarned + data.points_earned,
            adWatchCount: data.today_count
          });

          wx.showModal({
            title: '🎉 领取成功',
            content: `恭喜获得${data.points_earned}积分！\n\n今日已观看${data.today_count}/${data.limit}次`,
            showCancel: false,
            confirmColor: '#7B8CDE'
          });
        } else {
          wx.showToast({
            title: res.data.message || '领取失败',
            icon: 'none'
          });
        }
      },
      fail: (err) => {
        wx.hideLoading();
        console.error('领取奖励失败:', err);
        wx.showToast({
          title: '网络错误',
          icon: 'none'
        });
      }
    });
  },

  goToTasks() {
    wx.navigateTo({
      url: '/pages/tasks/tasks'
    });
  },

  // 签到
  onSign() {
    if (!this.checkNeedLogin()) {
      return;
    }

    if (this.data.hasSignedToday) {
      wx.showToast({
        title: '今日已签到',
        icon: 'none'
      });
      return;
    }

    const userInfo = app.globalData.userInfo;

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
        
        if (app.handleApiError(res)) {
          return;
        }
        
        if (res.data.code === 200) {
          const data = res.data.data;
          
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

  // 观看广告
  watchAd() {
    if (!this.checkNeedLogin()) {
      return;
    }

    if (this.data.adWatchCount >= this.data.adDailyLimit) {
      wx.showToast({
        title: '今日观看次数已达上限',
        icon: 'none'
      });
      return;
    }

    // 检查是否配置了激励视频广告
    if (!this.data.rewardedAdId) {
      wx.showToast({
        title: '广告暂未开放',
        icon: 'none'
      });
      return;
    }

    // 检查激励视频广告实例
    if (!rewardedVideoAd) {
      this.initRewardedVideoAd(this.data.rewardedAdId);
      if (!rewardedVideoAd) {
        wx.showToast({
          title: '广告加载失败',
          icon: 'none'
        });
        return;
      }
    }

    wx.showLoading({
      title: '加载广告中...'
    });

    // 显示激励视频广告
    rewardedVideoAd.show().catch(() => {
      // 广告未加载好，先加载再显示
      rewardedVideoAd.load().then(() => {
        wx.hideLoading();
        rewardedVideoAd.show();
      }).catch((err) => {
        wx.hideLoading();
        console.error('激励视频广告加载失败:', err);
        wx.showToast({
          title: '广告加载失败，请稍后再试',
          icon: 'none'
        });
      });
    }).then(() => {
      wx.hideLoading();
    });
  },

  // 邀请好友
  inviteFriend() {
    if (!this.checkNeedLogin()) {
      return;
    }
    
    wx.navigateTo({
      url: '/pages/invite/invite'
    });
  },

  // 分享小程序
  onShareAppMessage() {
    const userInfo = app.globalData.userInfo;
    const shareTitle = app.globalData.shareTitle || '运动记录助手 - 轻松管理每日步数';
    const shareImage = app.globalData.shareImage || '';
    
    // 构建分享路径
    let path = '/pages/login/login';
    if (userInfo && userInfo.id) {
      path = `/pages/login/login?inviter=${userInfo.id}`;
    }

    // 记录分享奖励
    if (userInfo && userInfo.id && this.data.shareCount < this.data.shareDailyLimit) {
      wx.request({
        url: app.globalData.apiBase + 'share.php',
        method: 'POST',
        data: {
          user_id: userInfo.id
        },
        success: (res) => {
          if (app.handleApiError(res)) {
            return;
          }
          
          if (res.data.code === 200) {
            const data = res.data.data;
            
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

    const shareConfig = {
      title: shareTitle,
      path: path
    };
    
    // 如果配置了分享图片则使用
    if (shareImage) {
      shareConfig.imageUrl = shareImage;
    }
    
    return shareConfig;
  },

  goToVip() {
    if (!this.checkNeedLogin()) {
      return;
    }
    wx.navigateTo({
      url: '/pages/vip/vip'
    });
  },

  showAbout() {
    wx.showModal({
      title: '关于我们',
      content: '千寻百念工作室',
      showCancel: false
    });
  },

  // 复制用户ID
  copyUserId() {
    const userId = this.data.userInfo.id;
    if (!userId) return;
    
    wx.setClipboardData({
      data: String(userId),
      success: () => {
        wx.showToast({
          title: 'ID已复制',
          icon: 'success'
        });
      }
    });
  },

  // ========== 卡密兑换 ==========
  showCardModal() {
    if (!this.checkNeedLogin()) {
      return;
    }
    this.setData({ showCardModal: true, cardNo: '' });
  },

  hideCardModal() {
    this.setData({ showCardModal: false, cardNo: '' });
  },

  onCardInput(e) {
    this.setData({ cardNo: e.detail.value });
  },

  pasteCard() {
    wx.getClipboardData({
      success: (res) => {
        if (res.data) {
          this.setData({ cardNo: res.data.trim() });
          wx.showToast({ title: '已粘贴', icon: 'none' });
        }
      }
    });
  },

  exchangeCard() {
    const { cardNo } = this.data;
    if (!cardNo || cardNo.trim() === '') {
      wx.showToast({ title: '请输入卡密', icon: 'none' });
      return;
    }
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      wx.showToast({ title: '请先登录', icon: 'none' });
      return;
    }
    this.setData({ cardLoading: true });
    wx.request({
      url: app.globalData.apiBase + 'exchange_card.php',
      method: 'POST',
      header: { 'content-type': 'application/x-www-form-urlencoded' },
      data: { user_id: userInfo.id, card_no: cardNo.trim() },
      success: (res) => {
        this.setData({ cardLoading: false });
        if (res.data.code === 200) {
          const data = res.data.data;
          if (data.type === 'points') {
            app.updatePoints(data.new_balance);
            this.setData({ points: data.new_balance });
          } else if (data.type === 'vip') {
            app.updateVipStatus(true, data.vip_expire_date);
            this.setData({ 
              isVip: true, 
              vipExpireDate: data.vip_expire_date ? data.vip_expire_date.split(' ')[0] : '' 
            });
          }
          this.hideCardModal();
          wx.showModal({
            title: '🎉 兑换成功',
            content: res.data.message,
            showCancel: false,
            confirmColor: '#7B8CDE'
          });
        } else {
          wx.showModal({
            title: '兑换失败',
            content: res.data.message || '卡密无效',
            showCancel: false
          });
        }
      },
      fail: () => {
        this.setData({ cardLoading: false });
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  },

  onLogout() {
    wx.showModal({
      title: '提示',
      content: '确定要退出登录吗？',
      success: (res) => {
        if (res.confirm) {
          app.logout();
          wx.reLaunch({
            url: '/pages/login/login'
          });
        }
      }
    });
  }
});
