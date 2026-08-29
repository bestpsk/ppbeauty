<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElDialog,
  ElEmpty,
  ElInput,
  ElTable,
  ElTableColumn,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';

import { CashierOrderService } from '#/api/cashier/order';

const props = defineProps<{
  visible: boolean;
  customerId?: string;
  customerName?: string;
}>();

const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
}>();

// 弹窗 v-model 代理
const dialogVisible = computed({
  get: () => props.visible,
  set: (val) => emit('update:visible', val),
});

// ===== 数据 =====
const loading = ref(false);
const activeTab = ref('recharge');

const rechargeCards = ref<any[]>([]);
const treatmentCards = ref<any[]>([]);
const packageCards = ref<any[]>([]);
const timeCards = ref<any[]>([]);
const summary = ref<any>({});

// 各 tab 搜索关键字
const rechargeSearch = ref('');
const treatmentSearch = ref('');
const packageSearch = ref('');
const timeSearch = ref('');

// 过滤后的列表
const filteredRecharge = computed(() => {
  const kw = rechargeSearch.value.trim().toLowerCase();
  if (!kw) return rechargeCards.value;
  return rechargeCards.value.filter(
    (c) =>
      (c.card_name || '').toLowerCase().includes(kw) ||
      (c.card_no || '').toLowerCase().includes(kw),
  );
});

const filteredTreatment = computed(() => {
  const kw = treatmentSearch.value.trim().toLowerCase();
  if (!kw) return treatmentCards.value;
  return treatmentCards.value.filter(
    (c) =>
      (c.card_name || '').toLowerCase().includes(kw) ||
      (c.card_no || '').toLowerCase().includes(kw),
  );
});

const filteredPackage = computed(() => {
  const kw = packageSearch.value.trim().toLowerCase();
  if (!kw) return packageCards.value;
  return packageCards.value.filter(
    (c) =>
      (c.card_name || '').toLowerCase().includes(kw) ||
      (c.card_no || '').toLowerCase().includes(kw),
  );
});

const filteredTime = computed(() => {
  const kw = timeSearch.value.trim().toLowerCase();
  if (!kw) return timeCards.value;
  return timeCards.value.filter(
    (c) =>
      (c.card_name || '').toLowerCase().includes(kw) ||
      (c.card_no || '').toLowerCase().includes(kw),
  );
});

// ===== 工具方法 =====
const formatPrice = (val: any): string => {
  return Number(val || 0).toFixed(2);
};

const getStatusTagType = (status: number): any => {
  const map: Record<number, string> = {
    1: 'info',
    2: 'success',
    3: 'warning',
    6: 'danger',
  };
  return map[Number(status)] || 'info';
};

const getDiscountText = (card: any): string => {
  const rate = Number(card?.definition?.discount_rate || 0);
  if (rate <= 0 || rate >= 100) return '无';
  return `${rate}%`;
};

const getUseRuleText = (type: any): string => {
  const t = Number(type);
  if (t === 1) return '不限次';
  if (t === 2) return '限次';
  return '-';
};

// 构建套餐卡的合并明细（服务项 + 产品项）
const buildPackageItems = (card: any): any[] => {
  const items: any[] = [];
  const services = card.service_items || card.serviceItems || [];
  const products = card.product_items || card.productItems || [];
  services.forEach((it: any) => {
    const total = Number(it.total_times || 0);
    const remain = Number(it.remain_times || 0);
    items.push({
      type: 'service',
      name: it.service?.name || '-',
      total,
      used: total - remain,
      remain,
    });
  });
  products.forEach((it: any) => {
    const total = Number(it.total_qty || 0);
    const remain = Number(it.remain_qty || 0);
    items.push({
      type: 'product',
      name: it.product?.name || '-',
      total,
      used: total - remain,
      remain,
    });
  });
  return items;
};

// 构建时效卡部门权限摘要
const buildDeptAccessText = (card: any): string => {
  const list = card.dept_access_list || card.deptAccessList || [];
  if (list.length === 0) return '-';
  if (list.length <= 2) {
    return list
      .map((d: any) => {
        const limit = Number(d.limit_times || 0);
        const used = Number(d.used_times || 0);
        return limit > 0 ? `限${limit}次(已用${used})` : `不限次(已用${used})`;
      })
      .join('、');
  }
  return `${list.length} 个部门`;
};

// ===== 数据加载 =====
const loadData = async () => {
  if (!props.customerId) return;
  loading.value = true;
  try {
    const res = await CashierOrderService.getCustomerCardBalance(
      props.customerId,
    );
    const data = res?.data ?? res ?? {};
    rechargeCards.value = data.recharge || [];
    treatmentCards.value = data.treatment || [];
    packageCards.value = data.package || [];
    timeCards.value = data.time || [];
    summary.value = data.summary || {};
  } catch (e) {
    console.error('加载卡余信息失败', e);
    rechargeCards.value = [];
    treatmentCards.value = [];
    packageCards.value = [];
    timeCards.value = [];
    summary.value = {};
  } finally {
    loading.value = false;
  }
};

