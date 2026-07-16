<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
  ElAvatar,
  ElButton,
  ElCard,
  ElDescriptions,
  ElDescriptionsItem,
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
import PlaceholderPanel from './panels/placeholder-panel.vue';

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
}>();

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

const cardBalance = computed(() => {
  const cards = detail.value?.cards ?? detail.value?.customerCards ?? [];
  if (cards.length === 0) return '0.00';
  const total = cards.reduce(
    (sum: number, c: any) => sum + Number(c.balance ?? c.remain_amount ?? 0),
    0,
  );
  return total.toFixed(2);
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
  ElMessage.info('消费记录功能开发中');
};
const openCardBalance = () => {
  ElMessage.info('卡余功能开发中');
};

// ===== 收银方式 Tab =====
const activeTab = ref('cash-payment');

const disabledTabs = [
  { key: 'open-card', label: '开卡' },
  { key: 'recharge', label: '充值划卡' },
  { key: 'card-consume', label: '耗卡核销' },
  { key: 'transfer-card', label: '转卡升级' },
  { key: 'refund-card', label: '退卡' },
  { key: 'repay', label: '还款' },
  { key: 'deposit', label: '押金' },
];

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
            <ElDescriptions :column="3" :label-width="84" size="default" label-class-name="desc-label">
              <ElDescriptionsItem label="姓名">
                <span v-if="isWalkIn" class="font-medium">散客收银</span>
                <span v-else>{{ detail.real_name || '-' }}</span>
              </ElDescriptionsItem>
              <ElDescriptionsItem label="手机号">
                {{ detail.phone || '-' }}
              </ElDescriptionsItem>
              <ElDescriptionsItem label="会员等级">
                <ElTag
                  v-if="memberLevelName !== '-'"
                  type="warning"
                  size="small"
                >
                  {{ memberLevelName }}
                </ElTag>
                <span v-else>-</span>
              </ElDescriptionsItem>
              <ElDescriptionsItem label="会员卡号">
                {{ detail.member_card_no || '-' }}
              </ElDescriptionsItem>
              <ElDescriptionsItem label="服务房间" :span="2">
                <ElSelect
                  v-model="serviceInfo.roomId"
                  placeholder="选择房间"
                  filterable
                  style="width: 100%"
                >
                  <ElOption
                    v-for="room in roomOptions"
                    :key="room.id"
                    :label="room.name"
                    :value="room.id"
                  />
                </ElSelect>
              </ElDescriptionsItem>
              <ElDescriptionsItem label="服务禁忌">
                {{ detail.taboo || '-' }}
              </ElDescriptionsItem>
              <ElDescriptionsItem label="累计消费">
                ¥{{ Number(detail.total_paid_amount || 0).toFixed(2) }}
              </ElDescriptionsItem>
              <ElDescriptionsItem label="服务人" :span="2">
                <ElSelect
                  v-model="serviceInfo.beauticianId"
                  placeholder="选择服务人"
                  filterable
                  style="width: 100%"
                >
                  <ElOption
                    v-for="emp in employeeOptions"
                    :key="emp.id"
                    :label="emp.real_name || emp.name"
                    :value="emp.id"
                  />
                </ElSelect>
              </ElDescriptionsItem>
            </ElDescriptions>
          </div>
        </div>
      </div>
    </ElCard>

    <!-- 收银方式 Tab 区 -->
    <ElCard>
      <ElTabs v-model="activeTab">
        <ElTabPane label="现金消费" name="cash-payment">
          <CashPaymentPanel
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
  </div>
</template>

<style scoped>
.customer-info-box {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  padding: 16px;
}

/* 固定列宽，表头窄、内容均分，避免跳动 */
:deep(.el-descriptions__table) {
  table-layout: fixed;
  width: 100%;
}

:deep(.desc-label) {
  width: 72px;
  min-width: 72px;
  max-width: 72px;
  padding: 8px 10px !important;
  font-weight: 500;
  white-space: nowrap;
}

:deep(.el-descriptions__content) {
  width: calc((100% - 72px * 3) / 3);
  min-width: calc((100% - 72px * 3) / 3);
  max-width: calc((100% - 72px * 3) / 3);
  padding: 8px 12px !important;
  word-break: break-all;
  overflow: hidden;
}

/* 确保 ElSelect 在描述列表中撑满 */
:deep(.el-descriptions__content .el-select) {
  width: 100%;
}
</style>
