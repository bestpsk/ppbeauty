<script setup lang="ts">
import { ref, watch } from 'vue';

import { CashierOrderService } from '#/api/cashier/order';
import { DictEnum } from '#/enums';
import { useDictStore } from '#/store/modules/dict';
import {
  ElDescriptions,
  ElDescriptionsItem,
  ElDialog,
  ElEmpty,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

const props = defineProps<{
  modelValue: boolean;
  orderId: string;
}>();

const emit = defineEmits(['update:modelValue']);

const visible = ref(props.modelValue);
watch(
  () => props.modelValue,
  (v) => {
    visible.value = v;
  },
);
watch(visible, (v) => {
  emit('update:modelValue', v);
});

const dictStore = useDictStore();
const loading = ref(false);
const order = ref<any>(null);

// 字典标签映射
const dictMap = ref<Record<string, any[]>>({});
const loadDicts = async () => {
  try {
    const [status, consume, payment] = await Promise.all([
      dictStore.getDictByType(DictEnum.BIZ_ORDER_STATUS),
      dictStore.getDictByType(DictEnum.BIZ_CONSUME_TYPE),
      dictStore.getDictByType(DictEnum.BIZ_PAYMENT_METHOD),
    ]);
    dictMap.value = {
      [DictEnum.BIZ_ORDER_STATUS]: status,
      [DictEnum.BIZ_CONSUME_TYPE]: consume,
      [DictEnum.BIZ_PAYMENT_METHOD]: payment,
    };
  } catch (e) {
    console.error('加载字典失败', e);
  }
};

const getDictLabel = (code: string, value: any): string => {
  const list = dictMap.value[code] || [];
  const item = list.find((o) => String(o.value) === String(value));
  return item?.label ?? String(value ?? '-');
};

const getStatusTagType = (status: any): string => {
  const s = Number(status);
  if (s === 0) return 'warning';
  if (s === 1) return 'success';
  return 'info';
};

const formatTime = (ts?: number) => {
  if (!ts) return '-';
  return new Date(
    typeof ts === 'number' ? ts * 1000 : ts,
  ).toLocaleString('zh-CN', { hour12: false });
};

const itemTypeText = (type: string): string => {
  if (type === 'project') return '项目';
  if (type === 'product') return '产品';
  if (type === 'card') return '卡项';
  return type || '-';
};

const personTypeText = (type: string): string => {
  if (type === 'servicePerson') return '服务人';
  if (type === 'manager') return '管理人';
  if (type === 'department') return '部门';
  return type || '-';
};

const loadDetail = async (id: string) => {
  if (!id) return;
  loading.value = true;
  try {
    const res = await CashierOrderService.get(id);
    order.value = res?.data ?? res;
  } catch (e) {
    console.error('加载订单详情失败', e);
    order.value = null;
  } finally {
    loading.value = false;
  }
};

watch(
  () => props.orderId,
  (id) => {
    if (id && visible.value) {
      loadDetail(id);
    }
  },
);

watch(visible, (v) => {
  if (v && props.orderId) {
    loadDetail(props.orderId);
  }
  if (!v) {
    order.value = null;
  }
});

// 初始化加载字典
loadDicts();
</script>

<template>
  <ElDialog
    v-model="visible"
    append-to-body
    title="订单详情"
    top="5vh"
    width="80%"
  >
    <div v-loading="loading">
      <template v-if="order">
        <!-- 订单基本信息 -->
        <ElDescriptions :column="3" border title="订单基本信息">
          <ElDescriptionsItem label="订单编号">
            {{ order.order_no || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="订单日期">
            {{ order.order_date || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="消费类型">
            {{ getDictLabel(DictEnum.BIZ_CONSUME_TYPE, order.consume_type) }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="客户姓名">
            {{ order.customer_name || '散客' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="客户电话">
            {{ order.customer_phone || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="是否新会员">
            <ElTag :type="order.is_new_customer ? 'success' : 'info'" size="small">
              {{ order.is_new_customer ? '是' : '否' }}
            </ElTag>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="消费金额">
            ¥{{ order.total_amount ?? '0.00' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="折扣">
            {{ order.discount ?? '100' }}%
          </ElDescriptionsItem>
          <ElDescriptionsItem label="应收金额">
            ¥{{ order.receivable_amount ?? '0.00' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="实收金额">
            ¥{{ order.paid_amount ?? '0.00' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="欠费">
            <span :style="{ color: Number(order.debt_amount) > 0 ? '#f56c6c' : '' }">
              ¥{{ order.debt_amount ?? '0.00' }}
            </span>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="付款方式">
            {{ getDictLabel(DictEnum.BIZ_PAYMENT_METHOD, order.payment_method) }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="部门">
            {{ order.department_name || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="录入人">
            {{ order.creator_name || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="审核状态">
            <ElTag :type="getStatusTagType(order.status)" size="small">
              {{ getDictLabel(DictEnum.BIZ_ORDER_STATUS, order.status) }}
            </ElTag>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="审核人">
            {{ order.audit_user_name || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="审核时间">
            {{ formatTime(order.audit_time) }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="凭证号">
            {{ order.voucher_no || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="备注" :span="3">
            {{ order.remark || '-' }}
          </ElDescriptionsItem>
        </ElDescriptions>

        <!-- 消费项目明细 -->
        <h4 class="mt-4 mb-2">消费项目明细</h4>
        <ElTable
          :data="order.order_item || []"
          border
          size="small"
          max-height="240"
        >
          <ElTableColumn label="项目名称" min-width="140" prop="item_name" />
          <ElTableColumn label="类别" min-width="80">
            <template #default="{ row }">
              {{ itemTypeText(row.item_type) }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="数量" min-width="70" prop="quantity" align="right" />
          <ElTableColumn label="单价" min-width="90" prop="unit_price" align="right" />
          <ElTableColumn label="总价" min-width="90" prop="total_price" align="right" />
          <ElTableColumn label="入账价" min-width="90" prop="account_price" align="right" />
          <ElTableColumn label="耗卡金额" min-width="90" prop="card_consumption" align="right" />
          <ElTableColumn label="服务人" min-width="120">
            <template #default="{ row }">
              {{ Array.isArray(row.employee_names) ? row.employee_names.join('、') : (row.employee_names || '-') }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="管理人" min-width="120">
            <template #default="{ row }">
              {{ Array.isArray(row.manager_names) ? row.manager_names.join('、') : (row.manager_names || '-') }}
            </template>
          </ElTableColumn>
        </ElTable>

        <!-- 业绩分成 -->
        <h4 class="mt-4 mb-2">业绩分成</h4>
        <ElTable
          :data="order.performance || []"
          border
          size="small"
          max-height="240"
        >
          <ElTableColumn label="人员类型" min-width="90">
            <template #default="{ row }">
              {{ personTypeText(row.person_type) }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="员工/部门" min-width="120">
            <template #default="{ row }">
              {{ row.employee_name || row.department_name || '-' }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="项目名称" min-width="120">
            <template #default="{ row }">
              {{ row.item_name || '-' }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="业绩比例" min-width="90" prop="ratio" align="right">
            <template #default="{ row }">
              {{ row.ratio }}%
            </template>
          </ElTableColumn>
          <ElTableColumn label="销售业绩" min-width="100" prop="sales_performance" align="right" />
          <ElTableColumn label="可提成业绩" min-width="100" prop="commissionable_performance" align="right" />
          <ElTableColumn label="业绩工资" min-width="100" prop="performance_wage" align="right" />
          <ElTableColumn label="消耗" min-width="90" prop="consumption" align="right" />
          <ElTableColumn label="手工工资" min-width="90" prop="manual_wage" align="right" />
          <ElTableColumn label="项目次" min-width="80" prop="project_count" align="right" />
        </ElTable>

        <ElEmpty v-if="!(order.performance && order.performance.length)" description="暂无业绩分成数据" />
      </template>
      <ElEmpty v-else-if="!loading" description="暂无数据" />
    </div>
  </ElDialog>
</template>
