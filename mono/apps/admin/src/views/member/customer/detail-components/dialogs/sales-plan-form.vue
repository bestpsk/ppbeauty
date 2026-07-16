<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';

import {
  ElButton,
  ElCol,
  ElDialog,
  ElForm,
  ElFormItem,
  ElInput,
  ElInputNumber,
  ElOption,
  ElRow,
  ElSelect,
  ElTable,
  ElTableColumn,
} from 'element-plus';

import { CustomerSalesPlanService } from '#/api/member/customer-archive/sales-plan';
import type {
  CustomerSalesPlanItemRow,
  CustomerSalesPlanRow,
} from '#/api/member/customer-archive/sales-plan';

const props = defineProps<{
  customerId: string;
  modelValue: boolean;
  planId?: string;
  readonly?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void;
  (e: 'success'): void;
}>();

const visible = ref(props.modelValue);
watch(
  () => props.modelValue,
  (v) => {
    visible.value = v;
    if (v) initForm();
  },
);
watch(visible, (v) => emit('update:modelValue', v));

const loading = ref(false);

const formData = reactive<CustomerSalesPlanRow>({
  customer_id: '',
  plan_name: '',
  plan_type: '',
  plan_goal: '',
  total_amount: 0,
  discount_amount: 0,
  actual_amount: 0,
  customer_feedback: '',
  is_deal: 0,
  status: 0,
  sales_id: '',
  sales_name: '',
  remark: '',
  items: [],
});

const items = ref<CustomerSalesPlanItemRow[]>([]);

const totalAmount = computed(() => {
  return items.value.reduce((sum, item) => sum + Number(item.subtotal || 0), 0);
});

const actualAmount = computed(() => {
  return Math.max(0, totalAmount.value - Number(formData.discount_amount || 0));
});

const initForm = async () => {
  Object.assign(formData, {
    customer_id: props.customerId,
    plan_name: '',
    plan_type: '',
    plan_goal: '',
    total_amount: 0,
    discount_amount: 0,
    actual_amount: 0,
    customer_feedback: '',
    is_deal: 0,
    status: 0,
    sales_id: '',
    sales_name: '',
    remark: '',
    items: [],
  });
  items.value = [];

  if (props.planId) {
    loading.value = true;
    try {
      const data = await CustomerSalesPlanService.getDetailWithItems(props.planId);
      Object.assign(formData, data);
      items.value = data.items ? [...data.items] : [];
    } catch (e) {
      console.error('加载开单方案详情失败', e);
    } finally {
      loading.value = false;
    }
  } else {
    addRow();
  }
};

const addRow = () => {
  items.value.push({
    item_type: 'project',
    item_name: '',
    unit_price: 0,
    quantity: 1,
    subtotal: 0,
    remark: '',
  });
};

const removeRow = (index: number) => {
  items.value.splice(index, 1);
};

const calcSubtotal = (row: CustomerSalesPlanItemRow) => {
  row.subtotal = Number(row.unit_price || 0) * Number(row.quantity || 0);
};

