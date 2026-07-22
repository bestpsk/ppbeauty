import type { CustomerRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/member/customer';

export const CustomerService = {
  ...BaseService<CustomerRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<any> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },

  /**
   * 获取顾客详情（含 profile、标签、等级、家属等关联）
   */
  getDetail(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/${id}`);
  },

  /**
   * 获取顾客消费记录汇总（总消费金额、消费次数、平均消费）
   */
  getConsumptionSummary(id: string): Promise<{
    total_amount: number;
    total_count: number;
    avg_amount: number;
  }> {
    return requestClient.get(`${baseUrl}/${id}/consumption-summary`);
  },

  /**
   * 获取近期消费顾客列表（用于收银台顾客搜索默认选项）
   * 按近30天消费频次降序，无近期消费则按 total_consume_times 降序
   * @param limit 返回条数
   * @param crossStore 是否跨店消费（true=查询租户下所有门店顾客）
   */
  getRecentCustomers(limit = 20, crossStore = false): Promise<any> {
    return requestClient.get(`${baseUrl}/recent`, {
      params: { limit, cross_store: crossStore ? 1 : 0 },
    });
  },
};
