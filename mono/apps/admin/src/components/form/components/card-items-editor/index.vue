<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import { ElButton, ElInputNumber, ElSelectV2 } from 'element-plus';

import { requestClient } from '#/api/request';
import { Icon } from '#/components/icon';

interface CardItem {
  item_type: number;
  service_id?: string;
  product_id?: string;
  times: number;
  qty: number;
  settle_price: number;
  unit_price: number;
  balance_amount: number;
  consume: number;
  manual_salary: number;
  dept_id?: string;
  limit_times: number;
  sort: number;
  service_name?: string;
  product_name?: string;
  [key: string]: any;
}

interface OptionItem {
  label: string;
  value: string;
  standard_price?: number;
  sale_price?: number;
}

const props = withDefaults(
  defineProps<{
    modelValue?: CardItem[];
    cardType?: number;
  }>(),
  {
    modelValue: () => [],
    cardType: 0,
  },
);

const emit = defineEmits<{
  'update:modelValue': [value: CardItem[]];
}>();

const list = ref<CardItem[]>([]);
const serviceOptions = ref<OptionItem[]>([]);
const productOptions = ref<OptionItem[]>([]);

let lastEmittedJson = '';

watch(
  () => props.modelValue,
  (newVal) => {
    const json = JSON.stringify(newVal || []);
    if (json === lastEmittedJson) return;
    list.value = Array.isArray(newVal) ? [...newVal] : [];
  },
  { deep: true, immediate: true },
);

function emitChange() {
  const result = list.value.map((item, index) => ({
    ...item,
    sort: index,
  }));
  lastEmittedJson = JSON.stringify(result);
  emit('update:modelValue', result);
}

const itemTypeOptions = [
  { label: '服务', value: 1 },
  { label: '产品', value: 2 },
  { label: '余额', value: 3 },
];

function createEmptyItem(): CardItem {
  switch (props.cardType) {
    case 2:
      return { item_type: 1, service_id: '', times: 1, qty: 0, settle_price: 0, unit_price: 0, balance_amount: 0, consume: 0, manual_salary: 0, limit_times: 0, sort: 0 };
    case 3:
      return { item_type: 1, service_id: '', product_id: '', times: 0, qty: 0, settle_price: 0, unit_price: 0, balance_amount: 0, consume: 0, manual_salary: 0, limit_times: 0, sort: 0 };
    default:
      return { item_type: 0, times: 0, qty: 0, settle_price: 0, unit_price: 0, balance_amount: 0, consume: 0, manual_salary: 0, limit_times: 0, sort: 0 };
  }
}

function addRow() {
  list.value = [...list.value, createEmptyItem()];
  emitChange();
}

function removeRow(index: number) {
  const newList = [...list.value];
  newList.splice(index, 1);
  list.value = newList;
  emitChange();
}

/** 重新计算结算价 = 单价 × 次数/数量 */
function recalcSettle(item: CardItem) {
  if (isServiceRow(item)) {
    const unit = Number(item.unit_price) || 0;
    const times = Number(item.times) || 0;
    item.settle_price = Number((unit * times).toFixed(2));
  } else if (isProductRow(item)) {
    const unit = Number(item.unit_price) || 0;
    const qty = Number(item.qty) || 0;
    item.settle_price = Number((unit * qty).toFixed(2));
  }
}

/** 服务选择变更：自动填充单价和消耗 */
function onServiceChange(item: CardItem) {
  const selected = serviceOptions.value.find((o) => o.value === item.service_id);
  if (selected) {
    item.unit_price = selected.standard_price ?? 0;
    item.consume = item.unit_price;
    recalcSettle(item);
  }
  emitChange();
}

/** 产品选择变更：自动填充单价和消耗 */
function onProductChange(item: CardItem) {
  const selected = productOptions.value.find((o) => o.value === item.product_id);
  if (selected) {
    item.unit_price = selected.sale_price ?? 0;
    item.consume = item.unit_price;
    recalcSettle(item);
  }
  emitChange();
}

/** 次数变更：重新计算结算价 */
function onTimesChange(item: CardItem) {
  recalcSettle(item);
  emitChange();
}

/** 数量变更：重新计算结算价 */
function onQtyChange(item: CardItem) {
  recalcSettle(item);
  emitChange();
}

/** 单价变更：重新计算结算价 */
function onUnitPriceChange(item: CardItem) {
  recalcSettle(item);
  emitChange();
}

