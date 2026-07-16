<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
  ElButton,
  ElCard,
  ElDescriptions,
  ElDescriptionsItem,
  ElEmpty,
  ElMessage,
  ElOption,
  ElPopconfirm,
  ElSelect,
  ElTable,
  ElTableColumn,
  ElTag,
} from 'element-plus';

import { CustomerService } from '#/api/member/customer';
import { CustomerTagService } from '#/api/member/customer-tag';
import { requestClient } from '#/api/request';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const emit = defineEmits<{
  (e: 'edit'): void;
}>();

// ===== 基础档案 =====
const detail = ref<any>({});
const loading = ref(false);

const loadDetail = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await CustomerService.getDetail(props.customerId);
    detail.value = res?.data ?? res ?? {};
  } catch (e) {
    console.error('加载失败', e);
  } finally {
    loading.value = false;
  }
};

// 获客渠道本地映射（后端字典 biz.CustomerChannel）
const channelMap: Record<string, string> = {
  natural: '自然到店',
  meituan: '美团',
  douyin: '抖音',
  referral: '老客转介',
  offline: '地推',
};

const channelLabel = computed(() => {
  const v = detail.value?.channel;
  return v ? (channelMap[v] ?? v) : '-';
});

// 推荐人显示（referrer_type: 0=无, 1=顾客, 2=员工）
const referrerLabel = computed(() => {
  const t = Number(detail.value?.referrer_type ?? 0);
  if (t === 1) {
    return detail.value?.referrer_customer?.real_name || '-';
  }
  if (t === 2) {
    return detail.value?.referrer_admin?.real_name || '-';
  }
  return '-';
});

// 六期管理本地映射
const sixPeriodMap: Record<string, string> = {
  menstrual: '月经期',
  ovulation: '排卵期',
  safe: '安全期',
  pregnancy: '妊娠期',
  lactation: '哺乳期',
  menopause: '更年期',
};

const sixPeriodLabel = computed(() => {
  const v = detail.value?.six_period_management;
  return v ? (sixPeriodMap[v] ?? v) : '-';
});

// 会员等级：直接从 detail 派生，避免重复调用 getDetail
const memberLevels = computed(() => detail.value?.memberLevels ?? []);

// ===== 顾客标签 =====
const tagList = ref<any[]>([]);
const tagOptions = ref<any[]>([]);
const tagLoading = ref(false);
const selectedTagId = ref('');

const loadTagList = async () => {
  if (!props.customerId) return;
  tagLoading.value = true;
  try {
    const res = await requestClient.get('/member/customer-tag-rel', {
      params: {
        EQ_customer_id: props.customerId,
        page: 1,
        limit: 100,
      },
    });
    tagList.value = res?.items ?? res?.data?.list ?? res?.data ?? [];
  } catch (e) {
    console.error('加载标签失败', e);
  } finally {
    tagLoading.value = false;
  }
};

const loadTagOptions = async () => {
  try {
    const res = await CustomerTagService.getOptions({ enabled: 1 });
    tagOptions.value = res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载标签选项失败', e);
  }
};

const addTag = async () => {
  if (!selectedTagId.value) {
    ElMessage.warning('请选择标签');
    return;
  }
  try {
    await requestClient.post('/member/customer-tag-rel', {
      customer_id: props.customerId,
      tag_id: selectedTagId.value,
    });
    ElMessage.success('打标签成功');
    selectedTagId.value = '';
    await loadTagList();
  } catch (e: any) {
    ElMessage.error(e?.message || '打标签失败');
  }
};

const removeTag = async (row: any) => {
  try {
    await requestClient.delete(`/member/customer-tag-rel/${row.id}`);
    ElMessage.success('移除标签成功');
    await loadTagList();
  } catch (e: any) {
    ElMessage.error(e?.message || '移除标签失败');
  }
};

// 格式化时间
const formatTime = (val: any): string => {
  if (!val) return '-';
  const ts = typeof val === 'number' ? val * 1000 : Date.parse(val);
  if (isNaN(ts)) return '-';
  return new Date(ts).toLocaleString('zh-CN', { hour12: false });
};

// ===== 生命周期 =====
watch(() => props.customerId, loadDetail, { immediate: true });
watch(() => props.customerId, loadTagList, { immediate: true });

onMounted(() => {
  loadTagOptions();
});
</script>

