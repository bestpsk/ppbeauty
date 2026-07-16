<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';

import { Page } from '#/components/page';

import { User, UserPlus } from 'lucide-vue-next';

import {
  ElButton,
  ElCheckbox,
  ElMessage,
  ElOption,
  ElSegmented,
  ElSelect,
  ElTabPane,
  ElTabs,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CashierOrderService } from '#/api/cashier/order';
import type { CashierServiceRecordRow } from '#/api/cashier/types';
import { CustomerService } from '#/api/member/customer';
import { DeptService } from '#/api/hr/dept';

import CashierPanel from './components/cashier-panel.vue';

// ===== 部门列表（传给 CashierPanel） =====
const departments = ref<any[]>([]);

const loadDepartments = async () => {
  try {
    const res = await DeptService.list();
    const raw = res?.items ?? res?.list ?? res?.data?.list ?? res?.data ?? res ?? [];
    departments.value = Array.isArray(raw) ? raw : [];
  } catch (e) {
    console.error('加载部门列表失败', e);
    departments.value = [];
  }
};

// ===== 顾客搜索 =====
const customerOptions = ref<any[]>([]);
const customerLoading = ref(false);
const selectedCustomerId = ref<string>('');

const searchCustomers = async (query: string) => {
  if (!query) {
    customerOptions.value = [];
    return;
  }
  customerLoading.value = true;
  try {
    const res = await CustomerService.getOptions({ keyword: query });
    customerOptions.value = res?.items ?? res?.data ?? res ?? [];
  } catch (e) {
    console.error('搜索顾客失败', e);
    customerOptions.value = [];
  } finally {
    customerLoading.value = false;
  }
};

// ===== Tab 管理 =====
interface CashierTab {
  key: string;
  title: string;
  customerId?: string;
  customer?: any;
  serviceRecordId?: string;
  initialProgress?: string;
  pendingData?: any;
}

const activeTab = ref('service-list');
const cashierTabs = ref<CashierTab[]>([]);

const handleCustomerSelect = async (customerId: string) => {
  if (!customerId) return;
  // 查找顾客选项获取名称
  const opt = customerOptions.value.find(
    (o: any) => o.value === customerId,
  );
  const customerName = opt?.label || opt?.name || '顾客';

  // 创建服务记录（service_progress='已预约'）
  let serviceRecordId = '';
  try {
    const res = await CashierOrderService.createServiceRecord({
      customer_id: customerId,
      customer_name: customerName,
      service_progress: '已预约',
      appointment_time: Math.floor(Date.now() / 1000),
    });
    serviceRecordId = res?.id ?? res?.data?.id ?? '';
    loadServiceRecords();
  } catch (e) {
    console.error('创建服务记录失败', e);
  }

  openCustomerTab(customerId, customerName, serviceRecordId, '已预约');
  selectedCustomerId.value = '';
};

/**
 * 打开顾客收银 Tab（不创建服务记录）
 * 用于点击服务列表行时仅打开 Tab，避免重复创建服务记录
 */
const openCustomerTab = (
  customerId: string,
  customerName: string,
  serviceRecordId?: string,
  initialProgress?: string,
) => {
  if (!customerId) return;
  // 检查是否已有该顾客的 Tab
  const existing = cashierTabs.value.find(
    (t) => t.customerId === customerId,
  );
  if (existing) {
    activeTab.value = existing.key;
    return;
  }
  const tab: CashierTab = {
    key: `customer-${customerId}`,
    title: customerName,
    customerId,
    customer: { real_name: customerName },
    serviceRecordId,
    initialProgress,
  };
  cashierTabs.value.push(tab);
  activeTab.value = tab.key;
};

const handleWalkInCashier = () => {
  const tab: CashierTab = {
    key: `walkin-${Date.now()}`,
    title: '散客',
  };
  cashierTabs.value.push(tab);
  activeTab.value = tab.key;
};

const handleCreateCustomer = () => {
  ElMessage.info('创建客户功能待对接');
};

const handleTabRemove = (tabName: string) => {
  const index = cashierTabs.value.findIndex((t) => t.key === tabName);
  if (index !== -1) {
    cashierTabs.value.splice(index, 1);
    if (activeTab.value === tabName) {
      activeTab.value = 'service-list';
    }
  }
};

// ===== 服务进度筛选 =====
const serviceProgressFilter = ref<string>('全部');
const serviceProgressOptions = [
  '全部',
  '已预约',
  '已签到',
  '服务中',
  '已完成',
  '已取消',
  '退单',
  '挂单',
];

// 跨店消费（框架阶段禁用）
const crossStore = ref(false);

