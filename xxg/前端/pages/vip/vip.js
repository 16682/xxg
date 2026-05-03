const app = getApp();

Page({
  data: {
    selectedPackage: 0, // 选中的套餐ID
    points: 0,
    packages: [], // 从后端动态加载
    rewards: {
      sign_points: 20,
      ad_points: 20,
      invite_points: 50
    },
    // 卡密兑换
    showCardModal: false,
    cardNo: '',
    cardLoading: false
  },

  onLoad() {
    this.checkLogin();
    this.loadConfig();
  },

  onShow() {
    this.checkLogin();
    this.setData({
      points: app.globalData.points || 0
    });
  },

  checkLogin() {
    const userInfo = wx.getStorageSync('userInfo');
    
    if (!userInfo) {
      wx.redirectTo({
        url: '/pages/login/login'
      });
      return;
    }
    
    if (!app.globalData.isLogin) {
      app.globalData.userInfo = userInfo;
      app.globalData.isLogin = true;
      app.globalData.points = wx.getStorageSync('points') || 0;
      app.globalData.isVip = wx.getStorageSync('isVip') || false;
      app.globalData.vipExpireDate = wx.getStorageSync('vipExpireDate');
    }
  },

  // 从后台加载配置
  loadConfig() {
    wx.request({
      url: app.globalData.apiBase + 'get_config.php',
      method: 'GET',
      success: (res) => {
        if (res.data.code === 200) {
          const config = res.data.data;
          
          // 使用动态套餐列表
          let packages = [];
          
          if (config.vip_packages && config.vip_packages.length > 0) {
            // 使用后端配置的套餐
            packages = config.vip_packages.map(pkg => ({
              id: pkg.id,
              name: pkg.name,
              days: pkg.days,
              price: pkg.points,
              icon: pkg.icon || '👑',
              description: pkg.description || '',
              is_recommended: pkg.is_recommended
            }));
          } else {
            // 兼容旧版本，使用system_config中的配置
            packages = [
              { id: 1, name: '月卡', days: 30, price: config.vip_month_points || 200, icon: '📅' },
              { id: 2, name: '季卡', days: 90, price: config.vip_season_points || 500, icon: '🗓️' },
              { id: 3, name: '年卡', days: 365, price: config.vip_year_points || 1500, icon: '🏆', is_recommended: true }
            ];
          }
          
          // 默认选中推荐套餐或第一个
          let selectedPackage = packages.length > 0 ? packages[0].id : 0;
          const recommended = packages.find(p => p.is_recommended);
          if (recommended) {
            selectedPackage = recommended.id;
          }
          
          // 更新奖励积分
          const rewards = {
            sign_points: config.sign_points || 20,
            ad_points: config.ad_points || 20,
            invite_points: config.invite_points || 50
          };
          
          this.setData({ packages, rewards, selectedPackage });
        }
      },
      fail: (err) => {
        console.error('加载配置失败:', err);
      }
    });
  },

  selectPackage(e) {
    const packageId = parseInt(e.currentTarget.dataset.package);
    this.setData({
      selectedPackage: packageId
    });
  },

  exchangeVip() {
    const { selectedPackage, points, packages } = this.data;
    
    const selectedPkg = packages.find(pkg => pkg.id === selectedPackage);
    if (!selectedPkg) {
      wx.showToast({
        title: '请选择套餐',
        icon: 'none'
      });
      return;
    }

    const { name, days, price: cost } = selectedPkg;

    if (points < cost) {
      wx.showModal({
        title: '积分不足',
        content: `兑换${name}需要${cost}积分，当前积分：${points}\n\n请通过签到、观看广告或邀请好友获取更多积分`,
        showCancel: false,
        confirmColor: '#7B8CDE'
      });
      return;
    }

    wx.showModal({
      title: '确认兑换',
      content: `确定使用${cost}积分兑换${name}（${days}天）吗？`,
      confirmColor: '#7B8CDE',
      success: (res) => {
        if (res.confirm) {
          wx.showLoading({ title: '兑换中...' });

          const userInfo = app.globalData.userInfo;
          if (!userInfo || !userInfo.id) {
            wx.hideLoading();
            wx.showToast({ title: '请先登录', icon: 'none' });
            return;
          }

          wx.request({
            url: app.globalData.apiBase + 'exchange_vip.php',
            method: 'POST',
            header: { 'content-type': 'application/x-www-form-urlencoded' },
            data: {
              user_id: userInfo.id,
              package_id: selectedPackage
            },
            success: (res) => {
              wx.hideLoading();
              
              if (app.handleApiError && app.handleApiError(res)) {
                return;
              }
              
              if (res.data.code === 200) {
                const data = res.data.data;
                
                app.updatePoints(data.new_balance);
                app.updateVipStatus(true, data.vip_expire_date);
                
                this.setData({ points: data.new_balance });

                wx.showModal({
                  title: '🎉 兑换成功',
                  content: `恭喜您成功兑换${data.package_name || name}！\n\n有效期：${data.days}天\n到期时间：${data.vip_expire_date.split(' ')[0]}`,
                  showCancel: false,
                  confirmColor: '#7B8CDE',
                  success: () => {
                    wx.navigateBack();
                  }
                });
              } else {
                wx.showModal({
                  title: '兑换失败',
                  content: res.data.message || '兑换失败，请稍后重试',
                  showCancel: false,
                  confirmColor: '#7B8CDE'
                });
              }
            },
            fail: (err) => {
              wx.hideLoading();
              wx.showToast({ title: '网络错误', icon: 'none' });
            }
          });
        }
      }
    });
  },

  // 分享小程序
  onShareAppMessage() {
    const userInfo = app.globalData.userInfo;
    const shareTitle = app.globalData.shareTitle || '运动记录助手 - 轻松管理每日步数';
    const shareImage = app.globalData.shareImage || '';
    
    let path = '/pages/vip/vip';
    if (userInfo && userInfo.id) {
      path = `/pages/login/login?inviter=${userInfo.id}`;
    }

    const shareConfig = {
      title: shareTitle,
      path: path
    };
    
    if (shareImage) {
      shareConfig.imageUrl = shareImage;
    }
    
    return shareConfig;
  },

  // ========== 卡密兑换相关 ==========
  showCardModal() {
    this.setData({ showCardModal: true, cardNo: '' });
  },

  hideCardModal() {
    this.setData({ showCardModal: false, cardNo: '' });
  },

  onCardInput(e) {
    this.setData({ cardNo: e.detail.value });
  },

  // 粘贴卡密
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

  // 兑换卡密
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
      data: {
        user_id: userInfo.id,
        card_no: cardNo.trim()
      },
      success: (res) => {
        this.setData({ cardLoading: false });
        
        if (app.handleApiError && app.handleApiError(res)) {
          return;
        }
        
        if (res.data.code === 200) {
          const data = res.data.data;
          
          // 更新本地数据
          if (data.type === 'points') {
            app.updatePoints(data.new_balance);
            this.setData({ points: data.new_balance });
          } else if (data.type === 'vip') {
            app.updateVipStatus(true, data.vip_expire_date);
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
            showCancel: false,
            confirmColor: '#7B8CDE'
          });
        }
      },
      fail: (err) => {
        this.setData({ cardLoading: false });
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  }
});
