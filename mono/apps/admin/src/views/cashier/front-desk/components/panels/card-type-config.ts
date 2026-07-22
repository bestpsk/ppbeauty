import { Clock, Package, Stethoscope, Wallet } from 'lucide-vue-next';

/**
 * 卡类型统一配置（共享单一数据源）
 *
 * 颜色映射与既有 open-card-panel.vue / card-consume-panel.vue 保持一致：
 *   1=充值卡 → success(绿)   #67c23a
 *   2=疗程卡 → warning(橙)   #e6a23c
 *   3=套餐卡 → primary(蓝)   #409eff
 *   4=时效卡 → info(灰)      #909399
 *
 * 图标采用语义化选择：
 *   1=充值卡 → Wallet（钱包）
 *   2=疗程卡 → Stethoscope（听诊器）
 *   3=套餐卡 → Package（包裹）
 *   4=时效卡 → Clock（时钟）
 */
export const CARD_TYPE_MAP: Record<
  number,
  {
    label: string;
    icon: any;
    color: string;
    tagType: 'primary' | 'success' | 'warning' | 'info' | 'danger';
  }
> = {
  1: { label: '充值卡', icon: Wallet, color: '#67c23a', tagType: 'success' },
  2: { label: '疗程卡', icon: Stethoscope, color: '#e6a23c', tagType: 'warning' },
  3: { label: '套餐卡', icon: Package, color: '#409eff', tagType: 'primary' },
  4: { label: '时效卡', icon: Clock, color: '#909399', tagType: 'info' },
};

/** 获取卡类型标签文本 */
export const getCardTypeLabel = (t: number): string =>
  CARD_TYPE_MAP[t]?.label || '未知';

/** 获取卡类型 ElTag 的 type 属性 */
export const getCardTypeTag = (
  t: number,
): 'primary' | 'success' | 'warning' | 'info' | 'danger' =>
  CARD_TYPE_MAP[t]?.tagType || 'info';

/** 获取卡类型图标组件 */
export const getCardTypeIcon = (t: number): any => CARD_TYPE_MAP[t]?.icon || Wallet;

/** 获取卡类型主题色（用于 :style color 绑定） */
export const getCardTypeColor = (t: number): string =>
  CARD_TYPE_MAP[t]?.color || '#909399';