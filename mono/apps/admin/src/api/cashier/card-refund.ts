import { requestClient } from '#/api/request';

const baseUrl = '/cashier/card-refund';

export const CardRefundService = {
  /**
   * 获取顾客可退卡列表（仅正常状态主卡）
   */
  getRefundableCards(customerId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/cards`, {
      params: { customer_id: customerId },
    });
  },

  /**
   * 查询顾客历史消费订单（退单数据源：退卡/退项目/退产品）
   * @param customerId 顾客ID
   * @param refundType 退单类型 card/project/product
   */
  getHistoryOrders(customerId: string, refundType: string): Promise<any> {
    return requestClient.get(`${baseUrl}/history-orders`, {
      params: { customer_id: customerId, refund_type: refundType },
    });
  },

  /**
   * 查询卡历史消费记录（退卡核算辅助）
   * @param cardId 卡ID
   */
  getCardConsumeHistory(cardId: string): Promise<any> {
    return requestClient.get(`${baseUrl}/card-consume-history`, {
      params: { card_id: cardId },
    });
  },

  /**
   * 批量核算退单金额（退卡+退项目+退产品混合）
   * @param items 退单明细数组
   */
  calcRefund(items: any[]): Promise<any> {
    return requestClient.post(`${baseUrl}/calc-refund`, { items });
  },

  /**
   * 批量退卡核算预览（多卡）
   */
  calc(cardIds: string[]): Promise<any> {
    return requestClient.post(`${baseUrl}/calc`, { card_ids: cardIds });
  },

  /**
   * 创建退款单（退卡冻结卡，退项目/退产品不冻结，待财务审核）
   */
  create(data: Record<string, any>): Promise<any> {
    return requestClient.post(baseUrl, data);
  },

  /**
   * 退款单详情
   */
  detail(id: string): Promise<any> {
    return requestClient.get(`${baseUrl}/${id}`);
  },

  /**
   * 财务审核通过（执行退单 + 生成负业绩单）
   */
  audit(id: string, data: Record<string, any> = {}): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}/audit`, data);
  },

  /**
   * 财务审核驳回（退卡解冻卡）
   */
  reject(id: string, reason: string): Promise<any> {
    return requestClient.put(`${baseUrl}/${id}/reject`, { reason });
  },
};
