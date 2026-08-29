<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
  ElAlert,
  ElAvatar,
  ElButton,
  ElCard,
  ElMessage,
  ElOption,
  ElSegmented,
  ElSelect,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';

import { requestClient } from '#/api/request';
import { CashierOrderService } from '#/api/cashier/order';
import { CustomerService } from '#/api/member/customer';

import CashPaymentPanel from './panels/cash-payment-panel.vue';
import OpenCardPanel from './panels/open-card-panel.vue';
import PlaceholderPanel from './panels/placeholder-panel.vue';
import CardConsumePanel from './panels/card-consume-panel.vue';
import RechargePanel from './panels/recharge-panel.vue';
import RefundCardPanel from './panels/refund-card-panel.vue';
import TransferCardPanel from './panels/transfer-card-panel.vue';
import QuickCreateCustomerDialog from './quick-create-customer-dialog.vue';
import CardBalanceDialog from './card-balance-dialog.vue';
import ConsumptionRecordDialog from './consumption-record-dialog.vue';

const props = defineProps<{
  customerId?: string;
  customer?: any;
  departments: any[];
  serviceRecordId?: string;
  initialProgress?: string;
  pendingData?: any;
}>();

const emit = defineEmits<{
  (e: 'order-created', res: any): void;
  (e: 'order-pending'): void;
  (e: 'customer-quick-created', customer: { id: string; phone: string; real_name: string }): void;
}>();

// ===== 散客快速创建客户 =====
const quickCreateVisible = ref(false);

const handleQuickCreated = (customer: { id: string; phone: string; real_name: string }) => {
  quickCreateVisible.value = false;
  emit('customer-quick-created', customer);
  ElMessage.success(`客户 ${customer.real_name || customer.phone} 创建成功`);
};

// ===== 部门选择（跟顾客走） =====
const currentDepartmentId = ref<string>('');

const departmentOptions = computed(() =>
  Array.isArray(props.departments)
    ? props.departments.map((d) => ({ label: d.name, value: d.id }))
    : [],
);

// 部门列表加载后默认选中第一个
watch(
  () => props.departments,
  (val) => {
    if (Array.isArray(val) && val.length > 0 && !currentDepartmentId.value) {
      currentDepartmentId.value = val[0].id;
    }
  },
  { immediate: true },
);

// ===== 顾客详情 =====
const detail = ref<any>({});
const loading = ref(false);

const isWalkIn = computed(() => !props.customerId);

const avatarText = computed(() => {
  const name = detail.value?.real_name;
  if (name) return name.charAt(0);
  const phone = detail.value?.phone ?? '';
  return phone.slice(-4) || '?';
});

const memberLevelName = computed(() => {
  const levels = detail.value?.memberLevels ?? [];
  if (levels.length === 0) return '-';
  return levels[0]?.level?.level_name ?? '-';
});

const loadDetail = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await CustomerService.getDetail(props.customerId);
    detail.value = res?.data ?? res ?? {};
  } catch (e) {
    console.error('加载顾客详情失败', e);
  } finally {
    loading.value = false;
  }
};

// ===== 服务进度管理（顶部右侧 ElSegmented） =====
const serviceProgressStatus = ref('已预约');
const serviceProgressOptions = [
  '已预约',
  '已签到',
  '服务中',
  '已完成',
  '已取消',
  '退单',
];

const handleProgressChange = async (val: string | number) => {
  serviceProgressStatus.value = String(val);
  if (props.serviceRecordId) {
    try {
      await CashierOrderService.updateServiceProgress(
        props.serviceRecordId,
        String(val),
      );
    } catch (e) {
      console.error('更新服务进度失败', e);
    }
  }
};

// ===== 服务房间 / 服务人下拉框（嵌入 ElDescriptions） =====
const serviceInfo = ref<{ roomId: string; beauticianId: string }>({
  roomId: '',
  beauticianId: '',
});

// 房间选项（框架阶段为空数组，后续对接房间管理模块）
const roomOptions = ref<any[]>([]);

