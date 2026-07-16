import type {
  CashierOrderRow,
  CashierPendingOrderRow,
  CashierServiceRecordRow,
} from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/cashier/order';
const serviceRecordUrl = `${baseUrl}/service-record`;

export const CashierOrderService = {
  ...BaseService<CashierOrderRow>({ baseUrl }),

  // 审核订单
  audit(id: string): Promise<any> {
    return requestClient.put(`${baseUrl}/audit/${id}`);
  },

  // 取消订单（作废）
  cancel(id: string): Promise<any> {
    return requestClient.put(`${baseUrl}/cancel/${id}`);
  },

  // 完整改单（含 items/performances/person_counts）
  updateOrder(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}`, data);
  },

  // 保存挂单
  savePendingOrder(data: Partial<CashierPendingOrderRow>): Promise<any> {
    return requestClient.post(`${baseUrl}/pending`, data);
  },

  // 获取挂单
  getPendingOrder(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/pending/${id}`);
  },

  // 删除挂单
  deletePendingOrder(id: string): Promise<any> {
    return requestClient.delete(`${baseUrl}/pending/${id}`);
  },

  // 挂单列表（storeId 为空时按租户隔离返回全部）
  getPendingList(storeId?: string): Promise<any> {
    const params: Record<string, any> = {};
    if (storeId) params.store_id = storeId;
    return requestClient.get(`${baseUrl}/pending-list`, { params });
  },

  // 按顾客查询挂单
  getPendingByCustomer(customerId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/pending-by-customer/${customerId}`);
  },

  // ===== 服务记录 =====

  // 服务记录列表（支持按进度/门店/部门/顾客筛选）
  getServiceRecordList(params: {
    store_id?: string;
    department_id?: string;
    customer_id?: string;
    service_progress?: string;
  }): Promise<any> {
    return requestClient.get(serviceRecordUrl, { params });
  },

  // 创建服务记录（选顾客开 Tab 时调用）
  createServiceRecord(
    data: Partial<CashierServiceRecordRow>,
  ): Promise<any> {
    return requestClient.post(serviceRecordUrl, data);
  },

  // 更新服务记录
  updateServiceRecord(
    id: string,
    data: Partial<CashierServiceRecordRow>,
  ): Promise<any> {
    return requestClient.put(`${serviceRecordUrl}/${id}`, data);
  },

  // 服务记录签到
  checkinServiceRecord(id: string): Promise<any> {
    return requestClient.put(`${serviceRecordUrl}/${id}/checkin`);
  },

  // 更新服务进度
  updateServiceProgress(id: string, progress: string): Promise<any> {
    return requestClient.put(`${serviceRecordUrl}/${id}/progress`, {
      service_progress: progress,
    });
  },

  // 删除服务记录
  deleteServiceRecord(id: string): Promise<any> {
    return requestClient.delete(`${serviceRecordUrl}/${id}`);
  },
};
