<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElAlert,
  ElButton,
  ElCard,
  ElCol,
  ElEmpty,
  ElInput,
  ElInputNumber,
  ElMessage,
  ElRadioButton,
  ElRadioGroup,
  ElRow,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import {
  AlertTriangle,
  CreditCard,
  Package,
  Plus,
  RotateCcw,
  ShoppingBag,
  TrendingDown,
  Wallet,
} from 'lucide-vue-next';

import { CardRefundService } from '#/api/cashier/card-refund';
import { useStoreStore } from '#/store/modules/store';

import RefundSelectorDialog from '../refund-selector-dialog.vue';

// ===== Props & Emits =====
const props = defineProps<{
  customer?: any;
  customerId?: string;
  departmentId?: string;
  pendingData?: any;
}>();

const emit = defineEmits<{
  (e: 'order-created', res: any): void;
  (e: 'order-pending'): void;
}>();

const storeStore = useStoreStore();

// ===== 卡类型映射 =====
const CARD_TYPE_MAP: Record<number, { label: string; tagType: string }> = {
  1: { label: '充值卡', tagType: 'success' },
  2: { label: '疗程卡', tagType: 'warning' },
  3: { label: '套餐卡', tagType: 'primary' },
  4: { label: '时效卡', tagType: 'info' },
};
const getCardTypeLabel = (t: number) => CARD_TYPE_MAP[t]?.label || '未知';
const getCardTypeTag = (t: number) => CARD_TYPE_MAP[t]?.tagType || 'info';

// ===== 数据状态 =====
const selectorVisible = ref(false);
const selectedItems = ref<any[]>([]);
const calcResult = ref<any>(null);
const calcLoading = ref(false);

// 每张卡的扣除项（按 card_id 索引）
const cardDeductions = ref<Record<string, { fee: number; penalty: number; card_cost: number }>>({});

// 退款方式
const refundMethod = ref<string>('original');
const bankInfo = ref({
  bank_name: '',
  account_name: '',
  bank_card: '',
});
const refundReason = ref('');
const submitting = ref(false);

// ===== 工具函数 =====
const formatMoney = (n: any): string => {
  const num = typeof n === 'string' ? Number.parseFloat(n) : (n ?? 0);
  if (Number.isNaN(num as number)) return '0.00';
  return Number(num).toFixed(2);
};

const refundTypeLabel = (type: string): string => {
  if (type === 'card') return '退卡';
  if (type === 'project') return '退项目';
  if (type === 'product') return '退产品';
  return type;
};

const refundTypeIcon = (type: string) => {
  if (type === 'card') return CreditCard;
  if (type === 'project') return ShoppingBag;
  if (type === 'product') return Package;
  return Package;
};

// ===== 计算属性 =====
// 退单列表中每项的最终退款金额
const itemRefundAmounts = computed(() => {
  const map: Record<string, number> = {};
  selectedItems.value.forEach((item, idx) => {
    if (item.type === 'card') {
      const calcItem = calcResult.value?.items?.find(
        (c: any) => c.type === 'card' && c.card_id === item.card_id,
      );
      const baseAmount = calcItem?.refund_amount ?? 0;
      const ded = cardDeductions.value[item.card_id] || { fee: 0, penalty: 0, card_cost: 0 };
      const totalDed = Number(ded.fee || 0) + Number(ded.penalty || 0) + Number(ded.card_cost || 0);
      map[`item_${idx}`] = Math.round((baseAmount - totalDed) * 100) / 100;
    } else {
      // project/product: refund_quantity × unit_price
      map[`item_${idx}`] = Math.round(Number(item.refund_quantity || 0) * Number(item.unit_price || 0) * 100) / 100;
    }
  });
  return map;
});

// 总退款金额（扣除后）
const totalRefundAmount = computed(() => {
  return Object.values(itemRefundAmounts.value).reduce(
    (sum: number, val: any) => sum + Math.max(0, Number(val)),
    0,
  );
});