// 员工选项（按当前部门筛选）
const employeeOptions = ref<any[]>([]);
const loadEmployees = async () => {
  if (!currentDepartmentId.value) {
    employeeOptions.value = [];
    return;
  }
  try {
    const params: Record<string, any> = { format: 'select' };
    if (currentDepartmentId.value) params.dept_id = currentDepartmentId.value;
    const res = await requestClient.get('/system/admin', { params });
    employeeOptions.value =
      res?.items ?? res?.data?.list ?? res?.data ?? (Array.isArray(res) ? res : []);
  } catch (e) {
    console.error('加载员工列表失败', e);
    employeeOptions.value = [];
  }
};

// 部门切换时重新加载员工
watch(currentDepartmentId, () => {
  loadEmployees();
});

// 消费记录 / 卡余弹窗（框架阶段用 ElMessage 占位）
const openConsumptionRecord = () => {
  consumptionRecordVisible.value = true;
};
const consumptionRecordVisible = ref(false);
const cardBalanceVisible = ref(false);
const openCardBalance = () => {
  cardBalanceVisible.value = true;
};

// ===== 收银方式 Tab =====
const activeTab = ref('cash-payment');

const disabledTabs = [
  { key: 'repay', label: '还款' },
  { key: 'deposit', label: '押金' },
];

// 挂单恢复时根据 consume_type 自动切换 Tab
const consumeTypeToTab: Record<string, string> = {
  cash: 'cash-payment',
  open_card: 'open-card',
  card_consume: 'card-consume',
  recharge: 'recharge',
  recharge_swipe: 'recharge',
  card_upgrade: 'transfer-card',
  refund: 'refund-card',
};

watch(
  () => props.pendingData,
  (val) => {
    if (val?.consume_type && consumeTypeToTab[val.consume_type]) {
      activeTab.value = consumeTypeToTab[val.consume_type];
    }
  },
  { immediate: true },
);

// ===== 生命周期 =====
watch(
  () => props.customerId,
  () => {
    loadDetail();
  },
  { immediate: true },
);

onMounted(() => {
  if (props.initialProgress) {
    serviceProgressStatus.value = props.initialProgress;
  }
  if (props.customerId) {
    loadDetail();
  }
  // 初始化加载员工列表
  loadEmployees();
});
</script>