// 列显示控制
const showItemTypeCol = computed(() => props.cardType === 3);
const showNameCol = computed(() => props.cardType === 2 || props.cardType === 3);
const showAmountCol = computed(() => props.cardType === 2 || props.cardType === 3);
const showSettleCol = computed(() => props.cardType === 2 || props.cardType === 3);
const showUnitPriceCol = computed(() => props.cardType === 2 || props.cardType === 3);
const showConsumeCol = computed(() => props.cardType === 2 || props.cardType === 3);
const showManualSalaryCol = computed(() => props.cardType === 2 || props.cardType === 3);

// 动态表头标签
const nameColLabel = computed(() => (props.cardType === 2 ? '服务' : '项目名称'));
const amountColLabel = computed(() => (props.cardType === 2 ? '次数' : '数量'));

function isServiceRow(item: CardItem) {
  return item.item_type === 1;
}
function isProductRow(item: CardItem) {
  return item.item_type === 2;
}
function isBalanceRow(item: CardItem) {
  return item.item_type === 3;
}

/** 结算价/单价/消耗/手工费仅对服务和产品行有效 */
function hasPriceFields(item: CardItem) {
  return isServiceRow(item) || isProductRow(item);
}

async function fetchOptions() {
  try {
    const [svcRes, prodRes] = await Promise.all([
      requestClient.get('/catalog/service', { params: { format: 'select', enabled: 1 } }),
      requestClient.get('/catalog/product', { params: { format: 'select', enabled: 1 } }),
    ]);
    serviceOptions.value = Array.isArray(svcRes) ? svcRes : (svcRes?.items ?? []);
    productOptions.value = Array.isArray(prodRes) ? prodRes : (prodRes?.items ?? []);
  } catch (e) {
    console.warn('[CardItemsEditor] 获取选项失败', e);
  }
}

onMounted(() => {
  fetchOptions();
});

defineExpose({
  getValue() {
    return list.value;
  },
});
</script>

<template>
  <div class="card-items-editor">
    <div v-if="list.length > 0" class="cie-header">
      <span v-if="showItemTypeCol" class="cie-col-type">类型</span>
      <span v-if="showNameCol" class="cie-col-name">{{ nameColLabel }}</span>
      <span v-if="showAmountCol" class="cie-col-amount">{{ amountColLabel }}</span>
      <span v-if="showUnitPriceCol" class="cie-col-unit">单价</span>
      <span v-if="showSettleCol" class="cie-col-settle">结算价</span>
      <span v-if="showConsumeCol" class="cie-col-consume">消耗</span>
      <span v-if="showManualSalaryCol" class="cie-col-salary">手工费</span>
      <span class="cie-col-action"></span>
    </div>

    <div v-for="(item, index) of list" :key="index" class="cie-row">
      <!-- 类型列 -->
      <div v-if="showItemTypeCol" class="cie-col-type">
        <ElSelectV2 v-model="item.item_type" :options="itemTypeOptions" size="small" @change="emitChange" />
      </div>

      <!-- 项目名称列（合并服务/产品选择） -->
      <div v-if="showNameCol" class="cie-col-name">
        <ElSelectV2
          v-if="isServiceRow(item)"
          v-model="item.service_id"
          :options="serviceOptions"
          size="small"
          placeholder="选择服务"
          clearable
          filterable
          @change="onServiceChange(item)"
        />
        <ElSelectV2
          v-else-if="isProductRow(item)"
          v-model="item.product_id"
          :options="productOptions"
          size="small"
          placeholder="选择产品"
          clearable
          filterable
          @change="onProductChange(item)"
        />
        <span v-else-if="isBalanceRow(item)" class="cie-balance-label">账户余额</span>
        <span v-else class="cie-placeholder">-</span>
      </div>

      <!-- 数量列（合并次数/数量/余额） -->
      <div v-if="showAmountCol" class="cie-col-amount">
        <ElInputNumber
          v-if="isServiceRow(item)"
          v-model="item.times"
          :min="0"
          :controls="false"
          size="small"
          placeholder="次数"
          @change="onTimesChange(item)"
        />
        <ElInputNumber
          v-else-if="isProductRow(item)"
          v-model="item.qty"
          :min="0"
          :controls="false"
          size="small"
          placeholder="数量"
          @change="onQtyChange(item)"
        />
        <ElInputNumber
          v-else-if="isBalanceRow(item)"
          v-model="item.balance_amount"
          :min="0"
          :precision="2"
          :controls="false"
          size="small"
          placeholder="余额"
          @change="emitChange"
        />
        <span v-else class="cie-placeholder">-</span>
      </div>

      <!-- 单价 -->
      <div v-if="showUnitPriceCol" class="cie-col-unit">
        <ElInputNumber
          v-if="hasPriceFields(item)"
          v-model="item.unit_price"
          :min="0"
          :precision="2"
          :controls="false"
          size="small"
          @change="onUnitPriceChange(item)"
        />
        <span v-else class="cie-placeholder">-</span>
      </div>

      <!-- 结算价 -->
      <div v-if="showSettleCol" class="cie-col-settle">
        <ElInputNumber
          v-if="hasPriceFields(item)"
          v-model="item.settle_price"
          :min="0"
          :precision="2"
          :controls="false"
          size="small"
          @change="emitChange"
        />
        <span v-else class="cie-placeholder">-</span>
      </div>

      <!-- 消耗 -->
      <div v-if="showConsumeCol" class="cie-col-consume">
        <ElInputNumber
          v-if="hasPriceFields(item)"
          v-model="item.consume"
          :min="0"
          :precision="2"
          :controls="false"
          size="small"
          @change="emitChange"
        />
        <span v-else class="cie-placeholder">-</span>
      </div>

      <!-- 手工费 -->
      <div v-if="showManualSalaryCol" class="cie-col-salary">
        <ElInputNumber
          v-if="hasPriceFields(item)"
          v-model="item.manual_salary"
          :min="0"
          :precision="2"
          :controls="false"
          size="small"
          @change="emitChange"
        />
        <span v-else class="cie-placeholder">-</span>
      </div>

      <div class="cie-col-action">
        <ElButton type="danger" link size="small" @click="removeRow(index)">
          <Icon icon="lucide:trash-2" />
        </ElButton>
      </div>
    </div>

    <div class="cie-add">
      <ElButton type="primary" link size="small" @click="addRow">
        <Icon icon="lucide:plus" />
        <span>添加项目</span>
      </ElButton>
    </div>
  </div>
