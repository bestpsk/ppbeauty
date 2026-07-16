import { requestClient } from '#/api/request';

const baseUrl = '/system/print-setting';

export const PrintSettingService = {
  /**
   * 获取指定消费场景的打印设置
   */
  getByConsumeType(consumeType: string) {
    return requestClient.get(`${baseUrl}/type/${consumeType}`);
  },

  /**
   * 更新指定消费场景的打印设置
   */
  updateByConsumeType(
    consumeType: string,
    data: { settings: Record<string, number>; welcome_msg_content?: string },
  ) {
    return requestClient.put(`${baseUrl}/type/${consumeType}`, data);
  },

  /**
   * 初始化默认打印设置
   */
  init(consumeType?: string) {
    return requestClient.post(`${baseUrl}/init`, {
      consume_type: consumeType,
    });
  },

  /**
   * 获取已启用的打印字段（供收银面板调用）
   */
  getEnabledKeys(consumeType: string) {
    return requestClient.get(`${baseUrl}/enabled-keys`, {
      params: { consume_type: consumeType },
    });
  },
};
