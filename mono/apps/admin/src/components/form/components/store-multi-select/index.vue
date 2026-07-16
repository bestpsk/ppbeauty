<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { ElSelectV2 } from 'element-plus';

import { requestClient } from '#/api/request';

interface OptionItem {
  label: string;
  value: string;
}

const props = withDefaults(
  defineProps<{
    modelValue?: string[];
    placeholder?: string;
  }>(),
  {
    modelValue: () => [],
    placeholder: '请选择门店',
  },
);

const emit = defineEmits<{
  'update:modelValue': [value: string[]];
}>();

const options = ref<OptionItem[]>([]);

async function fetchOptions() {
  try {
    const res = await requestClient.get('/system/store', {
      params: { format: 'select' },
    });
    options.value = Array.isArray(res) ? res : (res?.items ?? []);
  } catch (e) {
    console.warn('[StoreMultiSelect] 获取门店选项失败', e);
  }
}

onMounted(() => {
  fetchOptions();
});

function handleChange(val: string[]) {
  emit('update:modelValue', val ?? []);
}
</script>

<template>
  <ElSelectV2
    :model-value="props.modelValue ?? []"
    :options="options"
    :placeholder="props.placeholder"
    multiple
    clearable
    filterable
    @update:model-value="handleChange"
  />
</template>
