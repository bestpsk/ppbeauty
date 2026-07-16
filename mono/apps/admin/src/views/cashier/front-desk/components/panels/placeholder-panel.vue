<script setup lang="ts">
import { ElEmpty } from 'element-plus';

defineProps<{
  title?: string;
}>();
</script>

<template>
  <div class="placeholder-panel">
    <ElEmpty :description="title || '功能开发中'" />
  </div>
</template>
