<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

import {
  ElAlert,
  ElButton,
  ElCard,
  ElCheckbox,
  ElCol,
  ElDialog,
  ElDivider,
  ElEmpty,
  ElForm,
  ElFormItem,
  ElInput,
  ElInputNumber,
  ElMessage,
  ElMessageBox,
  ElOption,
  ElRadioButton,
  ElRadioGroup,
  ElRow,
  ElSelect,
  ElTabPane,
  ElTable,
  ElTableColumn,
  ElTabs,
  ElTag,
  ElTooltip,
} from 'element-plus';

import {
  Banknote,
  Building2,
  Calculator,
  Check,
  Clock,
  Coins,
  CreditCard,
  FileCheck,
  FileText,
  Gift,
  Hourglass,
  Layers,
  LayoutGrid,
  PieChart,
  Plus,
  Printer,
  Search,
  Sparkles,
  Trash2,
  TrendingUp,
  UserRound,
  Wallet,
  X,
} from 'lucide-vue-next';

import { CashierOrderService } from '#/api/cashier/order';
import { requestClient } from '#/api/request';
import { StoreService } from '#/api/system/store';
import { useSiteConfigStore } from '#/store/modules/site-config';
import { useStoreStore } from '#/store/modules/store';
import EmployeeSelectorDialog from '../employee-selector-dialog.vue';
import PrintReceiptDialog from '../PrintReceiptDialog.vue';

// ===== Props & Emits =====
const props = defineProps<{
  customer?: any;
  customerId?: string;
  departmentId?: string;
  pendingData?: any;
  orderId?: string;
  mode?: 'create' | 'edit';
}>();

const emit = defineEmits<{
  (e: 'order-created', res: any): void;
  (e: 'order-pending'): void;
  (e: 'order-updated', res: any): void;
}>();

const storeStore = useStoreStore();
const siteConfigStore = useSiteConfigStore();
const currentStoreInfo = ref<any>({});

// ===== 卡类型映射 =====
const CARD_TYPE_MAP: Record<number, { label: string; tagType: string; color: string; icon: any }> = {
  1: { label: '充值卡', tagType: 'success', color: '#67c23a', icon: Coins },
  2: { label: '疗程卡', tagType: 'warning', color: '#e6a23c', icon: Layers },
  3: { label: '套餐卡', tagType: 'primary', color: '#409eff', icon: Sparkles },
  4: { label: '时效卡', tagType: 'info', color: '#909399', icon: CreditCard },
};

const getCardTypeLabel = (t: number) => CARD_TYPE_MAP[t]?.label || '未知';
const getCardTypeTag = (t: number) => CARD_TYPE_MAP[t]?.tagType || 'info';
const getCardTypeIcon = (t: number) => CARD_TYPE_MAP[t]?.icon || CreditCard;
const getCardTypeColor = (t: number) => CARD_TYPE_MAP[t]?.color || '#909399';

// 卡类型数字 -> mydream 字符串
const CARD_TYPE_TO_STRING: Record<number, 'recharge' | 'course' | 'package' | 'time'> = {
  1: 'recharge',
  2: 'course',
  3: 'package',
  4: 'time',
};

// 消耗类型中文
const CONSUME_TYPE_LABEL: Record<string, string> = {
  balance: '扣余额',
  times: '扣次数',
  product: '领产品',
  time_limit: '记次数',
  gift: '赠送',
  'time-bound': '时效项目',
  'time-common': '通用次数',
};

const getConsumeTypeLabel = (t: string) => CONSUME_TYPE_LABEL[t] || t;
const getConsumeTypeTag = (t: string): any => {
  const map: Record<string, any> = {
    balance: 'success',
    times: 'primary',
    product: 'warning',
    time_limit: 'info',
    gift: 'danger',
    'time-bound': 'info',
    'time-common': 'info',
  };
  return map[t] || 'info';
};

// ===== 基础状态 =====
const customerCardsData = ref<any[]>([]);  // 归一化后的卡列表
const allEmployees = ref<any[]>([]);
const allDepartments = ref<any[]>([]);
const allServices = ref<any[]>([]);
const allProducts = ref<any[]>([]);
const cardLoading = ref(false);
const submitting = ref(false);

// 消耗列表（购物车）
const consumptionList = ref<any[]>([]);

// 业绩分成（本地 ref，对应 mydream 的 props.tab.xxx）
const servicePersonPerformance = ref<any[]>([]);
const managerPerformance = ref<any[]>([]);
const departmentPerformance = ref<any[]>([]);
const itemPerformances = ref<any[]>([]);

// 凭证编号 + 备注
const voucherNo = ref('');
const remark = ref('');
const paymentMethod = ref<'card' | 'other'>('card');

// ===== 弹窗状态 =====
// 项目消耗弹窗
const projectConsumeDialogVisible = ref(false);
const selectedProjectCardIds = ref<string[]>([]);
const cardTypeTab = ref<'recharge' | 'course' | 'package' | 'time' | 'expired'>('recharge');
const projectItemType = ref<'project' | 'product'>('project');
const selectedProjectItems = ref<string[]>([]);
const projectItemsList = ref<any[]>([]);
const cardItemsMap = ref<Map<string, any[]>>(new Map());
const cardSearchKeyword = ref('');
const projectSearchKeyword = ref('');

// 员工选择
const employeeDialogVisible = ref(false);
const employeeDialogTitle = ref('选择员工');
const tempSelectedEmployees = ref<string[]>([]);
const currentEmployeeTarget = ref<any>(null);
const currentEmployeeTargetType = ref<'consumption-batch' | 'consumption-item'>('consumption-item');
const currentSelectorType = ref<'servicePerson' | 'manager'>('servicePerson');

// 人次设置弹窗
const personCountDialogVisible = ref(false);
const personCountData = ref<any[]>([]);

// 业绩分配弹窗
const allocationDialogVisible = ref(false);
const allocationData = ref<any[]>([]);

// 计算器
const showCalculator = ref(false);
const calcDisplay = ref('0');
const calcCurrent = ref('');
const calcPrevious = ref('');
const calcOperator = ref('');
const calcJustCalculated = ref(false);

// 打印小票
const printVisible = ref(false);
const printData = ref<any>({});
const lastCreatedOrder = ref<any>(null);

// ===== 计算属性 =====
const isEditMode = computed(() => props.mode === 'edit' && !!props.orderId);

// 归一化后的卡分类
const rechargeCards = computed(() => customerCardsData.value.filter((c: any) => c.cardType === 'recharge'));
const packageCards = computed(() => customerCardsData.value.filter((c: any) => c.cardType === 'package'));
const timeCards = computed(() => customerCardsData.value.filter((c: any) => c.cardType === 'time'));

// 合计消耗金额（考虑次数）
const totalConsumeAmountDisplay = computed(() =>
  consumptionList.value.reduce(
    (sum, item) => sum + (Number(item.consumeAmount) || 0) * (Number(item.quantity) || 1),
    0,
  ),
);

const totalConsumeCount = computed(() =>
  consumptionList.value.reduce((sum, item) => sum + (Number(item.quantity) || 1), 0),
);

const totalManualSalary = computed(() =>
  consumptionList.value.reduce(
    (sum, item) => sum + (Number(item.manualSalary) || 0) * (Number(item.quantity) || 1),
    0,
  ),
);

// 分类统计
const rechargeConsumeAmount = computed(() =>
  consumptionList.value
    .filter((i) => i.cardType === 'recharge')
    .reduce((sum, i) => sum + (Number(i.consumeAmount) || 0) * (Number(i.quantity) || 1), 0),
);

const packageConsumeCount = computed(() =>
  consumptionList.value
    .filter((i) => i.cardType === 'package')
    .reduce((sum, i) => sum + (Number(i.quantity) || 1), 0),
);

const timeConsumeCount = computed(() =>
  consumptionList.value
    .filter((i) => i.cardType === 'time')
    .reduce((sum, i) => sum + (Number(i.quantity) || 1), 0),
);

// ===== 工具函数 =====
const formatPrice = (price: number | string): string => {
  const num = typeof price === 'string' ? Number.parseFloat(price) : price;
  if (Number.isNaN(num)) return '0.00';
  return num.toFixed(2);
};

// 时效卡是否可用（未过期）
const isTimeCardAvailable = (card: any): boolean => {
  if (!card) return false;
  if (!card.expireTime && !card.expire_time) return true;
  const expire = Number(card.expireTime || card.expire_time || 0);
  if (!expire) return true;
  return expire > Math.floor(Date.now() / 1000);
};

// 获取时效卡剩余总次数
const getTotalRemainingTimes = (card: any): number => {
  if (!card) return 0;
  const projects = card.projects || card.items || [];
  return projects.reduce((sum, p) => sum + (Number(p.remainingTimes || p.remain_times || 0)), 0);
};

// 获取卡剩余余额
const getCardRemainingBalance = (card: any): number => {
  if (!card) return 0;
  return Number(card.balance || 0) + Number(card.bonusBalance || card.bonus_balance || 0);
};

// 获取员工姓名
const getEmployeeName = (empId: any): string => {
  const emp = allEmployees.value.find((e) => String(e.id) === String(empId));
  return emp?.real_name || emp?.name || '';
};

// 获取员工姓名列表
const getEmployeeNames = (empIds: any[]): string => {
  if (!empIds || empIds.length === 0) return '';
  return empIds.map((id) => getEmployeeName(id)).filter(Boolean).join('、');
};

// ===== 数据归一化 =====
// 把 PPbeauty 后端返回的 snake_case 卡数据转换为 mydream 兼容的 camelCase 结构
const normalizeCard = (rawCard: any): any => {
  if (!rawCard) return null;
  const cardTypeNum = Number(rawCard.card_type ?? rawCard.cardType ?? 0);
  const cardType = CARD_TYPE_TO_STRING[cardTypeNum] || 'recharge';
  const balance = Number(rawCard.balance || 0);
  const bonusBalance = Number(rawCard.bonus_balance ?? rawCard.bonusBalance ?? 0);
  const definition = rawCard.definition || {};
  const projectDiscount = Number(definition.discount_rate ?? definition.projectDiscount ?? 100);
  const productDiscount = Number(definition.product_discount_rate ?? definition.productDiscount ?? 100);

  // 转换 serviceItems（后端 toArray() 返回 service_items）
  // 注意：CardServiceItem 表无 unit_price 字段，settle_price 为项目总价，需按总次数计算单价
  const serviceItems = ((rawCard.service_items ?? rawCard.serviceItems) || []).map((s: any) => {
    const totalTimes = Number(s.total_times ?? s.totalTimes ?? 0);
    const settlePrice = Number(s.settle_price ?? s.settlePrice ?? 0);
    return {
      id: s.id,
      serviceId: String(s.service_id ?? s.serviceId ?? ''),
      serviceName: s.service?.name || s.service_name || s.serviceName || '',
      serviceNameAlias: s.service?.name || s.service_name || '',
      totalTimes,
      remainingTimes: Number(s.remain_times ?? s.remainingTimes ?? 0),
      originalRemainingTimes: Number(s.remain_times ?? s.remainingTimes ?? 0),
      settlePrice,
      unitPrice: totalTimes > 0 ? Math.round((settlePrice / totalTimes) * 100) / 100 : settlePrice,
      standardPrice: Number(s.service?.standard_price ?? s.service_standard_price ?? s.standardPrice ?? 0),
      itemType: 'project',
    };
  });

  // 转换 productItems（后端 toArray() 返回 product_items）
  const productItems = ((rawCard.product_items ?? rawCard.productItems) || []).map((p: any) => {
    const totalTimes = Number(p.total_times ?? p.totalTimes ?? p.total_qty ?? 0);
    const settlePrice = Number(p.settle_price ?? p.settlePrice ?? 0);
    return {
      id: p.id,
      productId: String(p.product_id ?? p.productId ?? ''),
      productName: p.product?.name || p.product_name || p.productName || '',
      totalTimes,
      remainingTimes: Number(p.remain_times ?? p.remainingTimes ?? p.remain_qty ?? 0),
      originalRemainingTimes: Number(p.remain_times ?? p.remainingTimes ?? p.remain_qty ?? 0),
      settlePrice,
      unitPrice: totalTimes > 0 ? Math.round((settlePrice / totalTimes) * 100) / 100 : settlePrice,
      itemType: 'product',
    };
  });

  // 转换 deptAccessList（后端 toArray() 返回 dept_access_list）
  const deptAccessList = ((rawCard.dept_access_list ?? rawCard.deptAccessList) || []).map((d: any) => ({
    id: d.id,
    deptId: String(d.dept_id ?? d.deptId ?? ''),
    deptName: d.dept_name || d.deptName || '',
    limitTimes: Number(d.limit_times ?? d.limitTimes ?? 0),
    usedTimes: Number(d.used_times ?? d.usedTimes ?? 0),
  }));

  // 充值卡：把 serviceItems 中的 is_gift=1 项作为 giftProjects，productItems 同理
  // PPbeauty 目前没有 is_gift 字段，先按 totalTimes > 0 但 settlePrice = 0 视为赠送
  const giftProjects = serviceItems.filter((s: any) => s.settlePrice === 0 && s.totalTimes > 0);
  const giftProducts = productItems.filter((p: any) => p.settlePrice === 0 && p.totalTimes > 0);

  // 时效卡：剩余次数/通用次数
  const remainingCount = rawCard.remaining_count ?? rawCard.remainingCount;
  const commonTimes = rawCard.common_times ?? rawCard.commonTimes ?? 0;

  return {
    ...rawCard,
    // 保留原始字段
    id: String(rawCard.id),
    cardNo: rawCard.card_no ?? rawCard.cardNo ?? '',
    cardName: definition.card_name ?? rawCard.card_name ?? rawCard.cardName ?? '',
    cardTypeNum,
    cardType,
    card_type: cardTypeNum,
    balance,
    bonusBalance,
    bonus_balance: bonusBalance,
    remainingBalance: balance + bonusBalance,
    projectDiscount,
    productDiscount,
    expireTime: Number(rawCard.expire_time ?? rawCard.expireTime ?? 0),
    openTime: Number(rawCard.open_time ?? rawCard.openTime ?? 0),
    status: Number(rawCard.status ?? 0),
    // 项目/产品/部门权限
    serviceItems,
    productItems,
    deptAccessList,
    giftProjects,
    giftProducts,
    // 兼容 mydream 字段
    projects: [...serviceItems, ...productItems],
    items: [...serviceItems, ...productItems],
    // 时效卡专用
    remainingCount: Number(remainingCount ?? 999),
    commonTimes: Number(commonTimes ?? 0),
    // 定义
    definition,
  };
};

