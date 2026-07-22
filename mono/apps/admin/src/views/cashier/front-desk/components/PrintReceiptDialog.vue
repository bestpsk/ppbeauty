<template>
  <ElDialog
    :model-value="visible"
    title="打印小票"
    width="400px"
    destroy-on-close
    @update:model-value="$emit('update:visible', $event)"
  >
    <div v-loading="loading" class="print-receipt" data-print-area>
      <!-- 店名 -->
      <div v-if="shouldShow('store_name')" class="receipt-header">
        <h2>{{ receiptData.storeName }}</h2>
        <p>收银小票</p>
      </div>

      <!-- 基本信息 -->
      <div class="receipt-info">
        <p v-if="shouldShow('order_no')">订单号：{{ receiptData.orderNo }}</p>
        <p v-if="shouldShow('customer_name')">
          客户：{{ receiptData.customerName }}
          <span v-if="shouldShow('customer_phone') && receiptData.customerPhone">
            {{ receiptData.customerPhone }}
          </span>
        </p>
        <p v-if="shouldShow('employee_name')">
          服务人员：{{ receiptData.employeeName }}
        </p>
        <p v-if="shouldShow('department')">部门：{{ receiptData.department }}</p>
        <p v-if="shouldShow('payment_method')">
          付款方式：{{ receiptData.paymentMethod }}
        </p>
        <p v-if="shouldShow('print_time')">时间：{{ receiptData.printTime }}</p>
        <p v-if="shouldShow('remark') && receiptData.remark">
          备注：{{ receiptData.remark }}
        </p>
      </div>

      <!-- 项目列表 -->
      <div
        v-if="shouldShow('item_name') && receiptData.items?.length"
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
            <tr v-for="(item, index) in receiptData.items" :key="index">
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
          <span>合计</span><span>¥{{ formatPrice(receiptData.totalAmount || 0) }}</span>
        </p>
        <p v-if="shouldShow('discount') && receiptData.discount !== 100">
          <span>折扣</span><span>{{ receiptData.discount }}%</span>
        </p>
        <p v-if="shouldShow('receivable_amount')">
          <span>应收</span><span>¥{{ formatPrice(receiptData.receivableAmount || 0) }}</span>
        </p>
        <p v-if="shouldShow('actual_amount')" class="total-row">
          <span>实收</span><span>¥{{ formatPrice(receiptData.actualAmount || 0) }}</span>
        </p>
        <p v-if="shouldShow('consumed_amount')">
          <span>消耗金额</span><span>¥{{ formatPrice(receiptData.consumedAmount || 0) }}</span>
        </p>
        <p v-if="shouldShow('consumed_times')">
          <span>消耗次数</span><span>{{ receiptData.consumedTimes || 0 }}次</span>
        </p>
      </div>

      <!-- 卡项信息 -->
      <div v-if="hasCardInfo" class="receipt-card-info">
        <p v-if="shouldShow('card_name')">卡名称：{{ receiptData.cardName }}</p>
        <p v-if="shouldShow('card_type')">卡类型：{{ receiptData.cardType }}</p>
        <p v-if="shouldShow('card_no')">卡号：{{ receiptData.cardNo }}</p>
        <p v-if="shouldShow('card_balance')">
          卡余额：¥{{ formatPrice(receiptData.cardBalance || 0) }}
        </p>
        <p v-if="shouldShow('remaining_times')">
          剩余次数：{{ receiptData.remainingTimes || 0 }}次
        </p>
        <p v-if="shouldShow('recharge_amount')">
          充值金额：¥{{ formatPrice(receiptData.rechargeAmount || 0) }}
        </p>
        <p v-if="shouldShow('gift_amount')">
          赠送金额：¥{{ formatPrice(receiptData.giftAmount || 0) }}
        </p>
      </div>

      <!-- 门店信息 -->
      <div v-if="hasStoreInfo" class="receipt-store">
        <p v-if="shouldShow('store_address')">地址：{{ receiptData.storeAddress }}</p>
        <p v-if="shouldShow('store_phone')">电话：{{ receiptData.storePhone }}</p>
      </div>

      <!-- 欢迎语 -->
      <div v-if="shouldShow('welcome_msg')" class="receipt-footer">
        <p>{{ welcomeMsg || '感谢您的光临，欢迎下次再来！' }}</p>
      </div>
    </div>

    <template #footer>
      <ElButton @click="$emit('update:visible', false)">关闭</ElButton>
      <ElButton type="primary" :disabled="loading" @click="handlePrint">
        <Printer style="width: 14px; height: 14px; margin-right: 4px" />
        打印
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue';
import { Printer } from '@element-plus/icons-vue';
import { ElButton, ElDialog, ElMessage } from 'element-plus';
import { PrintSettingService } from '#/api/system/print-setting';

