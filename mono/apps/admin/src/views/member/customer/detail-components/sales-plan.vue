<script setup lang="ts">
import { ref, watch } from 'vue';

import {
  ElButton,
  ElCard,
  ElEmpty,
  ElMessageBox,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CustomerSalesPlanService } from '#/api/member/customer-archive/sales-plan';

import SalesPlanForm from './dialogs/sales-plan-form.vue';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const list = ref<any[]>([]);
const loading = ref(false);

// 表单对话框状态
const formVisible = ref(false);
const formPlanId = ref<string>('');
const formReadonly = ref(false);

// 状态映射
const statusMap: Record<number, { label: string; type: 'info' | 'success' | 'warning' | 'danger' }> = {
  0: { label: '待跟进', type: 'info' },
  1: { label: '已成交', type: 'success' },
  2: { label: '未成交', type: 'warning' },
  3: { label: '已取消', type: 'danger' },
};

// 方案类型映射
const planTypeMap: Record<string, string> = {
  package: '套餐方案',
  single: '单品推荐',
  combo: '组合方案',
};

const loadList = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res: any = await CustomerSalesPlanService.list({
      EQ_customer_id: props.customerId,
      page: 1,
      limit: 100,
    });
    list.value = res?.items ?? res?.data?.list ?? res?.data ?? res?.list ?? [];
  } catch (e) {
    console.error('加载开单方案失败', e);
    list.value = [];
  } finally {
    loading.value = false;
  }
};

const handleAdd = () => {
  formPlanId.value = '';
  formReadonly.value = false;
  formVisible.value = true;
};

const handleView = (row: any) => {
  formPlanId.value = row.id;
  formReadonly.value = true;
  formVisible.value = true;
};

const handleEdit = (row: any) => {
  formPlanId.value = row.id;
  formReadonly.value = false;
  formVisible.value = true;
};

const handleDelete = async (row: any) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除方案「${row.plan_name}」吗？`,
      '提示',
      { type: 'warning' },
    );
    await CustomerSalesPlanService.delete(row.id);
    await loadList();
  } catch (e) {
    // 用户取消或删除失败
    if (e !== 'cancel') {
      console.error('删除开单方案失败', e);
    }
  }
};

const onFormSuccess = async () => {
  await loadList();
};

// 格式化时间
const formatTime = (val: any): string => {
  if (!val) return '-';
  const ts = typeof val === 'number' ? val * 1000 : Date.parse(val);
  if (isNaN(ts)) return '-';
  return new Date(ts).toLocaleString('zh-CN', { hour12: false });
};

// 初始加载
watch(() => props.customerId, loadList, { immediate: true });
</script>

<template>
  <div>
    <ElCard v-loading="loading" shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">开单方案</span>
          <ElButton type="primary" size="small" @click="handleAdd">新增方案</ElButton>
        </div>
      </template>

      <ElTable v-if="list.length" :data="list" border>
        <ElTableColumn prop="plan_name" label="方案名称" min-width="160" show-overflow-tooltip />
        <ElTableColumn prop="plan_type" label="方案类型" min-width="100">
          <template #default="{ row }">
            <ElTag v-if="row.plan_type" type="info">
              {{ planTypeMap[row.plan_type] || row.plan_type }}
            </ElTag>
            <span v-else>-</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="total_amount" label="方案总额" min-width="120" align="right">
          <template #default="{ row }">
            ¥{{ Number(row.total_amount || 0).toFixed(2) }}
          </template>
        </ElTableColumn>
        <ElTableColumn prop="actual_amount" label="实收金额" min-width="120" align="right">
          <template #default="{ row }">
            ¥{{ Number(row.actual_amount || 0).toFixed(2) }}
          </template>
        </ElTableColumn>
        <ElTableColumn prop="is_deal" label="成交" min-width="80" align="center">
          <template #default="{ row }">
            <ElTag :type="row.is_deal === 1 ? 'success' : 'info'" size="small">
              {{ row.is_deal === 1 ? '已成交' : '未成交' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="status" label="状态" min-width="100">
          <template #default="{ row }">
            <ElTag :type="statusMap[row.status]?.type || 'info'">
              {{ statusMap[row.status]?.label || row.status }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="sales_name" label="销售人" min-width="100" />
        <ElTableColumn label="创建时间" min-width="160">
          <template #default="{ row }">
            {{ formatTime(row.created_date || row.created_at) }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <ElButton type="primary" link size="small" @click="handleView(row)">查看</ElButton>
            <ElButton type="primary" link size="small" @click="handleEdit(row)">编辑</ElButton>
            <ElButton type="danger" link size="small" @click="handleDelete(row)">删除</ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <ElEmpty v-else description="暂无开单方案" />
    </ElCard>

    <!-- 开单方案表单对话框 -->
    <SalesPlanForm
      v-model="formVisible"
      :customer-id="props.customerId"
      :plan-id="formPlanId"
      :readonly="formReadonly"
      @success="onFormSuccess"
    />
  </div>
</template>

<style scoped>
.section-card {
  border-radius: 8px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.section-title {
  font-size: 15px;
  font-weight: 600;
  position: relative;
  padding-left: 10px;
}

.section-title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 14px;
  background: var(--el-color-primary);
  border-radius: 2px;
}
</style>
