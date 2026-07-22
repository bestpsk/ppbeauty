<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElButton,
  ElCheckbox,
  ElDialog,
  ElEmpty,
  ElInputNumber,
  ElMessage,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';

import {
  CreditCard,
  History,
  Package,
  ShoppingBag,
  Wallet,
} from 'lucide-vue-next';

import { CardRefundService } from '#/api/cashier/card-refund';

// ===== Props & Emits =====
const props = defineProps<{
  modelValue: boolean;
  customerId: string;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void;
  (e: 'selected', items: any[]): void;
}>();

const visible = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
});

// ===== Tab 状态 =====
const activeTab = ref<'card' | 'product' | 'project'>('card');

// ===== 数据 =====
const loading = ref(false);
// 三个 Tab 各自的订单列表
const cardOrders = ref<any[]>([]);
const projectOrders = ref<any[]>([]);
const productOrders = ref<any[]>([]);

// 选中状态: 按明细ID记录
// 退卡: { [orderItemId]: { checked, deduction } }
// 退项目/退产品: { [orderItemId]: { checked, refundQty } }
const cardSelection = ref<Record<string, { checked: boolean; deduction: { fee: number; penalty: number; card_cost: number } }>>({});
const projectSelection = ref<Record<string, { checked: boolean; refundQty: number }>>({});
const productSelection = ref<Record<string, { checked: boolean; refundQty: number }>>({});

// 卡历史消费记录缓存: { [cardId]: { loading, data, expanded } }
const cardHistoryCache = ref<Record<string, { loading: boolean; data: any[]; expanded: boolean }>>({});
// 订单付款记录展开状态
const paymentExpanded = ref<Record<string, boolean>>({});

// ===== 卡类型映射 =====
const CARD_TYPE_MAP: Record<number, { label: string; tagType: string }> = {
  1: { label: '充值卡', tagType: 'success' },
  2: { label: '疗程卡', tagType: 'warning' },
  3: { label: '套餐卡', tagType: 'primary' },
  4: { label: '时效卡', tagType: 'info' },
};
const getCardTypeLabel = (t: number) => CARD_TYPE_MAP[t]?.label || '未知';
const getCardTypeTag = (t: number) => CARD_TYPE_MAP[t]?.tagType || 'info';

// ===== 工具函数 =====
const formatMoney = (n: any): string => {
  const num = typeof n === 'string' ? Number.parseFloat(n) : (n ?? 0);
  if (Number.isNaN(num as number)) return '0.00';
  return Number(num).toFixed(2);
};

const formatDate = (ts: any): string => {
  if (!ts) return '-';
  const t = Number(ts);
  if (!t || t <= 0) return '-';
  return new Date(t * 1000).toLocaleString('zh-CN', { hour12: false });
};

const paymentMethodText = (method: string): string => {
  const map: Record<string, string> = {
    cash: '现金',
    wechat: '微信',
    alipay: '支付宝',
    bank: '银行',
    combined: '组合',
    card: '卡消费',
  };
  return map[method] || method || '-';
};

const changeTypeText = (type: string): string => {
  const map: Record<string, string> = {
    OPEN_CARD: '开卡',
    RECHARGE: '充值',
    CONSUME: '消费',
    REFUND: '退卡',
  };
  return map[type] || type || '-';
};

// ===== 加载数据 =====
const loadData = async (tab: string) => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await CardRefundService.getHistoryOrders(props.customerId, tab);
    const data = res?.data ?? res ?? [];
    if (tab === 'card') {
      cardOrders.value = data;
      // 初始化选中状态
      data.forEach((order: any) => {
        order.items?.forEach((item: any) => {
          if (!cardSelection.value[item.item_id]) {
            cardSelection.value[item.item_id] = {
              checked: false,
              deduction: { fee: 0, penalty: 0, card_cost: 0 },
            };
          }
        });
      });
    } else if (tab === 'project') {
      projectOrders.value = data;
      data.forEach((order: any) => {
        order.items?.forEach((item: any) => {
          if (!projectSelection.value[item.item_id]) {
            projectSelection.value[item.item_id] = {
              checked: false,
              refundQty: item.refundable_quantity,
            };
          }
        });
      });
    } else if (tab === 'product') {
      productOrders.value = data;
      data.forEach((order: any) => {
        order.items?.forEach((item: any) => {
          if (!productSelection.value[item.item_id]) {
            productSelection.value[item.item_id] = {
              checked: false,
              refundQty: item.refundable_quantity,
            };
          }
        });
      });
    }
  } catch (e: any) {
    console.error('加载历史订单失败', e);
    ElMessage.error(e?.message || '加载历史订单失败');
  } finally {
    loading.value = false;
  }
};

