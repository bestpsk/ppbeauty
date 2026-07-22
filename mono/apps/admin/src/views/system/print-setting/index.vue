<template>
  <div class="print-setting-container">
    <ElCard>
      <template #header>
        <div class="card-header">
          <span>打印设置</span>
        </div>
      </template>

      <!-- 消费场景 Tab -->
      <ElTabs v-model="activeTab" class="consume-tabs" @tab-change="handleTabChange">
        <ElTabPane
          v-for="(label, key) in CONSUME_TYPE_LABELS"
          :key="key"
          :label="label"
          :name="key"
        />
      </ElTabs>

      <!-- 主内容区：左右分栏 -->
      <div v-loading="loading" class="main-content">
        <!-- 左侧：配置选项区 -->
        <div class="config-panel">
          <div class="config-scroll">
            <!-- 按分组展示字段 -->
            <div
              v-for="(items, groupKey) in groupedSettings"
              :key="groupKey"
              class="setting-group"
            >
              <template v-if="items?.length">
                <h4 class="group-title">
                  {{ GROUP_LABELS[groupKey] || groupKey }}
                </h4>
                <ElCheckboxGroup v-model="selectedKeys" class="checkbox-grid">
                  <ElCheckbox
                    v-for="item in items"
                    :key="item.key"
                    :label="item.label"
                    :value="item.key"
                  />
                </ElCheckboxGroup>
              </template>
            </div>

            <!-- 欢迎语配置 -->
            <div class="setting-group">
              <h4 class="group-title">欢迎语</h4>
              <div class="other-settings">
                <ElCheckbox v-model="showWelcomeMsg" @change="toggleWelcomeMsg">
                  启用欢迎语
                </ElCheckbox>
                <ElInput
                  v-if="showWelcomeMsg"
                  v-model="welcomeMsg"
                  type="textarea"
                  placeholder="请输入欢迎语内容（支持多行）"
                  :rows="3"
                  style="margin-top: 12px; width: 100%"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- 右侧：小票预览区 -->
        <div class="preview-panel">
          <div class="preview-header">
            <span>小票预览</span>
            <ElTag size="small" type="info">
              {{ CONSUME_TYPE_LABELS[activeTab] || activeTab }}
            </ElTag>
          </div>
          <div class="preview-content">
            <div class="print-receipt">
              <!-- 店名 -->
              <div v-if="shouldShow('store_name')" class="receipt-header">
                <h2>{{ previewData.storeName }}</h2>
                <p>收银小票</p>
              </div>

              <!-- 基本信息 -->
              <div class="receipt-info">
                <p v-if="shouldShow('order_no')">
                  订单号：{{ previewData.orderNo }}
                </p>
                <p v-if="shouldShow('customer_name')">
                  客户：{{ previewData.customerName }}
                  <span v-if="shouldShow('customer_phone') && previewData.customerPhone">
                    {{ previewData.customerPhone }}
                  </span>
                </p>
                <p v-if="shouldShow('employee_name')">
                  服务人员：{{ previewData.employeeName }}
                </p>
                <p v-if="shouldShow('department')">
                  部门：{{ previewData.department }}
                </p>
                <p v-if="shouldShow('payment_method')">
                  付款方式：{{ previewData.paymentMethod }}
                </p>
                <p v-if="shouldShow('print_time')">
                  时间：{{ previewData.printTime }}
                </p>
                <p v-if="shouldShow('remark') && previewData.remark">
                  备注：{{ previewData.remark }}
                </p>
              </div>

              <!-- 项目列表 -->
              <div
                v-if="shouldShow('item_name') && previewData.items?.length"
                class="receipt-items"
              >
                <table>
                  <thead>
                    <tr>
                      <th>品项</th>
                      <th v-if="shouldShow('quantity')">数量</th>
                      <th v-if="shouldShow('original_price')">原价</th>
                      <th v-if="shouldShow('discount_price')">金额</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(item, index) in previewData.items" :key="index">
                      <td>{{ item.name }}</td>
                      <td v-if="shouldShow('quantity')">{{ item.quantity }}</td>
                      <td v-if="shouldShow('original_price')">
                        ¥{{ formatPrice(item.originalPrice || 0) }}
                      </td>
                      <td v-if="shouldShow('discount_price')">
                        ¥{{ formatPrice(item.price || 0) }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- 金额信息 -->
              <div v-if="hasAmountInfo" class="receipt-summary">
                <p v-if="shouldShow('total_amount')">
                  <span>合计</span><span>¥{{ formatPrice(previewData.totalAmount || 0) }}</span>
                </p>
                <p v-if="shouldShow('discount') && previewData.discount !== 100">
                  <span>折扣</span><span>{{ previewData.discount }}%</span>
                </p>
                <p v-if="shouldShow('receivable_amount')">
                  <span>应收</span><span>¥{{ formatPrice(previewData.receivableAmount || 0) }}</span>
                </p>
                <p v-if="shouldShow('actual_amount')" class="total-row">
                  <span>实收</span><span>¥{{ formatPrice(previewData.actualAmount || 0) }}</span>
                </p>
                <p v-if="shouldShow('consumed_amount')">
                  <span>消耗金额</span><span>¥{{ formatPrice(previewData.consumedAmount || 0) }}</span>
                </p>
                <p v-if="shouldShow('consumed_times')">
                  <span>消耗次数</span><span>{{ previewData.consumedTimes || 0 }}次</span>
                </p>
              </div>

              <!-- 卡项信息 -->
              <div v-if="hasCardInfo" class="receipt-card-info">
                <p v-if="shouldShow('card_name')">卡名称：{{ previewData.cardName }}</p>
                <p v-if="shouldShow('card_type')">卡类型：{{ previewData.cardType }}</p>
                <p v-if="shouldShow('card_no')">卡号：{{ previewData.cardNo }}</p>
                <p v-if="shouldShow('card_balance')">
                  卡余额：¥{{ formatPrice(previewData.cardBalance || 0) }}
                </p>
                <p v-if="shouldShow('remaining_times')">
                  剩余次数：{{ previewData.remainingTimes || 0 }}次
                </p>
                <p v-if="shouldShow('recharge_amount')">
                  充值金额：¥{{ formatPrice(previewData.rechargeAmount || 0) }}
                </p>
                <p v-if="shouldShow('gift_amount')">
                  赠送金额：¥{{ formatPrice(previewData.giftAmount || 0) }}
                </p>
              </div>

              <!-- 门店信息 -->
              <div v-if="hasStoreInfo" class="receipt-store">
                <p v-if="shouldShow('store_address')">
                  地址：{{ previewData.storeAddress }}
                </p>
                <p v-if="shouldShow('store_phone')">
                  电话：{{ previewData.storePhone }}
                </p>
              </div>

              <!-- 欢迎语 -->
              <div v-if="shouldShow('welcome_msg')" class="receipt-footer">
                <p>{{ welcomeMsg || '感谢您的光临，欢迎下次再来！' }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 操作按钮 -->
      <div class="action-bar">
        <ElButton type="primary" :loading="saving" @click="handleSave">
          保存设置
        </ElButton>
        <ElButton @click="handleReset">重置默认</ElButton>
      </div>
    </ElCard>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import {
  ElButton,
  ElCard,
  ElCheckbox,
  ElCheckboxGroup,
  ElInput,
  ElMessage,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';
import { PrintSettingService } from '#/api/system/print-setting';
import {
  CONSUME_TYPE_LABELS,
  GROUP_LABELS,
  type PrintSettingItem,
} from '#/api/system/print-setting/types';
import { useSiteConfigStore } from '#/store/modules/site-config';
import { useStoreStore } from '#/store/modules/store';

const loading = ref(false);
const saving = ref(false);
const settingKeys = ref<PrintSettingItem[]>([]);
const selectedKeys = ref<string[]>([]);
const activeTab = ref('cash');
const showWelcomeMsg = ref(false);
const welcomeMsg = ref('');
const storeStore = useStoreStore();
const siteConfigStore = useSiteConfigStore();

// 按分组整理设置项
const groupedSettings = computed(() => {
  const groups: Record<string, PrintSettingItem[]> = {
    basic: [],
    product: [],
    amount: [],
    card: [],
    store: [],
  };
  settingKeys.value.forEach((item) => {
    if (groups[item.group]) {
      groups[item.group]!.push(item);
    }
  });
  return groups;
});

// 是否有金额信息
const hasAmountInfo = computed(() => {
  return [
    'discount',
    'receivable_amount',
    'actual_amount',
    'total_amount',
    'consumed_amount',
    'consumed_times',
  ].some((key) => selectedKeys.value.includes(key));
});

// 是否有卡项信息
const hasCardInfo = computed(() => {
  return [
    'card_name',
    'card_type',
    'card_no',
    'card_balance',
    'remaining_times',
    'recharge_amount',
    'gift_amount',
  ].some((key) => selectedKeys.value.includes(key));
});

// 是否有门店信息
const hasStoreInfo = computed(() => {
  return ['store_address', 'store_phone'].some((key) =>
    selectedKeys.value.includes(key),
  );
});

// 格式化价格
const formatPrice = (price: number | string): string => {
  const num = typeof price === 'string' ? Number.parseFloat(price) : price;
  if (Number.isNaN(num)) return '0';
  return num.toFixed(2).replace(/\.?0+$/, '');
};

// 预览用的模拟数据
const previewData = computed(() => {
  const enterpriseName = siteConfigStore.getCurrentConfig().title || '';
  const currentStore = storeStore.storeOptions.find(
    (item) => String(item.value) === String(storeStore.currentStoreId),
  );
  const storeName = currentStore?.label || '';
  const displayStoreName =
    enterpriseName && storeName
      ? `${enterpriseName}（${storeName}）`
      : enterpriseName || storeName || '示例美容院';

  const baseData: Record<string, any> = {
    storeName: displayStoreName,
    orderNo: 'ORD20260716001',
    customerName: '王女士',
    customerPhone: '138****8888',
    employeeName: '小李、小张',
    department: '美发部',
    paymentMethod: '微信支付',
    printTime: new Date().toLocaleString(),
    remark: '',
    storeAddress: '上海市徐汇区肇嘉浜路201号',
    storePhone: '021-12345678',
  };

  if (activeTab.value === 'card_consume') {
    return {
      ...baseData,
      consumedAmount: 280,
      consumedTimes: 2,
      cardName: 'VIP尊享卡',
      cardType: '充值卡',
      cardBalance: 1720,
      remainingTimes: 18,
      items: [
        { name: '面部护理', quantity: 1, price: 180 },
        { name: '身体按摩', quantity: 1, price: 100 },
      ],
    };
  }

  if (activeTab.value === 'open_card') {
    return {
      ...baseData,
      cardName: '至尊卡',
      cardType: '套餐卡',
      cardNo: 'VIP001',
      cardBalance: 5000,
      remainingTimes: 20,
      items: [{ name: '至尊卡开卡', quantity: 1, price: 5000 }],
      totalAmount: 5000,
      actualAmount: 5000,
      receivableAmount: 5000,
      discount: 100,
    };
  }

  if (activeTab.value === 'recharge') {
    return {
      ...baseData,
      cardName: '充值卡',
      cardType: '充值卡',
      cardNo: 'RC002',
      cardBalance: 2000,
      rechargeAmount: 1000,
      giftAmount: 200,
      items: [{ name: '充值', quantity: 1, price: 1000 }],
      totalAmount: 1000,
      actualAmount: 1000,
      receivableAmount: 1000,
      discount: 100,
    };
  }

  if (activeTab.value === 'repay') {
    return {
      ...baseData,
      totalAmount: 500,
      actualAmount: 500,
      receivableAmount: 500,
      discount: 100,
      items: [],
    };
  }

  // 默认付款消费
  return {
    ...baseData,
    items: [
      { name: '面部护理', quantity: 1, originalPrice: 200, price: 180 },
      { name: '身体按摩', quantity: 2, originalPrice: 300, price: 270 },
    ],
    discount: 90,
    receivableAmount: 450,
    actualAmount: 450,
    totalAmount: 500,
  };
});

// 判断预览区是否显示某个字段
const shouldShow = (key: string): boolean => {
  return selectedKeys.value.includes(key);
};

// 切换欢迎语显示
const toggleWelcomeMsg = (val: boolean) => {
  showWelcomeMsg.value = val;
  if (val && !selectedKeys.value.includes('welcome_msg')) {
    selectedKeys.value.push('welcome_msg');
  } else if (!val) {
    const index = selectedKeys.value.indexOf('welcome_msg');
    if (index > -1) {
      selectedKeys.value.splice(index, 1);
    }
  }
};

// 加载设置
const loadSettings = async () => {
  loading.value = true;
  try {
    const res = await PrintSettingService.getByConsumeType(activeTab.value);
    const data = res?.data ?? res;
    settingKeys.value = data?.settingKeys || [];

    // 转换为选中keys数组
    const rawSettings = data?.settings || {};
    selectedKeys.value = Object.entries(rawSettings)
      .filter(([, value]) => value === 1 || value === '1' || value === true)
      .map(([key]) => key);

    // 处理欢迎语
    showWelcomeMsg.value = selectedKeys.value.includes('welcome_msg');
    welcomeMsg.value = data?.welcomeMsgContent || '感谢您的光临，欢迎下次再来！';
  } catch (error) {
    console.error('加载打印设置失败:', error);
    ElMessage.error('加载打印设置失败');
  } finally {
    loading.value = false;
  }
};

// 切换Tab
const handleTabChange = (tabName: string | number) => {
  activeTab.value = String(tabName);
  loadSettings();
};

// 保存设置
const handleSave = async () => {
  saving.value = true;
  try {
    // 将选中的keys转换为对象格式
    const settings: Record<string, number> = {};
    settingKeys.value.forEach((item) => {
      settings[item.key] = selectedKeys.value.includes(item.key) ? 1 : 0;
    });

    await PrintSettingService.updateByConsumeType(activeTab.value, {
      settings,
      welcome_msg_content: showWelcomeMsg.value ? welcomeMsg.value : '',
    });

    ElMessage.success('保存成功');
    await loadSettings();
  } catch (error) {
    console.error('保存打印设置失败:', error);
    ElMessage.error('保存打印设置失败');
  } finally {
    saving.value = false;
  }
};

// 重置为默认值
const handleReset = async () => {
  try {
    await PrintSettingService.init(activeTab.value);
    await loadSettings();
    ElMessage.success('已重置为默认设置');
  } catch (error) {
    console.error('重置失败:', error);
    ElMessage.error('重置失败');
  }
};

onMounted(() => {
  loadSettings();
});
</script>

<style scoped lang="scss">
.print-setting-container {
  :deep(.el-card) {
    display: flex;
    flex-direction: column;
  }

  :deep(.el-card__body) {
    display: flex;
    flex-direction: column;
    flex: 1;
    overflow: hidden;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 16px;
    font-weight: 600;
    flex-shrink: 0;
  }

  .consume-tabs {
    margin-bottom: 20px;
    flex-shrink: 0;
  }

  .main-content {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 16px;
    flex: 1;
    min-height: 500px;
    overflow: hidden;
  }

  .config-panel {
    border-right: 1px solid #ebeef5;
    padding-right: 20px;
    overflow-y: auto;
    height: 100%;
    min-height: 0;

    .config-scroll {
      padding-right: 8px;
    }
  }

  .preview-panel {
    background: #f5f7fa;
    border-radius: 8px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;

    .preview-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
      font-size: 14px;
      font-weight: 600;
      color: #303133;
      flex-shrink: 0;
    }

    .preview-content {
      flex: 1;
      overflow-y: auto;
      overflow-x: hidden;
      background: white;
      border-radius: 6px;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
      padding: 12px;
      min-height: 0;
    }
  }

  .setting-group {
    margin-bottom: 20px;

    &:last-child {
      margin-bottom: 0;
    }

    .group-title {
      font-size: 13px;
      font-weight: 600;
      color: #303133;
      margin-bottom: 10px;
      padding-left: 8px;
      border-left: 3px solid #409eff;
    }

    .checkbox-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px 16px;
      padding: 12px 16px;
      background: #fafafa;
      border-radius: 6px;
      border: 1px solid #ebeef5;

      :deep(.el-checkbox) {
        margin-right: 0;
        height: 28px;
        line-height: 28px;
      }

      :deep(.el-checkbox__label) {
        font-size: 13px;
        color: #606266;
      }
    }

    .other-settings {
      padding: 12px 16px;
      background: #fafafa;
      border-radius: 6px;
      border: 1px solid #ebeef5;
    }
  }

  .action-bar {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #ebeef5;
    display: flex;
    justify-content: center;
    gap: 12px;
  }

  // 打印小票预览样式（与打印组件共用）
  .print-receipt {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    line-height: 1.8;
    padding: 8px 4px;
    color: #333;

    .receipt-header {
      text-align: center;
      margin-bottom: 8px;

      h2 {
        margin: 0 0 4px 0;
        font-size: 16px;
        font-weight: 700;
      }

      p {
        margin: 2px 0;
        color: #888;
        font-size: 12px;
      }
    }

    .receipt-info p,
    .receipt-card-info p,
    .receipt-store p {
      margin: 4px 0;
      line-height: 1.6;
      font-size: 12px;
      color: #444;
    }

    .receipt-items {
      margin: 8px 0;
      border-top: 1px dashed #999;
      border-bottom: 1px dashed #999;
      padding: 4px 0;

      table {
        width: 100%;
        border-collapse: collapse;

        th {
          padding: 2px 4px;
          text-align: left;
          font-weight: 600;
          font-size: 11px;
          border-bottom: 1px solid #ddd;
        }

        td {
          padding: 2px 4px;
          font-size: 11px;
        }
      }
    }

    .receipt-summary {
      margin-top: 8px;

      p {
        display: flex;
        justify-content: space-between;
        margin: 4px 0;
        font-size: 12px;
      }
    }

    .total-row {
      font-weight: bold;
      border-top: 1px solid #333;
      padding-top: 4px !important;
      margin-top: 6px !important;
    }

    .receipt-footer {
      margin-top: 8px;
      padding-top: 8px;
      border-top: 1px dashed #ccc;
      text-align: center;

      p {
        margin: 4px 0;
        color: #666;
        font-size: 11px;
        white-space: pre-wrap;
      }
    }
  }
}
</style>
