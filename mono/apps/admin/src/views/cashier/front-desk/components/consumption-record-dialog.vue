<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElButton,
  ElDatePicker,
  ElDialog,
  ElEmpty,
  ElForm,
  ElFormItem,
  ElInput,
  ElOption,
  ElPagination,
  ElSegmented,
  ElSelect,
  ElTable,
  ElTableColumn,
  ElTag,
  ElTooltip,
} from 'element-plus';

import { CashierOrderService } from '#/api/cashier/order';

const props = defineProps<{
  visible: boolean;
  customerId?: string;
  customerName?: string;
  departments?: Array<{ id: string; name: string }>;
}>();

const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
}>();

const dialogVisible = computed({
  get: () => props.visible,
  set: (val) => emit('update:visible', val),
});

// ===== 部门筛选（ElSegmented 选项卡，对齐单个顾客收银风格） =====
const activeDepartmentTab = ref('all');

const departmentOptions = computed(() => [
  { label: '全部', value: 'all' },
  ...(props.departments || []).map((d) => ({ label: d.name, value: d.id })),
]);

// ===== 筛选条件 =====
const searchForm = ref({
  dateRange: [] as string[],
  consumeType: '',
  orderNo: '',
});

// ===== 分页 =====
const pagination = ref({
  page: 1,
  limit: 10,
  total: 0,
});

// ===== 表格数据 =====
const loading = ref(false);
const tableData = ref<any[]>([]);

// ===== 业务类型映射（用词对齐收银台 Tab） =====
const consumeTypeOptions = [
  { value: 'cash', label: '付款消费' },
  { value: 'open_card', label: '开卡' },
  { value: 'recharge', label: '充值' },
  { value: 'card_consume', label: '卡项消耗' },
  { value: 'card_upgrade', label: '转卡升级' },
  { value: 'repay', label: '还欠款' },
  { value: 'refund', label: '退单' },
  { value: 'deposit', label: '挂账/预收' },
];

const getConsumeTypeLabel = (type: string): string => {
  const item = consumeTypeOptions.find((o) => o.value === type);
  return item ? item.label : type || '-';
};

const getConsumeTypeTagType = (type: string): any => {
  const map: Record<string, string> = {
    cash: 'primary',
    open_card: 'success',
    recharge: 'warning',
    card_consume: 'info',
    card_upgrade: 'primary',
    repay: 'info',
    refund: 'danger',
    deposit: 'warning',
  };
  return map[type] || 'info';
};

// ===== 状态映射 =====
const getStatusLabel = (status: number): string => {
  const map: Record<number, string> = {
    0: '待审核',
    1: '已审核',
    2: '已作废',
  };
  return map[Number(status)] ?? '未知';
};

const getStatusTagType = (status: number): any => {
  const map: Record<number, string> = {
    0: 'warning',
    1: 'success',
    2: 'danger',
  };
  return map[Number(status)] || 'info';
};

// ===== 支付方式映射（对齐后端 payment_method 枚举） =====
const getPaymentMethodLabel = (method: string): string => {
  const map: Record<string, string> = {
    cash: '现金',
    wechat: '微信',
    alipay: '支付宝',
    bank: '银行卡',
    combined: '组合支付',
    group_buy: '团购',
    card: '会员卡',
  };
  return map[method] || method || '-';
};

// ===== 工具方法 =====
const formatDateTime = (row: any): string => {
  const date = row.order_date || '';
  const time = row.order_time
    ? new Date(Number(row.order_time) * 1000).toLocaleTimeString('zh-CN', {
        hour: '2-digit',
        minute: '2-digit',
      })
    : '';
  return time ? `${date} ${time}` : date;
};

const formatPrice = (val: any): string => {
  return Number(val || 0).toFixed(2);
};

