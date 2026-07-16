<script setup lang="ts">
import type { TabsPaneContext } from 'element-plus';

import { computed, defineAsyncComponent, markRaw, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { Page } from '#/components/page';

import { ArrowLeft } from '@element-plus/icons-vue';
import {
  ElAvatar,
  ElButton,
  ElCard,
  ElIcon,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';

import { CustomerService } from '#/api/member/customer';

const route = useRoute();
const router = useRouter();

const customerId = ref<string>('');
const customer = ref<any>({});
const loading = ref(false);
const activeName = ref('basic');

// Tab 组件懒加载
const tabComponents = ref([
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/basic-info.vue')),
    ),
    key: 'basic',
    name: '基础资料',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/archive.vue')),
    ),
    key: 'archive',
    name: '档案',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/visit-records.vue')),
    ),
    key: 'visit-records',
    name: '回访记录',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/sales-plan.vue')),
    ),
    key: 'sales-plan',
    name: '开单方案',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/customer-cards.vue')),
    ),
    key: 'cards',
    name: '持卡记录',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/consumption-records.vue')),
    ),
    key: 'consumption',
    name: '消费记录',
    loadKey: 0,
  },
  {
    component: markRaw(
      defineAsyncComponent(() => import('./detail-components/relations.vue')),
    ),
    key: 'relations',
    name: '家属关系',
    loadKey: 0,
  },
]);

// 获客渠道本地映射
const channelMap: Record<string, string> = {
  natural: '自然到店',
  meituan: '美团',
  douyin: '抖音',
  referral: '老客转介',
  offline: '地推',
};

const channelLabel = computed(() => {
  const v = customer.value?.channel;
  return v ? (channelMap[v] ?? v) : '-';
});

// 头像 fallback 文本（姓名首字或手机号末 4 位）
const avatarText = computed(() => {
  const name = customer.value?.real_name;
  if (name) return name.charAt(0);
  const phone = customer.value?.phone ?? '';
  return phone.slice(-4) || '?';
});

// 状态配置
const statusConfig = computed(() => {
  const status = customer.value?.status;
  if (status === 1) return { text: '正常', type: 'success' as const };
  if (status === 2) return { text: '流失', type: 'warning' as const };
  return { text: '黑名单', type: 'danger' as const };
});

// 顾客标签
const customerTags = computed(() => customer.value?.tags ?? []);

const loadCustomer = async () => {
  if (!customerId.value) return;
  loading.value = true;
  try {
    const res = await CustomerService.getDetail(customerId.value);
    customer.value = res?.data ?? res ?? {};
  } catch (e) {
    console.error('加载顾客详情失败', e);
  } finally {
    loading.value = false;
  }
};

const handleClick = (tab: TabsPaneContext) => {
  activeName.value = tab.props.name as string;
};

const goBack = () => {
  router.back();
};

// 接收 basic-info Tab 的编辑请求，跳转回列表页编辑
const handleEdit = () => {
  router.push({ path: '/member/customer', query: { action: 'edit', id: customerId.value } });
};

onMounted(() => {
  customerId.value = route.params.id as string;
  loadCustomer();
});
</script>

<template>
  <Page>
    <div class="mb-4 flex items-center gap-3">
      <ElButton plain @click="goBack">
        <ElIcon class="mr-1"><ArrowLeft /></ElIcon>
        <span>返回</span>
      </ElButton>
      <span class="text-lg font-semibold">顾客详情</span>
    </div>

    <!-- 顾客基础信息卡片 -->
    <ElCard class="mb-4 customer-header-card" v-loading="loading" shadow="never">
      <div class="customer-header">
        <div class="customer-header__left">
          <ElAvatar :size="72" :src="customer.avatar || undefined" class="customer-avatar">
            {{ avatarText }}
          </ElAvatar>
          <div class="customer-header__info">
            <div class="customer-header__name-row">
              <span class="text-xl font-semibold">{{ customer.real_name || '-' }}</span>
              <ElTag :type="statusConfig.type" size="small" effect="light" round>
                {{ statusConfig.text }}
              </ElTag>
              <ElTag v-if="customer.gender === 1" type="primary" size="small" effect="plain">男</ElTag>
              <ElTag v-else-if="customer.gender === 2" type="danger" size="small" effect="plain">女</ElTag>
            </div>
            <div class="customer-header__meta">
              <span class="meta-item">
                <span class="meta-label">手机号：</span>
                <span>{{ customer.phone || '-' }}</span>
              </span>
              <span class="meta-divider">|</span>
              <span class="meta-item">
                <span class="meta-label">编号：</span>
                <span>{{ customer.customer_no || '-' }}</span>
              </span>
              <span class="meta-divider">|</span>
              <span class="meta-item">
                <span class="meta-label">渠道：</span>
                <span>{{ channelLabel }}</span>
              </span>
            </div>
            <div v-if="customerTags.length" class="customer-header__tags">
              <ElTag
                v-for="(tag, i) in customerTags"
                :key="i"
                size="small"
                effect="light"
                class="mr-1"
              >
                {{ tag.tag_name || tag.name || tag }}
              </ElTag>
            </div>
          </div>
        </div>
        <div class="customer-header__right">
          <ElButton type="primary" plain @click="handleEdit">
            编辑资料
          </ElButton>
        </div>
      </div>
    </ElCard>

    <!-- Tab 业务区 -->
    <ElCard shadow="never">
      <ElTabs v-model="activeName" @tab-click="handleClick">
        <ElTabPane
          v-for="item in tabComponents"
          :key="item.key"
          :name="item.key"
          :label="item.name"
          class="mt-2"
        >
          <component
            :is="item.component"
            v-if="activeName === item.key"
            :customer-id="customerId"
            :customer="customer"
            @edit="handleEdit"
          />
        </ElTabPane>
      </ElTabs>
    </ElCard>
  </Page>
</template>

<style scoped>
.customer-header-card {
  border-radius: 8px;
}

.customer-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.customer-header__left {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  flex: 1;
  min-width: 0;
}

.customer-avatar {
  flex-shrink: 0;
  background: var(--el-color-primary);
  color: #fff;
  font-size: 28px;
  font-weight: 600;
}

.customer-header__info {
  flex: 1;
  min-width: 0;
}

.customer-header__name-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
  flex-wrap: wrap;
}

.customer-header__meta {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--el-text-color-secondary);
  font-size: 14px;
  margin-bottom: 8px;
  flex-wrap: wrap;
}

.meta-label {
  color: var(--el-text-color-placeholder);
}

.meta-divider {
  color: var(--el-border-color);
}

.customer-header__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.customer-header__right {
  flex-shrink: 0;
}
</style>
