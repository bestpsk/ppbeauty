<script setup lang="ts">
import { onMounted, ref } from 'vue';

import {
  ElButton,
  ElCard,
  ElEmpty,
  ElMessage,
  ElOption,
  ElPopconfirm,
  ElSelect,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CustomerTagService } from '#/api/member/customer-tag';
import { requestClient } from '#/api/request';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const list = ref<any[]>([]);
const tagOptions = ref<any[]>([]);
const loading = ref(false);
const selectedTagId = ref('');

const loadList = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await requestClient.get('/member/customer-tag-rel', {
      params: {
        EQ_customer_id: props.customerId,
        page: 1,
        limit: 100,
      },
    });
    list.value = res?.items ?? res?.data?.list ?? res?.data ?? [];
  } catch (e) {
    console.error('加载标签失败', e);
  } finally {
    loading.value = false;
  }
};

const loadOptions = async () => {
  try {
    const res = await CustomerTagService.getOptions({ enabled: 1 });
    tagOptions.value = res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载标签选项失败', e);
  }
};

const addTag = async () => {
  if (!selectedTagId.value) {
    ElMessage.warning('请选择标签');
    return;
  }
  try {
    await requestClient.post('/member/customer-tag-rel', {
      customer_id: props.customerId,
      tag_id: selectedTagId.value,
    });
    ElMessage.success('打标签成功');
    selectedTagId.value = '';
    await loadList();
  } catch (e: any) {
    ElMessage.error(e?.message || '打标签失败');
  }
};

const removeTag = async (row: any) => {
  try {
    await requestClient.delete(`/member/customer-tag-rel/${row.id}`);
    ElMessage.success('移除标签成功');
    await loadList();
  } catch (e: any) {
    ElMessage.error(e?.message || '移除标签失败');
  }
};

onMounted(() => {
  loadList();
  loadOptions();
});
</script>

<template>
  <ElCard v-loading="loading">
    <template #header>
      <div class="flex items-center justify-between">
        <span>顾客标签</span>
        <div class="flex items-center gap-2">
          <ElSelect
            v-model="selectedTagId"
            placeholder="请选择标签"
            style="width: 200px"
            size="small"
          >
            <ElOption
              v-for="opt in tagOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            />
          </ElSelect>
          <ElButton type="primary" size="small" @click="addTag">打标签</ElButton>
        </div>
      </div>
    </template>
    <ElTable v-if="list.length" :data="list" border>
      <ElTableColumn prop="tag.tag_name" label="标签名称">
        <template #default="{ row }">
          <ElTag :color="row.tag?.color">
            {{ row.tag?.tag_name || '-' }}
          </ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn prop="tag.color" label="颜色" />
      <ElTableColumn prop="created_date" label="打标签时间" />
      <ElTableColumn label="操作" width="100">
        <template #default="{ row }">
          <ElPopconfirm
            title="确定移除该标签吗？"
            @confirm="removeTag(row)"
          >
            <template #reference>
              <ElButton type="danger" size="small" link>移除</ElButton>
            </template>
          </ElPopconfirm>
        </template>
      </ElTableColumn>
    </ElTable>
    <ElEmpty v-else description="暂无标签" />
  </ElCard>
</template>