// 构建订单明细摘要（后端 orderItem 字段：item_name, quantity, unit_price, total_price）
const buildItemsSummary = (row: any): string => {
  const items = row.order_item || row.orderItem || [];
  if (!Array.isArray(items) || items.length === 0) return '-';
  const parts = items.map((it: any) => {
    const name = it.item_name || '-';
    const qty = it.quantity ?? 1;
    return `${name}×${qty}`;
  });
  const text = parts.join('、');
  return text.length > 20 ? `${text.slice(0, 20)}...` : text;
};

// 构建订单明细完整 tooltip 内容
const buildItemsDetail = (row: any): string[] => {
  const items = row.order_item || row.orderItem || [];
  if (!Array.isArray(items) || items.length === 0) return [];
  return items.map((it: any) => {
    const name = it.item_name || '-';
    const qty = it.quantity ?? 1;
    const price = Number(it.unit_price || 0);
    return `${name}×${qty}（¥${price.toFixed(2)}）`;
  });
};

// ===== 数据加载 =====
const loadData = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const params: Record<string, any> = {
      customer_id: props.customerId,
      consume_type: searchForm.value.consumeType,
      order_no: searchForm.value.orderNo,
      page: pagination.value.page,
      limit: pagination.value.limit,
    };

    // 部门筛选
    if (activeDepartmentTab.value !== 'all') {
      params.department_id = activeDepartmentTab.value;
    }

    // 日期范围
    if (
      Array.isArray(searchForm.value.dateRange) &&
      searchForm.value.dateRange.length === 2
    ) {
      params.date_start = searchForm.value.dateRange[0];
      params.date_end = searchForm.value.dateRange[1];
    }

    const res = await CashierOrderService.list(params);
    const data = res?.data ?? res ?? {};
    tableData.value = data.items || data.list || [];
    pagination.value.total = Number(data.total || 0);
  } catch (e) {
    console.error('加载消费记录失败', e);
    tableData.value = [];
    pagination.value.total = 0;
  } finally {
    loading.value = false;
  }
};

// ===== 事件处理 =====
const handleSearch = () => {
  pagination.value.page = 1;
  loadData();
};

const handleReset = () => {
  searchForm.value = {
    dateRange: [],
    consumeType: '',
    orderNo: '',
  };
  pagination.value.page = 1;
  loadData();
};

const handleTabChange = () => {
  pagination.value.page = 1;
  loadData();
};

const handlePageChange = (page: number) => {
  pagination.value.page = page;
  loadData();
};

const handleSizeChange = (size: number) => {
  pagination.value.limit = size;
  pagination.value.page = 1;
  loadData();
};

// ===== 弹窗打开时加载数据 =====
watch(
  () => props.visible,
  (val) => {
    if (val) {
      activeDepartmentTab.value = 'all';
      searchForm.value = { dateRange: [], consumeType: '', orderNo: '' };
      pagination.value.page = 1;
      loadData();
    }
  },
);
</script>