// ===== 服务记录列表 =====
const serviceRecords = ref<CashierServiceRecordRow[]>([]);
const serviceRecordsLoading = ref(false);

const loadServiceRecords = async () => {
  serviceRecordsLoading.value = true;
  try {
    const params: Record<string, any> = {};
    if (serviceProgressFilter.value !== '全部') {
      params.service_progress = serviceProgressFilter.value;
    }
    const res = await CashierOrderService.getServiceRecordList(params);
    serviceRecords.value = res?.items ?? res?.data?.list ?? res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载服务记录失败', e);
    serviceRecords.value = [];
  } finally {
    serviceRecordsLoading.value = false;
  }
};

// ===== 挂单列表 =====
const pendingList = ref<any[]>([]);
const pendingLoading = ref(false);

const loadPendingList = async () => {
  pendingLoading.value = true;
  try {
    // 不传 store_id，后端按租户隔离返回全部
    const res = await CashierOrderService.getPendingList();
    pendingList.value = res?.items ?? res?.data?.list ?? res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载挂单列表失败', e);
    pendingList.value = [];
  } finally {
    pendingLoading.value = false;
  }
};

// ===== 合并服务记录 + 挂单（挂单作为 service_progress='挂单' 的行） =====
const filteredServiceRecords = computed(() => {
  // 挂单转换为类服务记录行
  const pendingRows: any[] = pendingList.value.map((p) => ({
    id: p.id,
    customer_id: p.customer_id,
    customer_name: p.customer_name,
    appointment_time: p.created_at,
    checkin_time: null,
    room_name: null,
    beautician_names: [],
    service_progress: '挂单',
    is_pending: true,
  }));
  return [...serviceRecords.value, ...pendingRows];
});

// ===== 辅助方法 =====
const formatTime = (ts?: number) => {
  if (!ts) return '-';
  return new Date(
    typeof ts === 'number' ? ts * 1000 : ts,
  ).toLocaleString('zh-CN', { hour12: false });
};

const getProgressTagType = (progress: string) => {
  const map: Record<string, string> = {
    已预约: 'info',
    已签到: 'warning',
    服务中: 'primary',
    已完成: 'success',
    已取消: 'info',
    退单: 'danger',
    挂单: 'warning',
  };
  return map[progress] || 'info';
};

const handleCheckin = async (row: any) => {
  try {
    await CashierOrderService.checkinServiceRecord(row.id);
    ElMessage.success('签到成功');
    loadServiceRecords();
  } catch (e) {
    ElMessage.error('签到失败');
  }
};

const handleDeleteRecord = async (row: any) => {
  try {
    if (row.service_progress === '挂单') {
      await CashierOrderService.deletePendingOrder(row.id);
    } else {
      await CashierOrderService.deleteServiceRecord(row.id);
    }
    ElMessage.success('删除成功');
    loadServiceRecords();
    loadPendingList();
  } catch (e) {
    ElMessage.error('删除失败');
  }
};

const handleServiceRecordClick = (row: any) => {
  if (row.customer_id) {
    openCustomerTab(row.customer_id, row.customer_name || '顾客');
  }
};

const handleResumePending = async (pending: any) => {
  try {
    // 获取挂单详情
    const res = await CashierOrderService.getPendingOrder(pending.id);
    const detail = res?.data ?? res ?? {};
    const customerId = detail.customer_id;
    const customerName = detail.customer_name || '顾客';

    // 删除挂单
    await CashierOrderService.deletePendingOrder(pending.id);

    // 创建新的收银 Tab
    if (customerId) {
      const existing = cashierTabs.value.find(
        (t) => t.customerId === customerId,
      );
      if (existing) {
        activeTab.value = existing.key;
      } else {
        const tab: CashierTab = {
          key: `customer-${customerId}`,
          title: customerName,
          customerId,
          customer: { real_name: customerName },
          pendingData: detail.cashier_data ?? null,
        };
        cashierTabs.value.push(tab);
        activeTab.value = tab.key;
      }
    } else {
      // 散客挂单
      const tab: CashierTab = {
        key: `walkin-${Date.now()}`,
        title: '散客',
        pendingData: detail.cashier_data ?? null,
      };
      cashierTabs.value.push(tab);
      activeTab.value = tab.key;
    }

    ElMessage.success('取单成功');
    await loadPendingList();
  } catch (e) {
    ElMessage.error('取单失败');
  }
};

// ===== 订单/挂单事件回调（刷新列表） =====
const handleOrderCreated = () => {
  loadServiceRecords();
};
const handleOrderPending = () => {
  loadPendingList();
  router.push('/cashier/order-management');
};

