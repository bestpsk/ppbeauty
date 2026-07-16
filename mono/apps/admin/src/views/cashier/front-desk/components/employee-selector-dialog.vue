<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';

import {
  ElButton,
  ElDialog,
  ElInput,
  ElTable,
  ElTableColumn,
} from 'element-plus';

import { requestClient } from '#/api/request';

const props = defineProps<{
  visible: boolean;
  title?: string;
  departmentId?: string;
  selectedIds?: string[];
}>();
const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
  (e: 'select', employees: any[]): void;
}>();

const list = ref<any[]>([]);
const loading = ref(false);
const selected = ref<any[]>([]);
const searchKey = ref('');
const tableRef = ref();

const filteredList = computed(() => {
  if (!searchKey.value) return list.value;
  const key = searchKey.value.toLowerCase();
  return list.value.filter((item) => {
    const name = item.real_name || item.name || item.label || '';
    return name.toLowerCase().includes(key);
  });
});

const getRowId = (row: any): string => String(row.id ?? row.value ?? '');

const loadList = async () => {
  loading.value = true;
  try {
    const params: Record<string, any> = { format: 'select' };
    if (props.departmentId) params.dept_id = props.departmentId;
    const res = await requestClient.get('/system/admin', { params });
    list.value = res?.items ?? res?.data?.list ?? res?.data ?? res ?? [];
    // 列表加载完成后回显预选中
    await nextTick();
    restoreSelection();
  } catch (e) {
    console.error('加载员工列表失败', e);
    list.value = [];
  } finally {
    loading.value = false;
  }
};

// 根据传入的 selectedIds 回显已选员工
const restoreSelection = () => {
  const ids = props.selectedIds ?? [];
  if (ids.length === 0 || !tableRef.value) return;
  const idSet = ids.map((id) => String(id));
  list.value.forEach((row) => {
    if (idSet.includes(getRowId(row))) {
      tableRef.value?.toggleRowSelection(row, true);
    }
  });
};

watch(
  () => props.visible,
  (val) => {
    if (val) {
      searchKey.value = '';
      loadList();
    } else {
      selected.value = [];
    }
  },
);

const handleConfirm = () => {
  emit('select', selected.value);
  emit('update:visible', false);
};
</script>

<template>
  <ElDialog
    :model-value="visible"
    :title="title || '选择员工'"
    width="800px"
    @update:model-value="emit('update:visible', $event)"
  >
    <ElInput
      v-model="searchKey"
      placeholder="搜索员工姓名"
      clearable
      style="margin-bottom: 12px"
    />
    <ElTable
      ref="tableRef"
      v-loading="loading"
      :data="filteredList"
      row-key="id"
      height="400"
      @selection-change="selected = $event"
    >
      <ElTableColumn type="selection" width="55" reserve-selection />
      <ElTableColumn label="姓名" min-width="120">
        <template #default="{ row }">
          {{ row.real_name || row.name || row.label || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="工号" width="120">
        <template #default="{ row }">
          {{ row.username || row.user_no || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="手机号" width="140">
        <template #default="{ row }">
          {{ row.phone || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn label="部门" min-width="120">
        <template #default="{ row }">
          {{ row.dept?.name || row.dept_name || '-' }}
        </template>
      </ElTableColumn>
    </ElTable>
    <template #footer>
      <ElButton @click="emit('update:visible', false)">取消</ElButton>
      <ElButton type="primary" @click="handleConfirm">确认选择</ElButton>
    </template>
  </ElDialog>
</template>