// 总扣除金额（仅退卡）
const totalDeductionAmount = computed(() => {
  return selectedItems.value.reduce((sum, item) => {
    if (item.type !== 'card') return sum;
    const calcItem = calcResult.value?.items?.find(
      (c: any) => c.type === 'card' && c.card_id === item.card_id,
    );
    const baseAmount = calcItem?.refund_amount ?? 0;
    const ded = cardDeductions.value[item.card_id] || { fee: 0, penalty: 0, card_cost: 0 };
    const totalDed = Number(ded.fee || 0) + Number(ded.penalty || 0) + Number(ded.card_cost || 0);
    return sum + Math.min(totalDed, baseAmount);
  }, 0);
});

// 是否有负数退款
const hasNegativeRefund = computed(() =>
  Object.values(itemRefundAmounts.value).some((v) => Number(v) < 0),
);

// 现金退款超额校验
const isCashOverLimit = computed(
  () => refundMethod.value === 'cash' && totalRefundAmount.value > 1000,
);

// 业绩扣除预览
const performancePreview = computed(() => calcResult.value?.performance_preview ?? []);

// 是否可提交
const canSubmit = computed(() => {
  if (selectedItems.value.length === 0) return false;
  if (hasNegativeRefund.value) return false;
  if (isCashOverLimit.value) return false;
  if (refundMethod.value === 'bank') {
    return !!(bankInfo.value.bank_name && bankInfo.value.account_name && bankInfo.value.bank_card);
  }
  return true;
});

// ===== 选择退单弹窗确认 =====
const handleSelected = async (items: any[]) => {
  selectedItems.value = items;

  // 初始化退卡扣除项
  items.forEach((item) => {
    if (item.type === 'card' && item.card_id) {
      if (!cardDeductions.value[item.card_id]) {
        cardDeductions.value[item.card_id] = { fee: 0, penalty: 0, card_cost: 0 };
      } else {
        // 保留已填写的扣除项
      }
    }
  });

  // 调用核算
  await recalcRefund();
};

// ===== 核算退单 =====
const recalcRefund = async () => {
  if (selectedItems.value.length === 0) {
    calcResult.value = null;
    return;
  }
  calcLoading.value = true;
  try {
    const calcItems = selectedItems.value.map((item) => {
      if (item.type === 'card') {
        return { type: 'card', card_id: item.card_id };
      }
      return {
        type: item.type,
        order_item_id: item.order_item_id,
        refund_quantity: item.refund_quantity,
      };
    });
    const res = await CardRefundService.calcRefund(calcItems);
    calcResult.value = res?.data ?? res;
  } catch (e: any) {
    console.error('核算失败', e);
    ElMessage.error(e?.message || '核算失败');
    calcResult.value = null;
  } finally {
    calcLoading.value = false;
  }
};

// ===== 移除退单项 =====
const handleRemoveItem = (idx: number) => {
  const item = selectedItems.value[idx];
  if (item.type === 'card' && item.card_id) {
    delete cardDeductions.value[item.card_id];
  }
  selectedItems.value.splice(idx, 1);
  if (selectedItems.value.length === 0) {
    calcResult.value = null;
  } else {
    recalcRefund();
  }
};

// ===== 提交退款单 =====
const handleSubmit = async () => {
  if (!props.customerId) {
    ElMessage.warning('请先选择顾客');
    return;
  }
  if (!canSubmit.value) {
    if (hasNegativeRefund.value) {
      ElMessage.error('存在应退为负的退卡，请处理扣除项');
    } else if (isCashOverLimit.value) {
      ElMessage.error('现金退款超过1000元，请选择其他退款方式');
    }
    return;
  }

  submitting.value = true;
  try {
    const refundItems = selectedItems.value.map((item) => {
      if (item.type === 'card') {
        const ded = cardDeductions.value[item.card_id] || { fee: 0, penalty: 0, card_cost: 0 };
        return {
          type: 'card',
          card_id: item.card_id,
          deduction: {
            fee: Number(ded.fee || 0),
            penalty: Number(ded.penalty || 0),
            card_cost: Number(ded.card_cost || 0),
          },
        };
      }
      return {
        type: item.type,
        order_item_id: item.order_item_id,
        refund_quantity: Number(item.refund_quantity || 0),
      };
    });

    const payload: Record<string, any> = {
      customer_id: props.customerId,
      store_id: storeStore.currentStoreId || undefined,
      department_id: props.departmentId || undefined,
      refund_items: refundItems,
      refund_method: refundMethod.value,
      reason: refundReason.value,
    };

    if (refundMethod.value === 'bank') {
      payload.bank_info = {
        bank_name: bankInfo.value.bank_name,
        account_name: bankInfo.value.account_name,
        bank_card: bankInfo.value.bank_card,
      };
    }

    const res = await CardRefundService.create(payload);
    const data = res?.data ?? res;
    ElMessage.success(`退款单 ${data?.order_no || ''} 创建成功，待财务审核`);

    resetForm();
    emit('order-created', data);
  } catch (e: any) {
    console.error('创建退款单失败', e);
    ElMessage.error(e?.message || '创建退款单失败');
  } finally {
    submitting.value = false;
  }
};