</template>

<style scoped>
.card-items-editor {
  width: 100%;
  overflow: hidden;
  background-color: hsl(var(--card));
  border: 1px solid hsl(var(--border));
  border-radius: calc(var(--radius) / 3 + 2px);
}

.cie-header {
  display: flex;
  gap: 4px;
  align-items: center;
  padding: 7px 8px;
  font-size: 12px;
  font-weight: 600;
  color: hsl(var(--muted-foreground));
  background-color: hsl(var(--muted) / 50%);
  border-bottom: 1px solid hsl(var(--border));
}

.cie-row {
  display: flex;
  gap: 4px;
  align-items: center;
  padding: 4px 8px;
  border-bottom: 1px solid hsl(var(--border));
}

.cie-row:nth-child(even) {
  background-color: hsl(var(--muted) / 25%);
}

.cie-row:last-of-type {
  border-bottom: none;
}

.cie-col-type { flex: 0 0 120px; }
.cie-col-name { flex: 1 1 160px; }
.cie-col-amount { flex: 0 0 80px; }
.cie-col-settle { flex: 0 0 90px; }
.cie-col-unit { flex: 0 0 90px; }
.cie-col-consume { flex: 0 0 90px; }
.cie-col-salary { flex: 0 0 90px; }
.cie-col-action { flex: 0 0 32px; }

.cie-placeholder {
  font-size: 13px;
  color: hsl(var(--muted-foreground));
  text-align: center;
  width: 100%;
}

.cie-balance-label {
  font-size: 13px;
  color: hsl(var(--foreground));
  font-weight: 500;
}

.cie-row :deep(.el-select-v2),
.cie-row :deep(.el-input-number) {
  width: 100%;
}

.cie-row :deep(.el-input__wrapper) {
  padding: 1px 6px;
}

.cie-row :deep(.el-select-v2__wrapper) {
  padding: 1px 6px;
  min-height: 28px;
}

.cie-row :deep(.el-input__inner) {
  font-size: 13px;
  height: 28px;
  line-height: 28px;
}

.cie-add {
  padding: 6px 8px;
  background-color: hsl(var(--muted) / 20%);
  border-top: 1px solid hsl(var(--border));
}

.cie-add .el-button {
  font-size: 13px;
}
</style>
