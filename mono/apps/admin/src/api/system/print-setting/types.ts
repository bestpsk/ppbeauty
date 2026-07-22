/**
 * 打印字段定义项
 */
export interface PrintSettingItem {
  key: string;
  label: string;
  group: string;
  types: string[];
}

/**
 * 消费场景类型
 */
export type ConsumeType =
  | 'cash'
  | 'open_card'
  | 'recharge'
  | 'card_consume'
  | 'repay';

/**
 * 消费场景标签映射
 */
export const CONSUME_TYPE_LABELS: Record<string, string> = {
  cash: '付款消费',
  open_card: '开卡',
  recharge: '充值划卡',
  card_consume: '卡项消耗',
  repay: '还款',
};

/**
 * 字段分组标签映射
 */
export const GROUP_LABELS: Record<string, string> = {
  basic: '基本信息',
  product: '项目信息',
  amount: '金额信息',
  card: '卡项信息',
  store: '门店信息',
  other: '其他信息',
};

/**
 * 获取指定场景的打印设置响应
 */
export interface PrintSettingResponse {
  settings: Record<string, number>;
  consumeType: string;
  settingKeys: PrintSettingItem[];
  welcomeMsgContent: string;
}

/**
 * 获取已启用字段响应
 */
export interface EnabledKeysResponse {
  enabledKeys: string[];
  welcomeMsgContent: string;
}
