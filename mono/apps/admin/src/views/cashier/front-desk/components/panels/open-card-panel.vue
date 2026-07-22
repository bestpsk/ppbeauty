<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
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
  ElOption,
  ElRadioButton,
  ElRadioGroup,
  ElRow,
  ElSelect,
  ElSwitch,
  ElTable,
  ElTableColumn,
  ElTag,
  ElTooltip,
} from 'element-plus';

import {
  Banknote,
  Check,
  Coins,
  CreditCard,
  FileCheck,
  FileText,
  Gift,
  Layers,
  LayoutGrid,
  MessageSquare,
  PieChart,
  Plus,
  ScanLine,
  Sparkles,
  Ticket,
  Trash2,
  UserRound,
  Wallet,
  X,
} from 'lucide-vue-next';

import { OpenCardService } from '#/api/cashier/open-card';
import { CashierOrderService } from '#/api/cashier/order';
import { requestClient } from '#/api/request';
import { useStoreStore } from '#/store/modules/store';
import CardItemsEditor from '#/components/form/components/card-items-editor/index.vue';
import DeptMultiSelect from '#/components/form/components/dept-multi-select/index.vue';
import StoreMultiSelect from '#/components/form/components/store-multi-select/index.vue';
import EmployeeSelectorDialog from '../employee-selector-dialog.vue';

// ===== Props & Emits =====
const props = defineProps<{
  customer?: any;
  customerId?: string;
  departmentId?: string;
  pendingData?: any;
}>();

const emit = defineEmits<{
  (e: 'order-created', res: any): void;
  (e: 'order-pending'): void;
}>();

const storeStore = useStoreStore();

// ===== 卡类型映射 =====
const CARD_TYPE_MAP: Record<number, { label: string; tagType: string; color: string }> = {
  1: { label: '充值卡', tagType: 'success', color: '#67c23a' },
  2: { label: '疗程卡', tagType: 'warning', color: '#e6a23c' },
  3: { label: '套餐卡', tagType: 'primary', color: '#409eff' },
  4: { label: '时效卡', tagType: 'info', color: '#909399' },
};

const getCardTypeLabel = (t: number) => CARD_TYPE_MAP[t]?.label || '未知';
const getCardTypeTag = (t: number) => CARD_TYPE_MAP[t]?.tagType || 'info';
const getCardTypeColor = (t: number) => CARD_TYPE_MAP[t]?.color || '#909399';
const getCardTypeIcon = (t: number) => {
  switch (t) {
    case 1: return Coins;
    case 2: return Layers;
    case 3: return Sparkles;
    case 4: return CreditCard;
    default: return CreditCard;
  }
};

// ===== 数据加载 =====
const allEmployees = ref<any[]>([]);
const allDepartments = ref<any[]>([]);
const allServices = ref<any[]>([]);
const allProducts = ref<any[]>([]);
const cardOptions = ref<any[]>([]);
const dataLoading = ref(false);

const extractList = (res: any): any[] => {
  if (!res) return [];
  if (Array.isArray(res)) return res;
  if (Array.isArray(res.items)) return res.items;
  if (Array.isArray(res.list)) return res.list;
  if (res.data) {
    if (Array.isArray(res.data.items)) return res.data.items;
    if (Array.isArray(res.data.list)) return res.data.list;
    if (Array.isArray(res.data)) return res.data;
  }
  return [];
};

const loadData = async () => {
  dataLoading.value = true;
  try {
    const [cardRes, deptRes, empRes, svcRes, prodRes] = await Promise.all([
      OpenCardService.getCardOptions(),
      requestClient.get('/hr/dept'),
      requestClient.get('/hr/employee', { params: { page: 1, limit: 999 } }),
      requestClient.get('/catalog/service', { params: { page: 1, page_size: 999 } }),
      requestClient.get('/catalog/product', { params: { page: 1, page_size: 999 } }),
    ]);
    cardOptions.value = extractList(cardRes);
    allDepartments.value = extractList(deptRes);
    allEmployees.value = extractList(empRes);
    allServices.value = extractList(svcRes);
    allProducts.value = extractList(prodRes);
  } catch (e) {
    console.error('加载开卡数据失败', e);
  } finally {
    dataLoading.value = false;
  }
};

// ===== 卡价格取值（参考 mydream getCardPrice） =====
const getCardPrice = (card: any) => {
  // 充值卡：优先取 sale_price（PPbeauty 统一字段），兼容 amount/balance
  if (Number(card.card_type) === 1) {
    return (
      Number(card.sale_price) ||
      Number(card.original_price) ||
      Number(card.balance) ||
      0
    );
  }
  return Number(card.sale_price) || Number(card.original_price) || 0;
};

// ===== 已选卡种 =====
const selectedCards = ref<any[]>([]);

// ===== 对话框 =====
const cardDialogVisible = ref(false);
const employeeDialogVisible = ref(false);
const allocationDialogVisible = ref(false);
const personCountDialogVisible = ref(false);

// 卡种选择对话框
const cardSearchKeyword = ref('');
const cardTypeFilter = ref<number | 'all'>('all');

const filteredCardOptions = computed(() => {
  let list = cardOptions.value;
  if (cardTypeFilter.value !== 'all') {
    list = list.filter((c: any) => c.card_type === cardTypeFilter.value);
  }
  if (cardSearchKeyword.value) {
    const kw = cardSearchKeyword.value.toLowerCase();
    list = list.filter(
      (c: any) =>
        (c.card_name || '').toLowerCase().includes(kw) ||
        (c.card_code || '').toLowerCase().includes(kw),
    );
  }
  return list;
});

const tempSelectedCardIds = ref<string[]>([]);

const openCardSelector = () => {
  tempSelectedCardIds.value = selectedCards.value
    .filter((c: any) => !c.is_free_card)
    .map((c: any) => c.def_id);
  cardSearchKeyword.value = '';
  cardTypeFilter.value = 'all';
  cardDialogVisible.value = true;
};

const toggleCardSelection = (cardId: any) => {
  // 已加入已选列表的不可再选
  if (selectedCards.value.find((c: any) => c.def_id === cardId)) return;
  const idx = tempSelectedCardIds.value.indexOf(cardId);
  if (idx > -1) tempSelectedCardIds.value.splice(idx, 1);
  else tempSelectedCardIds.value.push(cardId);
};

const confirmCardSelection = () => {
  const existingIds = selectedCards.value.map((c: any) => c.def_id);
  const newCards = cardOptions.value
    .filter((c: any) => tempSelectedCardIds.value.includes(c.id))
    .filter((c: any) => !existingIds.includes(c.id))
    .map((c: any) => initCardData(c));
  selectedCards.value = [...selectedCards.value, ...newCards];
  cardDialogVisible.value = false;
};

const initCardData = (def: any) => {
  return {
    uid: `fixed-${def.id}-${Date.now()}`,
    is_free_card: false,
    def_id: def.id,
    card_type: def.card_type,
    card_name: def.card_name,
    card_code: def.card_code || '',
    original_price: Number(def.sale_price || 0),
    sale_price: Number(def.sale_price || 0),
    gift_amount: 0,
    discount: 100,
    valid_days: def.valid_days || 365,
    employee_ids: [] as any[],
    manager_ids: [] as any[],
    items: def.items || [],
    is_modifiable: def.is_modifiable ?? 0,
    is_prohibit_discount_modify: def.is_prohibit_discount_modify ?? 0,
    is_gift_forbidden: def.is_gift_forbidden ?? 0,
    bonus_rule: def.bonus_rule || null,
    description: def.description || '',
  };
};

const removeCard = (index: number) => {
  selectedCards.value.splice(index, 1);
};

// ===== 自由组卡对话框 =====
const freeCardDialogVisible = ref(false);
const freeCardForm = ref<any>({
  // 基础信息
  card_type: 1,
  card_name: '',
  card_code: '',
  sale_price: 0,
  original_price: 0,
  valid_days: 365,
  // 充值卡专属
  discount_rate: 1,
  min_recharge_limit: 0,
  bonus_rule: { threshold: 0, bonus_amount: 0 },
  is_prohibit_discount_modify: 0,
  // 时效卡专属
  use_rule_type: 1,
  project_bind_type: 1,
  bind_service_ids: [],
  max_use_count: 0,
  use_interval: 0,
  // 内容项
  items: [] as any[],
  is_add_new_item_forbidden: 0,
  // 通用规则
  auto_activate: 1,
  allow_transfer: 0,
  is_limit_once: 0,
  is_expire_invalid: 0,
  is_gift_forbidden: 0,
  is_modifiable: 0,
  sale_department_ids: [] as any[],
  consume_department_ids: [] as any[],
  sale_store_ids: [] as any[],
  consume_store_ids: [] as any[],
  description: '',
  // 其他
  balance: 0,
  bonus_balance: 0,
  save_as_definition: false,
});

const openFreeCardDialog = () => {
  freeCardForm.value = {
    // 基础信息
    card_type: 1,
    card_name: '',
    card_code: '',
    sale_price: 0,
    original_price: 0,
    valid_days: 365,
    // 充值卡专属
    discount_rate: 1,
    min_recharge_limit: 0,
    bonus_rule: { threshold: 0, bonus_amount: 0 },
    is_prohibit_discount_modify: 0,
    // 时效卡专属
    use_rule_type: 1,
    project_bind_type: 1,
    bind_service_ids: [],
    max_use_count: 0,
    use_interval: 0,
    // 内容项
    items: [],
    is_add_new_item_forbidden: 0,
    // 通用规则
    auto_activate: 1,
    allow_transfer: 0,
    is_limit_once: 0,
    is_expire_invalid: 0,
    is_gift_forbidden: 0,
    is_modifiable: 0,
    sale_department_ids: [],
    consume_department_ids: [],
    sale_store_ids: [],
    consume_store_ids: [],
    description: '',
    // 其他
    balance: 0,
    bonus_balance: 0,
    save_as_definition: false,
  };
  freeCardDialogVisible.value = true;
};

// 卡类型切换时重置相关字段
const onFreeCardTypeChange = () => {
  const t = freeCardForm.value.card_type;
  if (t === 1) {
    // 充值卡：清空子项
    freeCardForm.value.items = [];
  }
  // 其他卡类型：items 由 CardItemsEditor 管理，无需清空
};

// 添加部门权限到自由组卡（时效卡）
const addDeptToFreeCard = () => {
  freeCardForm.value.items.push({
    item_type: 4,
    dept_id: null,
    limit_times: 0,
  });
};

const removeFreeCardItem = (index: number) => {
  freeCardForm.value.items.splice(index, 1);
};

const getServiceName = (id: any) => {
  const s = allServices.value.find((x: any) => String(x.id) === String(id));
  return s?.name || s?.service_name || '';
};

const getProductName = (id: any) => {
  const p = allProducts.value.find((x: any) => String(x.id) === String(id));
  return p?.name || p?.product_name || '';
};

const getDeptName = (id: any) => {
  const d = allDepartments.value.find((x: any) => String(x.id) === String(id));
  return d?.name || '';
};

const hasMoreInfo = (card: any) => {
  return !!(card.card_code || card.description ||
    (card.card_type === 1 && (card.discount_rate || card.min_recharge_limit || card.bonus_rule)) ||
    (card.card_type === 4 && (card.use_rule_type || card.project_bind_type)) ||
    (card.sale_department_ids?.length) || (card.consume_department_ids?.length));
};