const handleSave = async () => {
  if (!formData.plan_name) {
    return;
  }
  loading.value = true;
  try {
    formData.total_amount = totalAmount.value;
    formData.actual_amount = actualAmount.value;
    formData.items = items.value;
    if (props.planId) {
      await CustomerSalesPlanService.update(props.planId, formData);
    } else {
      await CustomerSalesPlanService.create(formData);
    }
    emit('success');
    visible.value = false;
  } catch (e) {
    console.error('保存开单方案失败', e);
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <ElDialog
    v-model="visible"
    title="开单方案"
    width="1000px"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <ElForm :model="formData" label-width="120px" label-position="right">
        <!-- 基本信息 -->
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="方案名称" required>
                <ElInput
                  v-model="formData.plan_name"
                  placeholder="请输入方案名称"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="方案类型">
                <ElSelect
                  v-model="formData.plan_type"
                  placeholder="请选择方案类型"
                  clearable
                  :disabled="props.readonly"
                >
                  <ElOption label="套餐方案" value="package" />
                  <ElOption label="单品推荐" value="single" />
                  <ElOption label="组合方案" value="combo" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="方案目标">
                <ElInput
                  v-model="formData.plan_goal"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入方案目标"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="销售人">
                <ElInput
                  v-model="formData.sales_name"
                  placeholder="请输入销售人"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 品项明细 -->
          <ElTable :data="items" border>
            <ElTableColumn label="类型" width="120">
              <template #default="{ row }">
                <ElSelect
                  v-model="row.item_type"
                  placeholder="请选择"
                  :disabled="props.readonly"
                >
                  <ElOption label="项目" value="project" />
                  <ElOption label="产品" value="product" />
                  <ElOption label="卡" value="card" />
                </ElSelect>
              </template>
            </ElTableColumn>
            <ElTableColumn label="名称" width="200">
              <template #default="{ row }">
                <ElInput
                  v-model="row.item_name"
                  placeholder="请输入名称"
                  :disabled="props.readonly"
                />
              </template>
            </ElTableColumn>
            <ElTableColumn label="单价" width="120">
              <template #default="{ row }">
                <ElInputNumber
                  v-model="row.unit_price"
                  :controls="false"
                  :precision="2"
                  :min="0"
                  class="!w-full"
                  :disabled="props.readonly"
                  @change="calcSubtotal(row)"
                />
              </template>
            </ElTableColumn>
            <ElTableColumn label="数量" width="100">
              <template #default="{ row }">
                <ElInputNumber
                  v-model="row.quantity"
                  :controls="false"
                  :min="1"
                  :precision="0"
                  class="!w-full"
                  :disabled="props.readonly"
                  @change="calcSubtotal(row)"
                />
              </template>
            </ElTableColumn>
            <ElTableColumn label="小计" width="100">
              <template #default="{ row }">
                ¥{{ Number(row.subtotal || 0).toFixed(2) }}
              </template>
            </ElTableColumn>
            <ElTableColumn label="备注" width="150">
              <template #default="{ row }">
                <ElInput
                  v-model="row.remark"
                  placeholder="请输入备注"
                  :disabled="props.readonly"
                />
              </template>
            </ElTableColumn>
            <ElTableColumn v-if="!props.readonly" label="操作" width="80" fixed="right">
              <template #default="{ $index }">
                <ElButton
                  type="danger"
                  size="small"
                  @click="removeRow($index)"
                >
                  删除
                </ElButton>
              </template>
            </ElTableColumn>
          </ElTable>
          <ElButton
            v-if="!props.readonly"
            type="primary"
            plain
            class="mt-2"
            @click="addRow"
          >
            添加品项
          </ElButton>
        <!-- 金额信息 -->
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="方案总额">
                <div class="summary-row">¥{{ totalAmount.toFixed(2) }}</div>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="优惠金额">
                <ElInputNumber
                  v-model="formData.discount_amount"
                  :controls="false"
                  :precision="2"
                  :min="0"
                  class="!w-full"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="实收金额">
                <div class="summary-row">¥{{ actualAmount.toFixed(2) }}</div>
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 成交信息 -->
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="是否成交">
                <ElSelect
                  v-model="formData.is_deal"
                  placeholder="请选择"
                  :disabled="props.readonly"
                >
                  <ElOption label="否" :value="0" />
                  <ElOption label="是" :value="1" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="状态">
                <ElSelect
                  v-model="formData.status"
                  placeholder="请选择"
                  :disabled="props.readonly"
                >
                  <ElOption label="待跟进" :value="0" />
                  <ElOption label="已成交" :value="1" />
                  <ElOption label="未成交" :value="2" />
                  <ElOption label="已取消" :value="3" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="客户反馈">
                <ElInput
                  v-model="formData.customer_feedback"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入客户反馈"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="备注">
                <ElInput
                  v-model="formData.remark"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入备注"
                  :disabled="props.readonly"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
    </ElForm>

    <template #footer>
      <ElButton @click="visible = false">取消</ElButton>
      <ElButton
        v-if="!props.readonly"
        type="primary"
        :loading="loading"
        @click="handleSave"
      >
        保存
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
:deep(.el-input-number) {
  width: 100%;
}
.summary-row {
  background-color: var(--el-fill-color-light);
  font-weight: 500;
}
</style>
