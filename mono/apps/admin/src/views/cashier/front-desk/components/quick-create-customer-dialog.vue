<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElButton,
  ElDialog,
  ElForm,
  ElFormItem,
  ElInput,
  ElMessage,
} from 'element-plus';

import { requestClient } from '#/api/request';
import { useStoreStore } from '#/store/modules/store';

// ===== Props & Emits =====
const props = defineProps<{
  visible: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
  (e: 'created', customer: { id: string; phone: string; real_name: string }): void;
}>();

const storeStore = useStoreStore();

// ===== 表单状态 =====
const form = ref({
  phone: '',
  real_name: '',
});
const submitting = ref(false);

// ===== v-model 双向绑定 =====
const dialogVisible = computed({
  get: () => props.visible,
  set: (val: boolean) => emit('update:visible', val),
});

// 对话框关闭时重置表单
watch(dialogVisible, (val) => {
  if (!val) {
    form.value = { phone: '', real_name: '' };
    submitting.value = false;
  }
});

// ===== 校验 =====
const validatePhone = (phone: string): boolean => {
  if (!phone) {
    ElMessage.warning('请输入手机号');
    return false;
  }
  if (!/^1\d{10}$/.test(phone)) {
    ElMessage.warning('请输入正确的 11 位手机号');
    return false;
  }
  return true;
};

// ===== 提交 =====
const handleSubmit = async () => {
  const phone = form.value.phone.trim();
  const realName = form.value.real_name.trim();

  if (!validatePhone(phone)) return;

  const storeId = storeStore.currentStoreId;
  if (!storeId) {
    ElMessage.error('无法获取当前门店信息，请刷新页面重试');
    return;
  }

  submitting.value = true;
  try {
    const payload: Record<string, any> = {
      phone,
      belong_store_id: String(storeId),
    };
    if (realName) {
      payload.real_name = realName;
    }

    const res: any = await requestClient.post('/member/customer', payload);
    // 后端返回 { code: 0, msg: 'ok', data: { id: 'xxx' } }
    const data = res?.data ?? res;
    const id = data?.id ?? data?.data?.id;
    if (!id) {
      throw new Error('创建客户失败：未返回客户 ID');
    }

    // 组装 emit 参数（姓名为空则用手机号）
    const customer = {
      id: String(id),
      phone,
      real_name: realName || phone,
    };

    emit('created', customer);
    dialogVisible.value = false;
  } catch (e: any) {
    // 后端可能返回 { code: -1, msg: '该手机号已存在顾客' }
    const msg = e?.msg || e?.message || '创建客户失败';
    ElMessage.error(msg);
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <ElDialog
    v-model="dialogVisible"
    title="快速创建客户"
    width="420px"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <ElForm :model="form" label-width="80px" label-position="left">
      <ElFormItem label="手机号" required>
        <ElInput
          v-model="form.phone"
          placeholder="请输入 11 位手机号"
          maxlength="11"
          style="width: 220px"
          @keyup.enter="handleSubmit"
        />
      </ElFormItem>
      <ElFormItem label="姓名">
        <ElInput
          v-model="form.real_name"
          placeholder="不填则用手机号作为姓名"
          maxlength="50"
          style="width: 220px"
        />
      </ElFormItem>
    </ElForm>
    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" :loading="submitting" @click="handleSubmit">
        创建并继续
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
:deep(.el-form-item__label) {
  font-weight: 500;
}
</style>