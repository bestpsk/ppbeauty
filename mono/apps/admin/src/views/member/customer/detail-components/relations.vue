<script setup lang="ts">
import { ref, watch } from 'vue';

import {
  ElButton,
  ElCard,
  ElDialog,
  ElEmpty,
  ElForm,
  ElFormItem,
  ElMessage,
  ElMessageBox,
  ElOption,
  ElSelect,
  ElSwitch,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CustomerService } from '#/api/member/customer';
import { CustomerRelationService } from '#/api/member/customer-relation';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const list = ref<any[]>([]);
const loading = ref(false);
const dialogVisible = ref(false);
const submitLoading = ref(false);
const customerOptions = ref<any[]>([]);

// 表单数据
const formData = ref<any>({
  main_customer_id: '',
  sub_customer_id: '',
  relation_type: 'parent',
  share_card: 0,
  share_bill: 0,
});

// 关系类型映射
const relationTypeMap: Record<string, { label: string; type: string }> = {
  parent: { label: '父母', type: 'info' },
  spouse: { label: '配偶', type: 'success' },
  child: { label: '子女', type: 'warning' },
  sibling: { label: '兄弟姐妹', type: 'primary' },
  friend: { label: '朋友', type: 'info' },
};

const loadList = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res: any = await CustomerRelationService.list({
      EQ_main_customer_id: props.customerId,
      page: 1,
      limit: 100,
    });
    list.value = res?.items ?? res?.data?.list ?? res?.data ?? res?.list ?? [];
  } catch (e) {
    console.error('加载家属关系失败', e);
    list.value = [];
  } finally {
    loading.value = false;
  }
};

const loadCustomerOptions = async () => {
  try {
    const res: any = await CustomerService.list({
      page: 1,
      limit: 200,
      format: 'select',
    });
    customerOptions.value = Array.isArray(res) ? res : (res?.data?.list ?? res?.data ?? res?.list ?? []);
  } catch {
    customerOptions.value = [];
  }
};

const handleAdd = () => {
  formData.value = {
    main_customer_id: props.customerId,
    sub_customer_id: '',
    relation_type: 'parent',
    share_card: 0,
    share_bill: 0,
  };
  loadCustomerOptions();
  dialogVisible.value = true;
};

const handleSubmit = async () => {
  if (!formData.value.sub_customer_id) {
    ElMessage.warning('请选择家属');
    return;
  }
  submitLoading.value = true;
  try {
    await CustomerRelationService.create(formData.value);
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
  ElMessageBox.confirm('确认删除该家属关系？', '提示', {
    type: 'warning',
  })
    .then(async () => {
      try {
        await CustomerRelationService.remove(row.id);
        ElMessage.success('删除成功');
        loadList();
      } catch (e) {
        console.error('删除失败', e);
      }
    })
    .catch(() => {});
};

defineExpose({ loadList });

// 组件挂载时自动加载数据
watch(() => props.customerId, loadList, { immediate: true });
</script>

<template>
  <ElCard shadow="never" class="section-card">
    <template #header>
      <div class="section-header">
        <span class="section-title">家属关系</span>
        <ElButton type="primary" size="small" @click="handleAdd">新增家属</ElButton>
      </div>
    </template>

    <ElTable v-loading="loading" :data="list" border stripe style="width: 100%">
      <ElTableColumn label="家属姓名" min-width="120">
        <template #default="{ row }">
          {{ row.sub_customer?.real_name || row.sub_customer?.nickname || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="手机号" min-width="130">
        <template #default="{ row }">
          {{ row.sub_customer?.phone || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="关系类型" width="120">
        <template #default="{ row }">
          <ElTag :type="relationTypeMap[row.relation_type]?.type || 'info'">
            {{ relationTypeMap[row.relation_type]?.label || row.relation_type }}
          </ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn label="共享卡" width="100">
        <template #default="{ row }">
          <ElTag :type="row.share_card ? 'success' : 'info'">
            {{ row.share_card ? '是' : '否' }}
          </ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn label="共享账单" width="100">
        <template #default="{ row }">
          <ElTag :type="row.share_bill ? 'success' : 'info'">
            {{ row.share_bill ? '是' : '否' }}
          </ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn label="操作" width="80" fixed="right">
        <template #default="{ row }">
          <ElButton type="danger" size="small" link @click="handleDelete(row)">删除</ElButton>
        </template>
      </ElTableColumn>
    </ElTable>

    <ElEmpty v-if="!loading && list.length === 0" description="暂无家属关系" />

    <!-- 新增对话框 -->
    <ElDialog v-model="dialogVisible" title="新增家属关系" width="500px">
      <ElForm :model="formData" label-width="100px">
        <ElFormItem label="家属">
          <ElSelect
            v-model="formData.sub_customer_id"
            filterable
            placeholder="搜索选择顾客"
            style="width: 100%"
          >
            <ElOption
              v-for="item in customerOptions"
              :key="item.id"
              :label="item.real_name || item.nickname || item.phone"
              :value="item.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="关系类型">
          <ElSelect v-model="formData.relation_type" placeholder="请选择">
            <ElOption label="父母" value="parent" />
            <ElOption label="配偶" value="spouse" />
            <ElOption label="子女" value="child" />
            <ElOption label="兄弟姐妹" value="sibling" />
            <ElOption label="朋友" value="friend" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="共享卡">
          <ElSwitch v-model="formData.share_card" :active-value="1" :inactive-value="0" />
        </ElFormItem>
        <ElFormItem label="共享账单">
          <ElSwitch v-model="formData.share_bill" :active-value="1" :inactive-value="0" />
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