const handleTabChange = (tab: string) => {
  // 首次切到某 Tab 时加载数据
  if (tab === 'card' && cardOrders.value.length === 0) {
    loadData('card');
  } else if (tab === 'project' && projectOrders.value.length === 0) {
    loadData('project');
  } else if (tab === 'product' && productOrders.value.length === 0) {
    loadData('product');
  }
};

// ===== 卡历史消费记录 =====
const toggleCardHistory = async (cardId: string) => {
  if (!cardId) return;
  if (!cardHistoryCache.value[cardId]) {
    cardHistoryCache.value[cardId] = { loading: false, data: [], expanded: false };
  }
  const cache = cardHistoryCache.value[cardId];
  cache.expanded = !cache.expanded;
  if (cache.expanded && cache.data.length === 0) {
    cache.loading = true;
    try {
      const res = await CardRefundService.getCardConsumeHistory(cardId);
      cache.data = res?.data ?? res ?? [];
    } catch (e: any) {
      console.error('加载卡历史消费失败', e);
      ElMessage.error(e?.message || '加载卡历史消费失败');
    } finally {
      cache.loading = false;
    }
  }
};

// ===== 付款记录展开 =====
const togglePayment = (orderId: string) => {
  paymentExpanded.value[orderId] = !paymentExpanded.value[orderId];
};

// ===== 选中数量统计 =====
const selectedCount = computed(() => {
  let count = 0;
  Object.values(cardSelection.value).forEach((s) => s.checked && count++);
  Object.values(projectSelection.value).forEach((s) => s.checked && count++);
  Object.values(productSelection.value).forEach((s) => s.checked && count++);
  return count;
});

// ===== 确认选择 =====
const handleConfirm = () => {
  const items: any[] = [];

  // 退卡
  Object.entries(cardSelection.value).forEach(([orderItemId, sel]) => {
    if (sel.checked) {
      // 从订单列表中找到对应的卡信息
      let cardInfo: any = null;
      for (const order of cardOrders.value) {
        const found = order.items?.find((i: any) => i.item_id === orderItemId);
        if (found) {
          cardInfo = { ...found, order_no: order.order_no, order_id: order.order_id };
          break;
        }
      }
      if (cardInfo) {
        items.push({
          type: 'card',
          card_id: cardInfo.card_id || cardInfo.item_ref_id,
          order_item_id: orderItemId,
          card_no: cardInfo.card_no,
          card_name: cardInfo.item_name,
          card_type: cardInfo.card_type,
          deduction: {
            fee: Number(sel.deduction.fee || 0),
            penalty: Number(sel.deduction.penalty || 0),
            card_cost: Number(sel.deduction.card_cost || 0),
          },
          original_order_id: cardInfo.order_id,
          original_order_no: cardInfo.order_no,
        });
      }
    }
  });

  // 退项目
  Object.entries(projectSelection.value).forEach(([orderItemId, sel]) => {
    if (sel.checked) {
      let itemInfo: any = null;
      for (const order of projectOrders.value) {
        const found = order.items?.find((i: any) => i.item_id === orderItemId);
        if (found) {
          itemInfo = { ...found, order_no: order.order_no, order_id: order.order_id };
          break;
        }
      }
      if (itemInfo) {
        items.push({
          type: 'project',
          order_item_id: orderItemId,
          item_name: itemInfo.item_name,
          unit_price: itemInfo.unit_price,
          refund_quantity: Number(sel.refundQty || 0),
          original_order_id: itemInfo.order_id,
          original_order_no: itemInfo.order_no,
        });
      }
    }
  });

  // 退产品
  Object.entries(productSelection.value).forEach(([orderItemId, sel]) => {
    if (sel.checked) {
      let itemInfo: any = null;
      for (const order of productOrders.value) {
        const found = order.items?.find((i: any) => i.item_id === orderItemId);
        if (found) {
          itemInfo = { ...found, order_no: order.order_no, order_id: order.order_id };
          break;
        }
      }
      if (itemInfo) {
        items.push({
          type: 'product',
          order_item_id: orderItemId,
          item_name: itemInfo.item_name,
          unit_price: itemInfo.unit_price,
          refund_quantity: Number(sel.refundQty || 0),
          original_order_id: itemInfo.order_id,
          original_order_no: itemInfo.order_no,
        });
      }
    }
  });

  if (items.length === 0) {
    ElMessage.warning('请选择要退的内容');
    return;
  }

  emit('selected', items);
  visible.value = false;
};

