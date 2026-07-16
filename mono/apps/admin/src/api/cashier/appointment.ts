import { requestClient } from '#/api/request';

const baseUrl = '/cashier/appointment';

export const AppointmentService = {
  // ===== 预约 CRUD =====

  // 预约列表
  list(params?: Record<string, any>): Promise<any> {
    return requestClient.get(baseUrl, { params });
  },

  // 预约详情
  detail(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/${id}`);
  },

  // 创建预约
  create(data: Record<string, any>): Promise<any> {
    return requestClient.post(baseUrl, data);
  },

  // 更新预约
  update(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}`, data);
  },

  // 删除预约
  remove(id: string): Promise<any> {
    return requestClient.delete(`${baseUrl}/${id}`);
  },

  // 更新预约状态
  updateStatus(id: string, status: string): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}/status`, { status });
  },

  // 检查员工可用性
  checkAvailability(params: {
    employeeIds: string[];
    appointmentDate: string;
    startTime: string;
    endTime: string;
  }): Promise<any> {
    return requestClient.get(`${baseUrl}/check-availability`, { params });
  },

  // ===== 辅助数据 =====

  // 员工列表（含预约配置）
  employees(storeId?: string): Promise<any> {
    const params: Record<string, any> = {};
    if (storeId) params.store_id = storeId;
    return requestClient.get(`${baseUrl}/employees`, { params });
  },

  // 房间列表（含配置）
  rooms(storeId?: string): Promise<any> {
    const params: Record<string, any> = {};
    if (storeId) params.store_id = storeId;
    return requestClient.get(`${baseUrl}/rooms`, { params });
  },

  // 顾客列表
  customers(keyword?: string, storeId?: string): Promise<any> {
    const params: Record<string, any> = {};
    if (keyword) params.keyword = keyword;
    if (storeId) params.store_id = storeId;
    return requestClient.get(`${baseUrl}/customers`, { params });
  },

  // 项目列表
  projects(storeId?: string): Promise<any> {
    const params: Record<string, any> = {};
    if (storeId) params.store_id = storeId;
    return requestClient.get(`${baseUrl}/projects`, { params });
  },

  // 顾客卡项
  customerCards(customerId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/customer-cards/${customerId}`);
  },

  // ===== 员工配置 =====

  // 获取员工预约配置
  getEmployeeConfig(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/employee-config/${id}`);
  },

  // 更新员工预约配置
  updateEmployeeConfig(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/employee-config/${id}`, data);
  },

  // 批量更新员工预约配置
  batchUpdateEmployeeConfig(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/batch-employee-config`, data);
  },

  // ===== 房间配置 =====

  // 获取房间预约配置
  getRoomConfig(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/room-config/${id}`);
  },

  // 更新房间预约配置
  updateRoomConfig(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/room-config/${id}`, data);
  },

  // 批量更新房间预约配置
  batchUpdateRoomConfig(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/batch-room-config`, data);
  },

  // ===== 房间 CRUD =====

  // 创建房间
  createRoom(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/rooms`, data);
  },

  // 更新房间
  updateRoom(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/rooms/${id}`, data);
  },

  // 删除房间
  deleteRoom(id: string): Promise<any> {
    return requestClient.delete(`${baseUrl}/rooms/${id}`);
  },

  // ===== 操作日志 =====

  // 预约操作日志
  logs(params?: Record<string, any>): Promise<any> {
    return requestClient.get(`${baseUrl}/logs`, { params });
  },
};