const getUseRuleText = (t: any) => {
  const v = Number(t);
  return v === 1 ? '不限次' : v === 2 ? '限次' : v === 3 ? '间隔' : '-';
};

const getBindTypeText = (t: any) => {
  const v = Number(t);
  return v === 1 ? '单选' : v === 2 ? '多选' : v === 3 ? '不绑定' : '-';
};

// 确认自由组卡 - 加入已选列表
const confirmFreeCard = () => {
  const f = freeCardForm.value;
  if (!f.card_name?.trim()) {
    ElMessage.warning('请输入卡名称');
    return;
  }
  if (f.sale_price <= 0) {
    ElMessage.warning('请输入卡售价');
    return;
  }
  // 按卡类型校验子项
  if (f.card_type === 2 || f.card_type === 3) {
    const serviceItems = f.items.filter((it: any) => it.item_type === 1);
    if (serviceItems.length === 0) {
      ElMessage.warning('请至少添加一个服务项目');
      return;
    }
  }
  if (f.card_type === 4) {
    const deptItems = f.items.filter((it: any) => it.item_type === 4);
    if (deptItems.length === 0) {
      ElMessage.warning('请至少添加一个部门权限');
      return;
    }
  }
  if (f.card_type === 1) {
    // 充值卡：余额 = 售价
    f.balance = f.sale_price;
  }

  // 构造自由组卡数据（携带所有规则字段）
  const newCard = {
    uid: `free-${Date.now()}`,
    is_free_card: true,
    def_id: null,
    // 基础信息
    card_type: f.card_type,
    card_name: f.card_name.trim(),
    card_code: f.card_code || '',
    sale_price: Number(f.sale_price),
    original_price: Number(f.original_price || 0),
    balance: Number(f.balance || 0),
    bonus_balance: Number(f.bonus_balance || 0),
    valid_days: Number(f.valid_days || 365),
    items: JSON.parse(JSON.stringify(f.items)),
    // 规则字段
    discount_rate: Number(f.discount_rate ?? 1),
    min_recharge_limit: Number(f.min_recharge_limit ?? 0),
    bonus_rule: f.bonus_rule ? { ...f.bonus_rule } : null,
    is_prohibit_discount_modify: Number(f.is_prohibit_discount_modify ?? 0),
    is_modifiable: Number(f.is_modifiable ?? 0),
    is_add_new_item_forbidden: Number(f.is_add_new_item_forbidden ?? 0),
    use_rule_type: Number(f.use_rule_type ?? 1),
    max_use_count: Number(f.max_use_count ?? 0),
    use_interval: Number(f.use_interval ?? 0),
    project_bind_type: Number(f.project_bind_type ?? 1),
    bind_service_ids: f.bind_service_ids ? [...f.bind_service_ids] : [],
    auto_activate: Number(f.auto_activate ?? 1),
    allow_transfer: Number(f.allow_transfer ?? 0),
    is_limit_once: Number(f.is_limit_once ?? 0),
    is_expire_invalid: Number(f.is_expire_invalid ?? 0),
    is_gift_forbidden: Number(f.is_gift_forbidden ?? 0),
    sale_department_ids: f.sale_department_ids ? [...f.sale_department_ids] : [],
    consume_department_ids: f.consume_department_ids ? [...f.consume_department_ids] : [],
    sale_store_ids: f.sale_store_ids ? [...f.sale_store_ids] : [],
    consume_store_ids: f.consume_store_ids ? [...f.consume_store_ids] : [],
    description: f.description || '',
    // 人员
    employee_ids: [] as any[],
    manager_ids: [] as any[],
    // 沉淀选项
    save_as_definition: !!f.save_as_definition,
  };
  selectedCards.value.push(newCard);
  freeCardDialogVisible.value = false;
  ElMessage.success('自由组卡已添加');
};

// ===== 员工选择对话框 =====
const tempSelectedEmployees = ref<any[]>([]);
const currentCardTarget = ref<any>(null);
const currentSelectorType = ref<'manager' | 'servicePerson'>('servicePerson');

const openEmployeeSelector = (card: any, selectorType: 'manager' | 'servicePerson') => {
  currentCardTarget.value = card;
  currentSelectorType.value = selectorType;
  if (selectorType === 'manager') {
    tempSelectedEmployees.value = [...(card.manager_ids || [])];
  } else {
    tempSelectedEmployees.value = [...(card.employee_ids || [])];
  }
  employeeDialogVisible.value = true;
};

// 批量选择服务人/管理人（参考 cash-payment-panel openBatchEmployeeSelector）
// currentCardTarget = null 标记批量模式，确认时应用到所有卡
const openBatchEmployeeSelector = (
  selectorType: 'manager' | 'servicePerson',
) => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择卡种');
    return;
  }
  currentCardTarget.value = null;
  currentSelectorType.value = selectorType;
  const allIds = new Set<any>();
  selectedCards.value.forEach((card: any) => {
    if (selectorType === 'manager') {
      (card.manager_ids || []).forEach((id: any) => allIds.add(id));
    } else {
      (card.employee_ids || []).forEach((id: any) => allIds.add(id));
    }
  });
  tempSelectedEmployees.value = Array.from(allIds);
  employeeDialogVisible.value = true;
};

const onEmployeeConfirm = (ids: string[]) => {
  if (currentCardTarget.value === null) {
    // 批量模式：应用到所有卡
    selectedCards.value = selectedCards.value.map((card: any) => {
      const newCard = { ...card };
      if (currentSelectorType.value === 'manager') {
        newCard.manager_ids = [...ids];
      } else {
        newCard.employee_ids = [...ids];
      }
      return newCard;
    });
    employeeDialogVisible.value = false;
    // 自动计算业绩分配
    autoCalculatePerformance();
    ElMessage.success(
      `${currentSelectorType.value === 'manager' ? '管理人' : '服务人'}批量设置成功`,
    );
    return;
  }
  // 单卡模式
  const cardIndex = selectedCards.value.findIndex(
    (c: any) => c.uid === currentCardTarget.value.uid,
  );
  if (cardIndex > -1) {
    const card = { ...selectedCards.value[cardIndex] };
    if (currentSelectorType.value === 'manager') {
      card.manager_ids = ids;
    } else {
      card.employee_ids = ids;
    }
    selectedCards.value.splice(cardIndex, 1, card);
  }
  employeeDialogVisible.value = false;
  currentCardTarget.value = null;
  // 自动计算业绩分配
  autoCalculatePerformance();
};

const getEmployeeNames = (ids: any[], emptyLabel = '点击选择') => {
  if (!ids || ids.length === 0) return emptyLabel;
  const names = ids.map((id: any) => {
    const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
    return emp?.real_name || emp?.name || '';
  });
  return names.filter(Boolean).join('、') || emptyLabel;
};

// ===== 结算信息 =====
const discount = ref(100);
const paidAmount = ref(0);
const paymentMethod = ref('cash');
const voucherNo = ref('');
const remark = ref('');

const totalAmount = computed(() =>
  selectedCards.value.reduce((sum, c: any) => sum + Number(c.sale_price || 0), 0),
);

const receivableAmount = computed(() => {
  const ratio = Number(discount.value || 100) / 100;
  return Math.round(totalAmount.value * ratio * 100) / 100;
});

const debtAmount = computed(() => {
  const debt = receivableAmount.value - Number(paidAmount.value || 0);
  return debt > 0 ? Math.round(debt * 100) / 100 : 0;
});

const formatMoney = (n: number) => `¥${Number(n || 0).toFixed(2)}`;

const fillReceivableAmount = () => {
  paidAmount.value = receivableAmount.value;
};

const selectAllOnFocus = (e: any) => {
  e?.target?.select?.();
};

// ===== 业绩分配 =====
const allocationData = ref<any[]>([]);
const servicePersonPerformance = ref<any[]>([]);
const managerPerformance = ref<any[]>([]);
const departmentPerformance = ref<any[]>([]);
const itemPerformances = ref<any[]>([]);
const personCounts = ref<any[]>([]);

// 人次设置弹窗数据
const personCountData = ref<any[]>([]);

// 聚合业绩数据（参考 mydream allPerformanceData computed）—— 业绩分成卡片展示用
// 携带 _original 字段，确保表格显示时读取原始数据
const performanceData = computed(() => [
  ...servicePersonPerformance.value.map((p: any) => ({
    ...p,
    _original: p._original || { ...p },
  })),
  ...managerPerformance.value.map((p: any) => ({
    ...p,
    _original: p._original || { ...p },
  })),
  ...departmentPerformance.value.map((p: any) => ({
    ...p,
    _original: p._original || { ...p },
  })),
]);

// 业绩计算（设置弹窗内 ratio 改变时联动，参考 mydream calculatePerformance line 4402）
const calculatePerformance = () => {
  const total = selectedCards.value.reduce(
    (sum, c: any) => sum + getCardPrice(c),
    0,
  );
  [...servicePersonPerformance.value, ...managerPerformance.value].forEach(
    (item: any) => {
      if (item.ratio) {
        item.salesPerformance =
          Math.round(((total * item.ratio) / 100) * 100) / 100;
        item.commissionablePerformance = item.salesPerformance;
      }
    },
  );
};

// 欠款联动更新业绩（参考 mydream updatePerformanceData line 3149）
// debtRatio = debtAmount / receivableAmount；销售业绩/入账业绩按 (1-debtRatio) 扣减
// 检查 isRatioModified：用户手动修改过比例时，按用户比例重新计算，不覆盖 ratio
const updatePerformanceData = () => {
  if (
    servicePersonPerformance.value.length === 0 &&
    managerPerformance.value.length === 0 &&
    departmentPerformance.value.length === 0
  ) {
    return;
  }

  const debtRatio =
    receivableAmount.value > 0 ? debtAmount.value / receivableAmount.value : 0;

  const totalCardPrice = selectedCards.value.reduce(
    (sum, c: any) => sum + getCardPrice(c),
    0,
  );
  const adjustedTotal = totalCardPrice * (1 - debtRatio);

  // 服务人：检查 isRatioModified，保留用户修改的比例
  servicePersonPerformance.value.forEach((item: any) => {
    let autoSalesPerformance = 0;
    selectedCards.value.forEach((card: any) => {
      if ((card.employee_ids || []).includes(item.employeeId)) {
        const cardPrice = getCardPrice(card);
        const adjustedCardPrice = cardPrice * (1 - debtRatio);
        const count = (card.employee_ids || []).length;
        autoSalesPerformance +=
          Math.round((adjustedCardPrice / count) * 100) / 100;
      }
    });

    if (item.isRatioModified) {
      // 用户修改过比例：按用户比例基于调整后总额重新计算
      item.salesPerformance =
        Math.round((adjustedTotal * item.ratio) / 100 * 100) / 100;
      item.commissionablePerformance = item.salesPerformance;
    } else {
      // 自动计算：更新销售业绩和比例
      item.salesPerformance = autoSalesPerformance;
      item.commissionablePerformance = autoSalesPerformance;
      item.ratio =
        adjustedTotal > 0
          ? Math.round((autoSalesPerformance / adjustedTotal) * 100 * 100) / 100
          : 0;
    }
    // 同步 _original
    item._original = {
      ratio: item.ratio,
      salesPerformance: item.salesPerformance,
      commissionablePerformance: item.commissionablePerformance,
      performanceWage: item.performanceWage || 0,
      personCount: item.personCount || 0,
    };
  });

  // 管理人：同服务人逻辑
  managerPerformance.value.forEach((item: any) => {
    let autoSalesPerformance = 0;
    selectedCards.value.forEach((card: any) => {
      if ((card.manager_ids || []).includes(item.employeeId)) {
        const cardPrice = getCardPrice(card);
        const adjustedCardPrice = cardPrice * (1 - debtRatio);
        const count = (card.manager_ids || []).length;
        autoSalesPerformance +=
          Math.round((adjustedCardPrice / count) * 100) / 100;
      }
    });

    if (item.isRatioModified) {
      item.salesPerformance =
        Math.round((adjustedTotal * item.ratio) / 100 * 100) / 100;
      item.commissionablePerformance = item.salesPerformance;
    } else {
      item.salesPerformance = autoSalesPerformance;
      item.commissionablePerformance = autoSalesPerformance;
      item.ratio =
        adjustedTotal > 0
          ? Math.round((autoSalesPerformance / adjustedTotal) * 100 * 100) / 100
          : 0;
    }
    item._original = {
      ratio: item.ratio,
      salesPerformance: item.salesPerformance,
      commissionablePerformance: item.commissionablePerformance,
      performanceWage: item.performanceWage || 0,
      personCount: item.personCount || 0,
    };
  });

  // 部门：使用实收金额（paidAmount 或 receivableAmount）
  const paidAmt = paidAmount.value || receivableAmount.value || 0;
  departmentPerformance.value.forEach((item: any) => {
    const isSelected =
      String(item.departmentId) === String(props.departmentId);
    const ratio = isSelected ? 100 : 0;
    const salesPerformance = isSelected ? Math.round(paidAmt * 100) / 100 : 0;
    item.ratio = ratio;
    item.salesPerformance = salesPerformance;
    item.commissionablePerformance = salesPerformance;
    // 未选中部门重置人次
    if (!isSelected) {
      item.personCount = 0;
    }
    item._original = {
      ratio,
      salesPerformance,
      commissionablePerformance: salesPerformance,
      performanceWage: item.performanceWage || 0,
      personCount: item.personCount || 0,
    };
  });
};