interface Props {
  visible: boolean;
  consumeType: string;
  receiptData: Record<string, any>;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  (e: 'update:visible', value: boolean): void;
}>();

const loading = ref(false);
const enabledKeys = ref<string[]>([]);
const welcomeMsg = ref('');

// 判断字段是否显示
const shouldShow = (key: string): boolean => {
  return enabledKeys.value.includes(key);
};

// 是否有金额信息
const hasAmountInfo = computed(() => {
  return [
    'discount',
    'receivable_amount',
    'actual_amount',
    'total_amount',
    'consumed_amount',
    'consumed_times',
  ].some((key) => shouldShow(key));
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
  ].some((key) => shouldShow(key) && props.receiptData[key]);
});

// 是否有门店信息
const hasStoreInfo = computed(() => {
  return ['store_address', 'store_phone'].some(
    (key) => shouldShow(key) && props.receiptData[key],
  );
});

// 格式化价格
const formatPrice = (price: number | string): string => {
  const num = typeof price === 'string' ? Number.parseFloat(price) : price;
  if (Number.isNaN(num)) return '0';
  return num.toFixed(2).replace(/\.?0+$/, '');
};

// 加载已启用的打印字段
const loadEnabledKeys = async () => {
  if (!props.consumeType) return;
  loading.value = true;
  try {
    const res = await PrintSettingService.getEnabledKeys(props.consumeType);
    const data = res?.data ?? res;
    enabledKeys.value = data?.enabledKeys || [];
    welcomeMsg.value = data?.welcomeMsgContent || '';
  } catch (error) {
    console.error('加载打印设置失败:', error);
    ElMessage.error('加载打印设置失败');
  } finally {
    loading.value = false;
  }
};

// 打印
const handlePrint = () => {
  nextTick(() => {
    // 临时添加打印样式类到 body
    document.body.classList.add('printing-receipt');
    window.print();
    // 打印窗口关闭后移除样式类
    setTimeout(() => {
      document.body.classList.remove('printing-receipt');
    }, 500);
  });
};

// 监听 visible 变化，打开时加载设置
watch(
  () => props.visible,
  (val) => {
    if (val) {
      loadEnabledKeys();
    }
  },
);
</script>

<style scoped lang="scss">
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
</style>

<!-- 全局打印样式：打印时隐藏除小票外的所有内容 -->
<style>
@media print {
  /* 打印时隐藏 body 所有内容 */
  body * {
    visibility: hidden;
  }

  /* 仅显示打印区域内容 */
  body.printing-receipt [data-print-area],
  body.printing-receipt [data-print-area] * {
    visibility: visible;
  }

  /* 打印区域定位到页面顶部 */
  body.printing-receipt [data-print-area] {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    padding: 8px;
  }

  /* 打印时重置背景和颜色 */
  body.printing-receipt [data-print-area] {
    background: white !important;
    box-shadow: none !important;
  }

  /* 设置打印页边距 */
  @page {
    margin: 5mm;
  }
}
</style>