watch(
  () => props.visible,
  (val) => {
    if (val) {
      activeTab.value = 'recharge';
      loadData();
    }
  },
);
</script>

<template>
  <ElDialog
    v-model="dialogVisible"
    title="顾客卡余信息"
    width="1100px"
    :close-on-click-modal="false"
    append-to-body
    class="card-balance-dialog"
  >
    <div v-loading="loading">
      <div v-if="customerName" class="balance-customer-name">
        {{ customerName }} 的卡余信息
      </div>

      <ElTabs v-model="activeTab" type="border-card">
        <!-- ===== 充值卡 Tab ===== -->
        <ElTabPane name="recharge">
          <template #label>
            充值卡
            <span v-if="summary.recharge_count" class="tab-count">
              ({{ summary.recharge_count }})
            </span>
          </template>
          <div class="tab-section">
            <div class="section-header">
              <ElInput
                v-model="rechargeSearch"
                placeholder="搜索卡名称/卡号"
                clearable
                size="small"
                style="width: 200px"
              />
              <span class="section-total">
                合计可用：¥{{ formatPrice(summary.recharge_balance) }}
              </span>
            </div>
            <ElTable
              v-if="filteredRecharge.length > 0"
              :data="filteredRecharge"
              size="small"
              border
              stripe
              max-height="360"
            >
              <ElTableColumn label="卡名称" min-width="120" prop="card_name" />
              <ElTableColumn label="卡号" width="150" prop="card_no" />
              <ElTableColumn label="本金" width="100" align="right">
                <template #default="{ row }">
                  ¥{{ formatPrice(row.balance) }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="赠金" width="90" align="right">
                <template #default="{ row }">
                  ¥{{ formatPrice(row.bonus_balance) }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="可用" width="100" align="right">
                <template #default="{ row }">
                  <span class="text-success font-bold">
                    ¥{{ formatPrice(Number(row.balance || 0) + Number(row.bonus_balance || 0)) }}
                  </span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="折扣" width="70" align="center">
                <template #default="{ row }">
                  {{ getDiscountText(row) }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="有效期" width="160">
                <template #default="{ row }">
                  {{ row.expire_date || '不限' }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="状态" width="80" align="center">
                <template #default="{ row }">
                  <ElTag :type="getStatusTagType(row.status)" size="small">
                    {{ row.status_text }}
                  </ElTag>
                </template>
              </ElTableColumn>
            </ElTable>
            <ElEmpty
              v-else
              description="暂无充值卡"
              :image-size="60"
            />
          </div>
        </ElTabPane>

        <!-- ===== 疗程卡 Tab ===== -->
        <ElTabPane name="treatment">
          <template #label>
            疗程卡
            <span v-if="summary.treatment_count" class="tab-count">
              ({{ summary.treatment_count }})
            </span>
          </template>
          <div class="tab-section">
            <div class="section-header">
              <ElInput
                v-model="treatmentSearch"
                placeholder="搜索卡名称/卡号"
                clearable
                size="small"
                style="width: 200px"
              />
              <span class="section-total">
                共 {{ summary.treatment_count }} 张
              </span>
            </div>
            <div v-if="filteredTreatment.length > 0" class="detail-cards-list">
              <div
                v-for="card in filteredTreatment"
                :key="card.id"
                class="detail-card-item"
              >
                <div class="detail-card-header">
                  <span class="card-name">{{ card.card_name || '-' }}</span>
                  <span class="card-no">{{ card.card_no || '-' }}</span>
                  <ElTag :type="getStatusTagType(card.status)" size="small">
                    {{ card.status_text }}
                  </ElTag>
                </div>
                <ElTable
                  :data="card.service_items || card.serviceItems || []"
                  size="small"
                  border
                >
                  <ElTableColumn label="服务项目" min-width="140">
                    <template #default="{ row }">
                      {{ row.service?.name || '-' }}
                    </template>
                  </ElTableColumn>
                  <ElTableColumn label="总次数" width="70" align="center" prop="total_times" />
                  <ElTableColumn label="剩余" width="70" align="center">
                    <template #default="{ row }">
                      <span
                        :class="{ 'text-danger': Number(row.remain_times) <= 0 }"
                      >
                        {{ row.remain_times }}
                      </span>
                    </template>
                  </ElTableColumn>
                  <ElTableColumn label="结算价" width="90" align="right">
                    <template #default="{ row }">
                      ¥{{ formatPrice(row.settle_price) }}
                    </template>
                  </ElTableColumn>
                </ElTable>
              </div>
            </div>
            <ElEmpty v-else description="暂无疗程卡" :image-size="60" />
          </div>
        </ElTabPane>

        <!-- ===== 套餐卡 Tab ===== -->
        <ElTabPane name="package">
          <template #label>
            套餐卡
            <span v-if="summary.package_count" class="tab-count">
              ({{ summary.package_count }})
            </span>
          </template>
          <div class="tab-section">
            <div class="section-header">
              <ElInput
                v-model="packageSearch"
                placeholder="搜索卡名称/卡号"
                clearable
                size="small"
                style="width: 200px"
              />
              <span class="section-total">
                共 {{ summary.package_count }} 张
              </span>
            </div>
            <div v-if="filteredPackage.length > 0" class="detail-cards-list">
              <div
                v-for="card in filteredPackage"
                :key="card.id"
                class="detail-card-item"
              >
                <div class="detail-card-header">
                  <span class="card-name">{{ card.card_name || '-' }}</span>
                  <span class="card-no">{{ card.card_no || '-' }}</span>
                  <ElTag :type="getStatusTagType(card.status)" size="small">
                    {{ card.status_text }}
                  </ElTag>
                </div>
                <div class="detail-card-info">
                  <span>有效期：{{ card.expire_date || '不限' }}</span>
                </div>
                <ElTable
                  :data="buildPackageItems(card)"
                  size="small"
                  border
                >
                  <ElTableColumn label="类型" width="70" align="center">
                    <template #default="{ row }">
                      <ElTag
                        :type="row.type === 'service' ? 'primary' : 'success'"
                        size="small"
                      >
                        {{ row.type === 'service' ? '项目' : '产品' }}
                      </ElTag>
                    </template>
                  </ElTableColumn>
                  <ElTableColumn label="名称" min-width="140" prop="name" />
                  <ElTableColumn label="总数" width="70" align="center" prop="total" />
                  <ElTableColumn label="已用" width="70" align="center" prop="used" />
                  <ElTableColumn label="剩余" width="70" align="center">
                    <template #default="{ row }">
                      <span :class="{ 'text-danger': row.remain <= 0 }">
                        {{ row.remain }}
                      </span>
                    </template>
                  </ElTableColumn>
                </ElTable>
              </div>
            </div>
            <ElEmpty v-else description="暂无套餐卡" :image-size="60" />
          </div>
        </ElTabPane>

        <!-- ===== 时效卡 Tab ===== -->
        <ElTabPane name="time">
          <template #label>
            时效卡
            <span v-if="summary.time_count" class="tab-count">
              ({{ summary.time_count }})
            </span>
          </template>
          <div class="tab-section">
            <div class="section-header">
              <ElInput
                v-model="timeSearch"
                placeholder="搜索卡名称/卡号"
                clearable
                size="small"
                style="width: 200px"
              />
              <span class="section-total">
                共 {{ summary.time_count }} 张
              </span>
            </div>
            <ElTable
              v-if="filteredTime.length > 0"
              :data="filteredTime"
              size="small"
              border
              stripe
              max-height="360"
            >
              <ElTableColumn label="卡名称" min-width="120" prop="card_name" />
              <ElTableColumn label="卡号" width="150" prop="card_no" />
              <ElTableColumn label="使用规则" width="80" align="center">
                <template #default="{ row }">
                  {{ getUseRuleText(row.definition?.use_rule_type) }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="限次" width="70" align="center">
                <template #default="{ row }">
                  {{ Number(row.definition?.max_use_count) > 0
                    ? row.definition.max_use_count : '-' }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="部门权限" min-width="160">
                <template #default="{ row }">
                  {{ buildDeptAccessText(row) }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="有效期" width="160">
                <template #default="{ row }">
                  {{ row.expire_date || '不限' }}
                </template>
              </ElTableColumn>
              <ElTableColumn label="状态" width="80" align="center">
                <template #default="{ row }">
                  <ElTag :type="getStatusTagType(row.status)" size="small">
                    {{ row.status_text }}
                  </ElTag>
                </template>
              </ElTableColumn>
            </ElTable>
            <ElEmpty v-else description="暂无时效卡" :image-size="60" />
          </div>
        </ElTabPane>
      </ElTabs>
    </div>
  </ElDialog>
</template>

<style scoped>
.balance-customer-name {
  margin-bottom: 12px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.tab-count {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.tab-section {
  min-height: 200px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.section-total {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.detail-cards-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.detail-card-item {
  padding: 12px;
  border: 1px solid var(--el-border-color);
  border-radius: 8px;
  background: var(--el-bg-color);
}

.detail-card-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}

.detail-card-header .card-name {
  font-weight: 600;
  font-size: 14px;
}

.detail-card-header .card-no {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.detail-card-info {
  display: flex;
  gap: 16px;
  margin-bottom: 8px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.text-success {
  color: var(--el-color-success);
}

.text-danger {
  color: var(--el-color-danger);
  font-weight: 600;
}

.font-bold {
  font-weight: 600;
}
</style>