<template>
  <div class="space-y-4">
    <!-- 顾客信息 + 服务信息（合并到一个 Card） -->
    <ElCard v-loading="loading">
      <!-- 部门选项卡 + 操作按钮 + 服务进度（同一行） -->
      <div class="mb-4 flex items-center justify-between gap-4">
        <ElSegmented
          v-if="departmentOptions.length > 0"
          v-model="currentDepartmentId"
          :options="departmentOptions"
        />
        <div class="flex items-center gap-4">
          <ElButton size="small" @click="openConsumptionRecord">消费记录</ElButton>
          <ElButton size="small" @click="openCardBalance">卡余</ElButton>
          <ElSegmented
            v-model="serviceProgressStatus"
            :options="serviceProgressOptions"
            @change="handleProgressChange"
          />
        </div>
      </div>
      <div class="customer-info-box">
        <div class="flex items-start gap-4">
          <ElAvatar :size="64" :src="detail.avatar || undefined">
            {{ avatarText }}
          </ElAvatar>
          <div class="flex-1">
            <div class="member-info-grid">
              <div class="info-item">
                <span class="info-label">姓名</span>
                <span class="info-value">
                  <span v-if="isWalkIn" class="font-medium">散客收银</span>
                  <span v-else>{{ detail.real_name || '-' }}</span>
                </span>
              </div>
              <div class="info-item">
                <span class="info-label">手机号</span>
                <span class="info-value">{{ detail.phone || '-' }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">会员等级</span>
                <span class="info-value">
                  <ElTag
                    v-if="memberLevelName !== '-'"
                    type="warning"
                    size="small"
                  >
                    {{ memberLevelName }}
                  </ElTag>
                  <span v-else>-</span>
                </span>
              </div>
              <div class="info-item">
                <span class="info-label">服务房间</span>
                <span class="info-value">
                  <ElSelect
                    v-model="serviceInfo.roomId"
                    placeholder="选择房间"
                    filterable
                  >
                    <ElOption
                      v-for="room in roomOptions"
                      :key="room.id"
                      :label="room.name"
                      :value="room.id"
                    />
                  </ElSelect>
                </span>
              </div>
              <div class="info-item">
                <span class="info-label">会员卡号</span>
                <span class="info-value">{{ detail.member_card_no || '-' }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">服务禁忌</span>
                <span class="info-value">{{ detail.taboo || '-' }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">累计消费</span>
                <span class="info-value">
                  ¥{{ Number(detail.total_paid_amount || 0).toFixed(2) }}
                </span>
              </div>
              <div class="info-item">
                <span class="info-label">服务人</span>
                <span class="info-value">
                  <ElSelect
                    v-model="serviceInfo.beauticianId"
                    placeholder="选择服务人"
                    filterable
                  >
                    <ElOption
                      v-for="emp in employeeOptions"
                      :key="emp.id"
                      :label="emp.real_name || emp.name"
                      :value="emp.id"
                    />
                  </ElSelect>
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </ElCard>

    <!-- 散客模式提示条 -->
    <ElAlert
      v-if="isWalkIn"
      type="warning"
      :closable="false"
      show-icon
      style="margin-bottom: 12px"
    >
      <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
        <span>散客模式：开卡 / 卡项消耗 / 充值 / 划卡需先创建客户</span>
        <ElButton type="primary" size="small" @click="quickCreateVisible = true">
          快速创建客户
        </ElButton>
      </div>
    </ElAlert>

    <!-- 收银方式 Tab 区 -->
    <ElCard>
      <ElTabs v-model="activeTab">
        <ElTabPane label="付款消费" name="cash-payment">
          <CashPaymentPanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane label="开卡" name="open-card">
          <OpenCardPanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane label="卡项消耗" name="card-consume">
          <CardConsumePanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane label="充值划卡" name="recharge">
          <RechargePanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane label="转卡升级" name="transfer-card">
          <TransferCardPanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane label="退单" name="refund-card">
          <RefundCardPanel
            :customer-id="customerId"
            :customer="detail"
            :department-id="currentDepartmentId"
            :pending-data="props.pendingData"
            @order-created="(res: any) => emit('order-created', res)"
            @order-pending="() => emit('order-pending')"
          />
        </ElTabPane>
        <ElTabPane
          v-for="tab in disabledTabs"
          :key="tab.key"
          :label="tab.label"
          :name="tab.key"
          disabled
        >
          <PlaceholderPanel :title="`${tab.label}功能开发中`" />
        </ElTabPane>
      </ElTabs>
    </ElCard>

    <!-- 散客快速创建客户对话框 -->
    <QuickCreateCustomerDialog
      v-model:visible="quickCreateVisible"
      @created="handleQuickCreated"
    />

    <!-- 顾客卡余弹窗 -->
    <CardBalanceDialog
      v-model:visible="cardBalanceVisible"
      :customer-id="customerId"
      :customer-name="detail.real_name || ''"
    />

    <!-- 顾客消费记录弹窗 -->
    <ConsumptionRecordDialog
      v-model:visible="consumptionRecordVisible"
      :customer-id="customerId"
      :customer-name="detail.real_name || ''"
      :departments="props.departments"
    />
  </div>
</template>

<style scoped>
.customer-info-box {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  padding: 16px;
}

/* 会员信息：自定义 4 列 Grid 布局，统一高度与对齐 */
.member-info-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px 8px;
  width: 100%;
}

.info-item {
  display: flex;
  align-items: center;
  min-height: 32px;
  overflow: hidden;
}

.info-label {
  width: 72px;
  min-width: 72px;
  font-weight: 500;
  white-space: nowrap;
  color: var(--el-text-color-regular);
}

.info-value {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* 确保 ElSelect 在 Grid 单元格中撑满且不换行 */
.info-value .el-select {
  width: 100%;
}

:deep(.info-value .el-select .el-select__wrapper) {
  flex-wrap: nowrap;
  height: 32px;
  overflow: hidden;
}

:deep(.info-value .el-select .el-select__selection) {
  flex-wrap: nowrap;
  overflow: hidden;
}

:deep(.info-value .el-select .el-select__input-wrapper) {
  flex: 1;
  min-width: 0;
}

:deep(.info-value .el-select .el-select__input) {
  min-width: 0 !important;
  width: 100%;
}

:deep(.info-value .el-select .el-select__placeholder),
:deep(.info-value .el-select .el-select__selected-item) {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
