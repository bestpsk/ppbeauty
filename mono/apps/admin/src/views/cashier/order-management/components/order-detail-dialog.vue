<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import { CardRefundService } from '#/api/cashier/card-refund';
import { CashierOrderService } from '#/api/cashier/order';
import { DictEnum } from '#/enums';
import { useDictStore } from '#/store/modules/dict';
import {
  ElButton,
  ElDescriptions,
  ElDescriptionsItem,
  ElDialog,
  ElEmpty,
  ElMessage,
  ElMessageBox,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

const props = defineProps<{
  modelValue: boolean;
  orderId: string;
}>();

const emit = defineEmits(['update:modelValue', 'refresh']);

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

const getStatusTagType = (status: any): 'danger' | 'info' | 'primary' | 'success' | 'warning' => {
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

// ===== 退卡单审核 =====
const isRefundOrder = computed(
  () => order.value?.consume_type === 'refund',
);

const isRefundPending = computed(
  () => isRefundOrder.value && Number(order.value?.status) === 0,
);

// 退款方式文本
const refundMethodText = (method: string): string => {
  const map: Record<string, string> = {
    original: '原路退回',
    bank: '银行转账',
    cash: '现金退款',
  };
  return map[method] || method || '-';
};

// 退单明细（从 order_item.extra_data 提取，支持退卡/退项目/退产品混合）
const refundItems = computed(() => {
  if (!isRefundOrder.value) return [];
  const items = order.value?.order_item || [];
  return items.map((item: any) => {
    const extra = item.extra_data || {};
    const refundType = extra.refund_type || '';
    return {
      refund_type: refundType,
      item_name: extra.card_name || extra.item_name || item.item_name || '-',
      // 退卡字段
      card_no: extra.card_no || '-',
      card_type: extra.card_type,
      balance: extra.snapshot?.balance ?? 0,
      bonus_balance: extra.snapshot?.bonus_balance ?? 0,
      refund_before: extra.calc_detail?.refund_amount_before_deduction ?? 0,
      fee: extra.deduction?.fee ?? 0,
      card_cost: extra.deduction?.card_cost ?? 0,
      penalty: extra.deduction?.penalty ?? 0,
      // 退项目/退产品字段
      refund_quantity: extra.refund_quantity ?? 0,
      unit_price: extra.unit_price ?? 0,
      original_quantity: extra.original_quantity ?? 0,
      // 通用字段
      final_refund: extra.final_refund_amount ?? item.total_price ?? 0,
      original_order_no: extra.original_order_no || '-',
    };
  });
});

// 退款信息（从 payment_info 提取）
const refundPaymentInfo = computed(() => order.value?.payment_info || {});

const handleAuditPass = async () => {
  try {
    await ElMessageBox.confirm(
      '确认审核通过？将执行退单并生成负业绩单回冲原业绩。',
      '审核确认',
      { type: 'warning', confirmButtonText: '确认通过', cancelButtonText: '取消' },
    );
    loading.value = true;
    await CardRefundService.audit(props.orderId);
    ElMessage.success('审核通过，退单已执行');
    emit('refresh');
    visible.value = false;
  } catch (e: any) {
    if (e !== 'cancel' && e?.message) {
      ElMessage.error(e.message);
    }
  } finally {
    loading.value = false;
  }
};

const handleAuditReject = async () => {
  try {
    const { value } = await ElMessageBox.prompt('请填写驳回原因', '审核驳回', {
      type: 'warning',
      confirmButtonText: '确认驳回',
      cancelButtonText: '取消',
      inputPlaceholder: '驳回原因（必填）',
      inputValidator: (val: string) => !!val?.trim() || '请填写驳回原因',
    });
    loading.value = true;
    await CardRefundService.reject(props.orderId, value.trim());
    ElMessage.success('已驳回，退单已取消');
    emit('refresh');
    visible.value = false;
  } catch (e: any) {
    if (e !== 'cancel' && e?.message) {
      ElMessage.error(e.message);
    }
  } finally {
    loading.value = false;
  }
};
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
          <ElTableColumn label="消耗金额" min-width="90" prop="card_consumption" align="right" />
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
          <ElTableColumn label="消耗金额" min-width="90" prop="consumption" align="right" />
          <ElTableColumn label="手工工资" min-width="90" prop="manual_wage" align="right" />
          <ElTableColumn label="项目次" min-width="80" prop="project_count" align="right" />
        </ElTable>

        <ElEmpty v-if="!(order.performance && order.performance.length)" description="暂无业绩分成数据" />

        <!-- 退单明细（仅退款单显示，支持退卡/退项目/退产品混合） -->
        <template v-if="isRefundOrder">
          <h4 class="mt-4 mb-2">退单明细</h4>
          <ElTable
            :data="refundItems"
            border
            size="small"
            max-height="240"
          >
            <ElTableColumn label="类型" min-width="80">
              <template #default="{ row }">
                <ElTag
                  :type="row.refund_type === 'card' ? 'success' : row.refund_type === 'project' ? 'primary' : 'warning'"
                  size="small"
                >
                  {{ row.refund_type === 'card' ? '退卡' : row.refund_type === 'project' ? '退项目' : '退产品' }}
                </ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn label="名称" min-width="140" prop="item_name" />
            <ElTableColumn label="卡号" min-width="100">
              <template #default="{ row }">
                {{ row.refund_type === 'card' ? row.card_no : '-' }}
              </template>
            </ElTableColumn>
            <ElTableColumn label="退数量/核算" min-width="100" align="right">
              <template #default="{ row }">
                <template v-if="row.refund_type === 'card'">
                  ¥{{ Number(row.refund_before).toFixed(2) }}
                </template>
                <template v-else>
                  {{ row.refund_quantity }}
                </template>
              </template>
            </ElTableColumn>
            <ElTableColumn label="单价" min-width="90" align="right">
              <template #default="{ row }">
                <template v-if="row.refund_type === 'card'">-</template>
                <template v-else>¥{{ Number(row.unit_price).toFixed(2) }}</template>
              </template>
            </ElTableColumn>
            <ElTableColumn v-if="refundItems.some((r: any) => r.refund_type === 'card')" label="扣除项" min-width="120" align="right">
              <template #default="{ row }">
                <template v-if="row.refund_type === 'card'">
                  手续¥{{ Number(row.fee).toFixed(2) }} 工本¥{{ Number(row.card_cost).toFixed(2) }} 违约¥{{ Number(row.penalty).toFixed(2) }}
                </template>
                <template v-else>-</template>
              </template>
            </ElTableColumn>
            <ElTableColumn label="应退金额" min-width="100" align="right">
              <template #default="{ row }">
                <span style="color: #f56c6c; font-weight: 600">
                  ¥{{ Number(row.final_refund).toFixed(2) }}
                </span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="原订单号" min-width="130" prop="original_order_no" />
          </ElTable>

          <!-- 退款信息 -->
          <ElDescriptions :column="3" border title="退款信息" class="mt-4">
            <ElDescriptionsItem label="退款方式">
              {{ refundMethodText(refundPaymentInfo.refund_method) }}
            </ElDescriptionsItem>
            <ElDescriptionsItem label="总扣除金额">
              ¥{{ Number(refundPaymentInfo.total_deduction || 0).toFixed(2) }}
            </ElDescriptionsItem>
            <ElDescriptionsItem label="退款总额">
              <span style="color: #f56c6c; font-weight: 600">
                ¥{{ Number(refundPaymentInfo.total_refund_amount || 0).toFixed(2) }}
              </span>
            </ElDescriptionsItem>
            <ElDescriptionsItem v-if="refundPaymentInfo.refund_method === 'bank'" label="开户行">
              {{ refundPaymentInfo.bank_info?.bank_name || '-' }}
            </ElDescriptionsItem>
            <ElDescriptionsItem v-if="refundPaymentInfo.refund_method === 'bank'" label="户名">
              {{ refundPaymentInfo.bank_info?.account_name || '-' }}
            </ElDescriptionsItem>
            <ElDescriptionsItem v-if="refundPaymentInfo.refund_method === 'bank'" label="银行卡号">
              {{ refundPaymentInfo.bank_info?.bank_card || '-' }}
            </ElDescriptionsItem>
            <ElDescriptionsItem label="退单执行状态">
              <ElTag :type="refundPaymentInfo.refund_executed ? 'success' : 'warning'" size="small">
                {{ refundPaymentInfo.refund_executed ? '已执行' : '待执行' }}
              </ElTag>
            </ElDescriptionsItem>
          </ElDescriptions>
        </template>
      </template>
      <ElEmpty v-else-if="!loading" description="暂无数据" />
    </div>

    <!-- 退卡审核按钮（仅退款单待审核时显示） -->
    <template v-if="isRefundPending" #footer>
      <div style="text-align: right">
        <ElButton @click="visible = false">关闭</ElButton>
        <ElButton type="danger" :loading="loading" @click="handleAuditReject">
          审核驳回
        </ElButton>
        <ElButton type="primary" :loading="loading" @click="handleAuditPass">
          审核通过
        </ElButton>
      </div>
    </template>
  </ElDialog>
</template>