// 自动计算业绩分配（参考 mydream autoCalculatePerformance line 4422）
// 选择服务人/管理人后调用；不应用 debtRatio（由 updatePerformanceData 单独处理）
const autoCalculatePerformance = () => {
  const total = selectedCards.value.reduce(
    (sum, c: any) => sum + getCardPrice(c),
    0,
  );

  // 收集服务人及其对应卡项的累计金额
  const servicePersonMap = new Map<
    any,
    { name: string; totalAmount: number }
  >();
  selectedCards.value.forEach((card: any) => {
    const cardPrice = getCardPrice(card);
    const servicePersonCount = (card.employee_ids || []).length;
    (card.employee_ids || []).forEach((empId: any) => {
      if (!servicePersonMap.has(empId)) {
        const emp = allEmployees.value.find(
          (e: any) => String(e.id) === String(empId),
        );
        servicePersonMap.set(empId, {
          name: emp?.real_name || emp?.name || '',
          totalAmount: 0,
        });
      }
      const person = servicePersonMap.get(empId)!;
      person.totalAmount +=
        servicePersonCount > 0 ? cardPrice / servicePersonCount : 0;
    });
  });

  // 收集管理人
  const managerMap = new Map<any, { name: string; totalAmount: number }>();
  selectedCards.value.forEach((card: any) => {
    const cardPrice = getCardPrice(card);
    const managerCount = (card.manager_ids || []).length;
    (card.manager_ids || []).forEach((empId: any) => {
      if (!managerMap.has(empId)) {
        const emp = allEmployees.value.find(
          (e: any) => String(e.id) === String(empId),
        );
        managerMap.set(empId, {
          name: emp?.real_name || emp?.name || '',
          totalAmount: 0,
        });
      }
      const person = managerMap.get(empId)!;
      person.totalAmount += managerCount > 0 ? cardPrice / managerCount : 0;
    });
  });

  // 服务人业绩数组（添加 _original 保存原始数据 + isRatioModified 标记）
  servicePersonPerformance.value = Array.from(
    servicePersonMap.entries(),
  ).map(([empId, data]) => {
    const ratio =
      total > 0
        ? Math.round((data.totalAmount / total) * 100 * 100) / 100
        : 0;
    const salesPerformance = Math.round(data.totalAmount * 100) / 100;
    return {
      employeeId: empId,
      employeeName: data.name,
      ratio,
      salesPerformance,
      commissionablePerformance: salesPerformance,
      performanceWage: 0,
      personCount: 0,
      type: 'servicePerson',
      typeName: '服务人',
      isRatioModified: false,
      _original: {
        ratio,
        salesPerformance,
        commissionablePerformance: salesPerformance,
        performanceWage: 0,
        personCount: 0,
      },
    };
  });

  // 管理人业绩数组（同上）
  managerPerformance.value = Array.from(managerMap.entries()).map(
    ([empId, data]) => {
      const ratio =
        total > 0
          ? Math.round((data.totalAmount / total) * 100 * 100) / 100
          : 0;
      const salesPerformance = Math.round(data.totalAmount * 100) / 100;
      return {
        employeeId: empId,
        employeeName: data.name,
        ratio,
        salesPerformance,
        commissionablePerformance: salesPerformance,
        performanceWage: 0,
        personCount: 0,
        type: 'manager',
        typeName: '管理人',
        isRatioModified: false,
        _original: {
          ratio,
          salesPerformance,
          commissionablePerformance: salesPerformance,
          performanceWage: 0,
          personCount: 0,
        },
      };
    },
  );

  // 部门业绩：保留旧 personCount（添加 _original）
  const oldPersonCountMap = new Map<any, number>();
  departmentPerformance.value.forEach((item: any) => {
    if (item.departmentId) {
      oldPersonCountMap.set(item.departmentId, item.personCount || 0);
    }
  });
  departmentPerformance.value = allDepartments.value.map((d: any) => {
    const isSelected = String(d.id) === String(props.departmentId);
    const ratio = isSelected ? 100 : 0;
    const salesPerformance = isSelected ? total : 0;
    const personCount = isSelected ? oldPersonCountMap.get(d.id) || 0 : 0;
    return {
      departmentId: d.id,
      departmentName: d.name,
      ratio,
      salesPerformance,
      commissionablePerformance: salesPerformance,
      performanceWage: 0,
      personCount,
      type: 'department',
      typeName: '部门',
      isRatioModified: false,
      _original: {
        ratio,
        salesPerformance,
        commissionablePerformance: salesPerformance,
        performanceWage: 0,
        personCount,
      },
    };
  });

  // 计算后应用欠款扣减（逻辑优化：确保欠款状态实时生效）
  updatePerformanceData();
};

const openAllocationDialog = () => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择卡种');
    return;
  }
  const data: any[] = [];
  // 开卡场景：业绩分配使用卡项原价计算，不受欠款扣减影响（参考 mydream line 4696 注释）
  // debtRatio 仅在 updatePerformanceData（欠款联动）中应用

  selectedCards.value.forEach((card: any) => {
    const empCount = (card.employee_ids || []).length;
    const mgrCount = (card.manager_ids || []).length;
    const cardName = card.card_name || '';
    const cardPrice = getCardPrice(card); // 原始卡价

    (card.employee_ids || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = empCount || 1;
      // 从 servicePersonPerformance 读取用户已设置的 personCount/performanceWage
      const perfItem = servicePersonPerformance.value.find(
        (p: any) => p.employeeId === empId,
      );
      data.push({
        cardId: card.uid,
        cardName,
        type: 'servicePerson',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((cardPrice / count) * 100) / 100,
        commissionablePerformance: Math.round((cardPrice / count) * 100) / 100,
        performanceWage: perfItem?.performanceWage || 0,
        personCount: perfItem?.personCount || 0,
        consumption: Math.round((cardPrice / count) * 100) / 100,
        manualWage: 0,
        projectCount: 1,
      });
    });

    (card.manager_ids || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = mgrCount || 1;
      const perfItem = managerPerformance.value.find(
        (p: any) => p.employeeId === empId,
      );
      data.push({
        cardId: card.uid,
        cardName,
        type: 'manager',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((cardPrice / count) * 100) / 100,
        commissionablePerformance: Math.round((cardPrice / count) * 100) / 100,
        performanceWage: perfItem?.performanceWage || 0,
        personCount: perfItem?.personCount || 0,
        consumption: Math.round((cardPrice / count) * 100) / 100,
        manualWage: 0,
        projectCount: 1,
      });
    });
  });

  // 部门业绩使用实收金额（paidAmount 或 receivableAmount）
  const paidAmt = paidAmount.value || receivableAmount.value || 0;
  allDepartments.value.forEach((dept: any) => {
    const isSelected = String(dept.id) === String(props.departmentId);
    const perfItem = departmentPerformance.value.find(
      (p: any) => p.departmentId === dept.id,
    );
    data.push({
      cardId: 'department',
      cardName: '部门业绩',
      type: 'department',
      departmentId: dept.id,
      departmentName: dept.name,
      employeeName: dept.name,
      ratio: isSelected ? 100 : 0,
      salesPerformance: isSelected ? Math.round(paidAmt * 100) / 100 : 0,
      commissionablePerformance: isSelected ? Math.round(paidAmt * 100) / 100 : 0,
      performanceWage: 0,
      personCount: isSelected ? perfItem?.personCount || 0 : 0,
      consumption: 0,
      manualWage: 0,
      projectCount: 0,
    });
  });

  allocationData.value = data;
  allocationDialogVisible.value = true;
};

const onRatioChange = (row: any) => {
  // 标记用户已修改比例，updatePerformanceData 时保留用户修改
  row.isRatioModified = true;
  const ratio = row.ratio || 0;
  if (row.type === 'department') {
    row.salesPerformance = Math.round(((totalAmount.value * ratio) / 100) * 100) / 100;
    row.commissionablePerformance = row.salesPerformance;
    row.consumption = row.salesPerformance;
    return;
  }
  const card = selectedCards.value.find((c: any) => c.uid === row.cardId);
  const price = getCardPrice(card);
  row.salesPerformance = Math.round(((price * ratio) / 100) * 100) / 100;
  row.commissionablePerformance = row.salesPerformance;
  row.consumption = row.salesPerformance;
};

// 业绩分配表格合并单元格（参考 mydream allocationSpanMethod line 4986）
// 第 0 列按 cardId 合并；cardId === 'department' 不合并
const allocationSpanMethod = ({ row, columnIndex }: any) => {
  if (columnIndex === 0) {
    const cardId = row.cardId;
    if (cardId === 'department' || cardId === null) {
      return { rowspan: 1, colspan: 1 };
    }
    const idx = allocationData.value.findIndex((r: any) => r === row);
    if (idx === -1) return { rowspan: 1, colspan: 1 };
    // 第一行或与前一行 cardId 不同 → 计算合并行数
    if (idx === 0 || allocationData.value[idx - 1].cardId !== cardId) {
      let rowspan = 1;
      for (let i = idx + 1; i < allocationData.value.length; i++) {
        if (allocationData.value[i].cardId === cardId) rowspan++;
        else break;
      }
      return { rowspan, colspan: 1 };
    }
    // 非首行 → 隐藏
    return { rowspan: 0, colspan: 0 };
  }
  return { rowspan: 1, colspan: 1 };
};

