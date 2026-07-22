<script setup lang="ts">
import { ref, watch } from 'vue';

import { ElDialog } from 'element-plus';

import { CashierOrderService } from '#/api/cashier/order';
import CardConsumePanel from '../../front-desk/components/panels/card-consume-panel.vue';
import CashPaymentPanel from '../../front-desk/components/panels/cash-payment-panel.vue';
import RechargePanel from '../../front-desk/components/panels/recharge-panel.vue';

const props = defineProps<{
  customerId?: string;
  customer?: any;
  departmentId?: string;
  modelValue: boolean;
  orderId: string;
}>();

const emit = defineEmits(['update:modelValue', 'saved']);

const visible = ref(props.modelValue);
const consumeType = ref<string>('cash');
const loading = ref(false);

const loadOrderType = async () => {
  if (!props.orderId) return;
  loading.value = true;
  try {
    const res = await CashierOrderService.get(props.orderId);
    const order = res?.data ?? res;
    consumeType.value = order?.consume_type ?? 'cash';
  } catch (e) {
    console.error('加载订单类型失败', e);
    consumeType.value = 'cash';
  } finally {
    loading.value = false;
  }
};

watch(
  () => props.modelValue,
  (v) => {
    visible.value = v;
    if (v && props.orderId) {
      loadOrderType();
    }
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
    <CardConsumePanel
      v-if="consumeType === 'card_consume'"
      :customer="customer"
      :customer-id="customerId"
      :department-id="departmentId"
      :order-id="orderId"
      mode="edit"
      @order-updated="handleUpdated"
    />
    <RechargePanel
      v-else-if="consumeType === 'recharge'"
      :customer="customer"
      :customer-id="customerId"
      :department-id="departmentId"
      :order-id="orderId"
      mode="edit"
      @order-updated="handleUpdated"
    />
    <CashPaymentPanel
      v-else
      :customer="customer"
      :customer-id="customerId"
      :department-id="departmentId"
      :order-id="orderId"
      mode="edit"
      @order-updated="handleUpdated"
    />
  </ElDialog>
</template>