// ===== 挂单 =====
const handlePending = () => {
  emit('order-pending');
};

// ===== 重置表单 =====
const resetForm = () => {
  selectedItems.value = [];
  calcResult.value = null;
  cardDeductions.value = {};
  refundMethod.value = 'original';
  bankInfo.value = { bank_name: '', account_name: '', bank_card: '' };
  refundReason.value = '';
};

// ===== 生命周期 =====
watch(
  () => props.customerId,
  () => {
    resetForm();
  },
);
</script>

<template>
  <div class="refund-card-panel">
    <!-- 散客提示 -->
    <ElAlert
      v-if="!customerId"
      type="warning"
      :closable="false"
      show-icon
      style="margin-bottom: 12px"
    >
      退单需先选择顾客
    </ElAlert>

    <div v-else>
      <ElRow :gutter="12" class="main-row">
        <!-- 左侧：退单列表 + 业绩分成 -->
        <ElCol :span="17" class="left-column">
          <!-- 退单列表卡片 -->
          <ElCard class="selection-card" shadow="hover">
            <template #header>
              <div class="card-header">
                <span class="card-title">
                  <RotateCcw :size="16" />
                  退单明细
                </span>
                <ElButton type="primary" size="small" @click="selectorVisible = true">
                  <Plus :size="14" style="margin-right: 4px" />
                  选择退单
                </ElButton>
              </div>
            </template>

            <div class="selected-list">
              <ElEmpty
                v-if="selectedItems.length === 0"
                description="请点击「选择退单」按钮选择要退的内容"
                :image-size="60"
              />
              <div v-else v-loading="calcLoading" class="refund-item-list">
                <div
                  v-for="(item, idx) in selectedItems"
                  :key="`${item.type}_${item.card_id || item.order_item_id}`"
                  class="refund-item-card"
                >
                  <!-- 头部：类型图标 + 名称 + 类型标签 + 删除 -->
                  <div class="refund-item-header">
                    <div class="refund-item-title">
                      <div
                        class="item-type-icon"
                        :style="{
                          backgroundColor:
                            item.type === 'card'
                              ? 'var(--el-color-success-light-8)'
                              : item.type === 'project'
                                ? 'var(--el-color-primary-light-8)'
                                : 'var(--el-color-warning-light-8)',
                          color:
                            item.type === 'card'
                              ? 'var(--el-color-success)'
                              : item.type === 'project'
                                ? 'var(--el-color-primary)'
                                : 'var(--el-color-warning)',
                        }"
                      >
                        <component :is="refundTypeIcon(item.type)" :size="16" />
                      </div>
                      <span class="item-name-text">{{ item.item_name || item.card_name }}</span>
                      <ElTag size="small" :type="item.type === 'card' ? 'success' : item.type === 'project' ? 'primary' : 'warning'">
                        {{ refundTypeLabel(item.type) }}
                      </ElTag>
                      <ElTag v-if="item.type === 'card' && item.card_type" size="small" :type="(getCardTypeTag(item.card_type) as any)">
                        {{ getCardTypeLabel(item.card_type) }}
                      </ElTag>
                    </div>
                    <ElButton
                      link
                      type="danger"
                      size="small"
                      @click="handleRemoveItem(idx)"
                    >
                      移除
                    </ElButton>
                  </div>

                  <!-- 退卡：显示核算金额 + 扣除项输入 -->
                  <div v-if="item.type === 'card'" class="refund-item-body">
                    <div class="refund-item-info">
                      <span class="info-label">卡号：</span>
                      <span class="info-value">{{ item.card_no || '-' }}</span>
                    </div>
                    <div class="refund-item-info">
                      <span class="info-label">核算金额：</span>
                      <span class="info-value">
                        ¥{{ formatMoney(calcResult?.items?.find((c: any) => c.type === 'card' && c.card_id === item.card_id)?.refund_amount) }}
                      </span>
                    </div>
                    <div v-if="cardDeductions[item.card_id]" class="deduction-row">
                      <span class="ded-label">手续费</span>
                      <ElInputNumber
                        :model-value="cardDeductions[item.card_id]?.fee ?? 0"
                        :min="0"
                        :precision="2"
                        :controls="false"
                        size="small"
                        style="width: 90px"
                        @update:model-value="(val: any) => { const d = cardDeductions[item.card_id]; if (d) d.fee = Number(val) }"
                      />
                      <span class="ded-label">工本费</span>
                      <ElInputNumber
                        :model-value="cardDeductions[item.card_id]?.card_cost ?? 0"
                        :min="0"
                        :precision="2"
                        :controls="false"
                        size="small"
                        style="width: 90px"
                        @update:model-value="(val: any) => { const d = cardDeductions[item.card_id]; if (d) d.card_cost = Number(val) }"
                      />
                      <span class="ded-label">违约金</span>
                      <ElInputNumber
                        :model-value="cardDeductions[item.card_id]?.penalty ?? 0"
                        :min="0"
                        :precision="2"
                        :controls="false"
                        size="small"
                        style="width: 90px"
                        @update:model-value="(val: any) => { const d = cardDeductions[item.card_id]; if (d) d.penalty = Number(val) }"
                      />
                      <span class="ded-label final">应退</span>
                      <span
                        class="final-amount"
                        :class="{ negative: (itemRefundAmounts[`item_${idx}`] ?? 0) < 0 }"
                      >
                        ¥{{ formatMoney(itemRefundAmounts[`item_${idx}`] ?? 0) }}
                      </span>
                    </div>
                  </div>

                  <!-- 退项目/退产品：显示退数量 + 单价 + 退款金额 -->
                  <div v-else class="refund-item-body">
                    <div class="refund-item-info">
                      <span class="info-label">退数量：</span>
                      <span class="info-value">{{ item.refund_quantity }}</span>
                    </div>
                    <div class="refund-item-info">
                      <span class="info-label">单价：</span>
                      <span class="info-value">¥{{ formatMoney(item.unit_price) }}</span>
                    </div>
                    <div class="refund-item-info">
                      <span class="info-label">退款金额：</span>
                      <span class="info-value final-amount">
                        ¥{{ formatMoney(itemRefundAmounts[`item_${idx}`]) }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- 负数警告 -->
                <ElAlert
                  v-if="hasNegativeRefund"
                  type="error"
                  :closable="false"
                  show-icon
                  style="margin-top: 8px"
                >
                  <template #title>
                    <span style="font-size: 13px">
                      存在应退为负的退卡（扣除项超过核算金额），请调整扣除项
                    </span>
                  </template>
                </ElAlert>
              </div>
            </div>
          </ElCard>

          <!-- 业绩分成卡片（扣除预览） -->
          <ElCard v-if="performancePreview.length > 0" class="performance-card" shadow="hover">
            <template #header>
              <div class="card-header">
                <span class="card-title">
                  <TrendingDown :size="16" />
                  业绩扣除预览（审核通过后扣除）
                </span>
              </div>
            </template>

            <ElTable :data="performancePreview" border size="small" style="font-size: 13px">
              <ElTableColumn label="人员类型" width="90">
                <template #default="{ row }">
                  <ElTag
                    :type="row.person_type === 'servicePerson' ? 'primary' : row.person_type === 'manager' ? 'success' : 'warning'"
                    size="small"
                  >
                    {{ row.person_type === 'servicePerson' ? '服务人' : row.person_type === 'manager' ? '管理人' : '部门' }}
                  </ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn label="姓名/部门" min-width="100">
                <template #default="{ row }">
                  {{ row.employee_name || row.department_name || '-' }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="现金业绩" width="100" align="right">
                <template #default="{ row }">
                  <span class="neg-num">¥{{ formatMoney(row.sales_performance) }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="入账业绩" width="100" align="right">
                <template #default="{ row }">
                  <span class="neg-num">¥{{ formatMoney(row.commissionable_performance) }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="消耗" width="90" align="right">
                <template #default="{ row }">
                  <span class="neg-num">¥{{ formatMoney(row.consumption) }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="项目次" width="80" align="right">
                <template #default="{ row }">
                  <span class="neg-num">{{ row.project_count }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="业绩工资" width="90" align="right">
                <template #default="{ row }">
                  <span class="neg-num">¥{{ formatMoney(row.performance_wage) }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="手工工资" width="90" align="right">
                <template #default="{ row }">
                  <span class="neg-num">¥{{ formatMoney(row.manual_wage) }}</span>
                </template>
              </ElTableColumn>
            </ElTable>
          </ElCard>
        </ElCol>

        <!-- 右侧：结算信息 -->
        <ElCol :span="7" class="right-column">
          <ElCard class="settlement-card" shadow="hover">
            <template #header>
              <div class="card-header">
                <span class="card-title">
                  <Wallet :size="16" />
                  结算信息
                </span>
              </div>
            </template>

            <div v-if="selectedItems.length === 0" class="empty-settlement">
              <ElEmpty description="请先选择退单内容" :image-size="50" />
            </div>

            <div v-else class="settlement-content">
              <!-- 退款方式 -->
              <div class="settle-section">
                <div class="settle-label">退款方式</div>
                <ElRadioGroup v-model="refundMethod" size="small" style="margin-top: 4px">
                  <ElRadioButton value="original">原路退回</ElRadioButton>
                  <ElRadioButton value="bank">银行转账</ElRadioButton>
                  <ElRadioButton value="cash" :disabled="isCashOverLimit">现金</ElRadioButton>
                </ElRadioGroup>
                <ElAlert
                  v-if="isCashOverLimit"
                  type="warning"
                  :closable="false"
                  show-icon
                  style="margin-top: 6px; font-size: 12px"
                >
                  现金退款超过1000元
                </ElAlert>
              </div>

              <!-- 银行信息 -->
              <div v-if="refundMethod === 'bank'" class="settle-section bank-form">
                <div class="bank-row">
                  <span class="bank-label">开户行</span>
                  <ElInput v-model="bankInfo.bank_name" placeholder="开户行" size="small" />
                </div>
                <div class="bank-row">
                  <span class="bank-label">户名</span>
                  <ElInput v-model="bankInfo.account_name" placeholder="户名" size="small" />
                </div>
                <div class="bank-row">
                  <span class="bank-label">卡号</span>
                  <ElInput v-model="bankInfo.bank_card" placeholder="银行卡号" size="small" />
                </div>
              </div>

              <!-- 预估退款明细 -->
              <div class="settle-section">
                <div class="settle-label">预估退款明细</div>
                <div class="refund-breakdown">
                  <div
                    v-for="(item, idx) in selectedItems"
                    :key="idx"
                    class="breakdown-row"
                  >
                    <span class="breakdown-label">
                      {{ refundTypeLabel(item.type) }}：
                      {{ item.item_name || item.card_name }}
                    </span>
                    <span class="breakdown-value">
                      ¥{{ formatMoney(itemRefundAmounts[`item_${idx}`]) }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- 扣除合计 -->
              <div v-if="totalDeductionAmount > 0" class="settle-section">
                <div class="summary-row">
                  <span>总扣除金额</span>
                  <span class="summary-value deduction">-¥{{ formatMoney(totalDeductionAmount) }}</span>
                </div>
              </div>

              <!-- 应退总额 -->
              <div class="settle-section total-section">
                <div class="summary-row total-row">
                  <span>应退总额</span>
                  <span class="summary-value total">¥{{ formatMoney(totalRefundAmount) }}</span>
                </div>
              </div>

              <!-- 退单原因 -->
              <div class="settle-section">
                <div class="settle-label">退单原因</div>
                <ElInput
                  v-model="refundReason"
                  placeholder="请填写退单原因（选填）"
                  size="small"
                  style="margin-top: 4px"
                />
              </div>

              <!-- 操作按钮 -->
              <div class="settle-section action-bar">
                <ElButton size="small" @click="handlePending">挂单</ElButton>
                <ElButton
                  type="danger"
                  size="small"
                  :loading="submitting"
                  :disabled="!canSubmit"
                  @click="handleSubmit"
                >
                  <AlertTriangle v-if="hasNegativeRefund" :size="14" style="margin-right: 4px" />
                  提交退单
                </ElButton>
              </div>
            </div>
          </ElCard>
        </ElCol>
      </ElRow>

      <!-- 退单选择弹窗 -->
      <RefundSelectorDialog
        v-model="selectorVisible"
        :customer-id="customerId"
        @selected="handleSelected"
      />
    </div>
  </div>
</template>

<style scoped>
.refund-card-panel {
  padding: 4px 0;
}

.main-row {
  align-items: flex-start;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.right-column {
  position: sticky;
  top: 0;
}

/* 卡片头部 */
.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

/* 退单列表项 */
.refund-item-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.refund-item-card {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  padding: 10px 12px;
  background: var(--el-bg-color);
}

.refund-item-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.refund-item-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
}

.item-type-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 6px;
}

.item-name-text {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.refund-item-body {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.refund-item-info {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
}

.info-label {
  color: var(--el-text-color-secondary);
  min-width: 70px;
}

.info-value {
  color: var(--el-text-color-primary);
  font-weight: 500;
}

/* 扣除项行 */
.deduction-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  margin-top: 4px;
  padding-top: 6px;
  border-top: 1px dashed var(--el-border-color-lighter);
}

.ded-label {
  font-size: 12px;
  color: var(--el-text-color-regular);
}

.ded-label.final {
  font-weight: 600;
  color: var(--el-text-color-primary);
  margin-left: 4px;
}

.final-amount {
  font-weight: 600;
  color: var(--el-color-success);
  font-size: 14px;
}

.final-amount.negative {
  color: var(--el-color-danger);
}

/* 业绩扣除表格 */
.performance-card {
  margin-top: 0;
}

.performance-card :deep(.el-table) {
  font-size: 13px;
}

.performance-card :deep(.el-table .cell) {
  line-height: 34px;
}

.neg-num {
  color: var(--el-color-danger);
  font-weight: 500;
}

/* 右侧结算信息 */
.settlement-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.settle-section {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.settle-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.refund-breakdown {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 8px;
  background: var(--el-fill-color-light);
  border-radius: 4px;
}

.breakdown-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  line-height: 24px;
}

.breakdown-label {
  color: var(--el-text-color-regular);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 160px;
}

.breakdown-value {
  font-weight: 600;
  color: var(--el-color-success);
}

/* 银行表单 */
.bank-form {
  gap: 6px;
}

.bank-row {
  display: flex;
  align-items: center;
  gap: 6px;
}

.bank-label {
  width: 50px;
  min-width: 50px;
  font-size: 13px;
  color: var(--el-text-color-regular);
}

/* 汇总 */
.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  line-height: 28px;
  color: var(--el-text-color-regular);
}

.summary-value {
  font-weight: 600;
}

.summary-value.deduction {
  color: var(--el-color-warning);
}

.total-section {
  padding: 8px 0;
  border-top: 1px solid var(--el-border-color);
  border-bottom: 1px solid var(--el-border-color);
}

.summary-row.total-row {
  font-size: 15px;
}

.summary-value.total {
  font-size: 18px;
  color: var(--el-color-danger);
}

/* 操作按钮 */
.action-bar {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 4px;
}

/* InputNumber 统一宽度 */
:deep(.el-input-number) {
  width: 90px !important;
}

.empty-settlement {
  padding: 20px 0;
}
</style>
