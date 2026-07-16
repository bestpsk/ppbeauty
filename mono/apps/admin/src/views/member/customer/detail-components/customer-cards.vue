<script setup lang="ts">
import { ElCard, ElEmpty, ElTabPane, ElTabs } from 'element-plus';

defineProps<{
  customerId: string;
  customer: any;
}>();
</script>

<template>
  <ElCard shadow="never" class="section-card">
    <template #header>
      <span class="section-title">持卡记录</span>
    </template>
    <ElTabs>
      <ElTabPane label="持卡" name="cards">
        <ElEmpty description="收银台模块完成后将自动展示顾客持卡记录" :image-size="80" />
      </ElTabPane>
      <ElTabPane label="欠款" name="debt">
        <ElEmpty description="收银台模块完成后将自动展示顾客欠款记录" :image-size="80" />
      </ElTabPane>
    </ElTabs>
  </ElCard>
</template>

<style scoped>
.section-card {
  border-radius: 8px;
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
