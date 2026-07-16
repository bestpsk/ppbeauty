<script setup lang="ts">
import { ref, watch } from 'vue';

import { ElDialog } from 'element-plus';

import CashPaymentPanel from '../../front-desk/components/panels/cash-payment-panel.vue';

const props = defineProps<{
  customerId?: string;
  customer?: any;
  departmentId?: string;
  modelValue: boolean;
  orderId: string;
}>();

const emit = defineEmits(['update:modelValue', 'saved']);

const visible = ref(props.modelValue);

watch(
  () => props.modelValue,
  (v) => {
    visible.value = v;
  },
);

watch(visible, (v) => {
  emit('update:modelValue', v);
});

const handleUpdated = (res: any) => {
  emit('saved', res);
};
</script>

<template>
  <ElDialog
    v-model="visible"
    destroy-on-close
    top="2vh"
    title="修改订单"
    width="95%"
  >
    <CashPaymentPanel
      :customer="customer"
      :customer-id="customerId"
      :department-id="departmentId"
      :order-id="orderId"
      mode="edit"
      @order-updated="handleUpdated"
    />
  </ElDialog>
</template>