<template>
  <div class="space-y-4">
    <!-- 基础档案 -->
    <ElCard v-loading="loading" shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">基础档案</span>
          <ElButton type="primary" size="small" @click="emit('edit')">编辑</ElButton>
        </div>
      </template>
      <ElDescriptions :column="3" border size="default">
        <ElDescriptionsItem label="姓名">
          {{ detail.real_name || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="手机号">
          {{ detail.phone || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="顾客编号">
          {{ detail.customer_no || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="会员卡号">
          {{ detail.member_card_no || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="性别">
          <ElTag v-if="detail.gender === 1" type="primary" size="small">男</ElTag>
          <ElTag v-else-if="detail.gender === 2" type="danger" size="small">女</ElTag>
          <ElTag v-else size="small" type="info">未知</ElTag>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="生日">
          {{ detail.birthday || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="生日类型">
          <ElTag v-if="detail.birthday_type === 2" type="warning" size="small">阴历</ElTag>
          <ElTag v-else size="small" type="info">阳历</ElTag>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="获客渠道">
          <ElTag type="info" size="small">{{ channelLabel }}</ElTag>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="归属门店">
          {{ detail.belong_store?.name || '-' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="归属管理者">
          <template v-for="(m, i) in (detail.belong_managers || [])" :key="i">
            <ElTag type="info" size="small" class="mr-1">{{ m.real_name || m.account }}</ElTag>
          </template>
          <span v-if="!detail.belong_managers?.length">-</span>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="归属服务人">
          <template v-for="(s, i) in (detail.belong_servers || [])" :key="i">
            <ElTag type="info" size="small" class="mr-1">{{ s.real_name || s.account }}</ElTag>
          </template>
          <span v-if="!detail.belong_servers?.length">-</span>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="推荐人">
          {{ referrerLabel }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="累计实付">
          <span class="font-medium text-primary">¥{{ Number(detail.total_paid_amount || 0).toFixed(2) }}</span>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="消费次数">
          {{ detail.total_consume_times || 0 }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="积分">
          {{ detail.points || 0 }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="状态">
          <ElTag :type="detail.status === 1 ? 'success' : detail.status === 2 ? 'warning' : 'danger'" size="small">
            {{ detail.status === 1 ? '正常' : detail.status === 2 ? '流失' : '黑名单' }}
          </ElTag>
        </ElDescriptionsItem>
      </ElDescriptions>

      <!-- 动态档案 -->
      <div class="mt-4">
        <div class="sub-section-title">动态档案</div>
        <ElDescriptions :column="2" border size="default">
          <ElDescriptionsItem label="肤质">
            {{ detail.profile?.skin_type || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="发质">
            {{ detail.profile?.hair_type || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="过敏史">
            {{ detail.profile?.allergy_history || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="病史">
            {{ detail.profile?.medical_history || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="美容史" :span="2">
            {{ detail.profile?.cosmetology_history || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="六期管理">
            <ElTag v-if="detail.six_period_management" type="warning" size="small">{{ sixPeriodLabel }}</ElTag>
            <span v-else>-</span>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="护理偏好">
            {{ detail.care_preference || '-' }}
          </ElDescriptionsItem>
          <ElDescriptionsItem label="服务禁忌" :span="2">
            {{ detail.service_taboo || '-' }}
          </ElDescriptionsItem>
        </ElDescriptions>
      </div>
    </ElCard>

    <!-- 会员等级 -->
    <ElCard shadow="never" class="section-card">
      <template #header>
        <span class="section-title">会员等级</span>
      </template>
      <ElTable v-if="memberLevels.length" :data="memberLevels" border stripe size="default">
        <ElTableColumn prop="level.level_name" label="等级名称" min-width="120" />
        <ElTableColumn prop="level.discount_rate" label="折扣率" min-width="100">
          <template #default="{ row }">
            {{ row.level?.discount_rate ? `${(row.level.discount_rate * 100).toFixed(0)}%` : '-' }}
          </template>
        </ElTableColumn>
        <ElTableColumn prop="level.upgrade_type" label="升级方式" min-width="120">
          <template #default="{ row }">
            <ElTag v-if="row.level?.upgrade_type === 1" size="small">累计消费</ElTag>
            <ElTag v-else-if="row.level?.upgrade_type === 2" size="small">累计次数</ElTag>
            <ElTag v-else-if="row.level?.upgrade_type === 3" size="small">手动指定</ElTag>
            <span v-else>-</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="获得时间" min-width="160">
          <template #default="{ row }">
            {{ formatTime(row.created_date || row.created_at) }}
          </template>
        </ElTableColumn>
      </ElTable>
      <ElEmpty v-else description="暂无会员等级" :image-size="60" />
    </ElCard>

    <!-- 顾客标签 -->
    <ElCard v-loading="tagLoading" shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">顾客标签</span>
          <div class="flex items-center gap-2">
            <ElSelect
              v-model="selectedTagId"
              placeholder="请选择标签"
              style="width: 200px"
              size="small"
              filterable
            >
              <ElOption
                v-for="opt in tagOptions"
                :key="opt.value"
                :label="opt.label"
                :value="opt.value"
              />
            </ElSelect>
            <ElButton type="primary" size="small" @click="addTag">打标签</ElButton>
          </div>
        </div>
      </template>
      <div v-if="tagList.length" class="tag-list">
        <div v-for="row in tagList" :key="row.id" class="tag-item">
          <ElTag
            :color="row.tag?.color"
            effect="light"
            size="default"
          >
            {{ row.tag?.tag_name || '-' }}
          </ElTag>
          <span class="tag-time">{{ formatTime(row.created_date || row.created_at) }}</span>
          <ElPopconfirm
            title="确定移除该标签吗？"
            @confirm="removeTag(row)"
          >
            <template #reference>
              <ElButton type="danger" size="small" link>移除</ElButton>
            </template>
          </ElPopconfirm>
        </div>
      </div>
      <ElEmpty v-else description="暂无标签" :image-size="60" />
    </ElCard>
  </div>
</template>

<style scoped>
.section-card {
  border-radius: 8px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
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

.sub-section-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-secondary);
  margin-bottom: 10px;
  padding-left: 10px;
  position: relative;
}

.sub-section-title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 12px;
  background: var(--el-color-info);
  border-radius: 2px;
}

.text-primary {
  color: var(--el-color-primary);
}

.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tag-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 12px 4px 8px;
  border-radius: 6px;
  background: var(--el-fill-color-light);
}

.tag-time {
  font-size: 12px;
  color: var(--el-text-color-placeholder);
}
</style>