// ===== 数据加载 =====
const loadCustomerCards = async () => {
  if (!props.customerId) return;
  cardLoading.value = true;
  try {
    const res: any = await CashierOrderService.getCustomerCards(props.customerId);
    const list = res?.data ?? res ?? [];
    // 归一化所有卡
    customerCardsData.value = (list as any[]).map(normalizeCard).filter(Boolean);
  } catch (e) {
    console.error('加载顾客卡列表失败', e);
    customerCardsData.value = [];
  } finally {
    cardLoading.value = false;
  }
};

const loadEmployees = async () => {
  try {
    const res: any = await requestClient.get('/hr/employee', { params: { page: 1, limit: 999 } });
    const data = res?.data ?? res;
    allEmployees.value = Array.isArray(data) ? data : (data?.items ?? data?.list ?? data?.records ?? []);
  } catch (e) {
    console.error('加载员工列表失败', e);
    allEmployees.value = [];
  }
};

const loadDepartments = async () => {
  try {
    const res: any = await requestClient.get('/hr/dept', { params: { page: 1, limit: 999 } });
    const data = res?.data ?? res;
    allDepartments.value = Array.isArray(data) ? data : (data?.items ?? data?.list ?? data?.records ?? []);
  } catch (e) {
    console.error('加载部门列表失败', e);
    allDepartments.value = [];
  }
};

const loadServices = async () => {
  try {
    const res: any = await requestClient.get('/catalog/service', { params: { page: 1, page_size: 999 } });
    const data = res?.data ?? res;
    allServices.value = Array.isArray(data) ? data : (data?.list ?? data?.records ?? []);
  } catch (e) {
    console.error('加载服务项目列表失败', e);
    allServices.value = [];
  }
};

const loadProducts = async () => {
  try {
    const res: any = await requestClient.get('/catalog/product', { params: { page: 1, page_size: 999 } });
    const data = res?.data ?? res;
    allProducts.value = Array.isArray(data) ? data : (data?.list ?? data?.records ?? []);
  } catch (e) {
    console.error('加载产品列表失败', e);
    allProducts.value = [];
  }
};

const loadCurrentStoreInfo = async () => {
  const storeId = storeStore.currentStoreId;
  if (!storeId) {
    currentStoreInfo.value = {};
    return;
  }
  try {
    const res: any = await StoreService.get(storeId);
    currentStoreInfo.value = res?.data ?? res ?? {};
  } catch (e) {
    currentStoreInfo.value = {};
  }
};

const loadAllData = async () => {
  await Promise.all([
    loadCustomerCards(),
    loadEmployees(),
    loadDepartments(),
    loadServices(),
    loadProducts(),
    loadCurrentStoreInfo(),
  ]);
};

// ===== 项目消耗弹窗 =====
const openProjectDialog = async () => {
  projectConsumeDialogVisible.value = true;
  selectedProjectCardIds.value = [];
  cardItemsMap.value = new Map();
  projectItemsList.value = [];
  projectItemType.value = 'project';
  selectedProjectItems.value = [];
  cardSearchKeyword.value = '';
  projectSearchKeyword.value = '';

  if (customerCardsData.value.length === 0) {
    await loadCustomerCards();
  }

  // 自动选择第一个有卡的 Tab
  const cards = projectDialogCards.value;
  if (cards.recharge.length > 0) cardTypeTab.value = 'recharge';
  else if (cards.course.length > 0) cardTypeTab.value = 'course';
  else if (cards.package.length > 0) cardTypeTab.value = 'package';
  else if (cards.time.length > 0) cardTypeTab.value = 'time';
  else if (cards.expired.length > 0) cardTypeTab.value = 'expired';
};

// 项目消耗弹窗左侧卡项列表（按 4 种类型分类返回，供模板分别渲染到 4 个 TabPane）
const projectDialogCards = computed(() => {
  const keyword = cardSearchKeyword.value.toLowerCase().trim();
  const filterByKeyword = (cards: any[]) => {
    if (!keyword) return cards;
    return cards.filter((c) => {
      const cardName = (c.cardName || '').toLowerCase();
      const cardCode = (c.cardNo || '').toLowerCase();
      return cardName.includes(keyword) || cardCode.includes(keyword);
    });
  };

  const recharge = filterByKeyword(customerCardsData.value.filter((c) => {
    if (c.cardType !== 'recharge') return false;
    const hasBalance = (c.remainingBalance || 0) > 0;
    const hasGiftProjects = (c.giftProjects || []).length > 0;
    const hasGiftProducts = (c.giftProducts || []).length > 0;
    return hasBalance || hasGiftProjects || hasGiftProducts;
  }));

  const course = filterByKeyword(customerCardsData.value.filter(
    (c) => c.cardType === 'course' && getTotalRemainingTimes(c) > 0,
  ));

  const package_ = filterByKeyword(customerCardsData.value.filter(
    (c) => c.cardType === 'package' && getTotalRemainingTimes(c) > 0,
  ));

  const time = filterByKeyword(customerCardsData.value.filter(
    (c) => c.cardType === 'time' && isTimeCardAvailable(c),
  ));

  const expired = filterByKeyword(customerCardsData.value.filter((c) => {
    if (c.cardType === 'course') return getTotalRemainingTimes(c) <= 0;
    if (c.cardType === 'package') return getTotalRemainingTimes(c) <= 0;
    if (c.cardType === 'time') return !isTimeCardAvailable(c);
    return false;
  }));

  return { recharge, course, package: package_, time, expired };
});

// 切换卡类型 Tab
const handleCardTypeTabChange = () => {
  selectedProjectCardIds.value = [];
  cardItemsMap.value = new Map();
  projectItemsList.value = [];
  selectedProjectItems.value = [];
  cardSearchKeyword.value = '';
};

// 选择项目消耗卡（支持多选）
const selectProjectCard = (card: any) => {
  const cardId = card.id;
  const index = selectedProjectCardIds.value.indexOf(cardId);
  if (index > -1) {
    selectedProjectCardIds.value.splice(index, 1);
    cardItemsMap.value.delete(cardId);
  } else {
    selectedProjectCardIds.value.push(cardId);
    cardItemsMap.value.set(cardId, buildProjectItems(card));
  }
  updateProjectItemsList();
};

// 更新项目列表
const updateProjectItemsList = () => {
  const all: any[] = [];
  selectedProjectCardIds.value.forEach((cardId) => {
    const items = cardItemsMap.value.get(cardId) || [];
    all.push(...items);
  });
  projectItemsList.value = all;
};

// 构建项目列表（严格对照 mydream L580-830）
const buildProjectItems = (card: any) => {
  if (!card) return [];
  const items: any[] = [];

  if (card.cardType === 'recharge') {
    // 充值卡：显示赠送项目/产品
    (card.giftProjects || []).forEach((p) => {
      const remainingTimes = p.remainingTimes || 0;
      items.push({
        ...p,
        id: `recharge_project_${card.id}_${p.id || p.serviceId}`,
        itemId: p.serviceId,
        cardId: card.id,
        cardName: card.cardName || '',
        cardType: card.cardType,
        name: p.serviceName || p.service_name || p.name,
        price: 0,
        consumeAmount: 0,
        manualSalary: Number(p.manualSalary || p.manual_salary || 0),
        duration: p.duration || p.service_duration || 0,
        remainingTimes,
        originalRemainingTimes: remainingTimes,
        totalTimes: p.totalTimes || remainingTimes,
        consumeTimes: 1,
        consumeType: 'gift',
        itemType: 'project',
        available: remainingTimes > 0,
        isBoundProject: true,
      });
    });
    (card.giftProducts || []).forEach((p) => {
      const remainingTimes = p.remainingTimes || 0;
      items.push({
        ...p,
        id: `recharge_product_${card.id}_${p.id || p.productId}`,
        itemId: p.productId,
        cardId: card.id,
        cardName: card.cardName || '',
        cardType: card.cardType,
        name: p.productName || p.product_name || p.name,
        price: 0,
        consumeAmount: 0,
        manualSalary: 0,
        remainingTimes,
        originalRemainingTimes: remainingTimes,
        totalTimes: p.totalTimes || remainingTimes,
        consumeTimes: 1,
        consumeType: 'gift',
        itemType: 'product',
        available: remainingTimes > 0,
        isBoundProject: true,
      });
    });

    // 余额项目：全部项目按折扣价（充值卡不固定项目）
    (allServices.value || []).forEach((p) => {
      const originalPrice = Number(p.price || p.projectPrice || p.singleSalePrice || 0);
      const discountedPrice = Math.round(originalPrice * ((card.projectDiscount || 100) / 100) * 100) / 100;
      items.push({
        ...p,
        id: `balance_project_${card.id}_${p.id}`,
        itemId: String(p.id),
        cardId: card.id,
        cardName: card.cardName || '',
        cardType: card.cardType,
        name: p.name || p.projectName || p.project_name,
        price: originalPrice,
        consumeAmount: discountedPrice,
        manualSalary: Number(p.manualSalary || p.manual_salary || 0),
        duration: p.duration || p.service_duration || 0,
        remainingTimes: 99,
        originalRemainingTimes: 99,
        totalTimes: 99,
        consumeTimes: 1,
        consumeType: 'balance',
        itemType: 'project',
        available: true,
        isBoundProject: false,
      });
    });

    // 余额产品：全部产品按折扣价（充值卡不固定产品）
    (allProducts.value || []).forEach((p) => {
      const originalPrice = Number(p.price || p.productPrice || p.sale_price || p.singleSalePrice || 0);
      const discountedPrice = Math.round(originalPrice * ((card.productDiscount || 100) / 100) * 100) / 100;
      items.push({
        ...p,
        id: `balance_product_${card.id}_${p.id}`,
        itemId: String(p.id),
        cardId: card.id,
        cardName: card.cardName || '',
        cardType: card.cardType,
        name: p.name || p.productName || p.product_name,
        price: originalPrice,
        consumeAmount: discountedPrice,
        manualSalary: 0,
        remainingTimes: 99,
        originalRemainingTimes: 99,
        totalTimes: 99,
        consumeTimes: 1,
        consumeType: 'balance',
        itemType: 'product',
        available: true,
        isBoundProject: false,
      });
    });
  } else if (card.cardType === 'course' || card.cardType === 'package') {
    // 疗程卡/套餐卡：显示包含的项目/产品
    const allItems = card.projects || card.items || [];
    allItems
      .filter((p) => {
        const type = p.itemType || p.item_type || '';
        return type === 'project' || type === '' || type === undefined;
      })
      .forEach((p) => {
        const remainingTimes = p.remainingTimes || p.remain_times || 0;
        items.push({
          ...p,
          id: p.id || `package_${card.id}_${p.id || p.serviceId}`,
          cardId: card.id,
          cardName: card.cardName || '',
          cardType: card.cardType,
          itemId: p.itemId || p.serviceId || p.item_id,
          name: p.itemName || p.item_name || p.serviceName || p.name,
          price: Number(p.unitPrice || p.unit_price || p.settlePrice || 0),
          consumeAmount: Number(p.unitPrice || p.unit_price || p.settlePrice || 0),
          manualSalary: Number(p.manualSalary || p.manual_salary || 0),
          duration: p.duration || p.service_duration || 0,
          remainingTimes,
          originalRemainingTimes: remainingTimes,
          totalTimes: p.totalTimes || p.total_times || remainingTimes,
          consumeTimes: 1,
          consumeType: 'times',
          itemType: 'project',
          available: remainingTimes > 0,
          isBoundProject: true,
        });
      });
    allItems
      .filter((p) => (p.itemType || p.item_type) === 'product')
      .forEach((p) => {
        const remainingTimes = p.remainingTimes || p.remain_times || 0;
        items.push({
          ...p,
          id: p.id || `package_prod_${card.id}_${p.id || p.productId}`,
          cardId: card.id,
          cardName: card.cardName || '',
          cardType: card.cardType,
          itemId: p.itemId || p.productId || p.item_id,
          name: p.itemName || p.item_name || p.productName || p.name,
          price: Number(p.unitPrice || p.unit_price || p.settlePrice || 0),
          consumeAmount: Number(p.unitPrice || p.unit_price || p.settlePrice || 0),
          manualSalary: 0,
          remainingTimes,
          originalRemainingTimes: remainingTimes,
          totalTimes: p.totalTimes || p.total_times || remainingTimes,
          consumeTimes: 1,
          consumeType: 'times',
          itemType: 'product',
          available: remainingTimes > 0,
          isBoundProject: true,
        });
      });
  } else if (card.cardType === 'time') {
    // 时效卡：绑定项目/产品 + 通用次数可选项目
    const cardRemainingCount = card.remainingCount || 999;
    const commonTimes = card.commonTimes || 0;
    const isAvailable = isTimeCardAvailable(card);

    (card.projects || card.items || [])
      .filter((p) => (p.itemType || p.item_type) === 'project')
      .forEach((p) => {
        const itemRemainingTimes = p.remainingTimes || p.remain_times || cardRemainingCount;
        items.push({
          ...p,
          id: `bound_${card.id}_${p.id || p.item_id}`,
          cardId: card.id,
          cardName: card.cardName || '',
          cardType: card.cardType,
          name: p.itemName || p.item_name || p.serviceName || p.name,
          price: 0,
          consumeAmount: 1,
          manualSalary: Number(p.manualSalary || p.manual_salary || 1),
          remainingTimes: itemRemainingTimes,
          originalRemainingTimes: itemRemainingTimes,
          totalTimes: p.totalTimes || p.total_times || itemRemainingTimes,
          consumeTimes: 1,
          consumeType: 'time_limit',
          itemType: 'project',
          available: isAvailable && itemRemainingTimes > 0,
          isBoundProject: true,
        });
      });

    (card.projects || card.items || [])
      .filter((p) => (p.itemType || p.item_type) === 'product')
      .forEach((p) => {
        const itemRemainingTimes = p.remainingTimes || p.remain_times || cardRemainingCount;
        items.push({
          ...p,
          id: `bound_${card.id}_${p.id || p.item_id}`,
          cardId: card.id,
          cardName: card.cardName || '',
          cardType: card.cardType,
          name: p.itemName || p.item_name || p.productName || p.name,
          price: 0,
          consumeAmount: 1,
          manualSalary: 1,
          remainingTimes: itemRemainingTimes,
          originalRemainingTimes: itemRemainingTimes,
          totalTimes: p.totalTimes || p.total_times || itemRemainingTimes,
          consumeTimes: 1,
          consumeType: 'time_limit',
          itemType: 'product',
          available: isAvailable && itemRemainingTimes > 0,
          isBoundProject: true,
        });
      });

    // 通用次数：可选项目/产品
    if (commonTimes > 0) {
      const allProjects = allServices.value || [];
      const allProds = allProducts.value || [];
      const boundItemIds = new Set(
        (card.projects || card.items || []).map((p) => p.itemId || p.item_id || p.id),
      );
      allProjects
        .filter((p) => !boundItemIds.has(String(p.id)))
        .forEach((p) => {
          items.push({
            id: `common_${card.id}_${p.id}`,
            cardId: card.id,
            cardName: card.cardName || '',
            cardType: card.cardType,
            itemId: String(p.id),
            name: p.name || p.projectName || p.project_name,
            price: 0,
            consumeAmount: 1,
            manualSalary: Number(p.manualSalary || 1),
            remainingTimes: commonTimes,
            originalRemainingTimes: commonTimes,
            totalTimes: commonTimes,
            consumeTimes: 1,
            consumeType: 'time_limit',
            itemType: 'project',
            available: isAvailable,
            isCommonProject: true,
          });
        });
      allProds
        .filter((p) => !boundItemIds.has(String(p.id)))
        .forEach((p) => {
          items.push({
            id: `common_prod_${card.id}_${p.id}`,
            cardId: card.id,
            cardName: card.cardName || '',
            cardType: card.cardType,
            itemId: String(p.id),
            name: p.name || p.productName || p.product_name,
            price: 0,
            consumeAmount: 1,
            manualSalary: 1,
            remainingTimes: commonTimes,
            originalRemainingTimes: commonTimes,
            totalTimes: commonTimes,
            consumeTimes: 1,
            consumeType: 'time_limit',
            itemType: 'product',
            available: isAvailable,
            isCommonProject: true,
          });
        });
    }
  }
  return items;
};

