<script setup lang="ts">
import { ref } from 'vue';

import { useCrud } from '#/adapter/crud';
import { CashierOrderService } from '#/api/cashier/order';
import { Page } from '#/components/page';
import { ElMessage } from 'element-plus';

import OrderDetailDialog from './components/order-detail-dialog.vue';
import OrderEditDialog from './components/order-edit-dialog.vue';
import { useCrudSchema } from './schemas';

// 详情弹窗
const detailVisible = ref(false);
const detailOrderId = ref('');

// 改单弹窗
const editVisible = ref(false);
const editOrderId = ref('');
const editCustomerId = ref('');
const editCustomer = ref<any>(null);
const editDepartmentId = ref('');

const [BasicCrud, crudApi] = useCrud(
  useCrudSchema({
    onView: (row: any) => {
      detailOrderId.value = row.id;
      detailVisible.value = true;
    },
    onEdit: (row: any) => {
      editOrderId.value = row.id;
      editCustomerId.value = row.customer_id || '';
      editCustomer.value = {
        real_name: row.customer_name,
        phone: row.customer_phone,
      };
      editDepartmentId.value = row.department_id || '';
      editVisible.value = true;
    },
    onAudit: async (row: any) => {
      try {
        await CashierOrderService.audit(row.id);
        ElMessage.success('审核成功');
        crudApi.refreshData();
      } catch (e: any) {
        ElMessage.error(e?.message || '审核失败');
      }
    },
    onCancel: async (row: any) => {
      try {
        await CashierOrderService.cancel(row.id);
        ElMessage.success('作废成功');
        crudApi.refreshData();
      } catch (e: any) {
        ElMessage.error(e?.message || '作废失败');
      }
    },
  }),
);

const handleEditSaved = () => {
  editVisible.value = false;
  crudApi.refreshData();
};
</script>

<template>
  <Page auto-content-height>
    <BasicCrud />
    <OrderDetailDialog v-model="detailVisible" :order-id="detailOrderId" />
    <OrderEditDialog
      v-model="editVisible"
      :customer="editCustomer"
      :customer-id="editCustomerId"
      :department-id="editDepartmentId"
      :order-id="editOrderId"
      @saved="handleEditSaved"
    />
  </Page>
</template>