const saveAllocation = () => {
  const round2 = (n: number) => Math.round(n * 100) / 100;
  // servicePerson/manager：sum 聚合；department：take（不 sum）
  const servicePersonMap = new Map<any, any>();
  const managerMap = new Map<any, any>();
  const departmentMap = new Map<any, any>();

  allocationData.value.forEach((item: any) => {
    if (item.type === 'servicePerson') {
      if (!servicePersonMap.has(item.employeeId)) {
        servicePersonMap.set(item.employeeId, {
          employeeId: item.employeeId,
          employeeName: item.employeeName,
          ratio: 0,
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          personCount: 0,
          consumption: 0,
          manualWage: 0,
          projectCount: 0,
          type: 'servicePerson',
          typeName: '服务人',
        });
      }
      const rec = servicePersonMap.get(item.employeeId);
      rec.ratio += item.ratio;
      rec.salesPerformance += item.salesPerformance;
      rec.commissionablePerformance += item.commissionablePerformance;
      rec.performanceWage += item.performanceWage;
      rec.personCount += item.personCount || 0;
      rec.consumption += item.consumption || 0;
      rec.manualWage += item.manualWage || 0;
      rec.projectCount += item.projectCount || 0;
    } else if (item.type === 'manager') {
      if (!managerMap.has(item.employeeId)) {
        managerMap.set(item.employeeId, {
          employeeId: item.employeeId,
          employeeName: item.employeeName,
          ratio: 0,
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          personCount: 0,
          consumption: 0,
          manualWage: 0,
          projectCount: 0,
          type: 'manager',
          typeName: '管理人',
        });
      }
      const rec = managerMap.get(item.employeeId);
      rec.ratio += item.ratio;
      rec.salesPerformance += item.salesPerformance;
      rec.commissionablePerformance += item.commissionablePerformance;
      rec.performanceWage += item.performanceWage;
      rec.personCount += item.personCount || 0;
      rec.consumption += item.consumption || 0;
      rec.manualWage += item.manualWage || 0;
      rec.projectCount += item.projectCount || 0;
    } else if (item.type === 'department') {
      // department：take（直接取，不 sum）
      departmentMap.set(item.departmentId, {
        departmentId: item.departmentId,
        departmentName: item.departmentName,
        ratio: item.ratio,
        salesPerformance: item.salesPerformance,
        commissionablePerformance: item.commissionablePerformance,
        performanceWage: item.performanceWage,
        personCount: item.personCount || 0,
        consumption: item.consumption || 0,
        manualWage: item.manualWage || 0,
        projectCount: item.projectCount || 0,
        type: 'department',
        typeName: '部门',
      });
    }
  });

  servicePersonPerformance.value = Array.from(servicePersonMap.values()).map(
    (p: any) => {
      const ratio = round2(p.ratio);
      const salesPerformance = round2(p.salesPerformance);
      const commissionablePerformance = round2(p.commissionablePerformance);
      const performanceWage = round2(p.performanceWage);
      const personCount = round2(p.personCount);
      return {
        employeeId: p.employeeId,
        employeeName: p.employeeName,
        ratio,
        salesPerformance,
        commissionablePerformance,
        performanceWage,
        personCount,
        consumption: round2(p.consumption),
        manualWage: round2(p.manualWage),
        projectCount: round2(p.projectCount),
        type: 'servicePerson',
        typeName: '服务人',
        isRatioModified: false,
        _original: {
          ratio,
          salesPerformance,
          commissionablePerformance,
          performanceWage,
          personCount,
        },
      };
    },
  );

  managerPerformance.value = Array.from(managerMap.values()).map((p: any) => {
    const ratio = round2(p.ratio);
    const salesPerformance = round2(p.salesPerformance);
    const commissionablePerformance = round2(p.commissionablePerformance);
    const performanceWage = round2(p.performanceWage);
    const personCount = round2(p.personCount);
    return {
      employeeId: p.employeeId,
      employeeName: p.employeeName,
      ratio,
      salesPerformance,
      commissionablePerformance,
      performanceWage,
      personCount,
      consumption: round2(p.consumption),
      manualWage: round2(p.manualWage),
      projectCount: round2(p.projectCount),
      type: 'manager',
      typeName: '管理人',
      isRatioModified: false,
      _original: {
        ratio,
        salesPerformance,
        commissionablePerformance,
        performanceWage,
        personCount,
      },
    };
  });

  departmentPerformance.value = Array.from(departmentMap.values()).map(
    (p: any) => {
      const ratio = round2(p.ratio);
      const salesPerformance = round2(p.salesPerformance);
      const commissionablePerformance = round2(p.commissionablePerformance);
      const performanceWage = round2(p.performanceWage);
      const personCount = round2(p.personCount);
      return {
        departmentId: p.departmentId,
        departmentName: p.departmentName,
        ratio,
        salesPerformance,
        commissionablePerformance,
        performanceWage,
        personCount,
        consumption: round2(p.consumption),
        projectCount: round2(p.projectCount),
        type: 'department',
        typeName: '部门',
        isRatioModified: false,
        _original: {
          ratio,
          salesPerformance,
          commissionablePerformance,
          performanceWage,
          personCount,
        },
      };
    },
  );

  // itemPerformances：用于 buildOrderData 提交（每卡每人一行）
  itemPerformances.value = allocationData.value.map((item) => ({
    projectId: item.cardId,
    projectName: item.cardName,
    itemType: 'card',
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
    personCount: item.personCount || 0,
  }));

  // 更新人次（person_count 来自 performance 数组的 personCount 字段）
  personCounts.value = [
    ...servicePersonPerformance.value.map((p: any) => ({
      person_type: 'servicePerson',
      employee_id: p.employeeId,
      employee_name: p.employeeName || '',
      department_id: null,
      department_name: null,
      person_count: p.personCount || 0,
    })),
    ...managerPerformance.value.map((p: any) => ({
      person_type: 'manager',
      employee_id: p.employeeId,
      employee_name: p.employeeName || '',
      department_id: null,
      department_name: null,
      person_count: p.personCount || 0,
    })),
    ...departmentPerformance.value
      .filter((p: any) => p.personCount > 0)
      .map((p: any) => ({
        person_type: 'department',
        employee_id: null,
        employee_name: null,
        department_id: p.departmentId,
        department_name: p.departmentName || '',
        person_count: p.personCount || 0,
      })),
  ].filter((p: any) => p.person_count > 0);

  allocationDialogVisible.value = false;
  ElMessage.success('业绩分配已保存');
};

// ===== 人次设置弹窗（参考 mydream openPersonCountDialog/savePersonCountSettings line 4589/4633） =====
const openPersonCountDialog = () => {
  if (performanceData.value.length === 0) {
    ElMessage.warning('请先选择员工或设置业绩');
    return;
  }
  const data: any[] = [];
  servicePersonPerformance.value.forEach((item: any) => {
    if (item.employeeId) {
      data.push({
        id: item.employeeId,
        name: item.employeeName,
        type: 'servicePerson',
        personCount: item.personCount || 0,
      });
    }
  });
  managerPerformance.value.forEach((item: any) => {
    if (item.employeeId) {
      data.push({
        id: item.employeeId,
        name: item.employeeName,
        type: 'manager',
        personCount: item.personCount || 0,
      });
    }
  });
  departmentPerformance.value.forEach((item: any) => {
    if (item.departmentId) {
      data.push({
        id: item.departmentId,
        name: item.departmentName,
        type: 'department',
        personCount: item.personCount || 0,
      });
    }
  });
  personCountData.value = data;
  personCountDialogVisible.value = true;
};

const savePersonCountSettings = () => {
  personCountData.value
    .filter((item: any) => item.type === 'servicePerson')
    .forEach((personItem: any) => {
      const perfItem = servicePersonPerformance.value.find(
        (p: any) => p.employeeId === personItem.id,
      );
      if (perfItem) perfItem.personCount = personItem.personCount;
    });
  personCountData.value
    .filter((item: any) => item.type === 'manager')
    .forEach((personItem: any) => {
      const perfItem = managerPerformance.value.find(
        (p: any) => p.employeeId === personItem.id,
      );
      if (perfItem) perfItem.personCount = personItem.personCount;
    });
  personCountData.value
    .filter((item: any) => item.type === 'department')
    .forEach((personItem: any) => {
      const perfItem = departmentPerformance.value.find(
        (p: any) => p.departmentId === personItem.id,
      );
      if (perfItem) perfItem.personCount = personItem.personCount;
    });
  personCountDialogVisible.value = false;
  ElMessage.success('人次设置已保存');
};

// ===== 构建订单数据 =====
const buildOrderData = () => {
  const items = selectedCards.value.map((card: any) => {
    if (card.is_free_card) {
      // 自由组卡模式：传 inline 数据 + is_free_card 标记 + 全部规则字段
      const extraData: Record<string, any> = {
        is_free_card: true,
        uid: card.uid,
        def_id: null,
        // 基础信息
        card_type: card.card_type,
        card_name: card.card_name,
        card_code: card.card_code || '',
        sale_price: Number(card.sale_price),
        original_price: Number(card.original_price || 0),
        balance: Number(card.balance || 0),
        bonus_balance: Number(card.bonus_balance || 0),
        valid_days: Number(card.valid_days),
        items: card.items || [],
        // 规则字段
        discount_rate: Number(card.discount_rate ?? 1),
        min_recharge_limit: Number(card.min_recharge_limit ?? 0),
        bonus_rule: card.bonus_rule || null,
        is_prohibit_discount_modify: Number(card.is_prohibit_discount_modify ?? 0),
        is_modifiable: Number(card.is_modifiable ?? 0),
        is_add_new_item_forbidden: Number(card.is_add_new_item_forbidden ?? 0),
        use_rule_type: Number(card.use_rule_type ?? 1),
        max_use_count: Number(card.max_use_count ?? 0),
        use_interval: Number(card.use_interval ?? 0),
        project_bind_type: Number(card.project_bind_type ?? 1),
        bind_service_ids: card.bind_service_ids || [],
        auto_activate: Number(card.auto_activate ?? 1),
        allow_transfer: Number(card.allow_transfer ?? 0),
        is_limit_once: Number(card.is_limit_once ?? 0),
        is_expire_invalid: Number(card.is_expire_invalid ?? 0),
        is_gift_forbidden: Number(card.is_gift_forbidden ?? 0),
        sale_department_ids: card.sale_department_ids || [],
        consume_department_ids: card.consume_department_ids || [],
        sale_store_ids: card.sale_store_ids || [],
        consume_store_ids: card.consume_store_ids || [],
        description: card.description || '',
        save_as_definition: !!card.save_as_definition,
      };
      return {
        item_type: 'card',
        card_type: card.card_type,
        item_id: null,
        item_name: card.card_name,
        item_code: card.card_code || '',
        quantity: 1,
        unit_price: card.sale_price,
        total_price: card.sale_price,
        account_price: card.sale_price,
        card_consumption: 0,
        employee_ids: card.employee_ids || [],
        manager_ids: card.manager_ids || [],
        extra_data: extraData,
      };
    }

    // 固定开卡模式
    const extraData: Record<string, any> = {
      def_id: card.def_id,
      valid_days: card.valid_days,
    };
    // 仅当售价被修改时传 custom_sale_price
    if (Number(card.sale_price) !== Number(card.original_price)) {
      extraData.custom_sale_price = card.sale_price;
    }
    // 充值卡且未禁止赠送时传 custom_gift_amount
    if (card.card_type === 1) {
      extraData.custom_gift_amount = card.gift_amount;
    }

    return {
      item_type: 'card',
      card_type: card.card_type,
      item_id: card.def_id,
      item_name: card.card_name,
      item_code: card.card_code || '',
      quantity: 1,
      unit_price: card.sale_price,
      total_price: card.sale_price,
      account_price: card.sale_price,
      card_consumption: 0,
      employee_ids: card.employee_ids || [],
      manager_ids: card.manager_ids || [],
      extra_data: extraData,
    };
  });

  const performances = (itemPerformances.value || []).map((ip: any) => {
    // 从聚合数组查 personCount（itemPerformances 已含 personCount，优先取；
    // 兜底从对应 performance 数组查找）
    const perfArr =
      ip.type === 'manager'
        ? managerPerformance.value
        : ip.type === 'department'
          ? departmentPerformance.value
          : servicePersonPerformance.value;
    const matched = perfArr.find((p: any) =>
      ip.type === 'department'
        ? p.departmentId === ip.departmentId
        : p.employeeId === ip.employeeId,
    );
    return {
      person_type: ip.type,
      employee_id: ip.employeeId,
      employee_name: ip.employeeName || '',
      department_id: ip.departmentId || null,
      department_name: ip.departmentName || null,
      item_type: ip.type === 'department' ? null : 'card',
      item_id: ip.type === 'department' ? null : null,
      item_name: ip.type === 'department' ? null : ip.projectName || '',
      ratio: ip.ratio || 0,
      sales_performance: ip.salesPerformance || 0,
      commissionable_performance: ip.commissionablePerformance || 0,
      performance_wage: ip.performanceWage || 0,
      consumption: ip.consumption || 0,
      manual_wage: ip.manualWage || 0,
      project_count: ip.projectCount || 0,
      person_count: ip.personCount ?? matched?.personCount ?? 0,
    };
  });

  const deptName =
    allDepartments.value.find(
      (d: any) => String(d.id) === String(props.departmentId),
    )?.name || '';

  return {
    customer_id: props.customerId || null,
    customer_name: props.customer?.real_name || props.customer?.name || null,
    customer_phone: props.customer?.phone || null,
    store_id: storeStore.currentStoreId || null,
    voucher_no: voucherNo.value,
    consume_type: 'open_card',
    total_amount: totalAmount.value,
    discount: discount.value || 100,
    receivable_amount: receivableAmount.value,
    paid_amount: paidAmount.value || 0,
    debt_amount: debtAmount.value || 0,
    payment_method: paymentMethod.value,
    payment_info: '',
    department_id: props.departmentId,
    department_name: deptName,
    items,
    performances,
    person_counts: personCounts.value || [],
    remark: remark.value,
  };
};