// 绑定项目列表（过滤搜索关键字）
const boundProjectItems = computed(() => {
  const keyword = projectSearchKeyword.value.toLowerCase().trim();
  return projectItemsList.value.filter((item) => {
    if (!item.isBoundProject) return false;
    if (!keyword) return true;
    return (item.name || '').toLowerCase().includes(keyword);
  });
});

// 通用项目列表
const commonProjectItems = computed(() => {
  const keyword = projectSearchKeyword.value.toLowerCase().trim();
  return projectItemsList.value.filter((item) => {
    if (!item.isCommonProject) return false;
    if (!keyword) return true;
    return (item.name || '').toLowerCase().includes(keyword);
  });
});

// 通用次数总数
const commonTimesCount = computed(() => {
  const commonItem = projectItemsList.value.find((item) => item.isCommonProject);
  return commonItem?.remainingTimes || 0;
});

// 确认添加项目消耗项目
const confirmAddProjectItems = () => {
  if (selectedProjectCardIds.value.length === 0) {
    ElMessage.warning('请先选择卡项');
    return;
  }
  const selectedItems = projectItemsList.value.filter((item) =>
    selectedProjectItems.value.includes(item.id),
  );

  if (selectedItems.length === 0) {
    ElMessage.warning('请至少选择一项');
    return;
  }

  selectedItems.forEach((item) => {
    const cardId = item.cardId;
    const itemId = item.itemId;
    const card = customerCardsData.value.find((c) => c.id === cardId);

    consumptionList.value.push({
      uniqueId: `item_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
      projectId: item.itemType === 'project' ? itemId : null,
      productId: item.itemType === 'product' ? itemId : null,
      projectName: item.itemType === 'project' ? item.name : null,
      productName: item.itemType === 'product' ? item.name : null,
      name: item.name || item.projectName || item.productName || '',
      itemId,
      cardId,
      cardName: card?.cardName || '',
      cardType: card?.cardType || 'time',
      consumeType: item.consumeType,
      itemType: item.itemType,
      quantity: item.consumeTimes || 1,
      maxQuantity: item.remainingTimes || 99,
      price: item.price,
      unitPrice: item.price,
      totalPrice: item.consumeAmount,
      accountPrice: item.consumeAmount,
      consumeAmount: item.consumeAmount,
      manualSalary: Number(item.manualSalary || 0),
      packageItemId: item.id,
      servicePersonIds: [],
      servicePersonNames: [],
      managerIds: [],
      managerNames: [],
    });
  });

  projectConsumeDialogVisible.value = false;
  ElMessage.success(`已添加 ${selectedItems.length} 项`);
};

// 移除消耗项
const removeFromConsumption = (index: number) => {
  consumptionList.value.splice(index, 1);
};

// 清空消耗列表
const clearConsumption = () => {
  if (consumptionList.value.length === 0) return;
  ElMessageBox.confirm('确定清空所有消耗项吗？', '提示', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消',
  })
    .then(() => {
      consumptionList.value = [];
    })
    .catch(() => {});
};

// 处理消耗次数变化
const handleConsumeTimesChange = (item: any) => {
  // 通过 v-model 已自动更新
};

// ==================== 业绩分成计算逻辑（严格对照 mydream L1967-2119） ====================

const calculateServicePersonPerformance = () => {
  const performanceMap = new Map();
  const totalConsumption = totalConsumeAmountDisplay.value;

  consumptionList.value.forEach((item) => {
    const servicePersonIds = item.servicePersonIds || [];
    if (servicePersonIds.length === 0) return;

    const totalItemConsumption = (Number(item.consumeAmount) || 0) * (Number(item.quantity) || 1);
    const totalItemManualWage = (Number(item.manualSalary) || 0) * (Number(item.quantity) || 1);

    const perPersonConsumption = Math.round((totalItemConsumption / servicePersonIds.length) * 100) / 100;
    const isProject = item.itemType === 'project';
    const perPersonProjectCount = isProject ? Math.round(((Number(item.quantity) || 1) / servicePersonIds.length) * 10) / 10 : 0;
    const perPersonManualWage = Math.round((totalItemManualWage / servicePersonIds.length) * 100) / 100;

    servicePersonIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          consumption: 0,
          manualCommission: 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.consumption += perPersonConsumption;
      record.projectCount += perPersonProjectCount;
      record.manualWage += perPersonManualWage;
    });
  });

  return Array.from(performanceMap.values()).map((p: any) => ({
    ...p,
    ratio: totalConsumption > 0 ? Math.round((p.consumption / totalConsumption) * 100 * 100) / 100 : 0,
    consumption: Math.round(p.consumption * 100) / 100,
    manualWage: Math.round(p.manualWage * 100) / 100,
    personCount: 1 / performanceMap.size,
  }));
};

const calculateManagerPerformance = () => {
  const performanceMap = new Map();
  const totalConsumption = totalConsumeAmountDisplay.value;

  consumptionList.value.forEach((item) => {
    const managerIds = item.managerIds || [];
    if (managerIds.length === 0) return;

    const totalItemConsumption = (Number(item.consumeAmount) || 0) * (Number(item.quantity) || 1);
    const totalItemManualWage = (Number(item.manualSalary) || 0) * (Number(item.quantity) || 1);

    const perPersonConsumption = Math.round((totalItemConsumption / managerIds.length) * 100) / 100;
    const isProject = item.itemType === 'project';
    const perPersonProjectCount = isProject ? Math.round(((Number(item.quantity) || 1) / managerIds.length) * 10) / 10 : 0;
    const perPersonManualWage = Math.round((totalItemManualWage / managerIds.length) * 100) / 100;

    managerIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          consumption: 0,
          manualCommission: 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.consumption += perPersonConsumption;
      record.projectCount += perPersonProjectCount;
      record.manualWage += perPersonManualWage;
    });
  });

  return Array.from(performanceMap.values()).map((p: any) => ({
    ...p,
    ratio: totalConsumption > 0 ? Math.round((p.consumption / totalConsumption) * 100 * 100) / 100 : 0,
    consumption: Math.round(p.consumption * 100) / 100,
    manualWage: Math.round(p.manualWage * 100) / 100,
    personCount: 1 / performanceMap.size,
  }));
};

const calculateDepartmentPerformance = () => {
  const depts = allDepartments.value || [];
  const selectedDeptId = props.departmentId;
  const selectedDept = depts.find((d) => String(d.id) === String(selectedDeptId));
  const totalConsumption = totalConsumeAmountDisplay.value;

  const projectTotalCount = consumptionList.value.reduce((sum, item) => {
    const isProject = item.itemType === 'project';
    return sum + (isProject ? Number(item.quantity) || 1 : 0);
  }, 0);

  return depts.map((d) => {
    const isSelected = selectedDept && String(d.id) === String(selectedDept.id);
    return {
      departmentId: d.id,
      departmentName: d.name || d.dept_name || '',
      ratio: isSelected ? 100 : 0,
      consumption: isSelected ? totalConsumption : 0,
      projectCount: isSelected ? projectTotalCount : 0,
      personCount: isSelected ? 1 : 0,
    };
  });
};

// 服务人/管理人/部门总人次
const servicePersonTotalCount = computed(() =>
  personCountData.value.filter((item) => item.type === 'servicePerson').reduce((sum, item) => sum + (item.personCount || 0), 0),
);
const managerTotalCount = computed(() =>
  personCountData.value.filter((item) => item.type === 'manager').reduce((sum, item) => sum + (item.personCount || 0), 0),
);
const departmentTotalCount = computed(() =>
  personCountData.value.filter((item) => item.type === 'department').reduce((sum, item) => sum + (item.personCount || 0), 0),
);

const isPersonCountValid = computed(() => {
  const hasSP = personCountData.value.some((item) => item.type === 'servicePerson');
  const hasM = personCountData.value.some((item) => item.type === 'manager');
  const hasD = personCountData.value.some((item) => item.type === 'department');
  const spValid = !hasSP || Math.abs(servicePersonTotalCount.value - 1) < 0.01;
  const mValid = !hasM || Math.abs(managerTotalCount.value - 1) < 0.01;
  const dValid = !hasD || Math.abs(departmentTotalCount.value - 1) < 0.01;
  return spValid && mValid && dValid;
});

const personCountValidationError = computed(() => {
  const errors: string[] = [];
  if (personCountData.value.some((item) => item.type === 'servicePerson') && Math.abs(servicePersonTotalCount.value - 1) >= 0.01) {
    errors.push(`服务人总人次 ${servicePersonTotalCount.value.toFixed(2)}，需等于1`);
  }
  if (personCountData.value.some((item) => item.type === 'manager') && Math.abs(managerTotalCount.value - 1) >= 0.01) {
    errors.push(`管理人总人次 ${managerTotalCount.value.toFixed(2)}，需等于1`);
  }
  if (personCountData.value.some((item) => item.type === 'department') && Math.abs(departmentTotalCount.value - 1) >= 0.01) {
    errors.push(`部门总人次 ${departmentTotalCount.value.toFixed(2)}，需等于1`);
  }
  return errors.join('；');
});

// 打开人次设置弹窗
const openPersonCountDialog = () => {
  const data: any[] = [];

  const servicePersonIds = new Set<string>();
  consumptionList.value.forEach((item) => {
    (item.servicePersonIds || []).forEach((empId) => {
      if (!servicePersonIds.has(empId)) {
        servicePersonIds.add(empId);
        const emp = allEmployees.value.find((e) => String(e.id) === String(empId));
        if (emp) {
          const existing = servicePersonPerformance.value.find((p) => String(p.employeeId) === String(empId));
          data.push({
            id: empId,
            name: emp.real_name || emp.name || '',
            type: 'servicePerson',
            personCount: existing?.personCount || 0,
          });
        }
      }
    });
  });

  const managerIds = new Set<string>();
  consumptionList.value.forEach((item) => {
    (item.managerIds || []).forEach((empId) => {
      if (!managerIds.has(empId)) {
        managerIds.add(empId);
        const emp = allEmployees.value.find((e) => String(e.id) === String(empId));
        if (emp) {
          const existing = managerPerformance.value.find((p) => String(p.employeeId) === String(empId));
          data.push({
            id: empId,
            name: emp.real_name || emp.name || '',
            type: 'manager',
            personCount: existing?.personCount || 0,
          });
        }
      }
    });
  });

  const hasPersonCount = data.some((item) => item.personCount > 0);
  if (!hasPersonCount && data.length > 0) {
    const spCounts: Record<string, number> = {};
    consumptionList.value.forEach((item) => {
      const cnt = (item.servicePersonIds || []).length;
      (item.servicePersonIds || []).forEach((empId) => {
        if (!spCounts[empId]) spCounts[empId] = 0;
        spCounts[empId] += cnt > 0 ? 1 / cnt : 0;
      });
    });
    const totalSP = Object.values(spCounts).reduce((a, b) => a + b, 0);
    if (totalSP > 0) {
      data.filter((item) => item.type === 'servicePerson').forEach((item) => {
        item.personCount = Math.round(((spCounts[item.id] || 0) / totalSP) * 100) / 100;
      });
    }

    const mCounts: Record<string, number> = {};
    consumptionList.value.forEach((item) => {
      const cnt = (item.managerIds || []).length;
      (item.managerIds || []).forEach((empId) => {
        if (!mCounts[empId]) mCounts[empId] = 0;
        mCounts[empId] += cnt > 0 ? 1 / cnt : 0;
      });
    });
    const totalM = Object.values(mCounts).reduce((a, b) => a + b, 0);
    if (totalM > 0) {
      data.filter((item) => item.type === 'manager').forEach((item) => {
        item.personCount = Math.round(((mCounts[item.id] || 0) / totalM) * 100) / 100;
      });
    }
  }

  if (allDepartments.value.length > 0) {
    allDepartments.value.forEach((dept) => {
      const existing = departmentPerformance.value.find((p) => String(p.departmentId) === String(dept.id));
      const isCurrent = String(props.departmentId) === String(dept.id);
      data.push({
        id: dept.id,
        name: dept.name || dept.dept_name || '',
        type: 'department',
        personCount: existing?.personCount || (isCurrent ? 1 : 0),
      });
    });
  }

  personCountData.value = data;
  personCountDialogVisible.value = true;
};

// 保存人次设置
const savePersonCountSettings = () => {
  if (!isPersonCountValid.value) {
    ElMessage.warning(personCountValidationError.value || '人次设置不正确');
    return;
  }

  personCountData.value.forEach((item) => {
    if (item.type === 'servicePerson') {
      let sp = servicePersonPerformance.value.find((p) => String(p.employeeId) === String(item.id));
      if (!sp) {
        sp = { employeeId: item.id, employeeName: item.name, ratio: 0, salesPerformance: 0, commissionablePerformance: 0, performanceWage: 0, consumption: 0, manualWage: 0, projectCount: 0, manualCommission: 0, isRatioModified: false };
        servicePersonPerformance.value.push(sp);
      }
      sp.personCount = item.personCount;
    } else if (item.type === 'manager') {
      let m = managerPerformance.value.find((p) => String(p.employeeId) === String(item.id));
      if (!m) {
        m = { employeeId: item.id, employeeName: item.name, ratio: 0, salesPerformance: 0, commissionablePerformance: 0, performanceWage: 0, consumption: 0, manualWage: 0, projectCount: 0, manualCommission: 0, isRatioModified: false };
        managerPerformance.value.push(m);
      }
      m.personCount = item.personCount;
    } else if (item.type === 'department') {
      let d = departmentPerformance.value.find((p) => String(p.departmentId) === String(item.id));
      if (!d) {
        d = { departmentId: item.id, departmentName: item.name, ratio: 0, salesPerformance: 0, commissionablePerformance: 0, performanceWage: 0, consumption: 0, projectCount: 0 };
        departmentPerformance.value.push(d);
      }
      d.personCount = item.personCount;
    }
  });

  personCountDialogVisible.value = false;
  ElMessage.success('人次设置已保存');
};
// ===== 业绩分配弹窗 =====
// 打开业绩分配弹窗（对照 mydream L2517-2655）
const openAllocationDialog = () => {
  // 如果是编辑模式且有恢复的业绩数据，直接使用恢复的数据
  if (isEditMode.value && allPerformanceData.value.length > 0) {
    const data: any[] = [];

    // 从 allPerformanceData 转换为 allocationData 格式
    allPerformanceData.value.forEach((perf: any) => {
      data.push({
        projectId:
          perf.type === 'department' ? `department-${perf.departmentId}` : null,
        projectName: perf.type === 'department' ? '部门业绩' : '',
        itemType: perf.type === 'department' ? 'department' : 'project',
        type: perf.type,
        employeeId: perf.employeeId,
        employeeName: perf.employeeName,
        departmentId: perf.departmentId,
        departmentName: perf.departmentName,
        ratio: perf._original?.ratio || perf.ratio || 0,
        salesPerformance:
          perf._original?.salesPerformance || perf.salesPerformance || 0,
        commissionablePerformance:
          perf._original?.commissionablePerformance ||
          perf.commissionablePerformance ||
          0,
        performanceWage:
          perf._original?.performanceWage || perf.performanceWage || 0,
        consumption: perf._original?.consumption || perf.consumption || 0,
        manualWage: perf._original?.manualWage || perf.manualWage || 0,
        projectCount: perf._original?.projectCount || perf.projectCount || 0,
        personCount: perf.personCount || 0,
      });
    });

    allocationData.value = data;
    allocationDialogVisible.value = true;
    return;
  }

  // 非编辑模式，基于消耗列表计算业绩分成数据
  const data: any[] = [];

  // 遍历所有消耗项目
  consumptionList.value.forEach((item: any, index: number) => {
    const employeeCount = (item.servicePersonIds || []).length;
    const managerCount = (item.managerIds || []).length;
    const itemName = item.projectName || item.productName || item.name || '';
    const consumeAmount = (item.consumeAmount || 0) * (item.quantity || 1);
    const manualSalary = (item.manualSalary || 0) * (item.quantity || 1);
    const totalPrice = item.totalPrice || consumeAmount;
    const accountPrice = item.accountPrice || totalPrice;
    const itemId = `consume-${index}`;

    // 服务人
    (item.servicePersonIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = employeeCount || 1;
      const ratio = Math.round((100 / count) * 100) / 100;
      data.push({
        projectId: itemId,
        projectName: itemName,
        itemType: item.itemType || 'project',
        type: 'servicePerson',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio,
        salesPerformance: Math.round((totalPrice * ratio) / 100 * 100) / 100,
        commissionablePerformance: Math.round((accountPrice * ratio) / 100 * 100) / 100,
        consumption: Math.round((consumeAmount / count) * 100) / 100,
        manualWage: Math.round((manualSalary / count) * 100) / 100,
        projectCount: Math.round(((item.quantity || 1) / count) * 100) / 100,
        personCount: 1 / count,
      });
    });

    // 管理人
    (item.managerIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = managerCount || 1;
      const ratio = Math.round((100 / count) * 100) / 100;
      data.push({
        projectId: itemId,
        projectName: itemName,
        itemType: item.itemType || 'project',
        type: 'manager',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio,
        salesPerformance: Math.round((totalPrice * ratio) / 100 * 100) / 100,
        commissionablePerformance: Math.round((accountPrice * ratio) / 100 * 100) / 100,
        consumption: Math.round((consumeAmount / count) * 100) / 100,
        manualWage: Math.round((manualSalary / count) * 100) / 100,
        projectCount: Math.round(((item.quantity || 1) / count) * 100) / 100,
        personCount: 1 / count,
      });
    });
  });

  // 添加所有部门的分配数据
  const projectTotalCount = consumptionList.value.reduce(
    (sum: number, item: any) => sum + (item.quantity || 1),
    0,
  );
  const totalConsumeAmount = consumptionList.value.reduce(
    (sum: number, item: any) =>
      sum + (item.consumeAmount || 0) * (item.quantity || 1),
    0,
  );

  (allDepartments.value || []).forEach((dept: any) => {
    const isSelected = props.departmentId && String(dept.id) === String(props.departmentId);
    data.push({
      projectId: `department-${dept.id}`,
      projectName: '部门业绩',
      itemType: 'department',
      type: 'department',
      departmentId: dept.id,
      departmentName: dept.name || dept.dept_name || '',
      ratio: isSelected ? 100 : 0,
      salesPerformance: isSelected ? Math.round(totalConsumeAmount * 100) / 100 : 0,
      commissionablePerformance: isSelected ? Math.round(totalConsumeAmount * 100) / 100 : 0,
      performanceWage: 0,
      consumption: isSelected ? Math.round(totalConsumeAmount * 100) / 100 : 0,
      manualWage: 0,
      projectCount: isSelected ? projectTotalCount : 0,
    });
  });

  allocationData.value = data;
  allocationDialogVisible.value = true;
};

// 业绩分配表格合并单元格方法（对照 mydream L2936-2970）
const allocationSpanMethod = ({ row, column, rowIndex, columnIndex }: any) => {
  if (columnIndex === 0) {
    const projectId = row.projectId;
    const data = allocationData.value;

    let startRow = rowIndex;
    while (startRow > 0 && data[startRow - 1].projectId === projectId) {
      startRow--;
    }

    if (startRow === rowIndex) {
      let span = 1;
      for (
        let i = rowIndex + 1;
        i < data.length && data[i].projectId === projectId;
        i++
      ) {
        span++;
      }
      return {
        rowspan: span,
        colspan: 1,
      };
    } else {
      return {
        rowspan: 0,
        colspan: 0,
      };
    }
  }
};
// 保存业绩分配（对照 mydream L2971-3143）
const saveAllocation = () => {
  // 按人员分组求和
  const groupedData: Record<string, any> = {};
  allocationData.value.forEach((item: any) => {
    const key =
      item.type === 'department'
        ? `department-${item.departmentId}`
        : `${item.type}-${item.employeeId}`;
    if (!groupedData[key]) {
      groupedData[key] = {
        type: item.type,
        employeeId: item.employeeId,
        departmentId: item.departmentId,
        employeeName: item.employeeName,
        departmentName: item.departmentName,
        ratio: 0,
        salesPerformance: 0,
        commissionablePerformance: 0,
        performanceWage: 0,
        consumption: 0,
        manualWage: 0,
        projectCount: 0,
      };
    }
    groupedData[key].ratio += item.ratio;
    groupedData[key].salesPerformance += item.salesPerformance;
    groupedData[key].commissionablePerformance += item.commissionablePerformance;
    groupedData[key].performanceWage += item.performanceWage;
    groupedData[key].consumption += item.consumption;
    groupedData[key].manualWage += item.manualWage;
    groupedData[key].projectCount += item.projectCount;
  });

  // 更新服务人业绩（保留原有 personCount，不初始化）
  const servicePersonData = Object.values(groupedData)
    .filter((p: any) => p.type === 'servicePerson')
    .map((p: any) => {
      const existing = (servicePersonPerformance.value || []).find(
        (ep: any) => String(ep.employeeId) === String(p.employeeId),
      );
      const result: any = {
        employeeId: p.employeeId,
        employeeName: p.employeeName,
        ratio: Math.round(p.ratio * 100) / 100,
        salesPerformance: Math.round(p.salesPerformance * 100) / 100,
        commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
        performanceWage: Math.round(p.performanceWage * 100) / 100,
        consumption: Math.round(p.consumption * 100) / 100,
        manualWage: Math.round(p.manualWage * 100) / 100,
        projectCount: Math.round(p.projectCount * 100) / 100,
        manualCommission: 0,
        isRatioModified: false,
        _original: {
          ratio: Math.round(p.ratio * 100) / 100,
          salesPerformance: Math.round(p.salesPerformance * 100) / 100,
          commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
          performanceWage: Math.round(p.performanceWage * 100) / 100,
          consumption: Math.round(p.consumption * 100) / 100,
          manualWage: Math.round(p.manualWage * 100) / 100,
          projectCount: Math.round(p.projectCount * 100) / 100,
        },
      };
      if (existing && existing.personCount !== undefined) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      }
      return result;
    });

  // 更新管理人业绩（保留原有 personCount，不初始化）
  const managerData = Object.values(groupedData)
    .filter((p: any) => p.type === 'manager')
    .map((p: any) => {
      const existing = (managerPerformance.value || []).find(
        (ep: any) => String(ep.employeeId) === String(p.employeeId),
      );
      const result: any = {
        employeeId: p.employeeId,
        employeeName: p.employeeName,
        ratio: Math.round(p.ratio * 100) / 100,
        salesPerformance: Math.round(p.salesPerformance * 100) / 100,
        commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
        performanceWage: Math.round(p.performanceWage * 100) / 100,
        consumption: Math.round(p.consumption * 100) / 100,
        manualWage: Math.round(p.manualWage * 100) / 100,
        projectCount: Math.round(p.projectCount * 100) / 100,
        manualCommission: 0,
        isRatioModified: false,
        _original: {
          ratio: Math.round(p.ratio * 100) / 100,
          salesPerformance: Math.round(p.salesPerformance * 100) / 100,
          commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
          performanceWage: Math.round(p.performanceWage * 100) / 100,
          consumption: Math.round(p.consumption * 100) / 100,
          manualWage: Math.round(p.manualWage * 100) / 100,
          projectCount: Math.round(p.projectCount * 100) / 100,
        },
      };
      if (existing && existing.personCount !== undefined) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      }
      return result;
    });

  // 更新部门业绩（保留原有 personCount，不初始化）
  const departmentData = Object.values(groupedData)
    .filter((p: any) => p.type === 'department')
    .map((p: any) => {
      const existing = (departmentPerformance.value || []).find(
        (ep: any) => String(ep.departmentId) === String(p.departmentId),
      );
      const result: any = {
        departmentId: p.departmentId,
        departmentName: p.departmentName,
        ratio: Math.round(p.ratio * 100) / 100,
        salesPerformance: Math.round(p.salesPerformance * 100) / 100,
        commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
        performanceWage: Math.round(p.performanceWage * 100) / 100,
        consumption: Math.round(p.consumption * 100) / 100,
        projectCount: Math.round(p.projectCount * 100) / 100,
        _original: {
          ratio: Math.round(p.ratio * 100) / 100,
          salesPerformance: Math.round(p.salesPerformance * 100) / 100,
          commissionablePerformance: Math.round(p.commissionablePerformance * 100) / 100,
          performanceWage: Math.round(p.performanceWage * 100) / 100,
          consumption: Math.round(p.consumption * 100) / 100,
          projectCount: Math.round(p.projectCount * 100) / 100,
        },
      };
      if (existing && existing.personCount !== undefined) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      }
      return result;
    });

  // 更新本地 ref
  servicePersonPerformance.value = servicePersonData;
  managerPerformance.value = managerData;
  departmentPerformance.value = departmentData;

  // 保留按项目粒度的原始业绩数据（用于提交给后端）
  itemPerformances.value = allocationData.value.map((item: any) => ({
    projectId: item.projectId,
    projectName: item.projectName,
    itemType: item.itemType,
    type: item.type,
    employeeId: item.employeeId,
    employeeName: item.employeeName,
    departmentId: item.departmentId,
    departmentName: item.departmentName,
    ratio: item.ratio,
    salesPerformance: item.salesPerformance,
    commissionablePerformance: item.commissionablePerformance,
    consumption: item.consumption,
    manualWage: item.manualWage,
    projectCount: item.projectCount,
    performanceWage: item.performanceWage,
  }));

  allocationDialogVisible.value = false;
  ElMessage.success('业绩分配已保存');
};
// 更新业绩分成数据（对照 mydream L3149-3218）
const updatePerformanceData = () => {
  const totalConsumption = totalConsumeAmountDisplay.value;

  // 更新服务人业绩
  const servicePersonData = calculateServicePersonPerformance();
  servicePersonPerformance.value = servicePersonData.map((p: any) => {
    const existing = (servicePersonPerformance.value || []).find(
      (ep: any) => String(ep.employeeId) === String(p.employeeId),
    );
    // 编辑模式下保留保存的消耗金额
    const consumption = isEditMode.value && existing?.consumption !== undefined && existing?.consumption !== 0
      ? existing.consumption
      : (existing?.isRatioModified
          ? Math.round((totalConsumption * existing.ratio) / 100 * 100) / 100
          : p.consumption);
    return {
      ...p,
      consumption,
      ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
      isRatioModified: existing?.isRatioModified || false,
      _original: {
        ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
        consumption,
        manualWage: p.manualWage || 0,
        projectCount: p.projectCount || 0,
        personCount: p.personCount || 0,
      },
    };
  });

  // 更新管理人业绩
  const managerData = calculateManagerPerformance();
  managerPerformance.value = managerData.map((p: any) => {
    const existing = (managerPerformance.value || []).find(
      (ep: any) => String(ep.employeeId) === String(p.employeeId),
    );
    // 编辑模式下保留保存的消耗金额
    const consumption = isEditMode.value && existing?.consumption !== undefined && existing?.consumption !== 0
      ? existing.consumption
      : (existing?.isRatioModified
          ? Math.round((totalConsumption * existing.ratio) / 100 * 100) / 100
          : p.consumption);
    return {
      ...p,
      consumption,
      ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
      isRatioModified: existing?.isRatioModified || false,
      _original: {
        ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
        consumption,
        manualWage: p.manualWage || 0,
        projectCount: p.projectCount || 0,
        personCount: p.personCount || 0,
      },
    };
  });

  // 更新部门业绩
  const deptData = calculateDepartmentPerformance();
  departmentPerformance.value = deptData.map((p: any) => {
    const existing = (departmentPerformance.value || []).find(
      (ep: any) => String(ep.departmentId) === String(p.departmentId),
    );
    // 编辑模式下保留保存的消耗金额
    const consumption = isEditMode.value && existing?.consumption !== undefined && existing?.consumption !== 0
      ? existing.consumption
      : (existing?.isRatioModified
          ? Math.round((totalConsumption * existing.ratio) / 100 * 100) / 100
          : p.consumption);
    return {
      ...p,
      consumption,
      ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
      isRatioModified: existing?.isRatioModified || false,
      _original: {
        ratio: existing?.isRatioModified ? existing.ratio : p.ratio,
        consumption,
        projectCount: p.projectCount || 0,
        personCount: p.personCount || 0,
      },
    };
  });
};

// 合并所有业绩分成数据用于表格显示（对照 mydream L3241-3358）
const allPerformanceData = computed(() => {
  const data: any[] = [];

  // 计算服务人的默认人次（基于消耗列表）
  const servicePersonProjectCounts: Record<string, number> = {};
  consumptionList.value.forEach((item: any) => {
    const employeeCount = (item.servicePersonIds || []).length;
    (item.servicePersonIds || []).forEach((empId: any) => {
      const id = String(empId);
      if (!servicePersonProjectCounts[id]) {
        servicePersonProjectCounts[id] = 0;
      }
      servicePersonProjectCounts[id] += employeeCount > 0 ? 1 / employeeCount : 0;
    });
  });
  const totalServicePersonCount = Object.values(
    servicePersonProjectCounts,
  ).reduce((a, b) => a + b, 0);

  // 计算管理人的默认人次（基于消耗列表）
  const managerProjectCounts: Record<string, number> = {};
  consumptionList.value.forEach((item: any) => {
    const managerCount = (item.managerIds || []).length;
    (item.managerIds || []).forEach((empId: any) => {
      const id = String(empId);
      if (!managerProjectCounts[id]) {
        managerProjectCounts[id] = 0;
      }
      managerProjectCounts[id] += managerCount > 0 ? 1 / managerCount : 0;
    });
  });
  const totalManagerCount = Object.values(managerProjectCounts).reduce(
    (a, b) => a + b,
    0,
  );

  // 添加服务人数据
  (servicePersonPerformance.value || []).forEach((item: any, index: number) => {
    const id = String(item.employeeId);
    const personCount =
      totalServicePersonCount > 0
        ? Math.round(
            ((servicePersonProjectCounts[id] || 0) / totalServicePersonCount) * 100,
          ) / 100
        : 0;

    data.push({
      type: 'servicePerson',
      typeName: '服务人',
      originalIndex: index,
      employeeId: item.employeeId,
      employeeName: item.employeeName,
      ratio: item.ratio || 0,
      salesPerformance: item.salesPerformance || 0,
      commissionablePerformance: item.commissionablePerformance || 0,
      consumption: item.consumption || 0,
      manualWage: item.manualWage || 0,
      personCount: personCount,
      projectCount: item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  // 添加管理人数据
  (managerPerformance.value || []).forEach((item: any, index: number) => {
    const id = String(item.employeeId);
    const personCount =
      totalManagerCount > 0
        ? Math.round(
            ((managerProjectCounts[id] || 0) / totalManagerCount) * 100,
          ) / 100
        : 0;

    data.push({
      type: 'manager',
      typeName: '管理人',
      originalIndex: index,
      employeeId: item.employeeId,
      employeeName: item.employeeName,
      ratio: item.ratio || 0,
      salesPerformance: item.salesPerformance || 0,
      commissionablePerformance: item.commissionablePerformance || 0,
      consumption: item.consumption || 0,
      manualWage: item.manualWage || 0,
      personCount: personCount,
      projectCount: item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  // 添加部门数据
  (departmentPerformance.value || []).forEach((item: any, index: number) => {
    const isCurrentDepartment =
      props.departmentId &&
      (String(item.departmentId) === String(props.departmentId));
    const personCount = isCurrentDepartment ? 1 : 0;

    data.push({
      type: 'department',
      typeName: '部门',
      originalIndex: index,
      departmentId: item.departmentId,
      departmentName: item.departmentName,
      ratio: item.ratio || 0,
      salesPerformance: item.salesPerformance || 0,
      commissionablePerformance: item.commissionablePerformance || 0,
      consumption: item.consumption || 0,
      manualWage: item.manualWage || 0,
      personCount: personCount,
      projectCount: item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  return data;
});

// 更新消耗比例（当手动修改比例时）（对照 mydream L3361-3397）
const updatePerformanceRatio = (type: string, index: number, value: number) => {
  const totalConsumption = totalConsumeAmountDisplay.value;

  if (type === 'servicePerson') {
    const item = servicePersonPerformance.value[index];
    if (item) {
      item.isRatioModified = true;
      item.ratio = value;
      item.consumption = Math.round((totalConsumption * value) / 100 * 100) / 100;
      if (!item._original) item._original = {} as any;
      item._original.ratio = value;
      item._original.consumption = item.consumption;
    }
  } else if (type === 'manager') {
    const item = managerPerformance.value[index];
    if (item) {
      item.isRatioModified = true;
      item.ratio = value;
      item.consumption = Math.round((totalConsumption * value) / 100 * 100) / 100;
      if (!item._original) item._original = {} as any;
      item._original.ratio = value;
      item._original.consumption = item.consumption;
    }
  } else if (type === 'department') {
    const item = departmentPerformance.value[index];
    if (item) {
      item.isRatioModified = true;
      item.ratio = value;
      item.consumption = Math.round((totalConsumption * value) / 100 * 100) / 100;
      if (!item._original) item._original = {} as any;
      item._original.ratio = value;
      item._original.consumption = item.consumption;
    }
  }
};
// ===== 员工选择 =====
// 单项员工选择
const openConsumptionEmployeeSelector = (row: any, type: 'servicePerson' | 'manager') => {
  currentEmployeeTarget.value = { row, type };
  currentEmployeeTargetType.value = 'consumption-item';
  currentSelectorType.value = type;
  if (type === 'servicePerson') {
    tempSelectedEmployees.value = [...(row.servicePersonIds || [])].map((id: any) => String(id));
  } else {
    tempSelectedEmployees.value = [...(row.managerIds || [])].map((id: any) => String(id));
  }
  employeeDialogTitle.value = type === 'servicePerson' ? '选择服务人' : '选择管理人';
  employeeDialogVisible.value = true;
};

// 批量员工选择
const openBatchEmployeeSelector = (type: 'servicePerson' | 'manager') => {
  if (consumptionList.value.length === 0) {
    ElMessage.warning('请先添加消耗项目');
    return;
  }
  currentEmployeeTarget.value = null;
  currentEmployeeTargetType.value = 'consumption-batch';
  currentSelectorType.value = type;
  // 收集所有项中已选员工的并集
  const idSet = new Set<string>();
  consumptionList.value.forEach((item: any) => {
    const ids = type === 'servicePerson' ? item.servicePersonIds : item.managerIds;
    (ids || []).forEach((id: any) => idSet.add(String(id)));
  });
  tempSelectedEmployees.value = Array.from(idSet);
  employeeDialogTitle.value = type === 'servicePerson' ? '批量选择服务人' : '批量选择管理人';
  employeeDialogVisible.value = true;
};

// 员工选择确认回调
const onEmployeeConfirm = (ids: string[]) => {
  const names = ids.map((id) => getEmployeeName(id)).filter(Boolean);

  if (currentEmployeeTargetType.value === 'consumption-item') {
    const target = currentEmployeeTarget.value;
    if (!target) return;
    const row = target.row;
    if (target.type === 'servicePerson') {
      row.servicePersonIds = ids;
      row.servicePersonNames = names;
    } else {
      row.managerIds = ids;
      row.managerNames = names;
    }
  } else if (currentEmployeeTargetType.value === 'consumption-batch') {
    const type = currentSelectorType.value;
    consumptionList.value.forEach((item: any) => {
      if (type === 'servicePerson') {
        item.servicePersonIds = [...ids];
        item.servicePersonNames = [...names];
      } else {
        item.managerIds = [...ids];
        item.managerNames = [...names];
      }
    });
  }

  employeeDialogVisible.value = false;
  updatePerformanceData();
};
// ===== 计算器（对照 mydream L3987-4070） =====
const calcInput = (num: string) => {
  if (calcJustCalculated.value) {
    calcCurrent.value = '';
    calcJustCalculated.value = false;
  }
  if (num === '.' && calcCurrent.value.includes('.')) return;
  if (calcCurrent.value === '0' && num !== '.') {
    calcCurrent.value = num;
  } else if (calcCurrent.value === '' && num === '.') {
    calcCurrent.value = '0.';
  } else {
    calcCurrent.value += num;
  }
  calcDisplay.value = calcCurrent.value || '0';
};

const calcSetOperator = (op: string) => {
  if (calcCurrent.value === '' && calcPrevious.value === '') return;
  if (calcCurrent.value !== '' && calcPrevious.value !== '' && calcOperator.value) {
    calcCalculate();
  }
  if (calcCurrent.value !== '') {
    calcPrevious.value = calcCurrent.value;
    calcCurrent.value = '';
  }
  calcOperator.value = op;
  calcJustCalculated.value = false;
};

const calcCalculate = () => {
  if (!calcPrevious.value || !calcOperator.value) return;
  const prev = parseFloat(calcPrevious.value);
  const curr = calcCurrent.value ? parseFloat(calcCurrent.value) : prev;
  let result = 0;
  switch (calcOperator.value) {
    case '+': {
      result = prev + curr;
      break;
    }
    case '-': {
      result = prev - curr;
      break;
    }
    case '*': {
      result = prev * curr;
      break;
    }
    case '/': {
      result = curr !== 0 ? prev / curr : 0;
      break;
    }
  }
  // 保留 2 位小数
  result = Math.round(result * 100) / 100;
  calcDisplay.value = result.toString();
  calcCurrent.value = result.toString();
  calcPrevious.value = '';
  calcOperator.value = '';
  calcJustCalculated.value = true;
};

const calcClear = () => {
  calcCurrent.value = '';
  calcPrevious.value = '';
  calcOperator.value = '';
  calcDisplay.value = '0';
  calcJustCalculated.value = false;
};

const handleCalcKeydown = (e: KeyboardEvent) => {
  if (!showCalculator.value) return;
  const key = e.key;
  if (/[0-9.]/.test(key)) {
    calcInput(key);
  } else if (['+', '-', '*', '/'].includes(key)) {
    calcSetOperator(key);
  } else if (key === 'Enter' || key === '=') {
    e.preventDefault();
    calcCalculate();
  } else if (key === 'Escape' || key === 'c' || key === 'C') {
    calcClear();
  } else if (key === 'Backspace') {
    calcCurrent.value = calcCurrent.value.slice(0, -1);
    calcDisplay.value = calcCurrent.value || '0';
  }
};
// ===== 提交与结算 =====
// 构建卡消耗订单数据（对照 mydream L4227-4340）
const buildCardConsumptionOrderData = () => {
  const items: any[] = [];

  // 从消耗列表构建订单明细
  consumptionList.value.forEach((item: any) => {
    const itemId = item.itemId || item.projectId || item.productId;
    const quantity = Number(item.quantity) || 1;
    const consumeAmount = Number(item.consumeAmount) || 0;
    const manualSalary = Number(item.manualSalary) || 0;
    const unitPrice = Number(item.price) || 0;

    items.push({
      item_type: item.itemType || 'project',
      item_id: itemId,
      item_name: item.projectName || item.productName || item.name || '',
      card_id: item.cardId,
      card_name: item.cardName,
      card_type: item.cardTypeNum || item.card_type || 0,
      consume_type: item.consumeType,
      quantity: quantity,
      unit_price: unitPrice,
      total_price: Math.round(consumeAmount * quantity * 100) / 100,
      account_price: Math.round(consumeAmount * quantity * 100) / 100,
      card_consumption: Math.round(consumeAmount * quantity * 100) / 100,
      manual_salary: Math.round(manualSalary * quantity * 100) / 100,
      employee_ids: (item.servicePersonIds || []).map((id: any) => String(id)),
      manager_ids: (item.managerIds || []).map((id: any) => String(id)),
      extra_data: {
        cardId: item.cardId,
        cardName: item.cardName,
        cardType: item.cardType,
        consumeType: item.consumeType,
        projectName: item.projectName || item.productName || item.name,
        serviceItemName: item.serviceItemName || '',
        originalPrice: item.originalPrice || item.price || 0,
        discountedPrice: item.discountedPrice || 0,
        remainingTimes: item.remainingTimes || 0,
        maxQuantity: item.maxQuantity || 99,
      },
    });
  });

  // 构建业绩分成数据
  const performances: any[] = [];

  // 服务人业绩
  (servicePersonPerformance.value || []).forEach((p: any) => {
    performances.push({
      person_type: 'servicePerson',
      employee_id: p.employeeId,
      employee_name: p.employeeName,
      department_id: null,
      department_name: null,
      ratio: p.ratio || 0,
      sales_performance: p.salesPerformance || 0,
      commissionable_performance: p.commissionablePerformance || 0,
      performance_wage: p.performanceWage || 0,
      consumption: p.consumption || 0,
      manual_wage: p.manualWage || 0,
      project_count: p.projectCount || 0,
      person_count: p.personCount || 0,
    });
  });

  // 管理人业绩
  (managerPerformance.value || []).forEach((p: any) => {
    performances.push({
      person_type: 'manager',
      employee_id: p.employeeId,
      employee_name: p.employeeName,
      department_id: null,
      department_name: null,
      ratio: p.ratio || 0,
      sales_performance: p.salesPerformance || 0,
      commissionable_performance: p.commissionablePerformance || 0,
      performance_wage: p.performanceWage || 0,
      consumption: p.consumption || 0,
      manual_wage: p.manualWage || 0,
      project_count: p.projectCount || 0,
      person_count: p.personCount || 0,
    });
  });

  // 部门业绩
  (departmentPerformance.value || []).forEach((p: any) => {
    performances.push({
      person_type: 'department',
      employee_id: null,
      employee_name: null,
      department_id: p.departmentId,
      department_name: p.departmentName,
      ratio: p.ratio || 0,
      sales_performance: p.salesPerformance || 0,
      commissionable_performance: p.commissionablePerformance || 0,
      performance_wage: p.performanceWage || 0,
      consumption: p.consumption || 0,
      manual_wage: p.manualWage || 0,
      project_count: p.projectCount || 0,
      person_count: p.personCount || 0,
    });
  });

  // 构建人次数据
  const personCounts: any[] = [];
  personCountData.value.forEach((item: any) => {
    personCounts.push({
      person_type: item.type,
      employee_id: item.type === 'department' ? null : item.id,
      department_id: item.type === 'department' ? item.id : null,
      person_count: item.personCount || 0,
    });
  });

  return {
    order_type: 'card_consumption',
    consume_type: 'card_consume',
    store_id: storeStore.currentStoreId || null,
    customer_id: props.customerId || props.customer?.id || null,
    customer_name: props.customer?.name || props.customer?.real_name || '',
    department_id: props.departmentId || null,
    total_amount: 0,
    payment_method: paymentMethod.value || 'card',
    voucher_no: voucherNo.value,
    remark: remark.value,
    items: items,
    performances: performances,
    person_counts: personCounts,
    item_performances: itemPerformances.value,
  };
};
// 确认结算（对照 mydream L4118-4172）
const handleConfirmSettlement = async () => {
  if (!props.customerId) {
    ElMessage.warning('请先创建或选择客户');
    return;
  }
  if (consumptionList.value.length === 0) {
    ElMessage.warning('请至少选择一个消耗项目');
    return;
  }

  // 验证每个消耗项目是否选择了服务人
  for (const item of consumptionList.value) {
    if (!item.servicePersonIds || item.servicePersonIds.length === 0) {
      const name = item.projectName || item.productName || item.name || '';
      ElMessage.warning(`请为"${name}"选择服务人`);
      return;
    }
  }

  // 验证人次设置
  if (!isPersonCountValid.value) {
    ElMessage.warning(personCountValidationError.value || '人次设置不正确');
    return;
  }

  submitting.value = true;
  try {
    const orderData = buildCardConsumptionOrderData();

    let res: any;
    if (isEditMode.value && props.orderId) {
      // 编辑模式：更新现有订单
      res = await CashierOrderService.updateCardConsumeOrder(props.orderId, orderData);
    } else {
      // 创建模式：创建卡消耗订单
      res = await CashierOrderService.createCardConsumeOrder(orderData);
    }

    const resData = res?.data ?? res;
    const orderNo = resData?.order_no || resData?.order?.order_no || '';
    const orderId = resData?.order_id || resData?.order?.id || resData?.id || '';

    if (resData) {
      ElMessage.success(`订单${isEditMode.value ? '更新' : '创建'}成功${orderNo ? '，订单号：' + orderNo : ''}`);
      lastCreatedOrder.value = { id: orderId, order_no: orderNo, ...resData };

      // 构建打印数据
      buildPrintData(orderData, orderNo);

      emit(isEditMode.value ? 'order-updated' : 'order-created', {
        id: orderId,
        order_no: orderNo,
        ...resData,
      });
    } else {
      ElMessage.error(res?.msg || res?.message || `订单${isEditMode.value ? '更新' : '创建'}失败`);
    }
  } catch (error: any) {
    console.error('卡消耗订单提交失败', error);
    ElMessage.error(error?.message || '操作失败');
  } finally {
    submitting.value = false;
  }
};

// 挂单（对照 mydream L4177-4215）
const handlePendingOrder = async () => {
  if (consumptionList.value.length === 0) {
    ElMessage.warning('请至少选择一个消耗项目');
    return;
  }

  try {
    const pendingPayload = {
      store_id: storeStore.currentStoreId || null,
      customer_id: props.customerId || props.customer?.id || null,
      customer_name: props.customer?.name || props.customer?.real_name || '',
      consume_type: 'card_consume',
      order_type: 'card_consumption',
      cashier_data: {
        consumptionList: consumptionList.value,
        servicePersonPerformance: servicePersonPerformance.value,
        managerPerformance: managerPerformance.value,
        departmentPerformance: departmentPerformance.value,
        itemPerformances: itemPerformances.value,
        personCountData: personCountData.value,
        voucherNo: voucherNo.value,
        remark: remark.value,
        paymentMethod: paymentMethod.value,
      },
    };

    const res: any = await CashierOrderService.savePendingOrder(pendingPayload);
    const resData = res?.data ?? res;
    if (resData) {
      ElMessage.success('挂单成功');
      emit('order-pending', resData);
    } else {
      ElMessage.error(res?.msg || '挂单失败');
    }
  } catch (error: any) {
    console.error('挂单失败', error);
    ElMessage.error(error?.message || '挂单失败');
  }
};

// 取消
const handleCancel = () => {
  if (consumptionList.value.length === 0) {
    return;
  }
  ElMessageBox.confirm('确定要取消当前操作吗？所有未保存的数据将丢失。', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning',
  })
    .then(() => {
      clearConsumption();
      servicePersonPerformance.value = [];
      managerPerformance.value = [];
      departmentPerformance.value = [];
      itemPerformances.value = [];
      personCountData.value = [];
      voucherNo.value = '';
      remark.value = '';
      paymentMethod.value = 'card';
    })
    .catch(() => {});
};
// ===== 改单还原与打印 =====
// 还原挂单/改单数据
const restorePendingData = (data: any) => {
  if (!data) return;
  const cashierData = data.cashier_data || data;

  if (cashierData.consumptionList) {
    consumptionList.value = cashierData.consumptionList;
  }
  if (cashierData.servicePersonPerformance) {
    servicePersonPerformance.value = cashierData.servicePersonPerformance;
  }
  if (cashierData.managerPerformance) {
    managerPerformance.value = cashierData.managerPerformance;
  }
  if (cashierData.departmentPerformance) {
    departmentPerformance.value = cashierData.departmentPerformance;
  }
  if (cashierData.itemPerformances) {
    itemPerformances.value = cashierData.itemPerformances;
  }
  if (cashierData.personCountData) {
    personCountData.value = cashierData.personCountData;
  }
  if (cashierData.voucherNo !== undefined) {
    voucherNo.value = cashierData.voucherNo;
  }
  if (cashierData.remark !== undefined) {
    remark.value = cashierData.remark;
  }
  if (cashierData.paymentMethod) {
    paymentMethod.value = cashierData.paymentMethod;
  }

  ElMessage.success('数据已还原');
};

// 改单模式：从后端加载订单数据
const loadOrderForEdit = async () => {
  if (!isEditMode.value || !props.orderId) return;

  try {
    const res: any = await CashierOrderService.get(props.orderId);
    const orderData = res?.data ?? res;
    if (!orderData) return;

    // 还原消耗列表
    const items = orderData.items || [];
    consumptionList.value = items.map((item: any) => {
      const extra = item.extra_data || {};
      return {
        uniqueId: `edit-${item.id || Math.random()}`,
        cardId: item.card_id || extra.cardId || '',
        cardName: item.card_name || extra.cardName || '',
        cardType: extra.cardType || CARD_TYPE_TO_STRING[item.card_type] || 'recharge',
        cardTypeNum: item.card_type || 0,
        itemId: item.item_id,
        projectName: extra.projectName || item.item_name,
        productName: extra.projectName || item.item_name,
        name: item.item_name,
        itemType: item.item_type || 'project',
        consumeType: item.consume_type || extra.consumeType || 'balance',
        quantity: Number(item.quantity) || 1,
        price: Number(item.unit_price) || 0,
        consumeAmount: Number(item.card_consumption) || 0,
        manualSalary: Number(item.manual_salary) || 0,
        servicePersonIds: item.employee_ids || [],
        servicePersonNames: (item.employee_ids || []).map((id: any) => getEmployeeName(id)),
        managerIds: item.manager_ids || [],
        managerNames: (item.manager_ids || []).map((id: any) => getEmployeeName(id)),
        originalPrice: extra.originalPrice || 0,
        discountedPrice: extra.discountedPrice || 0,
        remainingTimes: extra.remainingTimes || 0,
        maxQuantity: extra.maxQuantity || 99,
      };
    });

    // 还原业绩分成
    const performances = orderData.performances || [];
    servicePersonPerformance.value = performances
      .filter((p: any) => p.person_type === 'servicePerson')
      .map((p: any) => ({
        employeeId: p.employee_id,
        employeeName: p.employee_name,
        ratio: Number(p.ratio) || 0,
        salesPerformance: Number(p.sales_performance) || 0,
        commissionablePerformance: Number(p.commissionable_performance) || 0,
        performanceWage: Number(p.performance_wage) || 0,
        consumption: Number(p.consumption) || 0,
        manualWage: Number(p.manual_wage) || 0,
        projectCount: Number(p.project_count) || 0,
        personCount: Number(p.person_count) || 0,
        manualCommission: 0,
        isRatioModified: false,
      }));
    managerPerformance.value = performances
      .filter((p: any) => p.person_type === 'manager')
      .map((p: any) => ({
        employeeId: p.employee_id,
        employeeName: p.employee_name,
        ratio: Number(p.ratio) || 0,
        salesPerformance: Number(p.sales_performance) || 0,
        commissionablePerformance: Number(p.commissionable_performance) || 0,
        performanceWage: Number(p.performance_wage) || 0,
        consumption: Number(p.consumption) || 0,
        manualWage: Number(p.manual_wage) || 0,
        projectCount: Number(p.project_count) || 0,
        personCount: Number(p.person_count) || 0,
        manualCommission: 0,
        isRatioModified: false,
      }));
    departmentPerformance.value = performances
      .filter((p: any) => p.person_type === 'department')
      .map((p: any) => ({
        departmentId: p.department_id,
        departmentName: p.department_name,
        ratio: Number(p.ratio) || 0,
        salesPerformance: Number(p.sales_performance) || 0,
        commissionablePerformance: Number(p.commissionable_performance) || 0,
        performanceWage: Number(p.performance_wage) || 0,
        consumption: Number(p.consumption) || 0,
        projectCount: Number(p.project_count) || 0,
        personCount: Number(p.person_count) || 0,
      }));

    // 还原人次数据
    const personCounts = orderData.person_counts || [];
    personCountData.value = personCounts.map((pc: any) => ({
      type: pc.person_type,
      id: pc.employee_id || pc.department_id,
      name: pc.employee_id ? getEmployeeName(pc.employee_id) : (allDepartments.value.find((d) => String(d.id) === String(pc.department_id))?.name || ''),
      personCount: Number(pc.person_count) || 0,
    }));

    // 还原凭证和备注
    voucherNo.value = orderData.voucher_no || '';
    remark.value = orderData.remark || '';
    if (orderData.payment_method) {
      paymentMethod.value = orderData.payment_method;
    }

    ElMessage.success('改单数据已加载');
  } catch (e) {
    console.error('加载订单数据失败', e);
    ElMessage.error('加载订单数据失败');
  }
};

// 构建打印小票数据
const buildPrintData = (orderData: any, orderNo: string) => {
  const siteName = siteConfigStore.siteConfig?.name || '美容院';
  const storeName = currentStoreInfo.value?.name || '';
  const enterpriseName = siteName;
  const displayStoreName = storeName ? `${enterpriseName}（${storeName}）` : enterpriseName;

  const printItems = (orderData.items || []).map((item: any) => ({
    name: item.item_name,
    quantity: item.quantity,
    price: item.card_consumption,
    manualSalary: item.manual_salary,
    consumeType: item.consume_type,
    cardName: item.card_name,
  }));

  printData.value = {
    storeName: displayStoreName,
    orderNo: orderNo || '',
    consumeType: '卡项消耗',
    consumeTime: new Date().toLocaleString('zh-CN'),
    customerName: props.customer?.name || props.customer?.real_name || '',
    items: printItems,
    totalAmount: totalConsumeAmountDisplay.value,
    totalManualSalary: totalManualSalary.value,
    totalConsumeCount: totalConsumeCount.value,
    voucherNo: voucherNo.value,
    remark: remark.value,
    paymentMethod: paymentMethod.value === 'card' ? '耗卡' : '其它',
  };
};
// ===== watch =====
watch(
  () => props.customerId,
  (val) => {
    if (val) {
      loadCustomerCards();
    }
  },
);

watch(
  () => props.pendingData,
  (val) => {
    if (val) {
      restorePendingData(val);
    }
  },
  { immediate: true },
);

watch(
  consumptionList,
  () => {
    updatePerformanceData();
  },
  { deep: true },
);

// 部门/员工列表异步加载完成时，重新计算业绩分成（修复加载顺序导致的空表问题）
watch(
  allDepartments,
  () => {
    updatePerformanceData();
  },
);
watch(
  allEmployees,
  () => {
    updatePerformanceData();
  },
);

// ===== onMounted =====
onMounted(async () => {
  await loadAllData();
  if (isEditMode.value && props.orderId) {
    await loadOrderForEdit();
  }
});

// ===== onUnmounted =====
onUnmounted(() => {
  // 清理
});
</script>
<template>
  <div class="card-consume-panel">
    <!-- 编辑模式提示 -->
    <ElAlert
      v-if="isEditMode"
      type="warning"
      :closable="false"
      show-icon
      title="正在改单模式"
      description="修改后将回滚原卡余额并重新扣减"
      class="edit-mode-alert"
    />

    <!-- 主容器：两栏 17:7 -->
    <ElRow :gutter="12" class="main-row">
      <ElCol :span="17">
        <!-- 消耗项目卡片 -->
        <ElCard class="selection-card" shadow="never">
          <template #header>
            <div class="card-header">
              <span class="card-title">
                <Layers style="width: 16px; height: 16px" />
                消耗项目
              </span>
              <div class="card-actions">
                <ElButton v-if="consumptionList.length >= 2" size="small" @click="openBatchEmployeeSelector('servicePerson')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量服务人
                </ElButton>
                <ElButton v-if="consumptionList.length >= 2" size="small" @click="openBatchEmployeeSelector('manager')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量管理人
                </ElButton>
                <ElButton type="primary" size="small" @click="openProjectDialog">
                  <Plus style="width: 14px; height: 14px" />
                  添加消耗
                </ElButton>
                <ElButton type="danger" size="small" link @click="clearConsumption">
                  <Trash2 style="width: 14px; height: 14px" />
                  清空
                </ElButton>
              </div>
            </div>
          </template>

          <!-- 卡片式列表 -->
          <div v-loading="cardLoading" class="selected-item-list">
            <div
              v-for="(row, idx) in consumptionList"
              :key="row.uniqueId || idx"
              class="selected-item-card"
            >
              <!-- 头部 -->
              <div class="selected-item-header">
                <div class="selected-item-title">
                  <div class="item-type-icon" :style="{ background: getCardTypeColor(row.cardTypeNum) }">
                    <component :is="getCardTypeIcon(row.cardTypeNum)" style="width: 14px; height: 14px; color: #fff" />
                  </div>
                  <span class="item-name-text">{{ row.projectName || row.productName || row.name }}</span>
                  <ElTag size="small" :type="getConsumeTypeTag(row.consumeType)">
                    {{ getConsumeTypeLabel(row.consumeType) }}
                  </ElTag>
                  <ElTag size="small" type="info">{{ row.cardName }}</ElTag>
                </div>
                <ElButton type="danger" size="small" link @click="removeFromConsumption(idx)">
                  <Trash2 style="width: 14px; height: 14px" />
                </ElButton>
              </div>

              <!-- 内容：次数/单价/耗卡/手工/服务人/管理人 -->
              <div class="amount-row">
                <div class="amount-item">
                  <span class="title">次数</span>
                  <ElInputNumber
                    v-model="row.quantity"
                    :min="1"
                    :max="row.maxQuantity || 99"
                    :step="1"
                    size="small"
                    style="width: 130px"
                  />
                </div>
                <div class="amount-item">
                  <span class="title">单价</span>
                  <ElInputNumber
                    v-model="row.price"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    size="small"
                    style="width: 130px"
                  />
                </div>
                <div class="amount-item">
                  <span class="title">耗卡</span>
                  <ElInputNumber
                    v-model="row.consumeAmount"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    size="small"
                    style="width: 130px"
                  />
                </div>
                <div class="amount-item">
                  <span class="title">手工</span>
                  <ElInputNumber
                    v-model="row.manualSalary"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    size="small"
                    style="width: 130px"
                  />
                </div>
                <div class="amount-item amount-item-people">
                  <span class="title">服务人</span>
                  <ElButton
                    size="small"
                    link
                    :type="row.servicePersonNames && row.servicePersonNames.length > 0 ? 'primary' : 'info'"
                    @click="openConsumptionEmployeeSelector(row, 'servicePerson')"
                  >
                    <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                    {{ row.servicePersonNames && row.servicePersonNames.length > 0 ? row.servicePersonNames.join('、') : '选择服务人' }}
                  </ElButton>
                </div>
                <div class="amount-item amount-item-people">
                  <span class="title">管理人</span>
                  <ElButton
                    size="small"
                    link
                    :type="row.managerNames && row.managerNames.length > 0 ? 'primary' : 'info'"
                    @click="openConsumptionEmployeeSelector(row, 'manager')"
                  >
                    <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                    {{ row.managerNames && row.managerNames.length > 0 ? row.managerNames.join('、') : '选择管理人' }}
                  </ElButton>
                </div>
              </div>
            </div>
            <ElEmpty
              v-if="consumptionList.length === 0 && !cardLoading"
              description="暂无消耗项目，请点击上方按钮添加"
              :image-size="60"
            />
          </div>
        </ElCard>

        <!-- 业绩分成卡片 -->
        <ElCard class="performance-card" shadow="never">
          <template #header>
            <div class="card-header">
              <span class="card-title">
                <PieChart style="width: 16px; height: 16px" />
                业绩分成
              </span>
              <div class="card-actions">
                <ElButton size="small" @click="openPersonCountDialog">
                  <UserRound style="width: 14px; height: 14px" />
                  人次设置
                </ElButton>
                <ElButton size="small" @click="openAllocationDialog">
                  <PieChart style="width: 14px; height: 14px" />
                  业绩设置
                </ElButton>
              </div>
            </div>
          </template>
          <ElTable :data="allPerformanceData" size="small" border stripe>
            <!-- 姓名 -->
            <ElTableColumn label="姓名" min-width="100">
              <template #default="{ row }">
                <span class="performance-name">{{ row.employeeName || row.departmentName }}</span>
              </template>
            </ElTableColumn>
            <!-- 类别（标签显示） -->
            <ElTableColumn label="类别" width="100">
              <template #default="{ row }">
                <ElTag :type="row.type === 'servicePerson' ? 'success' : (row.type === 'manager' ? 'primary' : 'warning')" size="small">
                  {{ row.typeName }}
                </ElTag>
              </template>
            </ElTableColumn>
            <!-- 消耗比例（百分比显示） -->
            <ElTableColumn label="消耗比例" width="110" prop="ratio" align="right">
              <template #default="{ row }">
                {{ row.ratio }}%
              </template>
            </ElTableColumn>
            <!-- 消耗金额 -->
            <ElTableColumn label="消耗金额" width="100" prop="consumption" align="right">
              <template #default="{ row }">
                {{ formatPrice(row.consumption) }}
              </template>
            </ElTableColumn>
            <!-- 人次 -->
            <ElTableColumn label="人次" width="80" prop="personCount" align="right" />
            <!-- 项目次 -->
            <ElTableColumn label="项目次" width="80" prop="projectCount" align="right" />
            <!-- 手工工资 -->
            <ElTableColumn label="手工工资" width="100" prop="manualWage" align="right">
              <template #default="{ row }">
                {{ formatPrice(row.manualWage) }}
              </template>
            </ElTableColumn>
          </ElTable>
          <ElAlert
            v-if="!isPersonCountValid"
            type="error"
            :closable="false"
            :title="personCountValidationError"
            class="mt-8"
          />
        </ElCard>
      </ElCol>

      <ElCol :span="7">
        <!-- 结算信息卡片 -->
        <ElCard class="payment-card" shadow="never">
          <template #header>
            <div class="card-header">
              <span class="card-title">
                <Wallet style="width: 16px; height: 16px" />
                结算信息
              </span>
              <div class="card-actions">
                <ElButton size="small" link @click="showCalculator = true">
                  <Calculator style="width: 16px; height: 16px" />
                </ElButton>
                <ElButton
                  size="small"
                  link
                  :disabled="!lastCreatedOrder"
                  @click="printVisible = true"
                >
                  <Printer style="width: 16px; height: 16px" />
                </ElButton>
              </div>
            </div>
          </template>

          <!-- 付款方式 -->
          <div class="payment-section">
            <div class="section-title">付款方式</div>
            <ElRadioGroup v-model="paymentMethod" size="small">
              <ElRadioButton value="card">耗卡</ElRadioButton>
              <ElRadioButton value="other">其它</ElRadioButton>
            </ElRadioGroup>
          </div>

          <!-- 消耗统计 -->
          <div class="payment-section">
            <div class="section-title">消耗统计</div>
            <div class="stat-row">
              <span class="stat-label">充值消耗</span>
              <span class="stat-value">{{ formatPrice(rechargeConsumeAmount) }}</span>
            </div>
            <div class="stat-row">
              <span class="stat-label">套餐消耗</span>
              <span class="stat-value">{{ packageConsumeCount }} 次</span>
            </div>
            <div class="stat-row">
              <span class="stat-label">时效消耗</span>
              <span class="stat-value">{{ timeConsumeCount }} 次</span>
            </div>
            <div class="stat-row total-row">
              <span class="stat-label">合计消耗</span>
              <span class="stat-value">{{ formatPrice(totalConsumeAmountDisplay) }}</span>
            </div>
            <div class="stat-row">
              <span class="stat-label">合计次数</span>
              <span class="stat-value">{{ totalConsumeCount }}</span>
            </div>
            <div class="stat-row">
              <span class="stat-label">合计手工费</span>
              <span class="stat-value">{{ formatPrice(totalManualSalary) }}</span>
            </div>
          </div>

          <!-- 凭证编号 -->
          <div class="payment-section">
            <div class="section-title">凭证编号</div>
            <ElInput
              v-model="voucherNo"
              placeholder="请输入凭证编号"
              size="small"
              clearable
            />
          </div>

          <!-- 备注 -->
          <div class="payment-section">
            <div class="section-title">订单备注</div>
            <ElInput
              v-model="remark"
              type="textarea"
              :rows="2"
              placeholder="请输入备注"
              size="small"
            />
          </div>

          <!-- 操作按钮 -->
          <div class="action-buttons">
            <ElButton
              type="primary"
              size="default"
              :loading="submitting"
              @click="handleConfirmSettlement"
            >
              <Check style="width: 14px; height: 14px" />
              确认结算
            </ElButton>
            <ElButton size="default" @click="handlePendingOrder">
              <FileText style="width: 14px; height: 14px" />
              挂单
            </ElButton>
            <ElButton size="default" @click="handleCancel">
              <X style="width: 14px; height: 14px" />
              取消
            </ElButton>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>
    <!-- ===== 项目消耗弹窗 ===== -->
    <ElDialog
      v-model="projectConsumeDialogVisible"
      title="项目消耗"
      width="1100px"
      top="5vh"
      destroy-on-close
      class="project-dialog"
    >
      <div class="dialog-split-layout">
        <!-- 左侧：卡列表 + 类型 Tab -->
        <div class="dialog-left-panel">
          <div class="dialog-panel-header">
            <span class="dialog-panel-title">选择卡</span>
            <ElInput
              v-model="cardSearchKeyword"
              placeholder="搜索卡名"
              size="small"
              clearable
              style="width: 160px"
            >
              <template #prefix>
                <Search style="width: 14px; height: 14px" />
              </template>
            </ElInput>
          </div>
          <ElTabs v-model="cardTypeTab" type="card" class="card-type-tabs">
            <ElTabPane label="充值卡" name="recharge">
              <div class="card-list-scroll">
                <div
                  v-for="card in projectDialogCards.recharge"
                  :key="card.id"
                  class="card-select-item"
                  :class="{ 'is-selected': selectedProjectCardIds.includes(card.id) }"
                  @click="selectProjectCard(card)"
                >
                  <div class="card-item-header">
                    <component :is="getCardTypeIcon(card.cardTypeNum)" style="width: 16px; height: 16px" :style="{ color: getCardTypeColor(card.cardTypeNum) }" />
                    <span class="card-item-name">{{ card.cardName || '充值卡' }}</span>
                  </div>
                  <div class="card-item-info">
                    <span>余额：{{ formatPrice(card.remainingBalance) }}</span>
                  </div>
                </div>
                <ElEmpty v-if="projectDialogCards.recharge.length === 0" description="暂无充值卡" :image-size="40" />
              </div>
            </ElTabPane>
            <ElTabPane label="疗程卡" name="course">
              <div class="card-list-scroll">
                <div
                  v-for="card in projectDialogCards.course"
                  :key="card.id"
                  class="card-select-item"
                  :class="{ 'is-selected': selectedProjectCardIds.includes(card.id) }"
                  @click="selectProjectCard(card)"
                >
                  <div class="card-item-header">
                    <component :is="getCardTypeIcon(card.cardTypeNum)" style="width: 16px; height: 16px" :style="{ color: getCardTypeColor(card.cardTypeNum) }" />
                    <span class="card-item-name">{{ card.cardName || '疗程卡' }}</span>
                  </div>
                  <div class="card-item-info">
                    <span>剩余次数：{{ getTotalRemainingTimes(card) }} 次</span>
                  </div>
                </div>
                <ElEmpty v-if="projectDialogCards.course.length === 0" description="暂无疗程卡" :image-size="40" />
              </div>
            </ElTabPane>
            <ElTabPane label="套餐卡" name="package">
              <div class="card-list-scroll">
                <div
                  v-for="card in projectDialogCards.package"
                  :key="card.id"
                  class="card-select-item"
                  :class="{ 'is-selected': selectedProjectCardIds.includes(card.id) }"
                  @click="selectProjectCard(card)"
                >
                  <div class="card-item-header">
                    <component :is="getCardTypeIcon(card.cardTypeNum)" style="width: 16px; height: 16px" :style="{ color: getCardTypeColor(card.cardTypeNum) }" />
                    <span class="card-item-name">{{ card.cardName || '套餐卡' }}</span>
                  </div>
                  <div class="card-item-info">
                    <span>剩余项目：{{ card.projects?.length || 0 }} 项</span>
                  </div>
                </div>
                <ElEmpty v-if="projectDialogCards.package.length === 0" description="暂无套餐卡" :image-size="40" />
              </div>
            </ElTabPane>
            <ElTabPane label="时效卡" name="time">
              <div class="card-list-scroll">
                <div
                  v-for="card in projectDialogCards.time"
                  :key="card.id"
                  class="card-select-item"
                  :class="{ 'is-selected': selectedProjectCardIds.includes(card.id), 'is-disabled': !isTimeCardAvailable(card) }"
                  @click="isTimeCardAvailable(card) && selectProjectCard(card)"
                >
                  <div class="card-item-header">
                    <component :is="getCardTypeIcon(card.cardTypeNum)" style="width: 16px; height: 16px" :style="{ color: getCardTypeColor(card.cardTypeNum) }" />
                    <span class="card-item-name">{{ card.cardName || '时效卡' }}</span>
                  </div>
                  <div class="card-item-info">
                    <span>剩余总次数：{{ getTotalRemainingTimes(card) }}</span>
                    <ElTag v-if="!isTimeCardAvailable(card)" size="small" type="danger">已过期</ElTag>
                  </div>
                </div>
                <ElEmpty v-if="projectDialogCards.time.length === 0" description="暂无时效卡" :image-size="40" />
              </div>
            </ElTabPane>
            <ElTabPane label="已过期" name="expired">
              <div class="card-list-scroll">
                <div
                  v-for="card in projectDialogCards.expired"
                  :key="card.id"
                  class="card-select-item is-disabled"
                >
                  <div class="card-item-header">
                    <component :is="getCardTypeIcon(card.cardTypeNum)" style="width: 16px; height: 16px" :style="{ color: '#c0c4cc' }" />
                    <span class="card-item-name" style="color: #c0c4cc">{{ card.cardName || '过期卡' }}</span>
                    <ElTag size="small" type="danger">已过期</ElTag>
                  </div>
                </div>
                <ElEmpty v-if="projectDialogCards.expired.length === 0" description="无过期卡" :image-size="40" />
              </div>
            </ElTabPane>
          </ElTabs>
        </div>

        <!-- 右侧：项目列表 -->
        <div class="dialog-right-panel">
          <div class="dialog-panel-header">
            <span class="dialog-panel-title">
              可选项目
              <span v-if="selectedProjectCardIds.length > 0" class="selected-card-name">（已选 {{ selectedProjectCardIds.length }} 张卡）</span>
            </span>
            <ElInput
              v-model="projectSearchKeyword"
              placeholder="搜索项目"
              size="small"
              clearable
              style="width: 200px"
            >
              <template #prefix>
                <Search style="width: 14px; height: 14px" />
              </template>
            </ElInput>
          </div>
          <div v-if="projectItemsList.length > 0" class="items-scroll">
            <div
              v-for="item in projectItemsList.filter((i) => !projectSearchKeyword || (i.serviceName || i.productName || i.name || '').toLowerCase().includes(projectSearchKeyword.toLowerCase()))"
              :key="item.id || item.uniqueId"
              class="available-item-row"
              :class="{ 'is-disabled': item.remainingTimes <= 0 }"
            >
              <ElCheckbox
                :model-value="selectedProjectItems.includes(item.id || item.uniqueId)"
                :disabled="item.remainingTimes <= 0"
                @change="(val) => {
                  const itemId = item.id || item.uniqueId;
                  if (val) selectedProjectItems.push(itemId);
                  else selectedProjectItems = selectedProjectItems.filter((i) => i !== itemId);
                }"
              />
              <div class="available-item-info">
                <div class="available-item-name">
                  {{ item.serviceName || item.productName || item.name }}
                  <ElTag size="small" :type="getConsumeTypeTag(item.consumeType)">{{ getConsumeTypeLabel(item.consumeType) }}</ElTag>
                </div>
                <div class="available-item-meta">
                  <span>剩余：{{ item.remainingTimes || 0 }} 次</span>
                  <span v-if="item.settlePrice > 0">结算价：{{ formatPrice(item.settlePrice) }}</span>
                  <span v-if="item.cardName">来源：{{ item.cardName }}</span>
                </div>
              </div>
            </div>
          </div>
          <ElEmpty v-else description="请先选择卡" :image-size="60" />
        </div>
      </div>
      <template #footer>
        <ElButton @click="projectConsumeDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :disabled="selectedProjectItems.length === 0" @click="confirmAddProjectItems">
          确定（{{ selectedProjectItems.length }}）
        </ElButton>
      </template>
    </ElDialog>
    <!-- ===== 人次设置弹窗 ===== -->
    <ElDialog
      v-model="personCountDialogVisible"
      title="人次设置"
      width="700px"
      destroy-on-close
    >
      <ElAlert
        type="info"
        :closable="false"
        title="服务人/管理人/部门的总人次需分别等于 1"
        class="mb-12"
      />
      <ElTable :data="personCountData" size="small" border stripe max-height="400">
        <ElTableColumn label="类型" width="90">
          <template #default="{ row }">
            {{ row.type === 'servicePerson' ? '服务人' : row.type === 'manager' ? '管理人' : '部门' }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="姓名/部门" min-width="120">
          <template #default="{ row }">
            {{ row.name }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="人次" width="160">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.personCount"
              :min="0"
              :max="1"
              :step="0.1"
              :precision="2"
              size="small"
              style="width: 130px"
            />
          </template>
        </ElTableColumn>
      </ElTable>
      <div class="person-count-summary">
        <span>服务人总人次：{{ servicePersonTotalCount.toFixed(2) }}</span>
        <span>管理人总人次：{{ managerTotalCount.toFixed(2) }}</span>
        <span>部门总人次：{{ departmentTotalCount.toFixed(2) }}</span>
      </div>
      <template #footer>
        <ElButton @click="personCountDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :disabled="!isPersonCountValid" @click="savePersonCountSettings">保存</ElButton>
      </template>
    </ElDialog>

    <!-- ===== 业绩分配弹窗 ===== -->
    <ElDialog
      v-model="allocationDialogVisible"
      title="业绩分配"
      width="1100px"
      top="5vh"
      destroy-on-close
    >
      <ElTable
        :data="allocationData"
        size="small"
        border
        stripe
        max-height="500"
        :span-method="allocationSpanMethod"
      >
        <ElTableColumn label="项目/产品" min-width="140" prop="projectName" />
        <ElTableColumn label="类型" width="90">
          <template #default="{ row }">
            {{ row.type === 'servicePerson' ? '服务人' : row.type === 'manager' ? '管理人' : '部门' }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="姓名/部门" min-width="100">
          <template #default="{ row }">
            {{ row.employeeName || row.departmentName }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="消耗比例(%)" width="140">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.ratio"
              :min="0"
              :max="100"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 100px"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="消耗金额" width="120" align="right">
          <template #default="{ row }">
            {{ formatPrice(row.consumption) }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="手工工资" width="120" align="right">
          <template #default="{ row }">
            {{ formatPrice(row.manualWage) }}
          </template>
        </ElTableColumn>
        <ElTableColumn label="项目次" width="100" align="right" prop="projectCount" />
      </ElTable>
      <template #footer>
        <ElButton @click="allocationDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="saveAllocation">保存</ElButton>
      </template>
    </ElDialog>
    <!-- ===== 员工选择弹窗（复用 EmployeeSelectorDialog） ===== -->
    <EmployeeSelectorDialog
      v-model:visible="employeeDialogVisible"
      :title="employeeDialogTitle"
      :employees="allEmployees"
      :departments="allDepartments"
      :selected-ids="tempSelectedEmployees"
      @confirm="onEmployeeConfirm"
    />

    <!-- ===== 计算器弹窗 ===== -->
    <ElDialog
      v-model="showCalculator"
      title="计算器"
      width="320px"
      destroy-on-close
      @keydown="handleCalcKeydown"
    >
      <div class="calculator">
        <div class="calc-display">{{ calcDisplay }}</div>
        <div class="calc-buttons">
          <ElButton class="calc-btn" @click="calcClear">C</ElButton>
          <ElButton class="calc-btn" disabled>±</ElButton>
          <ElButton class="calc-btn" disabled>%</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('/')">/</ElButton>
          <ElButton class="calc-btn" @click="calcInput('7')">7</ElButton>
          <ElButton class="calc-btn" @click="calcInput('8')">8</ElButton>
          <ElButton class="calc-btn" @click="calcInput('9')">9</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('*')">×</ElButton>
          <ElButton class="calc-btn" @click="calcInput('4')">4</ElButton>
          <ElButton class="calc-btn" @click="calcInput('5')">5</ElButton>
          <ElButton class="calc-btn" @click="calcInput('6')">6</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('-')">-</ElButton>
          <ElButton class="calc-btn" @click="calcInput('1')">1</ElButton>
          <ElButton class="calc-btn" @click="calcInput('2')">2</ElButton>
          <ElButton class="calc-btn" @click="calcInput('3')">3</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('+')">+</ElButton>
          <ElButton class="calc-btn calc-zero" @click="calcInput('0')">0</ElButton>
          <ElButton class="calc-btn" @click="calcInput('.')">.</ElButton>
          <ElButton class="calc-btn calc-eq" @click="calcCalculate">=</ElButton>
        </div>
      </div>
    </ElDialog>

    <!-- ===== 打印小票弹窗 ===== -->
    <PrintReceiptDialog
      v-if="printVisible"
      v-model:visible="printVisible"
      :receipt-data="printData"
      consume-type="card_consume"
    />
  </div>
</template>
<style scoped>
/* ===== 全局 ===== */
.card-consume-panel {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.edit-mode-alert {
  margin-bottom: 0;
}

.main-row {
  flex: 1;
  min-height: 0;
}

/* ===== 卡片通用 ===== */
.selection-card,
.performance-card,
.payment-card {
  margin-bottom: 12px;
}

.selection-card :deep(.el-card__body),
.performance-card :deep(.el-card__body),
.payment-card :deep(.el-card__body) {
  padding: 12px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 25px;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.card-actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

/* ===== 消耗项目列表 ===== */
.selected-item-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-height: 120px;
  max-height: 360px;
  overflow-y: auto;
}

.selected-item-card {
  padding: 10px 12px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  background: var(--el-bg-color);
  transition: border-color 0.2s;
}

.selected-item-card:hover {
  border-color: var(--el-color-primary-light-5);
}

.selected-item-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.selected-item-title {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 1;
  min-width: 0;
}

.item-type-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  flex-shrink: 0;
}

.item-name-text {
  font-size: 14px;
  font-weight: 500;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.amount-row {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: flex-start;
  margin-bottom: 6px;
}

.amount-item {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
}

.amount-item-people {
  flex: 1 1 auto;
  min-width: 120px;
}

.amount-item .title {
  font-size: 13px;
  color: var(--el-text-color-secondary);
  min-width: 36px;
  text-align: left;
  flex-shrink: 0;
}

/* ===== 业绩分成 ===== */
.mt-8 {
  margin-top: 8px;
}

/* ===== 结算信息卡片 ===== */
.payment-section {
  margin-bottom: 14px;
}

.section-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  margin-bottom: 6px;
}

.stat-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
  font-size: 13px;
}

.stat-label {
  color: var(--el-text-color-secondary);
}

.stat-value {
  color: var(--el-text-color-primary);
  font-weight: 500;
}

.total-row {
  padding: 6px 0;
  border-top: 1px solid var(--el-border-color-lighter);
  margin-top: 4px;
}

.total-row .stat-label,
.total-row .stat-value {
  font-weight: 600;
  font-size: 14px;
  color: var(--el-color-primary);
}

.action-buttons {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 16px;
}

.action-buttons .el-button {
  width: 100%;
}

/* ===== 弹窗通用 ===== */
.dialog-split-layout {
  display: flex;
  gap: 12px;
  height: 520px;
}

.dialog-left-panel {
  width: 40%;
  display: flex;
  flex-direction: column;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.dialog-right-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.dialog-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  background: var(--el-fill-color-light);
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.dialog-panel-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.selected-card-name {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  font-weight: normal;
}

.card-list-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 8px;
}

.card-select-item {
  padding: 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  margin-bottom: 6px;
  cursor: pointer;
  transition: all 0.2s;
}

.card-select-item:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.card-select-item.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.card-select-item.is-disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.card-item-header {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 4px;
}

.card-item-name {
  font-size: 14px;
  font-weight: 500;
  color: var(--el-text-color-primary);
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-item-info {
  display: flex;
  gap: 12px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.card-type-tabs {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.card-type-tabs :deep(.el-tabs__content) {
  flex: 1;
  overflow: hidden;
}

/* ===== 可选项目列表 ===== */
.items-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 8px;
}

.available-item-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  margin-bottom: 6px;
  transition: all 0.2s;
}

.available-item-row:hover {
  border-color: var(--el-color-primary-light-5);
}

.available-item-row.is-disabled {
  opacity: 0.5;
}

.available-item-info {
  flex: 1;
  min-width: 0;
}

.available-item-name {
  font-size: 13px;
  font-weight: 500;
  color: var(--el-text-color-primary);
  display: flex;
  align-items: center;
  gap: 6px;
}

.available-item-meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  display: flex;
  gap: 12px;
  margin-top: 2px;
}

.available-item-times {
  display: flex;
  align-items: center;
  gap: 6px;
}

.times-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* ===== 人次设置 ===== */
.person-count-summary {
  display: flex;
  gap: 24px;
  margin-top: 12px;
  padding: 10px 12px;
  background: var(--el-fill-color-light);
  border-radius: 6px;
  font-size: 13px;
  color: var(--el-text-color-primary);
}

.mb-12 {
  margin-bottom: 12px;
}

/* ===== 计算器 ===== */
.calculator {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.calc-display {
  padding: 12px;
  background: var(--el-fill-color-darker);
  border-radius: 6px;
  text-align: right;
  font-size: 24px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  min-height: 48px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.calc-buttons {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 6px;
}

.calc-btn {
  height: 40px;
  padding: 0 !important;
  font-size: 16px;
}

.calc-btn.calc-op {
  color: var(--el-color-primary);
}

.calc-btn.calc-eq {
  background: var(--el-color-primary);
  color: #fff;
}

.calc-btn.calc-zero {
  grid-column: span 2;
}

/* ===== ElInputNumber 宽度统一（项目记忆：ElInputNumber 硬编码 150px） ===== */
.card-consume-panel :deep(.el-input-number) {
  width: 130px !important;
}
</style>
