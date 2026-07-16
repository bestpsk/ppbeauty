<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElButton,
  ElDialog,
  ElInput,
  ElTable,
  ElTableColumn,
} from 'element-plus';

import { ServiceService } from '#/api/catalog/service';

const props = defineProps<{
  visible: boolean;
  excludeIds?: string[];
}>();
const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
  (e: 'select', items: any[]): void;
}>();

const list = ref<any[]>([]);
const loading = ref(false);
const selected = ref<any[]>([]);
const searchKey = ref('');

const filteredList = computed(() => {
  if (!searchKey.value) return list.value;
  const key = searchKey.value.toLowerCase();
  return list.value.filter(
    (item) =>
      (item.name || item.label || '').toLowerCase().includes(key) ||
      (item.code || '').toLowerCase().includes(key),
  );
});

const loadList = async () => {
  loading.value = true;
  try {
    const res = await ServiceService.getOptions();
    list.value = res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载项目列表失败', e);
    list.value = [];
  } finally {
    loading.value = false;
  }
};

watch(
  () => props.visible,
  (val) => {
    if (val) {
      loadList();
      selected.value = [];
      searchKey.value = '';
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
    title="选择项目"
    width="800px"
    @update:model-value="emit('update:visible', $event)"
  >
    <ElInput
      v-model="searchKey"
      placeholder="搜索项目名称/编码"
      clearable
      style="margin-bottom: 12px"
    />
    <ElTable
      v-loading="loading"
      :data="filteredList"
      height="400"
      @selection-change="selected = $event"
    >
      <ElTableColumn type="selection" width="55" />
      <ElTableColumn label="项目名称" min-width="180">
        <template #default="{ row }">
          {{ row.name || row.label || '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn prop="code" label="编码" width="120" />
      <ElTableColumn label="单价" width="120">
        <template #default="{ row }">
          ¥{{ row.standard_price ?? row.price ?? '-' }}
        </template>
      </ElTableColumn>
    </ElTable>
    <template #footer>
      <ElButton @click="emit('update:visible', false)">取消</ElButton>
      <ElButton type="primary" @click="handleConfirm">确认选择</ElButton>
    </template>
  </ElDialog>
</template>