// ===== 提交 =====
const handleSubmit = async () => {
  if (!props.customerId) {
    ElMessage.warning('请先创建或选择客户');
    return;
  }
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请至少选择一个卡种');
    return;
  }
  for (const card of selectedCards.value) {
    if (!card.employee_ids || card.employee_ids.length === 0) {
      ElMessage.warning(`请为卡"${card.card_name}"选择服务人`);
      return;
    }
  }
  try {
    const orderData = buildOrderData();
    const res = await OpenCardService.create(orderData);
    const resData = res?.data ?? res;
    const orderNoStr = resData?.order_no || '';
    const cardCount = resData?.cards?.length || 0;
    ElMessage.success(
      `开卡成功${orderNoStr ? `,订单号:${orderNoStr}` : ''}${cardCount ? `,共开卡 ${cardCount} 张` : ''}`,
    );
    emit('order-created', res);
    handleReset();
  } catch (error: any) {
    ElMessage.error(error?.message || '开卡失败');
  }
};

const handlePending = async () => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请至少选择一个卡种');
    return;
  }
  try {
    const deptName =
      allDepartments.value.find(
        (d: any) => String(d.id) === String(props.departmentId),
      )?.name || '';
    const pendingPayload = {
      customer_id: props.customerId || null,
      customer_name: props.customer?.real_name || props.customer?.name || null,
      order_type: 'open-card',
      cashier_data: {
        cards: selectedCards.value,
        discount: discount.value,
        paymentMethod: paymentMethod.value,
        paidAmount: paidAmount.value || 0,
        voucherNo: voucherNo.value,
        department: deptName,
        departmentId: props.departmentId,
        remark: remark.value,
        servicePersonPerformance: servicePersonPerformance.value,
        managerPerformance: managerPerformance.value,
        departmentPerformance: departmentPerformance.value,
        itemPerformances: itemPerformances.value,
        personCounts: personCounts.value,
      },
    };
    await CashierOrderService.savePendingOrder(pendingPayload);
    ElMessage.success('挂单成功');
    emit('order-pending');
  } catch (error: any) {
    ElMessage.error(error?.message || '挂单失败');
  }
};

const handleCancel = () => {
  handleReset();
};

const handleReset = () => {
  selectedCards.value = [];
  discount.value = 100;
  paidAmount.value = 0;
  paymentMethod.value = 'cash';
  voucherNo.value = '';
  remark.value = '';
  servicePersonPerformance.value = [];
  managerPerformance.value = [];
  departmentPerformance.value = [];
  itemPerformances.value = [];
  personCounts.value = [];
};

// ===== 生命周期 =====
onMounted(() => {
  loadData();
});

// 监听欠款变化，实时更新业绩分成数据（参考 mydream watch(debtAmount) line 5941）
watch(debtAmount, () => {
  updatePerformanceData();
});
</script>

