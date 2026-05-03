const app = getApp();

Page({
  data: {
    userInfo: {},
    points: 0,
    isVip: false,
    account: '',
    password: '',
    steps: '',
    loading: false,
    result: null,
    costPoints: 10,
    costPointsVip: 0,
    reviewMode: false,
    historyList: [],
    banners: [],
    showHistory: false,
    notices: [
      '欢迎使用运动记录助手，每日签到可获得积分~',
      '开通VIP会员，享受免费修改、自动任务等特权',
      '邀请好友注册，双方均可获得积分奖励'
    ],
    tutorialUrl: '',
    rewards: {
      sign_points: 20,
      ad_points: 20,
      invite_points: 50,
      register_points: 100
    }
  },

  onLoad() {
    // 不再自动检查登录，允许游客模式浏览
  },

  onShow() {
    if (app.globalData.isLogin) {
      this.loadUserData();
      this.syncUserInfo();
    }
    this.loadConfig();
    this.loadHistory();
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

  // 快捷入口跳转
  goToSign() {
    if (!this.checkNeedLogin()) return;
    wx.switchTab({ url: '/pages/profile/profile' });
  },

  goToVip() {
    if (!this.checkNeedLogin()) return;
    wx.navigateTo({ url: '/pages/vip/vip' });
  },

  goToInvite() {
    if (!this.checkNeedLogin()) return;
    wx.navigateTo({ url: '/pages/invite/invite' });
  },

  goToProfile() {
    wx.switchTab({ url: '/pages/profile/profile' });
  },

  // 从服务器同步用户信息
  syncUserInfo() {
    app.syncUserInfo((success, userInfo) => {
      if (success) {
        this.loadUserData();
      }
    });
  },

  loadUserData() {
    if (app.globalData.isLogin) {
      this.setData({
        userInfo: app.globalData.userInfo || {},
        points: app.globalData.points || 0,
        isVip: app.globalData.isVip || false
      });
    } else {
      this.setData({
        userInfo: {
          nickname: '游客',
          avatar: 'https://mmbiz.qpic.cn/mmbiz/icTdbqWNOwNRna42FI242Lcia07jQodd2FJGIYQfG0LAJGFxM4FbnQP6yfMxBgJ0F3YRqJCJ1aPAK2dQagdusBZg/0'
        },
        points: 0,
        isVip: false
      });
    }
  },

  // 加载配置
  loadConfig() {
    wx.request({
      url: app.globalData.apiBase + 'get_config.php',
      method: 'GET',
      success: (res) => {
        if (res.data && res.data.code === 200) {
          const config = res.data.data;
          // 构建公告数组
          const notices = [];
          if (config.notice_1) notices.push(config.notice_1);
          if (config.notice_2) notices.push(config.notice_2);
          if (config.notice_3) notices.push(config.notice_3);
          
          this.setData({
            costPoints: parseInt(config.modify_cost_normal) || 10,
            costPointsVip: 0,
            reviewMode: config.review_mode === 1,
            banners: config.banners || [],
            notices: notices.length > 0 ? notices : this.data.notices,
            tutorialUrl: config.tutorial_url || '',
            rewards: {
              sign_points: parseInt(config.sign_points) || 20,
              ad_points: parseInt(config.ad_points) || 20,
              invite_points: parseInt(config.invite_points) || 50,
              register_points: parseInt(config.register_points) || 100
            }
          });
          console.log('教程链接:', config.tutorial_url);
          app.globalData.reviewMode = config.review_mode === 1;
        }
      },
      fail: (err) => {
        console.error('加载配置失败:', err);
      }
    });
  },

  // 轮播图点击
  onBannerTap(e) {
    const item = e.currentTarget.dataset.item;
    if (!item) return;
    
    if (item.link_type === 'page' && item.link_url) {
      // 小程序页面跳转
      if (item.link_url.indexOf('/pages/') === 0) {
        // 判断是否是tabBar页面
        const tabBarPages = ['/pages/index/index', '/pages/profile/profile'];
        if (tabBarPages.includes(item.link_url)) {
          wx.switchTab({ url: item.link_url });
        } else {
          wx.navigateTo({ url: item.link_url });
        }
      }
    } else if (item.link_type === 'url' && item.link_url) {
      // 复制链接（小程序不能直接打开外链）
      wx.setClipboardData({
        data: item.link_url,
        success: () => {
          wx.showToast({ title: '链接已复制', icon: 'success' });
        }
      });
    }
  },

  onAccountInput(e) {
    this.setData({
      account: e.detail.value
    });
  },

  onPasswordInput(e) {
    this.setData({
      password: e.detail.value
    });
  },

  onStepsInput(e) {
    this.setData({
      steps: e.detail.value
    });
  },

  setSteps(e) {
    const steps = e.currentTarget.dataset.steps;
    this.setData({
      steps: steps.toString()
    });
  },

  goToVip() {
    if (!this.checkNeedLogin()) {
      return;
    }
    wx.navigateTo({
      url: '/pages/vip/vip'
    });
  },

  onSubmit() {
    // 首先检查是否登录
    if (!this.checkNeedLogin()) {
      return;
    }

    const { account, password, steps, points, isVip, costPoints, costPointsVip } = this.data;
    const actualCost = isVip ? costPointsVip : costPoints;

    // 验证输入
    if (!account) {
      wx.showToast({
        title: '请输入账号',
        icon: 'none'
      });
      return;
    }

    if (!password) {
      wx.showToast({
        title: '请输入密码',
        icon: 'none'
      });
      return;
    }

    if (!steps) {
      wx.showToast({
        title: '请输入运动步数',
        icon: 'none'
      });
      return;
    }

    // 验证步数是否为正整数
    const stepsNum = parseInt(steps);
    if (isNaN(stepsNum) || stepsNum <= 0) {
      wx.showToast({
        title: '请输入有效的运动步数',
        icon: 'none'
      });
      return;
    }

    // 检查积分是否足够（VIP用户免费）
    if (!isVip && points < actualCost) {
      wx.showModal({
        title: '积分不足',
        content: `当前积分：${points}，需要：${actualCost}。是否前往个人中心赚取积分？`,
        confirmColor: '#7B8CDE',
        success: (res) => {
          if (res.confirm) {
            wx.switchTab({
              url: '/pages/profile/profile'
            });
          }
        }
      });
      return;
    }

    this.setData({
      loading: true,
      result: null
    });

    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      wx.showToast({
        title: '请先登录',
        icon: 'none'
      });
      this.setData({ loading: false });
      return;
    }

    // 调用后端API
    wx.request({
      url: app.globalData.apiBase + 'modify_steps.php',
      method: 'POST',
      data: {
        user_id: userInfo.id,
        account: account,
        password: password,
        steps: stepsNum
      },
      success: (res) => {
        console.log('API响应:', res.data);
        
        // 检查账户状态
        if (app.handleApiError(res)) {
          return;
        }
        
        this.setData({
          loading: false
        });

        if (res.data.code === 200) {
          const data = res.data.data;
          
          // 更新积分
          app.updatePoints(data.new_balance);
          this.setData({
            points: data.new_balance
          });

          // 保存到历史记录
          this.saveToHistory(account, password, stepsNum);

          // 显示结果弹窗
          const result = data.result || {};
          const costInfo = data.cost_points > 0 
            ? `消耗积分：${data.cost_points}\n剩余积分：${data.new_balance}` 
            : `VIP免费更新\n当前积分：${data.new_balance}`;
          
          wx.showModal({
            title: '更新成功',
            content: `${result.message || '运动记录更新成功'}\n\n${costInfo}`,
            showCancel: false,
            confirmText: '确定',
            confirmColor: '#7B8CDE'
          });
        } else {
          // 显示结果弹窗
          wx.showModal({
            title: '更新失败',
            content: res.data.message || '更新失败，请稍后重试',
            showCancel: false,
            confirmText: '确定',
            confirmColor: '#7B8CDE'
          });
        }
      },
      fail: (err) => {
        console.error('API调用失败:', err);
        
        this.setData({
          loading: false
        });

        // 显示结果弹窗
        wx.showModal({
          title: '网络错误',
          content: '网络请求失败，请检查网络连接后重试',
          showCancel: false,
          confirmText: '确定',
          confirmColor: '#7B8CDE'
        });
      }
    });
  },

  // 加载历史记录
  loadHistory() {
    const history = wx.getStorageSync('stepHistory') || [];
    this.setData({
      historyList: history.slice(0, 5) // 最多显示5条
    });
  },

  // 保存到历史记录
  saveToHistory(account, password, steps) {
    let history = wx.getStorageSync('stepHistory') || [];
    
    // 查找是否已存在该账号
    const existIndex = history.findIndex(item => item.account === account);
    
    const newItem = {
      account: account,
      password: password,
      steps: steps,
      time: Date.now()
    };
    
    if (existIndex >= 0) {
      // 更新已存在的记录
      history[existIndex] = newItem;
    } else {
      // 添加新记录到开头
      history.unshift(newItem);
    }
    
    // 最多保存10条
    history = history.slice(0, 10);
    
    wx.setStorageSync('stepHistory', history);
    this.loadHistory();
  },

  // 从历史记录填充
  fillFromHistory(e) {
    const item = e.currentTarget.dataset.item;
    this.setData({
      account: item.account,
      password: item.password,
      steps: item.steps.toString(),
      showHistory: false
    });
    
    wx.showToast({
      title: '已填充',
      icon: 'success',
      duration: 1000
    });
  },

  // 显示历史记录弹窗
  showHistoryModal() {
    this.loadHistory();
    this.setData({ showHistory: true });
  },

  // 隐藏历史记录弹窗
  hideHistoryModal() {
    this.setData({ showHistory: false });
  },

  // 清空历史记录
  clearHistory() {
    wx.showModal({
      title: '确认清空',
      content: '确定要清空所有历史记录吗？',
      confirmColor: '#ff4d4f',
      success: (res) => {
        if (res.confirm) {
          wx.removeStorageSync('stepHistory');
          this.setData({
            historyList: [],
            showHistory: false
          });
          wx.showToast({
            title: '已清空',
            icon: 'success'
          });
        }
      }
    });
  },

  // 打开使用教程
  openTutorial() {
    const url = this.data.tutorialUrl;
    if (!url) {
      wx.showToast({
        title: '暂无教程',
        icon: 'none'
      });
      return;
    }
    
    // 复制链接让用户在浏览器打开
    wx.setClipboardData({
      data: url,
      success: () => {
        wx.showModal({
          title: '链接已复制',
          content: '教程链接已复制，请在微信聊天中粘贴打开',
          showCancel: false,
          confirmText: '知道了',
          confirmColor: '#7B8CDE'
        });
      }
    });
  },

  // 分享小程序
  onShareAppMessage() {
    const userInfo = app.globalData.userInfo;
    const shareTitle = app.globalData.shareTitle || '运动记录助手 - 轻松管理每日步数';
    const shareImage = app.globalData.shareImage || '';
    
    let path = '/pages/index/index';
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
  }
});
