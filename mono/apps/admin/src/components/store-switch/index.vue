<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { ElMessage, ElOption, ElSelect } from 'element-plus';
import { Building2 } from 'lucide-vue-next';

import { StoreService } from '#/api/system/store';
import { useStoreStore } from '#/store/modules/store';

const storeStore = useStoreStore();
const loading = ref(false);

async function loadStoreOptions() {
  loading.value = true;
  try {
    const options = await StoreService.getAccessible();
    storeStore.setStoreOptions(options || []);
    // 确保有门店选项且当前未选中时，默认选中第一个
    if (options?.length > 0 && !storeStore.currentStoreId) {
      storeStore.setCurrentStore(options[0].value);
    }
  } catch (e) {
    console.error('加载门店选项失败', e);
  } finally {
    loading.value = false;
  }
}

function handleChange(value: string) {
  storeStore.setCurrentStore(value || '');
  ElMessage.success('门店已切换');
}

onMounted(() => {
  loadStoreOptions();
});
</script>

<template>
  <div class="store-switch-wrapper">
    <ElSelect
      :model-value="storeStore.currentStoreId"
      :loading="loading"
      filterable
      placeholder="选择门店"
      style="width: 180px"
      class="store-switch-select"
      @change="handleChange"
    >
      <template #prefix>
        <Building2 class="size-4 text-muted-foreground" />
      </template>
      <ElOption
        v-for="item in storeStore.storeOptions"
        :key="item.value"
        :label="item.label"
        :value="item.value"
      />
    </ElSelect>
  </div>
</template>

<style scoped>
.store-switch-wrapper {
  display: flex;
  align-items: center;
  margin-right: 8px;
}

/* 与 header 按钮高度一致（32px），全圆角轻边框 */
.store-switch-select :deep(.el-select__wrapper) {
  height: 32px;
  border-radius: 18px;
  padding: 0 12px;
  background-color: transparent;
  border: 1px solid hsl(var(--border) / 0.4);
  transition: all 0.2s;
}

.store-switch-select :deep(.el-select__wrapper:hover) {
  background-color: hsl(var(--accent));
  border-color: transparent;
}
</style>