<template>
  <div v-loading="dataLoading" class="open-card-panel">
    <ElRow :gutter="12">
      <!-- 左侧:已选卡种 + 业绩 -->
      <ElCol :span="17">
        <!-- 已选卡种 -->
        <ElCard class="selection-card">
          <template #header>
            <div class="card-header">
              <span class="card-title"><Layers style="width: 16px; height: 16px" /> 已选卡种</span>
              <div class="header-actions">
                <ElButton v-if="selectedCards.length >= 2" size="small" @click="openBatchEmployeeSelector('servicePerson')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量服务人
                </ElButton>
                <ElButton v-if="selectedCards.length >= 2" size="small" @click="openBatchEmployeeSelector('manager')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量管理人
                </ElButton>
                <ElButton size="small" @click="openFreeCardDialog">
                  <Sparkles style="width: 14px; height: 14px; margin-right: 4px" />
                  自由组卡
                </ElButton>
                <ElButton type="primary" size="small" @click="openCardSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  选择卡种
                </ElButton>
              </div>
            </div>
          </template>

          <ElEmpty
            v-if="selectedCards.length === 0"
            description="请选择卡种或自由组卡"
            :image-size="60"
          />

          <div v-else class="selected-cards-list">
            <div
              v-for="(card, index) in selectedCards"
              :key="card.uid"
              class="selected-card-item"
              :class="{ 'is-free': card.is_free_card }"
            >
              <!-- 卡片头部：图标 + 名称 + 类型标签 + 删除按钮 -->
              <div class="selected-card-header">
                <div class="selected-card-title">
                  <div class="card-type-icon" :style="{ backgroundColor: getCardTypeColor(card.card_type) + '20', color: getCardTypeColor(card.card_type) }">
                    <component :is="getCardTypeIcon(card.card_type)" style="width: 18px; height: 18px" />
                  </div>
                  <span class="card-name-text">{{ card.card_name }}</span>
                  <ElTag :type="getCardTypeTag(card.card_type)" size="small" effect="light">
                    {{ getCardTypeLabel(card.card_type) }}
                  </ElTag>
                  <ElTag v-if="card.is_free_card" type="danger" size="small" effect="dark">
                    <Sparkles style="width: 10px; height: 10px; margin-right: 2px" />
                    自由组卡
                  </ElTag>
                </div>
                <ElButton type="danger" size="small" link @click="removeCard(index)">
                  <Trash2 style="width: 16px; height: 16px" />
                </ElButton>
              </div>

              <!-- 卡片内容：包含项摘要 -->
              <div v-if="card.items && card.items.length > 0" class="selected-card-items">
                <template v-if="card.card_type === 1">
                  <span class="item-summary-tag" v-if="card.bonus_rule">
                    <Gift style="width: 11px; height: 11px" /> 赠送规则已配置
                  </span>
                  <span v-else class="item-summary-tag muted">无赠送规则</span>
                </template>
                <template v-else-if="card.card_type === 2">
                  <span class="item-summary-tag" v-for="(it, i) in card.items.filter((x: any) => x.item_type === 1)" :key="i">
                    {{ it.service?.name || getServiceName(it.service_id) }} ×{{ it.times }}
                  </span>
                </template>
                <template v-else-if="card.card_type === 3">
                  <span class="item-summary-tag" v-for="(it, i) in card.items.filter((x: any) => x.item_type === 1)" :key="`s${i}`">
                    {{ it.service?.name || getServiceName(it.service_id) }} ×{{ it.times }}
                  </span>
                  <span class="item-summary-tag" v-for="(it, i) in card.items.filter((x: any) => x.item_type === 2)" :key="`p${i}`">
                    {{ it.product?.name || getProductName(it.product_id) }} ×{{ it.qty }}
                  </span>
                  <span class="item-summary-tag" v-for="(it, i) in card.items.filter((x: any) => x.item_type === 3)" :key="`b${i}`">
                    储值 ¥{{ Number(it.balance_amount || 0).toFixed(0) }}
                  </span>
                </template>
                <template v-else-if="card.card_type === 4">
                  <span class="item-summary-tag" v-for="(it, i) in card.items.filter((x: any) => x.item_type === 4)" :key="i">
                    {{ getDeptName(it.dept_id) }} {{ it.limit_times > 0 ? `(限${it.limit_times}次)` : '(不限)' }}
                  </span>
                </template>
              </div>

              <!-- 卡片底部：金额 + 员工选择 -->
              <div class="selected-card-footer">
                <div class="footer-fields">
                  <div class="field-item">
                    <span class="field-label">原价</span>
                    <span class="field-value muted">¥{{ Number(card.original_price || 0).toFixed(2) }}</span>
                  </div>
                  <div class="field-item">
                    <span class="field-label">售价</span>
                    <ElInputNumber
                      v-model="card.sale_price"
                      :min="0"
                      :precision="2"
                      :step="1"
                      :controls="false"
                      size="small"
                      class="field-input"
                      :disabled="!card.is_modifiable"
                      @focus="selectAllOnFocus"
                    />
                  </div>
                  <div class="field-item" v-if="card.card_type === 1">
                    <span class="field-label">赠送</span>
                    <ElInputNumber
                      v-model="card.gift_amount"
                      :min="0"
                      :precision="2"
                      :step="1"
                      :controls="false"
                      size="small"
                      class="field-input"
                      :disabled="card.is_gift_forbidden"
                      @focus="selectAllOnFocus"
                    />
                  </div>
                  <div class="field-item">
                    <span class="field-label">有效期</span>
                    <span class="field-value">{{ card.valid_days }}天</span>
                  </div>
                  <div class="field-item">
                    <span class="field-label">应收</span>
                    <span class="field-value amount-warning">¥{{ Number(card.sale_price || 0).toFixed(2) }}</span>
                  </div>
                </div>
                <div class="footer-actions">
                  <ElButton
                    size="small"
                    link
                    :type="card.employee_ids.length > 0 ? 'primary' : 'info'"
                    @click="openEmployeeSelector(card, 'servicePerson')"
                  >
                    <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                    {{ getEmployeeNames(card.employee_ids, '选择服务人') }}
                  </ElButton>
                  <ElButton
                    size="small"
                    link
                    :type="card.manager_ids.length > 0 ? 'primary' : 'info'"
                    @click="openEmployeeSelector(card, 'manager')"
                  >
                    <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                    {{ getEmployeeNames(card.manager_ids, '选择管理人') }}
                  </ElButton>
                </div>
              </div>
            </div>
          </div>
        </ElCard>

        <!-- 业绩分成 -->
        <ElCard class="performance-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><PieChart style="width: 16px; height: 16px" /> 业绩分成</span>
              <div class="header-actions">
                <ElButton size="small" @click="openPersonCountDialog">
                  <UserRound style="width: 14px; height: 14px; margin-right: 4px" />
                  人次设置
                </ElButton>
                <ElButton type="primary" size="small" @click="openAllocationDialog">
                  业绩分配
                </ElButton>
              </div>
            </div>
          </template>
          <ElEmpty
            v-if="performanceData.length === 0"
            description="选择服务人/管理人后将自动计算业绩"
            :image-size="50"
          />
          <ElTable
            v-else
            :data="performanceData"
            size="small"
          >
            <ElTableColumn label="姓名" min-width="60">
              <template #default="{ row }">
                <span class="performance-name">{{ row.employeeName || row.departmentName }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="类别" min-width="60">
              <template #default="{ row }">
                <ElTag
                  :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
                  size="small"
                >
                  {{ row.typeName || (row.type === 'manager' ? '管理人' : row.type === 'department' ? '部门' : '服务人') }}
                </ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn label="业绩比例" min-width="75">
              <template #default="{ row }">
                <span>{{ row._original?.ratio ?? row.ratio ?? 0 }}%</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="销售业绩" min-width="80">
              <template #default="{ row }">
                <span>¥{{ Number(row._original?.salesPerformance ?? row.salesPerformance ?? 0).toFixed(2) }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="入账业绩" min-width="85">
              <template #default="{ row }">
                <span>¥{{ Number(row._original?.commissionablePerformance ?? row.commissionablePerformance ?? 0).toFixed(2) }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="人次" min-width="60">
              <template #default="{ row }">
                <span>{{ row._original?.personCount ?? row.personCount ?? 0 }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="业绩工资" min-width="80">
              <template #default="{ row }">
                <span v-if="row.type !== 'department'">¥{{ Number(row._original?.performanceWage ?? row.performanceWage ?? 0).toFixed(2) }}</span>
                <span v-else class="text-gray">-</span>
              </template>
            </ElTableColumn>
          </ElTable>
        </ElCard>
      </ElCol>

      <!-- 右侧:结算信息 -->
      <ElCol :span="7">
        <ElCard class="settlement-card">
          <template #header>
            <span class="card-title"><Wallet style="width: 16px; height: 16px" /> 结算信息</span>
          </template>

          <!-- 付款方式 -->
          <div class="payment-section">
            <div class="section-label">付款方式</div>
            <ElRadioGroup v-model="paymentMethod" size="small">
              <ElRadioButton value="cash">
                <Coins class="payment-icon" />
                <span class="payment-text">现金</span>
              </ElRadioButton>
              <ElRadioButton value="wechat">
                <MessageSquare class="payment-icon" />
                <span class="payment-text">微信</span>
              </ElRadioButton>
              <ElRadioButton value="alipay">
                <ScanLine class="payment-icon" />
                <span class="payment-text">支付宝</span>
              </ElRadioButton>
              <ElRadioButton value="bank">
                <CreditCard class="payment-icon" />
                <span class="payment-text">银行卡</span>
              </ElRadioButton>
              <ElRadioButton value="combined">
                <LayoutGrid class="payment-icon" />
                <span class="payment-text">组合支付</span>
              </ElRadioButton>
              <ElRadioButton value="group_buy">
                <Ticket class="payment-icon" />
                <span class="payment-text">团购</span>
              </ElRadioButton>
            </ElRadioGroup>
          </div>

          <!-- 金额信息 -->
          <div class="amount-section">
            <div class="amount-row">
              <div class="amount-item">
                <span class="amount-label">合计金额</span>
                <span class="amount-value primary">{{ formatMoney(totalAmount) }}</span>
              </div>
              <div class="amount-item">
                <span class="amount-label">付款折扣</span>
                <div class="input-wrapper">
                  <ElInputNumber
                    v-model="discount"
                    :min="1"
                    :max="100"
                    :precision="0"
                    :step="1"
                    :controls="false"
                    size="small"
                    class="uniform-input"
                    @focus="selectAllOnFocus"
                  />
                  <span class="input-suffix">%</span>
                </div>
              </div>
            </div>

            <div class="amount-row">
              <div class="amount-item">
                <span class="amount-label">应收金额</span>
                <span class="amount-value warning">{{ formatMoney(receivableAmount) }}</span>
              </div>
              <div class="amount-item">
                <span class="amount-label">实收金额</span>
                <div class="input-wrapper">
                  <ElInputNumber
                    v-model="paidAmount"
                    :min="0"
                    :precision="2"
                    :step="1"
                    :controls="false"
                    size="small"
                    placeholder="输入金额"
                    class="uniform-input"
                    @focus="selectAllOnFocus"
                  />
                  <ElTooltip content="填入应收金额" placement="top">
                    <ElButton
                      type="primary"
                      size="small"
                      link
                      class="fill-amount-btn"
                      @click="fillReceivableAmount"
                    >
                      <Coins style="width: 14px; height: 14px" />
                    </ElButton>
                  </ElTooltip>
                </div>
              </div>
            </div>

            <div class="amount-row">
              <div class="amount-item">
                <span class="amount-label">欠款金额</span>
                <span class="amount-value danger">{{ formatMoney(debtAmount) }}</span>
              </div>
              <div class="amount-item">
                <span class="amount-label">凭证编号</span>
                <div class="input-wrapper">
                  <ElInput
                    v-model="voucherNo"
                    size="small"
                    placeholder="输入编号"
                    class="uniform-input"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- 备注 -->
          <div class="remark-section">
            <div class="remark-label">订单备注</div>
            <ElInput
              v-model="remark"
              type="textarea"
              :rows="2"
              placeholder="请输入订单备注"
              resize="none"
              class="remark-input"
            />
          </div>

          <!-- 操作按钮 -->
          <div class="action-buttons-compact">
            <ElButton type="primary" size="default" class="btn-confirm" @click="handleSubmit">
              <Check class="btn-icon" />
              开卡结算
            </ElButton>
            <ElButton size="default" class="btn-cancel" @click="handleCancel">
              <X class="btn-icon" />
              取消
            </ElButton>
            <ElButton size="default" class="btn-pending" @click="handlePending">
              <FileCheck class="btn-icon" />
              挂单
            </ElButton>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- 卡种选择对话框 -->
    <ElDialog
      v-model="cardDialogVisible"
      title="选择卡种"
      width="900px"
      :close-on-click-modal="false"
    >
      <div class="card-selector-toolbar">
        <ElRadioGroup v-model="cardTypeFilter" size="default" class="type-tabs">
          <ElRadioButton value="all">全部</ElRadioButton>
          <ElRadioButton :value="1">充值卡</ElRadioButton>
          <ElRadioButton :value="2">疗程卡</ElRadioButton>
          <ElRadioButton :value="3">套餐卡</ElRadioButton>
          <ElRadioButton :value="4">时效卡</ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="cardSearchKeyword"
          placeholder="搜索卡名称/编码"
          size="default"
          clearable
          class="search-input"
        />
        <span class="toolbar-tip">已选 {{ tempSelectedCardIds.length }} 张</span>
      </div>

      <ElEmpty v-if="filteredCardOptions.length === 0" description="没有符合条件的卡种" :image-size="60" />
      <div v-else class="card-selector-grid">
        <ElTooltip
          v-for="card in filteredCardOptions"
          :key="card.id"
          placement="top"
          :show-after="300"
          :disabled="!hasMoreInfo(card)"
        >
          <template #content>
            <div class="card-tooltip-content">
              <div>卡编码：{{ card.card_code || '-' }}</div>
              <div v-if="card.card_type === 1">折扣率：{{ Number(card.discount_rate || 1).toFixed(2) }}</div>
              <div v-if="card.card_type === 1 && Number(card.min_recharge_limit) > 0">最小充值：¥{{ Number(card.min_recharge_limit).toFixed(2) }}</div>
              <div v-if="card.card_type === 1 && card.bonus_rule">赠送门槛：¥{{ Number(card.bonus_rule.threshold || 0).toFixed(2) }} / 赠送金额：¥{{ Number(card.bonus_rule.bonus_amount || 0).toFixed(2) }}</div>
              <div v-if="card.card_type === 4">使用规则：{{ getUseRuleText(card.use_rule_type) }}</div>
              <div v-if="card.card_type === 4 && card.project_bind_type">项目绑定：{{ getBindTypeText(card.project_bind_type) }}</div>
              <div v-if="card.sale_department_ids?.length">限定销售部门：{{ card.sale_department_ids.map((id:any) => getDeptName(id)).join('、') }}</div>
              <div v-if="card.consume_department_ids?.length">限定消费部门：{{ card.consume_department_ids.map((id:any) => getDeptName(id)).join('、') }}</div>
              <div v-if="card.description">说明：{{ card.description }}</div>
            </div>
          </template>
          <div
            class="card-selector-item"
            :class="{
              'is-selected': tempSelectedCardIds.includes(card.id),
              'is-disabled': !!selectedCards.find((c) => c.def_id === card.id),
            }"
            @click="toggleCardSelection(card.id)"
          >
            <div class="selector-item-header">
              <div class="selector-item-icon" :style="{ backgroundColor: getCardTypeColor(card.card_type) + '20', color: getCardTypeColor(card.card_type) }">
                <component :is="getCardTypeIcon(card.card_type)" style="width: 20px; height: 20px" />
              </div>
              <div class="selector-item-info">
                <div class="selector-item-name">{{ card.card_name }}</div>
                <ElTag :type="getCardTypeTag(card.card_type)" size="small" effect="light">
                  {{ getCardTypeLabel(card.card_type) }}
                </ElTag>
              </div>
              <div v-if="tempSelectedCardIds.includes(card.id)" class="selector-check">
                <Check style="width: 16px; height: 16px" />
              </div>
            </div>
            <div class="selector-item-body">
              <div class="selector-item-price">
                <span class="price-label">售价</span>
                <span class="price-value">¥{{ Number(card.sale_price || 0).toFixed(2) }}</span>
              </div>
              <div class="selector-item-meta">
                <span>有效期 {{ card.valid_days || 0 }} 天</span>
              </div>
            </div>
            <!-- 关键字段快速预览 -->
            <div class="selector-item-quick-info">
              <span v-if="Number(card.original_price) > 0 && Number(card.original_price) !== Number(card.sale_price)" class="quick-tag">
                原价 ¥{{ Number(card.original_price).toFixed(0) }}
              </span>
              <span v-if="card.card_type === 1 && Number(card.discount_rate) > 0 && Number(card.discount_rate) < 1" class="quick-tag">
                折扣 {{ (Number(card.discount_rate) * 10).toFixed(1) }}折
              </span>
              <span v-if="card.card_type === 1 && card.bonus_rule && (Number(card.bonus_rule.threshold) > 0 || Number(card.bonus_rule.bonus_amount) > 0)" class="quick-tag">
                <Gift style="width:10px;height:10px" /> 满{{ Number(card.bonus_rule.threshold || 0).toFixed(0) }}赠{{ Number(card.bonus_rule.bonus_amount || 0).toFixed(0) }}
              </span>
            </div>
            <div v-if="card.items && card.items.length > 0" class="selector-item-tags">
              <span v-if="card.card_type === 2" class="tag-mini">
                {{ card.items.filter((i: any) => i.item_type === 1).length }} 个服务
              </span>
              <span v-else-if="card.card_type === 3" class="tag-mini">
                {{ card.items.filter((i: any) => i.item_type === 1).length }} 服务 /
                {{ card.items.filter((i: any) => i.item_type === 2).length }} 产品
              </span>
              <span v-else-if="card.card_type === 4" class="tag-mini">
                {{ card.items.filter((i: any) => i.item_type === 4).length }} 个部门
              </span>
            </div>
            <div v-if="card.description" class="selector-item-desc">
              {{ card.description }}
            </div>
          </div>
        </ElTooltip>
      </div>
      <template #footer>
        <ElButton @click="cardDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmCardSelection">确定添加</ElButton>
      </template>
    </ElDialog>

    <!-- 自由组卡对话框 -->
    <ElDialog
      v-model="freeCardDialogVisible"
      title="自由组卡"
      width="960px"
      :close-on-click-modal="false"
      class="free-card-dialog"
    >
      <ElForm :model="freeCardForm" label-width="110px" label-position="right">
        <!-- 分区 1：基础信息 -->
        <ElDivider content-position="left">基础信息</ElDivider>
        <ElRow :gutter="16">
          <ElCol :span="24">
            <ElFormItem label="卡类型">
              <ElRadioGroup v-model="freeCardForm.card_type" size="default" @change="onFreeCardTypeChange">
                <ElRadioButton :value="1">充值卡</ElRadioButton>
                <ElRadioButton :value="2">疗程卡</ElRadioButton>
                <ElRadioButton :value="3">套餐卡</ElRadioButton>
                <ElRadioButton :value="4">时效卡</ElRadioButton>
              </ElRadioGroup>
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="卡名称">
              <ElInput v-model="freeCardForm.card_name" placeholder="请输入卡名称" size="default" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="卡编码">
              <ElInput v-model="freeCardForm.card_code" placeholder="留空自动生成" size="default" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="售价">
              <ElInputNumber
                v-model="freeCardForm.sale_price"
                :min="0"
                :precision="2"
                :step="100"
                :controls="false"
                size="default"
                class="uniform-input"
                @focus="selectAllOnFocus"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="原价">
              <ElInputNumber
                v-model="freeCardForm.original_price"
                :min="0"
                :precision="2"
                :controls="false"
                size="default"
                class="uniform-input"
                @focus="selectAllOnFocus"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="有效期">
                <div class="input-suffix-wrapper">
                  <ElInputNumber
                    v-model="freeCardForm.valid_days"
                    :min="1"
                    :precision="0"
                    :step="30"
                    :controls="false"
                    size="default"
                    class="uniform-input"
                    @focus="selectAllOnFocus"
                  />
                  <span class="input-suffix">天</span>
                </div>
              </ElFormItem>
          </ElCol>
        </ElRow>

        <!-- 分区 2：充值卡专属 -->
        <template v-if="freeCardForm.card_type === 1">
          <ElDivider content-position="left">充值卡专属配置</ElDivider>
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="折扣率">
                <div class="input-suffix-wrapper">
                  <ElInputNumber
                    v-model="freeCardForm.discount_rate"
                    :min="0"
                    :max="1"
                    :step="0.01"
                    :precision="2"
                    :controls="false"
                    size="default"
                    class="uniform-input"
                  />
                  <span class="input-suffix">%</span>
                </div>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="最小充值限额">
                <ElInputNumber
                  v-model="freeCardForm.min_recharge_limit"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  size="default"
                  class="uniform-input"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="禁止改折扣">
                <ElSwitch
                  v-model="freeCardForm.is_prohibit_discount_modify"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="赠送门槛">
                <ElInputNumber
                  v-model="freeCardForm.bonus_rule.threshold"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  size="default"
                  class="uniform-input"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="赠送金额">
                <ElInputNumber
                  v-model="freeCardForm.bonus_rule.bonus_amount"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  size="default"
                  class="uniform-input"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="赠金">
                <ElInputNumber
                  v-model="freeCardForm.bonus_balance"
                  :min="0"
                  :precision="2"
                  :step="50"
                  :controls="false"
                  size="default"
                  class="uniform-input"
                  @focus="selectAllOnFocus"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
          <div class="free-card-tip">
            <Coins style="width: 14px; height: 14px" />
            充值卡本金 = 售价 ¥{{ Number(freeCardForm.sale_price || 0).toFixed(2) }}，赠金另行填写
          </div>
        </template>

        <!-- 分区 3：时效卡专属 -->
        <template v-if="freeCardForm.card_type === 4">
          <ElDivider content-position="left">时效卡专属配置</ElDivider>
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="使用规则">
                <ElRadioGroup v-model="freeCardForm.use_rule_type" size="default">
                  <ElRadioButton :value="1">不限次</ElRadioButton>
                  <ElRadioButton :value="2">限次</ElRadioButton>
                  <ElRadioButton :value="3">间隔</ElRadioButton>
                </ElRadioGroup>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="项目绑定">
                <ElRadioGroup v-model="freeCardForm.project_bind_type" size="default">
                  <ElRadioButton :value="1">单选</ElRadioButton>
                  <ElRadioButton :value="2">多选</ElRadioButton>
                  <ElRadioButton :value="3">不绑定</ElRadioButton>
                </ElRadioGroup>
              </ElFormItem>
            </ElCol>
            <ElCol v-if="freeCardForm.use_rule_type === 2" :span="12">
              <ElFormItem label="最大使用次数">
                <ElInputNumber
                  v-model="freeCardForm.max_use_count"
                  :min="0"
                  :controls="false"
                  size="default"
                  class="uniform-input"
                />
              </ElFormItem>
            </ElCol>
            <ElCol v-if="freeCardForm.use_rule_type === 3" :span="12">
              <ElFormItem label="使用间隔">
                <div class="input-suffix-wrapper">
                  <ElInputNumber
                    v-model="freeCardForm.use_interval"
                    :min="0"
                    :controls="false"
                    size="default"
                    class="uniform-input"
                  />
                  <span class="input-suffix">小时</span>
                </div>
              </ElFormItem>
            </ElCol>
          </ElRow>
        </template>

        <!-- 分区 4：内容项（疗程卡/套餐卡） -->
        <template v-if="freeCardForm.card_type === 2 || freeCardForm.card_type === 3">
          <ElDivider content-position="left">卡内容项</ElDivider>
          <ElFormItem label="内容项">
            <CardItemsEditor v-model="freeCardForm.items" :card-type="freeCardForm.card_type" />
          </ElFormItem>
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="禁止添加新项">
                <ElSwitch
                  v-model="freeCardForm.is_add_new_item_forbidden"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="可修改内容">
                <ElSwitch
                  v-model="freeCardForm.is_modifiable"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
        </template>

        <!-- 分区 4b：时效卡部门权限 -->
        <template v-if="freeCardForm.card_type === 4">
          <ElDivider content-position="left">部门权限</ElDivider>
          <div class="free-card-section">
            <div class="section-header">
              <span class="section-title">部门权限项</span>
              <ElButton type="primary" size="default" link @click="addDeptToFreeCard">
                <Plus style="width: 12px; height: 12px" />
                添加部门
              </ElButton>
            </div>
            <ElEmpty v-if="freeCardForm.items.filter((i: any) => i.item_type === 4).length === 0" description="请添加部门" :image-size="40" />
            <div v-else class="free-item-list">
              <template v-for="(it, i) in freeCardForm.items" :key="`d${i}`">
                <div v-if="it.item_type === 4" class="free-item-row">
                  <ElSelect v-model="it.dept_id" placeholder="选择部门" size="default" style="width: 200px">
                    <ElOption v-for="d in allDepartments" :key="d.id" :label="d.name" :value="d.id" />
                  </ElSelect>
                  <div class="free-item-controls">
                    <span class="control-label">限次(0=不限)</span>
                    <ElInputNumber v-model="it.limit_times" :min="0" :precision="0" :controls="false" size="default" style="width: 100px" />
                    <ElButton type="danger" size="default" link @click="removeFreeCardItem(i)">
                      <Trash2 style="width: 14px; height: 14px" />
                    </ElButton>
                  </div>
                </div>
              </template>
            </div>
          </div>
        </template>

        <!-- 分区 5：其他配置 -->
        <ElDivider content-position="left">其他配置</ElDivider>
        <ElRow :gutter="16">
          <ElCol :span="12">
            <ElFormItem label="限定销售部门">
              <DeptMultiSelect v-model="freeCardForm.sale_department_ids" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="限定消费部门">
              <DeptMultiSelect v-model="freeCardForm.consume_department_ids" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="限定销售门店">
              <StoreMultiSelect v-model="freeCardForm.sale_store_ids" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="限定消费门店">
              <StoreMultiSelect v-model="freeCardForm.consume_store_ids" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="自动激活">
                <ElSwitch
                  v-model="freeCardForm.auto_activate"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="允许转赠">
                <ElSwitch
                  v-model="freeCardForm.allow_transfer"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="限购1次">
                <ElSwitch
                  v-model="freeCardForm.is_limit_once"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="过期作废">
                <ElSwitch
                  v-model="freeCardForm.is_expire_invalid"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="禁止赠送">
                <ElSwitch
                  v-model="freeCardForm.is_gift_forbidden"
                  :active-value="1"
                  :inactive-value="0"
                  inline-prompt
                  active-text="是"
                  inactive-text="否"
                />
              </ElFormItem>
          </ElCol>
          <ElCol :span="24">
            <ElFormItem label="卡种说明">
              <ElInput v-model="freeCardForm.description" type="textarea" :rows="2" size="default" />
            </ElFormItem>
          </ElCol>
        </ElRow>

        <!-- 分区 6：沉淀选项 -->
        <ElFormItem style="margin-top: 16px">
          <ElCheckbox v-model="freeCardForm.save_as_definition" class="nowrap-checkbox">
            <Sparkles style="width: 12px; height: 12px; margin-right: 4px" />
            沉淀为卡种定义模板（保存后可在"选择卡种"中使用）
          </ElCheckbox>
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="freeCardDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmFreeCard">确认组卡</ElButton>
      </template>
    </ElDialog>

    <!-- 员工选择对话框（公共组件） -->
    <EmployeeSelectorDialog
      v-model:visible="employeeDialogVisible"
      :title="currentSelectorType === 'manager' ? '选择管理人' : '选择服务人'"
      :employees="allEmployees"
      :departments="allDepartments"
      :selected-ids="tempSelectedEmployees"
      @confirm="onEmployeeConfirm"
    />

    <!-- 业绩分配对话框（每卡每人明细，合并单元格） -->
    <ElDialog
      v-model="allocationDialogVisible"
      title="业绩分配详情"
      width="1000px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <ElTable
        :data="allocationData"
        border
        size="small"
        max-height="500"
        :span-method="allocationSpanMethod"
      >
        <ElTableColumn label="卡种" min-width="120" prop="cardName" />
        <ElTableColumn label="姓名" min-width="80">
          <template #default="{ row }">{{ row.employeeName || row.departmentName }}</template>
        </ElTableColumn>
        <ElTableColumn label="类别" width="80">
          <template #default="{ row }">
            <ElTag size="small" :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'">
              {{ row.type === 'manager' ? '管理人' : row.type === 'department' ? '部门' : '服务人' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩比例%" width="100">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.ratio"
              :min="0"
              :max="100"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 80px"
              @change="onRatioChange(row)"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="销售业绩" width="120">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.salesPerformance"
              :min="0"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 100px"
              @focus="selectAllOnFocus"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="入账业绩" width="120">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.commissionablePerformance"
              :min="0"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 100px"
              @focus="selectAllOnFocus"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩工资" width="120">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.performanceWage"
              :min="0"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 100px"
              @focus="selectAllOnFocus"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="人次" width="80" align="right">
          <template #default="{ row }">{{ row.personCount || 0 }}</template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="allocationDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="saveAllocation">保存</ElButton>
      </template>
    </ElDialog>

    <!-- 人次设置对话框 -->
    <ElDialog
      v-model="personCountDialogVisible"
      title="人次设置"
      width="600px"
      destroy-on-close
    >
      <ElTable :data="personCountData" size="small" border>
        <ElTableColumn label="姓名" min-width="120">
          <template #default="{ row }">{{ row.name }}</template>
        </ElTableColumn>
        <ElTableColumn label="类别" min-width="100">
          <template #default="{ row }">
            <ElTag
              size="small"
              :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
            >
              {{ row.type === 'servicePerson' ? '服务人' : row.type === 'department' ? '部门' : '管理人' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="人次" min-width="140">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.personCount"
              :min="0"
              :step="0.5"
              :precision="1"
              size="small"
              style="width: 100%"
              @focus="selectAllOnFocus"
            />
          </template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="personCountDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="savePersonCountSettings">确定</ElButton>
      </template>
    </ElDialog>

  </div>
</template>

<style scoped>
.open-card-panel {
  padding: 4px 0;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.selection-card,
.performance-card {
  margin-bottom: 12px;
}

.card-name-cell {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.card-name-text {
  font-weight: 500;
}

.card-items-summary {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

.amount-warning {
  color: var(--el-color-warning);
  font-weight: 600;
}

/* 结算卡片 */
.settlement-card .payment-section {
  margin-top: 12px;
  margin-bottom: 12px;
}

.section-label,
.remark-label {
  font-size: 13px;
  font-weight: 500;
  color: var(--el-text-color-regular);
  margin-bottom: 6px;
}

.settlement-card .payment-section :deep(.el-radio-group) {
  display: flex;
  width: 100%;
  gap: 4px;
}

.settlement-card .payment-section :deep(.el-radio-button) {
  flex: 1;
}

.settlement-card .payment-section :deep(.el-radio-button__inner) {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 6px 2px;
  font-size: 12px;
  gap: 2px;
  width: 100%;
  height: 100%;
}

.settlement-card .payment-icon {
  width: 14px;
  height: 14px;
  vertical-align: initial;
  margin-right: 0;
}

.settlement-card .payment-text {
  font-size: 11px;
  vertical-align: initial;
}

.amount-section {
  background: var(--el-fill-color-light);
  border-radius: 8px;
  padding: 12px;
  margin-bottom: 12px;
  border: 1px solid var(--el-border-color-lighter);
}

.amount-row {
  display: flex;
  justify-content: flex-start;
  align-items: center;
  gap: 24px;
  margin-bottom: 10px;
}

.amount-row:last-child {
  margin-bottom: 0;
}

.amount-item {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 calc(50% - 12px);
}

.amount-item:first-child,
.amount-item:last-child {
  min-width: auto;
  justify-content: flex-start;
}

.amount-label {
  font-size: 13px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

.amount-value {
  font-size: 16px;
  font-weight: 600;
  font-family: 'DIN Alternate', 'Arial', sans-serif;
}

.amount-value.primary {
  color: var(--el-color-primary);
}

.amount-value.warning {
  color: var(--el-color-warning);
}

.amount-value.danger {
  color: var(--el-color-danger);
}

.input-wrapper {
  display: flex;
  align-items: center;
  gap: 2px;
}

.uniform-input {
  width: 130px !important;
}

:deep(.uniform-input .el-input__wrapper) {
  padding: 0 8px;
}

.uniform-input :deep(.el-input__inner) {
  text-align: center;
  font-weight: 600;
  font-size: 14px;
  height: 32px;
}

.input-suffix {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.fill-amount-btn {
  padding: 0 4px;
}

.remark-section {
  margin-bottom: 12px;
}

.remark-input {
  width: 100%;
}

.action-buttons-compact {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.action-buttons-compact .el-button {
  flex: 1;
  min-width: 80px;
}

.btn-icon {
  width: 14px;
  height: 14px;
  margin-right: 4px;
  vertical-align: middle;
}

.card-selector-toolbar {
  display: flex;
  gap: 12px;
  align-items: center;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.type-tabs :deep(.el-radio-button__inner) {
  padding: 8px 16px;
}

.search-input {
  width: 280px;
}

.toolbar-tip {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-left: auto;
}

.selector-item-quick-info {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 6px;
}

.quick-tag {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  padding: 1px 6px;
  font-size: 11px;
  color: #fff;
  background: linear-gradient(90deg, #f56c6c, #e6a23c);
  border-radius: 8px;
}

.card-tooltip-content {
  line-height: 1.8;
  font-size: 12px;
}

.header-actions {
  display: flex;
  gap: 8px;
}

/* ===== 已选卡种卡片列表 ===== */
.selected-cards-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.selected-card-item {
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  padding: 10px 12px;
  background: var(--el-bg-color);
  transition: all 0.2s ease;
}

.selected-card-item:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.selected-card-item.is-free {
  border: 1px dashed var(--el-color-danger-light-5);
  background: var(--el-color-danger-light-9);
}

.selected-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.selected-card-title {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.card-type-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  flex-shrink: 0;
}

.card-name-text {
  font-weight: 600;
  font-size: 14px;
}

.selected-card-items {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 8px;
  padding: 6px 0;
  border-top: 1px dashed var(--el-border-color-lighter);
  border-bottom: 1px dashed var(--el-border-color-lighter);
}

.item-summary-tag {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  padding: 2px 8px;
  background: var(--el-fill-color-light);
  border-radius: 4px;
  font-size: 12px;
  color: var(--el-text-color-regular);
}

.item-summary-tag.muted {
  color: var(--el-text-color-placeholder);
}

.selected-card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.footer-fields {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.field-item {
  display: flex;
  align-items: center;
  gap: 4px;
}

.field-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

.field-value {
  font-size: 13px;
  font-weight: 500;
}

.field-value.muted {
  color: var(--el-text-color-secondary);
  font-weight: 400;
}

.field-input {
  width: 90px !important;
}

:deep(.field-input .el-input__wrapper) {
  padding: 0 8px;
}

.footer-actions {
  display: flex;
  gap: 4px;
}

/* ===== 卡种选择器网格 ===== */
.card-selector-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  max-height: 460px;
  overflow-y: auto;
  padding: 2px;
}

.card-selector-item {
  border: 1px solid var(--el-border-color);
  border-radius: 8px;
  padding: 12px;
  cursor: pointer;
  transition: all 0.2s ease;
  background: var(--el-bg-color);
  position: relative;
}

.card-selector-item:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  transform: translateY(-1px);
}

.card-selector-item.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.card-selector-item.is-disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.card-selector-item.is-disabled:hover {
  border-color: var(--el-border-color);
  box-shadow: none;
  transform: none;
}

.selector-item-header {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 8px;
}

.selector-item-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 8px;
  flex-shrink: 0;
}

.selector-item-info {
  flex: 1;
  min-width: 0;
}

.selector-item-name {
  font-weight: 600;
  font-size: 14px;
  margin-bottom: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.selector-check {
  position: absolute;
  top: 8px;
  right: 8px;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
}

.selector-item-body {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}

.selector-item-price {
  display: flex;
  align-items: baseline;
  gap: 4px;
}

.price-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.price-value {
  font-size: 18px;
  font-weight: 700;
  color: var(--el-color-danger);
}

.selector-item-meta {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.selector-item-tags {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.tag-mini {
  display: inline-block;
  padding: 1px 6px;
  background: var(--el-fill-color);
  border-radius: 3px;
  font-size: 11px;
  color: var(--el-text-color-secondary);
}

.selector-item-desc {
  margin-top: 6px;
  font-size: 12px;
  color: var(--el-text-color-placeholder);
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

/* ===== 自由组卡对话框 ===== */
.free-card-dialog .el-form-item {
  margin-bottom: 20px;
}

.free-card-dialog .el-form-item:last-child {
  margin-bottom: 0;
}

.free-card-dialog .el-row {
  margin-bottom: 4px;
}

.free-card-dialog .el-input,
.free-card-dialog .el-input-number,
.free-card-dialog .el-select,
.free-card-dialog .dept-multi-select,
.free-card-dialog .store-multi-select {
  width: 100% !important;
}

.free-card-dialog .uniform-input {
  width: 100% !important;
}

.free-card-dialog .uniform-input :deep(.el-input__inner) {
  height: 32px;
}

.free-card-dialog .nowrap-checkbox :deep(.el-checkbox__label) {
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
}

.input-suffix-wrapper {
  position: relative;
  width: 100%;
}

.input-suffix-wrapper .el-input-number {
  width: 100%;
}

.input-suffix-wrapper .el-input-number :deep(.el-input__inner) {
  padding-right: 28px;
}

.input-suffix-wrapper .input-suffix {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 12px;
  color: var(--el-text-color-secondary);
  pointer-events: none;
}

.free-card-tip {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  background: var(--el-color-warning-light-9);
  border-radius: 6px;
  font-size: 12px;
  color: var(--el-color-warning-dark-2);
  margin-bottom: 12px;
}

.free-card-section {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  padding: 10px 12px;
  margin-bottom: 12px;
  background: var(--el-fill-color-blank);
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.section-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.free-item-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.free-item-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 6px 8px;
  background: var(--el-fill-color-light);
  border-radius: 4px;
}

.free-item-name {
  font-size: 13px;
  font-weight: 500;
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.free-item-controls {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.control-label {
  font-size: 11px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

/* ===== 服务/产品选择器列表 ===== */
.picker-list {
  max-height: 400px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.picker-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.picker-item:hover {
  border-color: var(--el-color-primary-light-5);
  background: var(--el-color-primary-light-9);
}

.picker-item-info {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
  min-width: 0;
}

.picker-item-name {
  font-size: 13px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.picker-item-price {
  font-size: 13px;
  color: var(--el-color-danger);
  font-weight: 600;
  flex-shrink: 0;
}

/* 业绩分成设置弹窗：表单行间距 */
.performance-form-row {
  padding: 4px 0;
  border-bottom: 1px dashed var(--el-border-color-lighter);
}
.performance-form-row:last-child {
  border-bottom: none;
}

/* 业绩分成卡片 header 按钮组间距 */
.performance-card .header-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* 业绩分成表格紧凑样式（参考 cash-payment-panel.vue） */
:deep(.performance-card .el-table) {
  font-size: 13px;
}

:deep(.performance-card .el-table .el-table__cell) {
  padding: 3px 0 !important;
}

:deep(.performance-card .el-table .el-table__row) {
  height: 34px !important;
}

:deep(.performance-card .el-table .el-table__header th) {
  padding: 5px 0 !important;
}

.performance-name {
  font-size: 13px;
  color: var(--el-text-color-primary);
}

.text-gray {
  color: var(--el-text-color-secondary);
}

</style>
