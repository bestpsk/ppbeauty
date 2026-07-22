import { requestClient } from '#/api/request';

const baseUrl = '/cashier/open-card';

export const OpenCardService = {
  /**
   * 开卡下单(创建收银订单 + 开会员卡)
   * @param data 开卡订单数据(含 items/performances/person_counts)
   */
  create(data: Record<string, any>): Promise<any> {
    return requestClient.post(baseUrl, data);
  },

  /**
   * 获取开卡可用卡种(含 items 关联)
   */
  getCardOptions(): Promise<any> {
    return requestClient.get(`${baseUrl}/card-options`);
  },
};
