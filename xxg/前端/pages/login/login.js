const app = getApp();

// 默认头像
const defaultAvatarUrl = 'https://mmbiz.qpic.cn/mmbiz/icTdbqWNOwNRna42FI242Lcia07jQodd2FJGIYQfG0LAJGFxM4FbnQP6yfMxBgJ0F3YRqJCJ1aPAK2dQagdusBZg/0';

// API基础URL
const API_BASE = 'https://bushu.tu68.vip/api/';

Page({
  data: {
    avatarUrl: defaultAvatarUrl,
    nickname: '',
    loading: false,
    inviterId: 0
  },

  onLoad(options) {
    // 不再自动跳转，允许用户选择是否登录
    
    // 获取邀请人ID
    if (options.inviter) {
      this.setData({
        inviterId: parseInt(options.inviter) || 0
      });
      console.log('邀请人ID:', options.inviter);
    }
  },

  onChooseAvatar(e) {
    const { avatarUrl } = e.detail;
    this.setData({
      avatarUrl
    });
  },

  onNicknameInput(e) {
    this.setData({
      nickname: e.detail.value
    });
  },

  onLogin() {
    const { avatarUrl, nickname } = this.data;

    // 验证昵称
    if (!nickname || nickname.trim() === '') {
      wx.showToast({
        title: '请输入昵称',
        icon: 'none'
      });
      return;
    }

    this.setData({ loading: true });

    // 使用微信官方登录获取code
    wx.login({
      success: (loginRes) => {
        if (loginRes.code) {
          console.log('获取到code:', loginRes.code);
          
          // 检查头像是否是临时文件（需要上传）
          if (avatarUrl && (avatarUrl.startsWith('http://tmp') || avatarUrl.startsWith('wxfile://'))) {
            // 先上传头像
            this.uploadAvatar(avatarUrl, (uploadedUrl) => {
              this.doLogin(loginRes.code, nickname.trim(), uploadedUrl || defaultAvatarUrl);
            });
          } else {
            // 使用默认头像或已有URL
            this.doLogin(loginRes.code, nickname.trim(), avatarUrl);
          }
        } else {
          this.setData({ loading: false });
          wx.showToast({
            title: '微信登录失败',
            icon: 'none'
          });
        }
      },
      fail: (err) => {
        console.error('wx.login失败:', err);
        this.setData({ loading: false });
        wx.showToast({
          title: '微信登录失败',
          icon: 'none'
        });
      }
    });
  },

  // 上传头像到服务器
  uploadAvatar(tempFilePath, callback) {
    console.log('开始上传头像:', tempFilePath);
    
    wx.uploadFile({
      url: API_BASE + 'upload_avatar.php',
      filePath: tempFilePath,
      name: 'avatar',
      header: {
        'content-type': 'multipart/form-data'
      },
      success: (res) => {
        console.log('头像上传原始响应:', res);
        console.log('头像上传响应数据:', res.data);
        
        if (res.statusCode !== 200) {
          console.error('头像上传HTTP错误:', res.statusCode);
          callback(null);
          return;
        }
        
        try {
          const data = JSON.parse(res.data);
          if (data.code === 200 && data.data && data.data.url) {
            console.log('头像上传成功:', data.data.url);
            callback(data.data.url);
          } else {
            console.error('头像上传业务失败:', data.message || data);
            callback(null);
          }
        } catch (e) {
          console.error('解析上传响应失败:', e, '原始数据:', res.data);
          callback(null);
        }
      },
      fail: (err) => {
        console.error('头像上传网络错误:', err);
        callback(null);
      }
    });
  },

  // 执行登录请求
  doLogin(code, nickname, avatar) {
    // 调用登录API
    wx.request({
      url: API_BASE + 'login.php',
      method: 'POST',
      header: {
        'content-type': 'application/x-www-form-urlencoded'
      },
      data: {
        code: code,
        nickname: nickname,
        avatar: avatar,
        inviter_id: this.data.inviterId
      },
      success: (res) => {
        this.setData({ loading: false });
        
        if (res.data.code === 200) {
          const userInfo = res.data.data;
          
          // 保存用户信息到全局
          app.globalData.userInfo = userInfo;
          app.globalData.isLogin = true;
          app.globalData.points = userInfo.points;
          app.globalData.isVip = userInfo.is_vip;
          app.globalData.vipExpireDate = userInfo.vip_expire_date;
          
          // 保存到本地存储
          wx.setStorageSync('userInfo', userInfo);
          wx.setStorageSync('points', userInfo.points);
          wx.setStorageSync('isVip', userInfo.is_vip);
          wx.setStorageSync('vipExpireDate', userInfo.vip_expire_date);

          // 如果是新用户且有邀请人，显示提示
          if (userInfo.is_new && this.data.inviterId > 0) {
            wx.showModal({
              title: '注册成功',
              content: '欢迎使用！您的邀请人已获得奖励',
              showCancel: false,
              confirmColor: '#7B8CDE',
              success: () => {
                wx.switchTab({
                  url: '/pages/index/index'
                });
              }
            });
          } else {
            wx.showToast({
              title: userInfo.is_new ? '注册成功' : '欢迎回来',
              icon: 'success'
            });

            setTimeout(() => {
              wx.switchTab({
                url: '/pages/index/index'
              });
            }, 1500);
          }
        } else {
          wx.showToast({
            title: res.data.message || '登录失败',
            icon: 'none'
          });
        }
      },
      fail: () => {
        this.setData({ loading: false });
        wx.showToast({
          title: '网络请求失败',
          icon: 'none'
        });
      }
    });
  }
});
