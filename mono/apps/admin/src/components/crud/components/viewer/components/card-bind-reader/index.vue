<template>
  <span class="read-card-bind-reader">
    {{ displayText }}
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    value?: any
    data?: Record<string, any>
  }>(),
  {
    data: () => ({}),
  },
)

const displayText = computed(() => {
  const binds = props.data?.binds
  if (!Array.isArray(binds) || binds.length === 0) {
    return '--'
  }
  const names = binds
    .filter((b: any) => b.service_name || b.product_name)
    .map((b: any) => b.service_name || b.product_name)
  return names.length > 0 ? names.join(', ') : '--'
})
</script>

<style scoped>
.read-card-bind-reader {
  color: inherit;
}
</style>