<template>
  <ElDialog
    v-model="dialogVisible"
    title="顾客消费记录"
    width="80%"
    :close-on-click-modal="false"
    append-to-body
    class="consumption-record-dialog"
  >
    <div v-loading="loading">
      <div v-if="customerName" class="record-customer-name">
        {{ customerName }} 的消费记录
      </div>

      <div class="department-filter">
        <ElSegmented
          v-model="activeDepartmentTab"
          :options="departmentOptions"
          @change="handleTabChange"
        />
      </div>

      <!-- 筛选条件栏 -->
      <ElForm :inline="true" size="small" class="record-search-form">
        <ElFormItem label="日期">
          <ElDatePicker
            v-model="searchForm.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            style="width: 240px"
          />
        </ElFormItem>
        <ElFormItem label="业务类型">
          <ElSelect
            v-model="searchForm.consumeType"
            placeholder="全部"
            clearable
            style="width: 130px"
          >
            <ElOption
              v-for="opt in consumeTypeOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="订单号">
          <ElInput
            v-model="searchForm.orderNo"
            placeholder="输入订单号"
            clearable
            style="width: 160px"
          />
        </ElFormItem>
        <ElFormItem class="search-actions">
          <ElButton type="primary" size="small" @click="handleSearch">
            查询
          </ElButton>
          <ElButton size="small" @click="handleReset">重置</ElButton>
        </ElFormItem>
      </ElForm>

      <!-- 消费记录表格 -->
      <ElTable
        v-if="tableData.length > 0"
        :data="tableData"
        size="small"
        border
        stripe
        max-height="420"
      >
        <ElTableColumn
          label="订单号"
          width="190"
          prop="order_no"
          show-overflow-tooltip
        />
        <ElTableColumn label="消费时间" width="160">
          <template #default="{ row }">
            {{ formatDateTime(row) }}
          </template>
        </ElTableColumn>
        <ElTableColumn
          label="部门"
          width="100"
          prop="department_name"
        />
        <ElTableColumn label="业务类型" width="100" align="center">
          <template #default="{ row }">
            <ElTag :type="getConsumeTypeTagType(row.consume_type)" size="small">
              {{ getConsumeTypeLabel(row.consume_type) }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="消费内容" min-width="200">
          <template #default="{ row }">
            <ElTooltip
              v-if="buildItemsDetail(row).length > 0"
              placement="top"
              :show-after="300"
            >
              <template #content>
                <div class="record-tooltip">
                  <div
                    v-for="(line, idx) in buildItemsDetail(row)"
                    :key="idx"
                  >
                    {{ line }}
                  </div>
                </div>
              </template>
              <span class="record-summary">{{ buildItemsSummary(row) }}</span>
            </ElTooltip>
            <span v-else class="text-muted">-</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="总金额" width="100" align="right">
          <template #default="{ row }">
            ¥{{ formatPrice(row.total_amount) }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="实付" width="100" align="right">
          <template #default="{ row }">
            <span class="text-success">¥{{ formatPrice(row.paid_amount) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="支付方式" width="90" align="center">
          <template #default="{ row }">
            {{ getPaymentMethodLabel(row.payment_method) }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="状态" width="80" align="center">
          <template #default="{ row }">
            <ElTag :type="getStatusTagType(row.status)" size="small">
              {{ getStatusLabel(row.status) }}
            </ElTag>
          </template>
        </ElTableColumn>
      </ElTable>
      <ElEmpty v-else description="暂无消费记录" :image-size="60" />

      <!-- 分页 -->
      <div v-if="pagination.total > 0" class="record-pagination">
        <ElPagination
          :current-page="pagination.page"
          :page-size="pagination.limit"
          :total="pagination.total"
          :page-sizes="[10, 20, 50]"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @current-change="handlePageChange"
          @size-change="handleSizeChange"
        />
      </div>
    </div>
  </ElDialog>
</template>

<style scoped>
.record-customer-name {
  margin-bottom: 12px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

/* 部门选项卡（对齐单个顾客收银风格） */
.department-filter {
  margin-bottom: 12px;
}
.department-filter :deep(.el-segmented) {
  --el-segmented-item-selected-bg-color: var(--el-color-primary);
  --el-segmented-item-selected-color: #fff;
}

/* 筛选条件区：强制一行显示 + 美化 */
.record-search-form {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
  padding: 10px 12px;
  background: var(--el-fill-color-light);
  border-radius: 6px;
}
.record-search-form :deep(.el-form-item) {
  margin-bottom: 0;
  margin-right: 0;
}
.record-search-form :deep(.el-form-item__label) {
  font-size: 13px;
}
.search-actions {
  margin-left: auto;
}

.record-summary {
  cursor: pointer;
  color: var(--el-text-color-regular);
}

.record-tooltip {
  max-width: 280px;
  font-size: 12px;
  line-height: 1.7;
}

.record-tooltip div {
  word-break: break-all;
}

.record-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
}

.text-success {
  color: var(--el-color-success);
  font-weight: 600;
}

.text-muted {
  color: var(--el-text-color-secondary);
}
</style>
