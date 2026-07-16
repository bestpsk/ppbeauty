<script setup lang="ts">
import { ref, watch } from 'vue';

import { ElCard, ElEmpty, ElTable, ElTableColumn, ElTag } from 'element-plus';

import { CustomerService } from '#/api/member/customer';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const list = ref<any[]>([]);
const loading = ref(false);

const loadList = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await CustomerService.getDetail(props.customerId);
    const data = res?.data ?? res ?? {};
    list.value = data.memberLevels ?? [];
  } catch (e) {
    console.error('加载会员等级失败', e);
  } finally {
    loading.value = false;
  }
};

watch(() => props.customerId, loadList, { immediate: true });
</script>

<template>
  <ElCard v-loading="loading">
    <template #header>
      <span>会员等级</span>
    </template>
    <ElTable v-if="list.length" :data="list" border>
      <ElTableColumn prop="level.level_name" label="等级名称" />
      <ElTableColumn prop="level.discount_rate" label="折扣率">
        <template #default="{ row }">
          {{ row.level?.discount_rate ? `${(row.level.discount_rate * 100).toFixed(0)}%` : '-' }}
        </template>
      </ElTableColumn>
      <ElTableColumn prop="level.upgrade_type" label="升级方式">
        <template #default="{ row }">
          <ElTag v-if="row.level?.upgrade_type === 1">累计消费</ElTag>
          <ElTag v-else-if="row.level?.upgrade_type === 2">累计次数</ElTag>
          <ElTag v-else-if="row.level?.upgrade_type === 3">手动指定</ElTag>
          <ElTag v-else>-</ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn prop="created_date" label="获得时间" />
    </ElTable>
    <ElEmpty v-else description="暂无会员等级" />
  </ElCard>
</template>