// ===== 生命周期 =====
onMounted(() => {
  loadDepartments();
  loadPendingList();
  loadServiceRecords();
});
</script>

<template>
  <Page auto-content-height>
    <!-- Tab 区域 -->
    <ElTabs
      v-model="activeTab"
      type="card"
      @tab-remove="handleTabRemove"
    >
      <!-- 默认 Tab：服务收银列表 -->
      <ElTabPane
        key="service-list"
        label="服务收银列表"
        name="service-list"
        :closable="false"
      >
        <!-- 工具栏 -->
        <div class="mb-4 flex flex-wrap items-center gap-4">
          <!-- 服务进度 ElSegmented -->
          <ElSegmented
            v-model="serviceProgressFilter"
            :options="serviceProgressOptions"
            @change="loadServiceRecords"
          />

          <!-- 顾客搜索 -->
          <ElSelect
            v-model="selectedCustomerId"
            placeholder="查找顾客"
            class="member-search-select"
            filterable
            remote
            clearable
            :remote-method="searchCustomers"
            :loading="customerLoading"
            @change="handleCustomerSelect"
          >
            <template #prefix>
              <User class="mr-1 h-4 w-4" />
              <span>会员收银</span>
            </template>
            <ElOption
              v-for="opt in customerOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            />
          </ElSelect>

          <!-- 跨店消费 -->
          <ElCheckbox v-model="crossStore" disabled>跨店消费</ElCheckbox>

          <div class="flex-1" />

          <!-- 操作按钮 -->
          <ElButton type="primary" @click="handleWalkInCashier">
            <User class="mr-1 h-4 w-4" />
            散客收银
          </ElButton>
          <ElButton @click="handleCreateCustomer">
            <UserPlus class="mr-1 h-4 w-4" />
            创建客户
          </ElButton>
        </div>

        <!-- 服务列表表格（合并服务记录 + 挂单） -->
        <ElTable
          v-loading="serviceRecordsLoading || pendingLoading"
          :data="filteredServiceRecords"
          border
          @row-click="handleServiceRecordClick"
        >
          <ElTableColumn label="顾客姓名" min-width="120">
            <template #default="{ row }">
              {{ row.customer_name || '散客' }}
              <ElTag
                v-if="row.service_progress === '挂单'"
                type="warning"
                size="small"
                class="ml-1"
              >
                挂单
              </ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn label="预约时间" min-width="140">
            <template #default="{ row }">
              {{ formatTime(row.appointment_time) }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="签到时间" min-width="140">
            <template #default="{ row }">
              {{ formatTime(row.checkin_time) }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="房间" min-width="80">
            <template #default="{ row }">
              {{ row.room_name || '-' }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="服务人" min-width="120">
            <template #default="{ row }">
              {{ (row.beautician_names || []).join('、') || '-' }}
            </template>
          </ElTableColumn>
          <ElTableColumn label="服务进度" min-width="100">
            <template #default="{ row }">
              <ElTag :type="getProgressTagType(row.service_progress)">
                {{ row.service_progress }}
              </ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn label="操作" width="160">
            <template #default="{ row }">
              <ElButton
                v-if="row.service_progress === '已预约'"
                type="primary"
                size="small"
                link
                @click.stop="handleCheckin(row)"
              >
                签到
              </ElButton>
              <ElButton
                v-if="row.service_progress === '挂单'"
                type="primary"
                size="small"
                link
                @click.stop="handleResumePending(row)"
              >
                取单
              </ElButton>
              <ElButton
                type="danger"
                size="small"
                link
                @click.stop="handleDeleteRecord(row)"
              >
                删除
              </ElButton>
            </template>
          </ElTableColumn>
        </ElTable>
      </ElTabPane>

      <!-- 动态 Tab：顾客/散客收银 -->
      <ElTabPane
        v-for="tab in cashierTabs"
        :key="tab.key"
        :label="tab.title"
        :name="tab.key"
        closable
      >
        <CashierPanel
          :customer-id="tab.customerId"
          :customer="tab.customer"
          :departments="departments"
          :service-record-id="tab.serviceRecordId"
          :initial-progress="tab.initialProgress"
          :pending-data="tab.pendingData"
          @order-created="handleOrderCreated"
          @order-pending="handleOrderPending"
        />
      </ElTabPane>
    </ElTabs>
  </Page>
</template>

<style scoped>
.member-search-select {
  width: 240px;
}

.member-search-select :deep(.el-select__wrapper) {
  background: var(--el-fill-color-light);
  border-radius: 18px;
}
</style>
