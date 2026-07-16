<script setup lang="ts">
import { ref, watch } from 'vue';

import {
  ElButton,
  ElCard,
  ElDatePicker,
  ElDialog,
  ElEmpty,
  ElForm,
  ElFormItem,
  ElInput,
  ElMessage,
  ElMessageBox,
  ElOption,
  ElRate,
  ElSelect,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CustomerVisitService } from '#/api/member/customer-visit';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const list = ref<any[]>([]);
const loading = ref(false);
const dialogVisible = ref(false);
const submitLoading = ref(false);

// 表单数据
const formData = ref<any>({
  customer_id: '',
  visit_type: 1,
  satisfaction: 0,
  visit_time: Math.floor(Date.now() / 1000),
  content: '',
  next_visit_time: null,
});

// 回访类型映射
const visitTypeMap: Record<number, { label: string; type: string }> = {
  1: { label: '售前跟进', type: 'info' },
  2: { label: '售后关怀', type: 'success' },
  3: { label: '流失召回', type: 'warning' },
  4: { label: '投诉处理', type: 'danger' },
};

const loadList = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res: any = await CustomerVisitService.list({
      EQ_customer_id: props.customerId,
      page: 1,
      limit: 100,
    });
    list.value = res?.items ?? res?.data?.list ?? res?.data ?? res?.list ?? [];
  } catch (e) {
    console.error('加载回访记录失败', e);
    list.value = [];
  } finally {
    loading.value = false;
  }
};

const handleAdd = () => {
  formData.value = {
    customer_id: props.customerId,
    visit_type: 1,
    satisfaction: 0,
    visit_time: Math.floor(Date.now() / 1000),
    content: '',
    next_visit_time: null,
  };
  dialogVisible.value = true;
};

const handleSubmit = async () => {
  submitLoading.value = true;
  try {
    await CustomerVisitService.create(formData.value);
    ElMessage.success('新增成功');
    dialogVisible.value = false;
    loadList();
  } catch (e) {
    console.error('新增失败', e);
  } finally {
    submitLoading.value = false;
  }
};

const handleDelete = (row: any) => {
  ElMessageBox.confirm('确认删除该回访记录？', '提示', {
    type: 'warning',
  })
    .then(async () => {
      try {
        await CustomerVisitService.remove(row.id);
        ElMessage.success('删除成功');
        loadList();
      } catch (e) {
        console.error('删除失败', e);
      }
    })
    .catch(() => {});
};

// 格式化时间
const formatTime = (timestamp: number): string => {
  if (!timestamp) return '-';
  const d = new Date(timestamp * 1000);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
};

defineExpose({ loadList });

// 组件挂载时自动加载数据
watch(() => props.customerId, loadList, { immediate: true });
</script>

<template>
  <ElCard shadow="never" class="section-card">
    <template #header>
      <div class="section-header">
        <span class="section-title">回访记录</span>
        <ElButton type="primary" size="small" @click="handleAdd">新增回访</ElButton>
      </div>
    </template>

    <ElTable v-loading="loading" :data="list" border stripe style="width: 100%">
      <ElTableColumn label="回访类型" width="120">
        <template #default="{ row }">
          <ElTag :type="visitTypeMap[row.visit_type]?.type || 'info'">
            {{ visitTypeMap[row.visit_type]?.label || row.visit_type }}
          </ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn label="满意度" width="160">
        <template #default="{ row }">
          <ElRate v-model="row.satisfaction" disabled />
        </template>
      </ElTableColumn>
      <ElTableColumn label="回访时间" width="170">
        <template #default="{ row }">
          {{ formatTime(row.visit_time) }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="回访内容" prop="content" min-width="200" show-overflow-tooltip />
      <ElTableColumn label="下次回访时间" width="170">
        <template #default="{ row }">
          {{ row.next_visit_time ? formatTime(row.next_visit_time) : '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="操作" width="80" fixed="right">
        <template #default="{ row }">
          <ElButton type="danger" size="small" link @click="handleDelete(row)">删除</ElButton>
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty v-if="!loading && list.length === 0" description="暂无回访记录" />

    <!-- 新增对话框 -->
    <ElDialog v-model="dialogVisible" title="新增回访记录" width="500px">
      <ElForm :model="formData" label-width="100px">
        <ElFormItem label="回访类型">
          <ElSelect v-model="formData.visit_type" placeholder="请选择">
            <ElOption label="售前跟进" :value="1" />
            <ElOption label="售后关怀" :value="2" />
            <ElOption label="流失召回" :value="3" />
            <ElOption label="投诉处理" :value="4" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="满意度">
          <ElRate v-model="formData.satisfaction" />
        </ElFormItem>
        <ElFormItem label="回访时间">
          <ElDatePicker
            v-model="formData.visit_time"
            type="datetime"
            placeholder="选择回访时间"
            value-format="X"
            style="width: 100%"
          />
        </ElFormItem>
        <ElFormItem label="回访内容">
          <ElInput
            v-model="formData.content"
            type="textarea"
            :rows="3"
            placeholder="请输入回访内容"
          />
        </ElFormItem>
        <ElFormItem label="下次回访时间">
          <ElDatePicker
            v-model="formData.next_visit_time"
            type="datetime"
            placeholder="选择下次回访时间"
            value-format="X"
            style="width: 100%"
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmit">确认</ElButton>
      </template>
    </ElDialog>
  </ElCard>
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