// ===== 弹窗打开时加载 =====
watch(visible, (v) => {
  if (v) {
    if (cardOrders.value.length === 0) {
      loadData('card');
    }
  } else {
    // 关闭时不重置数据，保留已加载内容（避免重复请求）
  }
});
</script>

<template>
  <ElDialog
    v-model="visible"
    append-to-body
    title="选择退单"
    top="5vh"
    width="900px"
    :close-on-click-modal="false"
  >
    <div v-loading="loading" class="refund-selector">
      <ElTabs v-model="activeTab" @change="handleTabChange">
        <!-- 退卡 Tab -->
        <ElTabPane name="card">
          <template #label>
            <span class="tab-label">
              <CreditCard :size="14" />
              退卡
            </span>
          </template>

          <ElEmpty
            v-if="cardOrders.length === 0 && !loading"
            description="暂无可退卡项"
            :image-size="60"
          />

          <div v-else class="order-list">
            <div
              v-for="order in cardOrders"
              :key="order.order_id"
              class="order-block"
            >
              <!-- 订单头部 -->
              <div class="order-header">
                <span class="order-no">{{ order.order_no }}</span>
                <ElTag size="small" type="info">
                  {{ paymentMethodText(order.payment_method) }}
                </ElTag>
                <span class="order-amount">¥{{ formatMoney(order.paid_amount) }}</span>
                <span class="order-date">{{ order.order_date }}</span>
                <ElButton
                  link
                  type="primary"
                  size="small"
                  @click="togglePayment(order.order_id)"
                >
                  <Wallet :size="13" style="margin-right: 2px" />
                  付款记录
                </ElButton>
              </div>

              <!-- 付款记录展开 -->
              <div v-if="paymentExpanded[order.order_id]" class="payment-detail">
                <div class="payment-row">
                  <span>付款方式：</span>
                  <span>{{ paymentMethodText(order.payment_method) }}</span>
                </div>
                <div class="payment-row">
                  <span>订单金额：</span>
                  <span>¥{{ formatMoney(order.total_amount) }}</span>
                </div>
                <div class="payment-row">
                  <span>实付金额：</span>
                  <span>¥{{ formatMoney(order.paid_amount) }}</span>
                </div>
                <pre v-if="order.payment_info" class="payment-info-json">{{ JSON.stringify(order.payment_info, null, 2) }}</pre>
              </div>

              <!-- 卡项列表 -->
              <div
                v-for="item in order.items"
                :key="item.item_id"
                class="card-item-row"
              >
                <ElCheckbox
                  v-if="cardSelection[item.item_id]"
                  :model-value="cardSelection[item.item_id]?.checked ?? false"
                  @update:model-value="(val: any) => { const s = cardSelection[item.item_id]; if (s) s.checked = !!val }"
                >
                  <div class="card-item-info">
                    <div class="card-item-main">
                      <span class="item-name">{{ item.item_name }}</span>
                      <ElTag :type="(getCardTypeTag(item.card_type) as any)" size="small">
                        {{ getCardTypeLabel(item.card_type) }}
                      </ElTag>
                      <span v-if="item.card_no" class="card-no">{{ item.card_no }}</span>
                    </div>
                    <div class="card-item-meta">
                      <span v-if="item.card_type === 1">
                        本金 ¥{{ formatMoney(item.extra_data?.before_balance ?? 0) }}
                        赠金 ¥{{ formatMoney(item.extra_data?.before_bonus ?? 0) }}
                      </span>
                      <span v-else-if="item.card_type === 2">
                        疗程卡
                      </span>
                      <span v-else-if="item.card_type === 4">
                        时效卡
                      </span>
                    </div>
                  </div>
                </ElCheckbox>

                <!-- 历史消费按钮 -->
                <div class="card-actions">
                  <ElButton
                    v-if="item.card_id"
                    link
                    type="primary"
                    size="small"
                    @click="toggleCardHistory(String(item.card_id))"
                  >
                    <History :size="13" style="margin-right: 2px" />
                    历史消费
                  </ElButton>
                </div>

                <!-- 历史消费展开 -->
                <div
                  v-if="item.card_id && cardHistoryCache[String(item.card_id)]?.expanded"
                  class="card-history"
                >
                  <div v-if="cardHistoryCache[String(item.card_id)]?.loading" class="history-loading">
                    加载中...
                  </div>
                  <ElEmpty
                    v-else-if="cardHistoryCache[String(item.card_id)]?.data.length === 0"
                    description="无消费记录"
                    :image-size="40"
                  />
                  <table v-else class="history-table">
                    <thead>
                      <tr>
                        <th>时间</th>
                        <th>类型</th>
                        <th>金额</th>
                        <th>赠金变动</th>
                        <th>变动后余额</th>
                        <th>备注</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="log in cardHistoryCache[String(item.card_id)]?.data"
                        :key="log.id"
                      >
                        <td>{{ formatDate(log.created_at) }}</td>
                        <td>
                          <ElTag size="small">{{ changeTypeText(log.change_type) }}</ElTag>
                        </td>
                        <td>¥{{ formatMoney(log.amount) }}</td>
                        <td>{{ log.times_change ? `${log.times_change}次` : '¥' + formatMoney(log.bonus_amount) }}</td>
                        <td>¥{{ formatMoney(log.after_balance) }}</td>
                        <td>{{ log.remark || '-' }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </ElTabPane>

        <!-- 退项目 Tab -->
        <ElTabPane name="project">
          <template #label>
            <span class="tab-label">
              <ShoppingBag :size="14" />
              退项目
            </span>
          </template>

          <ElEmpty
            v-if="projectOrders.length === 0 && !loading"
            description="暂无可退项目"
            :image-size="60"
          />

          <div v-else class="order-list">
            <div
              v-for="order in projectOrders"
              :key="order.order_id"
              class="order-block"
            >
              <div class="order-header">
                <span class="order-no">{{ order.order_no }}</span>
                <ElTag size="small" type="info">
                  {{ paymentMethodText(order.payment_method) }}
                </ElTag>
                <span class="order-amount">¥{{ formatMoney(order.paid_amount) }}</span>
                <span class="order-date">{{ order.order_date }}</span>
              </div>

              <div
                v-for="item in order.items"
                :key="item.item_id"
                class="item-row"
              >
                <ElCheckbox
                  v-if="projectSelection[item.item_id]"
                  :model-value="projectSelection[item.item_id]?.checked ?? false"
                  @update:model-value="(val: any) => { const s = projectSelection[item.item_id]; if (s) s.checked = !!val }"
                >
                  <span class="item-name">{{ item.item_name }}</span>
                  <span class="item-meta">数量 {{ item.quantity }}</span>
                  <span class="item-meta">已退 {{ item.refund_quantity }}</span>
                  <span class="item-meta">单价 ¥{{ formatMoney(item.unit_price) }}</span>
                </ElCheckbox>

                <div
                  v-if="projectSelection[item.item_id]?.checked"
                  class="refund-qty-input"
                >
                  <span class="qty-label">退数量：</span>
                  <ElInputNumber
                    :model-value="projectSelection[item.item_id]?.refundQty ?? 1"
                    :min="1"
                    :max="item.refundable_quantity"
                    :precision="2"
                    :step="1"
                    size="small"
                    style="width: 120px"
                    @update:model-value="(val: any) => { const s = projectSelection[item.item_id]; if (s) s.refundQty = Number(val) }"
                  />
                  <span class="qty-max">/ 可退 {{ item.refundable_quantity }}</span>
                </div>
              </div>
            </div>
          </div>
        </ElTabPane>

        <!-- 退产品 Tab -->
        <ElTabPane name="product">
          <template #label>
            <span class="tab-label">
              <Package :size="14" />
              退产品
            </span>
          </template>

          <ElEmpty
            v-if="productOrders.length === 0 && !loading"
            description="暂无可退产品"
            :image-size="60"
          />

          <div v-else class="order-list">
            <div
              v-for="order in productOrders"
              :key="order.order_id"
              class="order-block"
            >
              <div class="order-header">
                <span class="order-no">{{ order.order_no }}</span>
                <ElTag size="small" type="info">
                  {{ paymentMethodText(order.payment_method) }}
                </ElTag>
                <span class="order-amount">¥{{ formatMoney(order.paid_amount) }}</span>
                <span class="order-date">{{ order.order_date }}</span>
              </div>

              <div
                v-for="item in order.items"
                :key="item.item_id"
                class="item-row"
              >
                <ElCheckbox
                  v-if="productSelection[item.item_id]"
                  :model-value="productSelection[item.item_id]?.checked ?? false"
                  @update:model-value="(val: any) => { const s = productSelection[item.item_id]; if (s) s.checked = !!val }"
                >
                  <span class="item-name">{{ item.item_name }}</span>
                  <span class="item-meta">数量 {{ item.quantity }}</span>
                  <span class="item-meta">已退 {{ item.refund_quantity }}</span>
                  <span class="item-meta">单价 ¥{{ formatMoney(item.unit_price) }}</span>
                </ElCheckbox>

                <div
                  v-if="productSelection[item.item_id]?.checked"
                  class="refund-qty-input"
                >
                  <span class="qty-label">退数量：</span>
                  <ElInputNumber
                    :model-value="productSelection[item.item_id]?.refundQty ?? 1"
                    :min="1"
                    :max="item.refundable_quantity"
                    :precision="2"
                    :step="1"
                    size="small"
                    @update:model-value="(val: any) => { const s = productSelection[item.item_id]; if (s) s.refundQty = Number(val) }"
                    style="width: 120px"
                  />
                  <span class="qty-max">/ 可退 {{ item.refundable_quantity }}</span>
                </div>
              </div>
            </div>
          </div>
        </ElTabPane>
      </ElTabs>
    </div>

    <template #footer>
      <div class="dialog-footer">
        <span class="selected-info">
          已选 <strong>{{ selectedCount }}</strong> 项
        </span>
        <ElButton @click="visible = false">取消</ElButton>
        <ElButton type="primary" @click="handleConfirm">确定选择</ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<style scoped>
.refund-selector {
  max-height: 65vh;
  overflow-y: auto;
}

.tab-label {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 14px;
}

/* 订单列表 */
.order-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.order-block {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  overflow: hidden;
}

.order-header {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: var(--el-fill-color-light);
  font-size: 13px;
}

.order-no {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.order-amount {
  color: var(--el-color-success);
  font-weight: 600;
}

.order-date {
  color: var(--el-text-color-secondary);
  font-size: 12px;
  margin-left: auto;
}

/* 付款记录展开 */
.payment-detail {
  padding: 8px 12px;
  background: var(--el-fill-color-lighter);
  border-bottom: 1px solid var(--el-border-color-lighter);
  font-size: 13px;
}

.payment-row {
  line-height: 24px;
  color: var(--el-text-color-regular);
}

.payment-info-json {
  margin-top: 4px;
  padding: 8px;
  background: var(--el-fill-color);
  border-radius: 4px;
  font-size: 12px;
  max-height: 120px;
  overflow-y: auto;
  white-space: pre-wrap;
  word-break: break-all;
}

/* 卡项行 */
.card-item-row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  padding: 10px 12px;
  border-bottom: 1px solid var(--el-border-color-lighter);
  gap: 8px;
}

.card-item-row:last-child {
  border-bottom: none;
}

.card-item-row :deep(.el-checkbox) {
  flex: 1;
  min-width: 0;
}

.card-item-row :deep(.el-checkbox__label) {
  width: 100%;
  white-space: normal;
}

.card-item-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.card-item-main {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
}

.item-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.card-no {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.card-item-meta {
  font-size: 12px;
  color: var(--el-text-color-regular);
}

.card-actions {
  display: flex;
  align-items: center;
  gap: 4px;
}

/* 历史消费展开 */
.card-history {
  width: 100%;
  padding: 8px 12px;
  background: var(--el-fill-color-lighter);
  border-radius: 4px;
  margin-top: 4px;
}

.history-loading {
  text-align: center;
  padding: 12px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.history-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.history-table th,
.history-table td {
  padding: 4px 8px;
  border: 1px solid var(--el-border-color-lighter);
  text-align: left;
}

.history-table th {
  background: var(--el-fill-color-light);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

/* 项目/产品行 */
.item-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  padding: 10px 12px;
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.item-row:last-child {
  border-bottom: none;
}

.item-row :deep(.el-checkbox__label) {
  display: flex;
  align-items: center;
  gap: 8px;
}

.item-meta {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.refund-qty-input {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-left: 24px;
}

.qty-label {
  font-size: 13px;
  color: var(--el-text-color-regular);
}

.qty-max {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* 底部 */
.dialog-footer {
  display: flex;
  align-items: center;
  gap: 12px;
  justify-content: flex-end;
}

.selected-info {
  font-size: 13px;
  color: var(--el-text-color-regular);
  margin-right: auto;
}

.selected-info strong {
  color: var(--el-color-primary);
  font-size: 15px;
}

/* InputNumber 统一宽度 */
:deep(.el-input-number) {
  width: 120px !important;
}
</style>
