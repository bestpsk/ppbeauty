<template>
  <div v-if="items.length > 0" class="read-card-items-editor">
    <div class="cie-header">
      <span v-if="showItemTypeCol" class="cie-col-type">类型</span>
      <span v-if="showNameCol" class="cie-col-name">{{ nameColLabel }}</span>
      <span v-if="showAmountCol" class="cie-col-amount">{{ amountColLabel }}</span>
      <span v-if="showUnitPriceCol" class="cie-col-unit">单价</span>
      <span v-if="showSettleCol" class="cie-col-settle">结算价</span>
      <span v-if="showConsumeCol" class="cie-col-consume">消耗</span>
      <span v-if="showManualSalaryCol" class="cie-col-salary">手工费</span>
    </div>
    <div v-for="(item, index) in items" :key="index" class="cie-row">
      <div v-if="showItemTypeCol" class="cie-col-type">
        {{ itemTypeText(item.item_type) }}
      </div>
      <div v-if="showNameCol" class="cie-col-name">
        <span v-if="isServiceRow(item)">{{ item.service_name || '-' }}</span>
        <span v-else-if="isProductRow(item)">{{ item.product_name || '-' }}</span>
        <span v-else-if="isBalanceRow(item)">账户余额</span>
        <span v-else>-</span>
      </div>
      <div v-if="showAmountCol" class="cie-col-amount">
        <span v-if="isServiceRow(item)">{{ item.times }}</span>
        <span v-else-if="isProductRow(item)">{{ item.qty }}</span>
        <span v-else-if="isBalanceRow(item)">{{ item.balance_amount }}</span>
        <span v-else>-</span>
      </div>
      <div v-if="showUnitPriceCol" class="cie-col-unit">
        <span v-if="hasPriceFields(item)">{{ item.unit_price }}</span>
        <span v-else>-</span>
      </div>
      <div v-if="showSettleCol" class="cie-col-settle">
        <span v-if="hasPriceFields(item)">{{ item.settle_price }}</span>
        <span v-else>-</span>
      </div>
      <div v-if="showConsumeCol" class="cie-col-consume">
        <span v-if="hasPriceFields(item)">{{ item.consume }}</span>
        <span v-else>-</span>
      </div>
      <div v-if="showManualSalaryCol" class="cie-col-salary">
        <span v-if="hasPriceFields(item)">{{ item.manual_salary }}</span>
        <span v-else>-</span>
      </div>
    </div>
  </div>
  <span v-else class="empty-value">--</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

interface CardItem {
  item_type: number
  service_name?: string
  product_name?: string
  times: number
  qty: number
  settle_price: number
  unit_price: number
  balance_amount: number
  consume: number
  manual_salary: number
  [key: string]: any
}

const props = withDefaults(
  defineProps<{
    value?: CardItem[] | null
    data?: Record<string, any>
  }>(),
  {
    value: () => [],
    data: () => ({}),
  },
)

const cardType = computed(() => props.data?.card_type ?? 0)
const items = computed(() => {
  const val = props.value
  return Array.isArray(val) ? val : []
})

const showItemTypeCol = computed(() => cardType.value === 3)
const showNameCol = computed(() => cardType.value === 2 || cardType.value === 3)
const showAmountCol = computed(() => cardType.value === 2 || cardType.value === 3)
const showSettleCol = computed(() => cardType.value === 2 || cardType.value === 3)
const showUnitPriceCol = computed(() => cardType.value === 2 || cardType.value === 3)
const showConsumeCol = computed(() => cardType.value === 2 || cardType.value === 3)
const showManualSalaryCol = computed(() => cardType.value === 2 || cardType.value === 3)

const nameColLabel = computed(() => (cardType.value === 2 ? '服务' : '项目名称'))
const amountColLabel = computed(() => (cardType.value === 2 ? '次数' : '数量'))

function isServiceRow(item: CardItem) {
  return item.item_type === 1
}
function isProductRow(item: CardItem) {
  return item.item_type === 2
}
function isBalanceRow(item: CardItem) {
  return item.item_type === 3
}
function hasPriceFields(item: CardItem) {
  return isServiceRow(item) || isProductRow(item)
}

function itemTypeText(type: number): string {
  const map: Record<number, string> = { 1: '服务', 2: '产品', 3: '余额' }
  return map[type] || '-'
}
</script>

<style scoped>
.read-card-items-editor {
  width: 100%;
  overflow: hidden;
  background-color: #f5f6f8;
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
  border-bottom: 1px solid hsl(var(--border));
}

.cie-row {
  display: flex;
  gap: 4px;
  align-items: center;
  padding: 6px 8px;
  border-bottom: 1px solid hsl(var(--border));
  font-size: 13px;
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

.empty-value {
  color: #94a3b8;
}
</style>
