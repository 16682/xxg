const app = getApp();

Page({
  data: {
    isVip: false,
    vipExpireDate: '',
    tasks: [],
    loading: true,
    showAddModal: false,
    showEditModal: false,
    editingTask: null,
    // 表单数据
    formAccount: '',
    formPassword: '',
    formSteps: '10000',
    formTime: '08:00',
    formStatus: true,
    // 时间选择器
    timeArray: [],
    timeIndex: 8 // 默认08:00
  },

  onLoad() {
    this.initTimeArray();
    this.checkVipStatus();
  },

  onShow() {
    this.checkVipStatus();
    if (this.data.isVip) {
      this.loadTasks();
    }
  },

  // 初始化时间选择器
  initTimeArray() {
    const times = [];
    for (let h = 0; h < 24; h++) {
      for (let m = 0; m < 60; m += 30) {
        const hour = h.toString().padStart(2, '0');
        const minute = m.toString().padStart(2, '0');
        times.push(`${hour}:${minute}`);
      }
    }
    this.setData({ timeArray: times });
  },

  // 检查VIP状态
  checkVipStatus() {
    const isVip = app.globalData.isVip;
    const vipExpireDate = app.globalData.vipExpireDate;
    
    this.setData({
      isVip: isVip,
      vipExpireDate: vipExpireDate ? vipExpireDate.split(' ')[0] : ''
    });

    if (!isVip) {
      this.setData({ loading: false });
    }
  },

  // 加载任务列表
  loadTasks() {
    const userInfo = app.globalData.userInfo;
    if (!userInfo || !userInfo.id) {
      this.setData({ loading: false });
      return;
    }

    wx.request({
      url: app.globalData.apiBase + 'auto_task.php?action=list',
      method: 'GET',
      data: {
        user_id: userInfo.id
      },
      success: (res) => {
        console.log('自动任务API响应:', res);
        
        if (res.data && res.data.code === 200) {
          this.setData({
            tasks: res.data.data || [],
            loading: false
          });
        } else {
          console.error('加载任务失败:', res.data);
          wx.showToast({
            title: res.data?.message || '加载失败',
            icon: 'none'
          });
          this.setData({ loading: false, tasks: [] });
        }
      },
      fail: (err) => {
        console.error('网络请求失败:', err);
        wx.showToast({
          title: '网络错误，请检查API是否已部署',
          icon: 'none'
        });
        this.setData({ loading: false, tasks: [] });
      }
    });
  },

  // 显示添加弹窗
  showAddTask() {
    this.setData({
      showAddModal: true,
      formAccount: '',
      formPassword: '',
      formSteps: '10000',
      formTime: '08:00',
      timeIndex: 16 // 08:00在数组中的索引
    });
  },

  // 隐藏添加弹窗
  hideAddModal() {
    this.setData({ showAddModal: false });
  },

  // 显示编辑弹窗
  editTask(e) {
    const task = e.currentTarget.dataset.task;
    const timeIndex = this.data.timeArray.indexOf(task.execute_time);
    
    this.setData({
      showEditModal: true,
      editingTask: task,
      formAccount: task.account,
      formPassword: '',
      formSteps: task.steps.toString(),
      formTime: task.execute_time,
      formStatus: task.status === 1,
      timeIndex: timeIndex >= 0 ? timeIndex : 16
    });
  },

  // 隐藏编辑弹窗
  hideEditModal() {
    this.setData({ 
      showEditModal: false,
      editingTask: null
    });
  },

  // 表单输入处理
  onAccountInput(e) {
    this.setData({ formAccount: e.detail.value });
  },

  onPasswordInput(e) {
    this.setData({ formPassword: e.detail.value });
  },

  onStepsInput(e) {
    this.setData({ formSteps: e.detail.value });
  },

  onTimeChange(e) {
    const index = e.detail.value;
    this.setData({
      timeIndex: index,
      formTime: this.data.timeArray[index]
    });
  },

  onStatusChange(e) {
    this.setData({ formStatus: e.detail.value });
  },

  // 快捷设置步数
  setQuickSteps(e) {
    const steps = e.currentTarget.dataset.steps;
    this.setData({ formSteps: steps.toString() });
  },

  // 添加任务
  submitAddTask() {
    const { formAccount, formPassword, formSteps, formTime } = this.data;
    
    if (!formAccount.trim()) {
      wx.showToast({ title: '请输入账号', icon: 'none' });
      return;
    }
    
    if (!formPassword) {
      wx.showToast({ title: '请输入密码', icon: 'none' });
      return;
    }
    
    const steps = parseInt(formSteps);
    if (isNaN(steps) || steps < 1000 || steps > 100000) {
      wx.showToast({ title: '步数范围1000-100000', icon: 'none' });
      return;
    }

    wx.showLoading({ title: '添加中...' });

    const userInfo = app.globalData.userInfo;
    wx.request({
      url: app.globalData.apiBase + 'auto_task.php?action=add',
      method: 'POST',
      header: {
        'content-type': 'application/x-www-form-urlencoded'
      },
      data: {
        user_id: userInfo.id,
        account: formAccount.trim(),
        password: formPassword,
        steps: steps,
        execute_time: formTime
      },
      success: (res) => {
        wx.hideLoading();
        console.log('添加任务响应:', res.data);
        if (res.data.code === 200) {
          wx.showToast({ title: '添加成功', icon: 'success' });
          this.hideAddModal();
          this.loadTasks();
        } else {
          wx.showToast({ title: res.data.message || '添加失败', icon: 'none' });
        }
      },
      fail: (err) => {
        wx.hideLoading();
        console.error('添加任务失败:', err);
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  },

  // 更新任务
  submitEditTask() {
    const { editingTask, formSteps, formTime, formStatus, formPassword } = this.data;
    
    const steps = parseInt(formSteps);
    if (isNaN(steps) || steps < 1000 || steps > 100000) {
      wx.showToast({ title: '步数范围1000-100000', icon: 'none' });
      return;
    }

    wx.showLoading({ title: '保存中...' });

    const userInfo = app.globalData.userInfo;
    const data = {
      user_id: userInfo.id,
      task_id: editingTask.id,
      steps: steps,
      execute_time: formTime,
      status: formStatus ? 1 : 0
    };
    
    // 如果输入了新密码，也更新密码
    if (formPassword) {
      data.password = formPassword;
    }

    wx.request({
      url: app.globalData.apiBase + 'auto_task.php?action=update',
      method: 'POST',
      header: {
        'content-type': 'application/x-www-form-urlencoded'
      },
      data: data,
      success: (res) => {
        wx.hideLoading();
        if (res.data.code === 200) {
          wx.showToast({ title: '保存成功', icon: 'success' });
          this.hideEditModal();
          this.loadTasks();
        } else {
          wx.showToast({ title: res.data.message || '保存失败', icon: 'none' });
        }
      },
      fail: () => {
        wx.hideLoading();
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  },

  // 删除任务
  deleteTask(e) {
    const task = e.currentTarget.dataset.task;
    
    wx.showModal({
      title: '确认删除',
      content: `确定要删除账号 ${task.account} 的自动任务吗？`,
      confirmColor: '#ff4d4f',
      success: (res) => {
        if (res.confirm) {
          wx.showLoading({ title: '删除中...' });
          
          const userInfo = app.globalData.userInfo;
          wx.request({
            url: app.globalData.apiBase + 'auto_task.php?action=delete',
            method: 'POST',
            header: {
              'content-type': 'application/x-www-form-urlencoded'
            },
            data: {
              user_id: userInfo.id,
              task_id: task.id
            },
            success: (res) => {
              wx.hideLoading();
              if (res.data.code === 200) {
                wx.showToast({ title: '删除成功', icon: 'success' });
                this.loadTasks();
              } else {
                wx.showToast({ title: res.data.message || '删除失败', icon: 'none' });
              }
            },
            fail: () => {
              wx.hideLoading();
              wx.showToast({ title: '网络错误', icon: 'none' });
            }
          });
        }
      }
    });
  },

  // 切换任务状态
  toggleTaskStatus(e) {
    const task = e.currentTarget.dataset.task;
    const newStatus = task.status === 1 ? 0 : 1;
    
    wx.showLoading({ title: '更新中...' });
    
    const userInfo = app.globalData.userInfo;
    wx.request({
      url: app.globalData.apiBase + 'auto_task.php?action=update',
      method: 'POST',
      header: {
        'content-type': 'application/x-www-form-urlencoded'
      },
      data: {
        user_id: userInfo.id,
        task_id: task.id,
        steps: task.steps,
        execute_time: task.execute_time,
        status: newStatus
      },
      success: (res) => {
        wx.hideLoading();
        if (res.data.code === 200) {
          wx.showToast({ 
            title: newStatus ? '已启用' : '已暂停', 
            icon: 'success' 
          });
          this.loadTasks();
        } else {
          wx.showToast({ title: res.data.message || '更新失败', icon: 'none' });
        }
      },
      fail: () => {
        wx.hideLoading();
        wx.showToast({ title: '网络错误', icon: 'none' });
      }
    });
  },

  // 跳转到VIP页面
  goToVip() {
    wx.navigateTo({
      url: '/pages/vip/vip'
    });
  },

  // 刷新列表
  onRefresh() {
    this.setData({ loading: true });
    this.loadTasks();
  }
});
