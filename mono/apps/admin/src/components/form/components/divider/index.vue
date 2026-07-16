<template>
  <div class="divider">
    <span class="bar"></span>
    <span class="title">{{ title }}</span>
    <span class="line"></span>
  </div>
</template>

<script setup lang="ts">
withDefaults(
  defineProps<{
    title?: string
  }>(),
  {
    title: '',
  },
)
</script>

<style scoped>
.divider {
  display: flex;
  align-items: center;
  width: 100%;
  height: 32px;
  padding: 0;
  box-sizing: border-box;
}

.divider .bar {
  width: 4px;
  height: 18px;
  background-color: var(--el-color-primary);
  border-radius: 2px;
  margin-right: 10px;
  flex-shrink: 0;
}

.divider .title {
  color: var(--el-text-color-primary);
  font-size: 15px;
  font-weight: 600;
  margin-right: 12px;
  flex-shrink: 0;
  white-space: nowrap;
}

.divider .line {
  flex: 1;
  height: 1px;
  background: linear-gradient(
    to right,
    var(--el-border-color, #dcdfe6) 0%,
    var(--el-border-color-light, #e4e7ed) 40%,
    transparent 100%
  );
}
</style>
