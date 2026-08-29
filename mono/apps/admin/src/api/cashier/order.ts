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

  // 反审核订单
  unaudit(id: string): Promise<any> {
    return requestClient.put(`${baseUrl}/unaudit/${id}`);
  },

  // 取消订单（作废）
  cancel(id: string): Promise<any> {
    return requestClient.put(`${baseUrl}/cancel/${id}`);
  },

  // 完整改单（含 items/performances/person_counts）
  updateOrder(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}`, data);
  },

  // 卡项消耗下单
  createCardConsumeOrder(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/card-consume`, data);
  },

  // 卡项消耗改单
  updateCardConsumeOrder(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/card-consume/${id}`, data);
  },

  // 获取顾客可用会员卡
  getCustomerCards(customerId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/customer-cards/${customerId}`);
  },

  // 充值划卡下单
  createRechargeOrder(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/recharge`, data);
  },

  // 充值划卡改单
  updateRechargeOrder(id: string, data: Record<string, any>): Promise<any> {
    return requestClient.put(`${baseUrl}/recharge/${id}`, data);
  },

  // 获取顾客可充值的充值卡列表（仅充值卡类型）
  getCustomerRechargeCards(customerId: string): Promise<any> {
    return requestClient.get(
      `${baseUrl}/customer-recharge-cards/${customerId}`,
    );
  },

  // ===== 划卡消费（充值卡余额购买新卡） =====

  // 划卡下单（事务性：创建订单+开新卡+从充值卡余额扣款）
  createRechargeSwipeOrder(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/recharge-swipe`, data);
  },

  // 划卡可购买的卡种列表（仅疗程/套餐/时效卡）
  getCardOptionsForSwipe(): Promise<any> {
    return requestClient.get(`${baseUrl}/recharge-swipe/card-options`);
  },

  // 获取顾客可用的支付充值卡列表（仅充值卡类型，用于划卡支付）
  getCustomerRechargeCardsForSwipe(customerId: string): Promise<any> {
    return requestClient.get(
      `${baseUrl}/recharge-swipe/customer-cards/${customerId}`,
    );
  },

  // ===== 转卡升级 =====

  // 批量折算预览（选卡后实时计算旧卡剩余价值）
  cardUpgradeCalc(cardIds: string[]): Promise<any> {
    return requestClient.post(`${baseUrl}/card-upgrade/calc`, {
      card_ids: cardIds,
    });
  },

  // 转卡升级下单（事务性：创建订单+开新卡+作废旧卡）
  createCardUpgradeOrder(data: Record<string, any>): Promise<any> {
    return requestClient.post(`${baseUrl}/card-upgrade`, data);
  },

  // 转卡升级可购新卡种列表（4 类卡种全支持）
  getCardOptionsForUpgrade(): Promise<any> {
    return requestClient.get(`${baseUrl}/card-upgrade/card-options`);
  },

  // 顾客可转旧卡列表（status=2 的主卡）
  getCustomerOldCardsForUpgrade(customerId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/card-upgrade/old-cards/${customerId}`);
  },

  // 获取顾客卡余详情（按卡类型分组：充值卡/疗程卡/套餐卡/时效卡）
  getCustomerCardBalance(customerId: string): Promise<any> {
    return requestClient.get(`/member/customer-card/balance/${customerId}`);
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
