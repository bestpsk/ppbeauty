<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
  ElAlert,
  ElButton,
  ElCard,
  ElCol,
  ElDialog,
  ElEmpty,
  ElIcon,
  ElInput,
  ElInputNumber,
  ElMessage,
  ElRadioButton,
  ElRadioGroup,
  ElRow,
  ElTable,
  ElTableColumn,
  ElTag,
  ElTooltip,
} from 'element-plus';

import {
  Check,
  Coins,
  CreditCard,
  FileCheck,
  Gift,
  MessageSquare,
  PieChart,
  Plus,
  Printer,
  ScanLine,
  ShoppingBag,
  Trash2,
  UserRound,
  Wallet,
} from 'lucide-vue-next';

import { CashierOrderService } from '#/api/cashier/order';
import { StoreService } from '#/api/system/store';
import { requestClient } from '#/api/request';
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

// ===== 数据加载 =====
const allEmployees = ref<any[]>([]);
const allDepartments = ref<any[]>([]);
const customerCards = ref<any[]>([]);
const cardLoading = ref(false);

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

const loadBaseData = async () => {
  try {
    const [empRes, deptRes] = await Promise.all([
      requestClient.get('/hr/employee', { params: { page: 1, limit: 999 } }),
      requestClient.get('/hr/dept'),
    ]);
    allEmployees.value = extractList(empRes);
    allDepartments.value = extractList(deptRes);
  } catch (e) {
    console.error('加载员工/部门数据失败', e);
  }
};

// ===== 已选充值卡（多卡支持） =====
const selectedCards = ref<any[]>([]);

// ===== 对话框状态 =====
const cardSelectorVisible = ref(false);
const employeeSelectorVisible = ref(false);
const allocationDialogVisible = ref(false);
const personCountDialogVisible = ref(false);
const printVisible = ref(false);

// 充值卡选择弹窗
const cardSearchKeyword = ref('');
const tempSelectedCardIds = ref<string[]>([]);

// 员工选择
const currentCardTarget = ref<any>(null);
const currentSelectorType = ref<'manager' | 'servicePerson'>('servicePerson');
const employeeDialogTitle = ref('选择员工');
const tempSelectedEmployees = ref<string[]>([]);
// 员工选择弹窗模式：recharge=充值模式, swipe=划卡模式
const employeeDialogMode = ref<'recharge' | 'swipe'>('recharge');

// 业绩分成
const servicePersonPerformance = ref<any[]>([]);
const managerPerformance = ref<any[]>([]);
const departmentPerformance = ref<any[]>([]);
const allocationData = ref<any[]>([]);
const personCountData = ref<any[]>([]);

// ===== 结算信息 =====
const paymentMethod = ref<string>('cash');
const paidAmount = ref<number>(0);
const remark = ref<string>('');
const submitting = ref(false);
const lastCreatedOrder = ref<any>(null);
const printData = ref<any>({});

// ===== 计算属性 =====
const isEditMode = computed(() => props.mode === 'edit' && !!props.orderId);

// 单卡自动赠金计算（根据卡的 bonus_rule）
const calcAutoBonus = (card: any): number => {
  if (!card || Number(card.recharge_amount) <= 0) return 0;
  const definition = card.definition;
  if (!definition || !definition.bonus_rule) return 0;
  let bonusRule: any = definition.bonus_rule;
  if (typeof bonusRule === 'string') {
    try {
      bonusRule = JSON.parse(bonusRule);
    } catch {
      return 0;
    }
  }
  if (!bonusRule) return 0;
  const threshold = Number(bonusRule.threshold || 0);
  const bonus = Number(bonusRule.bonus_amount || 0);
  if (threshold > 0 && Number(card.recharge_amount) >= threshold && bonus > 0) {
    return bonus;
  }
  return 0;
};

// 每张卡的实际赠金（手动覆盖或自动计算）
const getCardEffectiveBonus = (card: any): number => {
  if (!card) return 0;
  return card.custom_bonus ? Number(card.bonus_amount || 0) : calcAutoBonus(card);
};

// 合计金额（所有卡充值金额之和）
const totalAmount = computed(() =>
  selectedCards.value.reduce(
    (sum, c: any) => sum + Number(c.recharge_amount || 0),
    0,
  ),
);

// 赠送总额（所有卡赠金之和）
const totalBonus = computed(() =>
  selectedCards.value.reduce(
    (sum, c: any) => sum + getCardEffectiveBonus(c),
    0,
  ),
);

// 欠款金额
const debtAmount = computed(() => {
  const debt = totalAmount.value - Number(paidAmount.value || 0);
  return debt > 0 ? Math.round(debt * 100) / 100 : 0;
});

// 业绩分成聚合数据
const performanceData = computed(() => [
  ...servicePersonPerformance.value,
  ...managerPerformance.value,
  ...departmentPerformance.value,
]);

// 过滤后的顾客充值卡列表（用于选择弹窗）
const filteredCustomerCards = computed(() => {
  if (!cardSearchKeyword.value) return customerCards.value;
  const kw = cardSearchKeyword.value.toLowerCase();
  return customerCards.value.filter(
    (c: any) =>
      (c.card_no || '').toLowerCase().includes(kw) ||
      (c.definition?.card_name || '').toLowerCase().includes(kw),
  );
});

// ===== 工具函数 =====
const formatPrice = (price: number | string): string => {
  const num = typeof price === 'string' ? Number.parseFloat(price) : price;
  if (Number.isNaN(num)) return '0.00';
  return num.toFixed(2);
};

const formatMoney = (n: number): string => `¥${Number(n || 0).toFixed(2)}`;

/**
 * 判断卡种是否配置了满赠规则
 */
const hasBonusRule = (rule: any): boolean => {
  if (!rule) return false;
  const threshold = Number(rule.threshold ?? 0);
  const bonusAmount = Number(rule.bonus_amount ?? 0);
  return threshold > 0 && bonusAmount > 0;
};

/**
 * 获取满赠规则阈值
 */
const getBonusThreshold = (rule: any): number | string => {
  if (!rule) return 0;
  return Number(rule.threshold ?? 0);
};

/**
 * 获取满赠规则赠送金额
 */
const getBonusAmount = (rule: any): number | string => {
  if (!rule) return 0;
  return Number(rule.bonus_amount ?? 0);
};

const selectAllOnFocus = (e: any) => {
  e?.target?.select?.();
};

const getEmployeeNames = (ids: any[], emptyLabel = '选择服务人'): string => {
  if (!ids || ids.length === 0) return emptyLabel;
  const names = ids.map((id: any) => {
    const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
    return emp?.real_name || emp?.name || '';
  });
  return names.filter(Boolean).join('、') || emptyLabel;
};

// ===== 加载顾客充值卡 =====
const loadCustomerCards = async () => {
  if (!props.customerId) return;
  cardLoading.value = true;
  try {
    const res = await CashierOrderService.getCustomerRechargeCards(
      props.customerId,
    );
    customerCards.value = res?.data ?? res ?? [];
  } catch (e) {
    console.error('加载顾客充值卡列表失败', e);
    customerCards.value = [];
  } finally {
    cardLoading.value = false;
  }
};

// 加载门店信息
const loadCurrentStoreInfo = async () => {
  const storeId = storeStore.currentStoreId;
  if (!storeId) {
    currentStoreInfo.value = {};
    return;
  }
  try {
    const res = (await StoreService.get(storeId)) as any;
    currentStoreInfo.value = res?.data ?? res ?? {};
  } catch (e) {
    currentStoreInfo.value = {};
  }
};

// ===== 充值卡选择 =====
const initCardData = (card: any) => {
  return {
    uid: `recharge-${card.id}-${Date.now()}`,
    id: card.id,
    card_no: card.card_no || '',
    definition: card.definition || null,
    balance: Number(card.balance || 0),
    bonus_balance: Number(card.bonus_balance || 0),
    recharge_amount: 0,
    bonus_amount: 0,
    custom_bonus: false,
    auto_bonus: 0,
    employee_ids: [] as any[],
    manager_ids: [] as any[],
  };
};

const openCardSelector = () => {
  currentMode.value = 'recharge';
  tempSelectedCardIds.value = selectedCards.value.map((c: any) => String(c.id));
  cardSearchKeyword.value = '';
  cardSelectorVisible.value = true;
};

const isCardSelected = (cardId: any): boolean => {
  return selectedCards.value.some((c: any) => String(c.id) === String(cardId));
};

const toggleCardSelection = (cardId: any) => {
  if (isCardSelected(cardId)) return; // 已选不可重复选择
  const idx = tempSelectedCardIds.value.indexOf(String(cardId));
  if (idx > -1) {
    tempSelectedCardIds.value.splice(idx, 1);
  } else {
    tempSelectedCardIds.value.push(String(cardId));
  }
};

const isTempSelected = (cardId: any): boolean => {
  return tempSelectedCardIds.value.includes(String(cardId));
};

const confirmCardSelection = () => {
  const existingIds = selectedCards.value.map((c: any) => String(c.id));
  const newCards = customerCards.value
    .filter(
      (c: any) =>
        tempSelectedCardIds.value.includes(String(c.id)) &&
        !existingIds.includes(String(c.id)),
    )
    .map((c: any) => initCardData(c));
  selectedCards.value = [...selectedCards.value, ...newCards];
  cardSelectorVisible.value = false;
};

const removeCard = (index: number) => {
  selectedCards.value.splice(index, 1);
  autoCalculatePerformance();
};

// 切换手动赠金
const handleCustomBonusToggle = (card: any) => {
  if (!card.custom_bonus) {
    // 切换到手动模式：初始化为自动计算值
    card.bonus_amount = calcAutoBonus(card);
  }
  card.custom_bonus = !card.custom_bonus;
};

// 充值金额变化时更新自动赠金
const onRechargeAmountChange = (card: any) => {
  card.auto_bonus = calcAutoBonus(card);
  if (!card.custom_bonus) {
    card.bonus_amount = card.auto_bonus;
  }
  // 同步实收金额默认值
  if (paidAmount.value === 0 || paidAmount.value < totalAmount.value) {
    paidAmount.value = totalAmount.value;
  }
};

// ===== 员工选择 =====
const openEmployeeSelector = (
  card: any,
  selectorType: 'manager' | 'servicePerson',
) => {
  currentCardTarget.value = card;
  currentSelectorType.value = selectorType;
  employeeDialogTitle.value =
    selectorType === 'manager' ? '选择管理人' : '选择服务人';
  if (selectorType === 'manager') {
    tempSelectedEmployees.value = [
      ...(card.manager_ids || []).map((id: any) => String(id)),
    ];
  } else {
    tempSelectedEmployees.value = [
      ...(card.employee_ids || []).map((id: any) => String(id)),
    ];
  }
  employeeSelectorVisible.value = true;
};

// 批量选择服务人/管理人
const openBatchEmployeeSelector = (
  selectorType: 'manager' | 'servicePerson',
) => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择充值卡');
    return;
  }
  currentCardTarget.value = null;
  currentSelectorType.value = selectorType;
  employeeDialogMode.value = 'recharge';
  employeeDialogTitle.value =
    selectorType === 'manager' ? '批量选择管理人' : '批量选择服务人';
  const allIds = new Set<string>();
  selectedCards.value.forEach((card: any) => {
    const ids =
      selectorType === 'manager' ? card.manager_ids : card.employee_ids;
    (ids || []).forEach((id: any) => allIds.add(String(id)));
  });
  tempSelectedEmployees.value = Array.from(allIds);
  employeeSelectorVisible.value = true;
};

// 划卡模式：批量选择服务人/管理人
const openSwipeBatchEmployeeSelector = (
  selectorType: 'manager' | 'servicePerson',
) => {
  if (swipePurchasedList.value.length === 0) {
    ElMessage.warning('请先选择购买卡');
    return;
  }
  currentCardTarget.value = null;
  currentSelectorType.value = selectorType;
  employeeDialogMode.value = 'swipe';
  employeeDialogTitle.value =
    selectorType === 'manager' ? '批量选择管理人' : '批量选择服务人';
  const allIds = new Set<string>();
  swipePurchasedList.value.forEach((def: any) => {
    const ids =
      selectorType === 'manager' ? def.manager_ids : def.employee_ids;
    (ids || []).forEach((id: any) => allIds.add(String(id)));
  });
  tempSelectedEmployees.value = Array.from(allIds);
  employeeSelectorVisible.value = true;
};

// 划卡模式：单卡选择服务人/管理人
const openSwipeEmployeeSelector = (
  def: any,
  selectorType: 'manager' | 'servicePerson',
) => {
  currentCardTarget.value = def;
  currentSelectorType.value = selectorType;
  employeeDialogMode.value = 'swipe';
  employeeDialogTitle.value =
    selectorType === 'manager' ? '选择管理人' : '选择服务人';
  if (selectorType === 'manager') {
    tempSelectedEmployees.value = [
      ...(def.manager_ids || []).map((id: any) => String(id)),
    ];
  } else {
    tempSelectedEmployees.value = [
      ...(def.employee_ids || []).map((id: any) => String(id)),
    ];
  }
  employeeSelectorVisible.value = true;
};

const onEmployeeConfirm = (ids: string[]) => {
  // ===== 划卡模式 =====
  if (employeeDialogMode.value === 'swipe') {
    if (currentCardTarget.value === null) {
      // 批量模式：应用到所有购买卡项
      swipePurchasedList.value = swipePurchasedList.value.map((def: any) => {
        const newDef = { ...def };
        if (currentSelectorType.value === 'manager') {
          newDef.manager_ids = [...ids];
        } else {
          newDef.employee_ids = [...ids];
        }
        return newDef;
      });
      employeeSelectorVisible.value = false;
      ElMessage.success(
        `${currentSelectorType.value === 'manager' ? '管理人' : '服务人'}批量设置成功`,
      );
      return;
    }
    // 单卡模式
    const defIndex = swipePurchasedList.value.findIndex(
      (d: any) => String(d.id) === String(currentCardTarget.value.id),
    );
    if (defIndex > -1) {
      const def = { ...swipePurchasedList.value[defIndex] };
      if (currentSelectorType.value === 'manager') {
        def.manager_ids = ids;
      } else {
        def.employee_ids = ids;
      }
      swipePurchasedList.value.splice(defIndex, 1, def);
    }
    employeeSelectorVisible.value = false;
    currentCardTarget.value = null;
    ElMessage.success('员工设置成功');
    return;
  }

  // ===== 充值模式（原有逻辑） =====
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
    employeeSelectorVisible.value = false;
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
  employeeSelectorVisible.value = false;
  currentCardTarget.value = null;
  autoCalculatePerformance();
};

// ===== 业绩分成计算（参考 open-card-panel.vue autoCalculatePerformance） =====
const autoCalculatePerformance = () => {
  const total = totalAmount.value;

  // 收集服务人及其对应卡项的累计金额
  const servicePersonMap = new Map<
    string,
    { name: string; totalAmount: number }
  >();
  selectedCards.value.forEach((card: any) => {
    const cardPrice = Number(card.recharge_amount || 0);
    const servicePersonCount = (card.employee_ids || []).length;
    (card.employee_ids || []).forEach((empId: any) => {
      if (!servicePersonMap.has(String(empId))) {
        const emp = allEmployees.value.find(
          (e: any) => String(e.id) === String(empId),
        );
        servicePersonMap.set(String(empId), {
          name: emp?.real_name || emp?.name || '',
          totalAmount: 0,
        });
      }
      const person = servicePersonMap.get(String(empId))!;
      person.totalAmount +=
        servicePersonCount > 0 ? cardPrice / servicePersonCount : 0;
    });
  });

  // 收集管理人
  const managerMap = new Map<string, { name: string; totalAmount: number }>();
  selectedCards.value.forEach((card: any) => {
    const cardPrice = Number(card.recharge_amount || 0);
    const managerCount = (card.manager_ids || []).length;
    (card.manager_ids || []).forEach((empId: any) => {
      if (!managerMap.has(String(empId))) {
        const emp = allEmployees.value.find(
          (e: any) => String(e.id) === String(empId),
        );
        managerMap.set(String(empId), {
          name: emp?.real_name || emp?.name || '',
          totalAmount: 0,
        });
      }
      const person = managerMap.get(String(empId))!;
      person.totalAmount += managerCount > 0 ? cardPrice / managerCount : 0;
    });
  });

  // 服务人业绩数组
  servicePersonPerformance.value = Array.from(
    servicePersonMap.entries(),
  ).map(([empId, data]) => ({
    employeeId: empId,
    employeeName: data.name,
    ratio:
      total > 0
        ? Math.round((data.totalAmount / total) * 100 * 100) / 100
        : 0,
    salesPerformance: Math.round(data.totalAmount * 100) / 100,
    commissionablePerformance: Math.round(data.totalAmount * 100) / 100,
    performanceWage: 0,
    personCount: 0,
    type: 'servicePerson',
    typeName: '服务人',
  }));

  // 管理人业绩数组
  managerPerformance.value = Array.from(managerMap.entries()).map(
    ([empId, data]) => ({
      employeeId: empId,
      employeeName: data.name,
      ratio:
        total > 0
          ? Math.round((data.totalAmount / total) * 100 * 100) / 100
          : 0,
      salesPerformance: Math.round(data.totalAmount * 100) / 100,
      commissionablePerformance: Math.round(data.totalAmount * 100) / 100,
      performanceWage: 0,
      personCount: 0,
      type: 'manager',
      typeName: '管理人',
    }),
  );

  // 部门业绩
  const oldPersonCountMap = new Map<any, number>();
  departmentPerformance.value.forEach((item: any) => {
    if (item.departmentId) {
      oldPersonCountMap.set(item.departmentId, item.personCount || 0);
    }
  });
  departmentPerformance.value = allDepartments.value.map((d: any) => {
    const isSelected = String(d.id) === String(props.departmentId);
    return {
      departmentId: d.id,
      departmentName: d.name,
      ratio: isSelected ? 100 : 0,
      salesPerformance: isSelected ? total : 0,
      commissionablePerformance: isSelected ? total : 0,
      performanceWage: 0,
      personCount: isSelected ? oldPersonCountMap.get(d.id) || 0 : 0,
      type: 'department',
      typeName: '部门',
    };
  });

  updatePerformanceData();
};

// 欠款联动更新业绩
const updatePerformanceData = () => {
  if (
    servicePersonPerformance.value.length === 0 &&
    managerPerformance.value.length === 0 &&
    departmentPerformance.value.length === 0
  ) {
    return;
  }

  const debtRatio =
    totalAmount.value > 0 ? debtAmount.value / totalAmount.value : 0;

  // 服务人
  servicePersonPerformance.value.forEach((item: any) => {
    let totalSalesPerformance = 0;
    selectedCards.value.forEach((card: any) => {
      if ((card.employee_ids || []).map(String).includes(String(item.employeeId))) {
        const cardPrice = Number(card.recharge_amount || 0);
        const adjustedCardPrice = cardPrice * (1 - debtRatio);
        const count = (card.employee_ids || []).length;
        totalSalesPerformance +=
          Math.round((adjustedCardPrice / count) * 100) / 100;
      }
    });
    item.salesPerformance = totalSalesPerformance;
    item.commissionablePerformance = totalSalesPerformance;
  });

  // 管理人
  managerPerformance.value.forEach((item: any) => {
    let totalSalesPerformance = 0;
    selectedCards.value.forEach((card: any) => {
      if ((card.manager_ids || []).map(String).includes(String(item.employeeId))) {
        const cardPrice = Number(card.recharge_amount || 0);
        const adjustedCardPrice = cardPrice * (1 - debtRatio);
        const count = (card.manager_ids || []).length;
        totalSalesPerformance +=
          Math.round((adjustedCardPrice / count) * 100) / 100;
      }
    });
    item.salesPerformance = totalSalesPerformance;
    item.commissionablePerformance = totalSalesPerformance;
  });

  // 部门
  const paidAmt = paidAmount.value || totalAmount.value || 0;
  departmentPerformance.value.forEach((item: any) => {
    const isSelected =
      String(item.departmentId) === String(props.departmentId);
    item.salesPerformance = isSelected
      ? Math.round(paidAmt * 100) / 100
      : 0;
    item.commissionablePerformance = isSelected
      ? Math.round(paidAmt * 100) / 100
      : 0;
    if (!isSelected) {
      item.personCount = 0;
    }
  });
};

// ===== 业绩分配弹窗 =====
const openAllocationDialog = () => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择充值卡');
    return;
  }
  const data: any[] = [];
  selectedCards.value.forEach((card: any) => {
    const empCount = (card.employee_ids || []).length;
    const mgrCount = (card.manager_ids || []).length;
    const cardName = card.definition?.card_name || '充值卡';
    const cardPrice = Number(card.recharge_amount || 0);

    (card.employee_ids || []).forEach((empId: any) => {
      const emp = allEmployees.value.find(
        (e: any) => String(e.id) === String(empId),
      );
      const count = empCount || 1;
      const perfItem = servicePersonPerformance.value.find(
        (p: any) => String(p.employeeId) === String(empId),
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
      const emp = allEmployees.value.find(
        (e: any) => String(e.id) === String(empId),
      );
      const count = mgrCount || 1;
      const perfItem = managerPerformance.value.find(
        (p: any) => String(p.employeeId) === String(empId),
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

  // 部门
  const paidAmt = paidAmount.value || totalAmount.value || 0;
  allDepartments.value.forEach((dept: any) => {
    const isSelected = String(dept.id) === String(props.departmentId);
    if (isSelected) {
      data.push({
        cardId: 'dept',
        cardName: '部门业绩',
        type: 'department',
        employeeId: dept.id,
        employeeName: dept.name,
        ratio: 100,
        salesPerformance: Math.round(paidAmt * 100) / 100,
        commissionablePerformance: Math.round(paidAmt * 100) / 100,
        performanceWage: 0,
        personCount: 0,
        consumption: 0,
        manualWage: 0,
        projectCount: 0,
      });
    }
  });

  allocationData.value = data;
  allocationDialogVisible.value = true;
};

const saveAllocation = () => {
  // 将分配数据回写到 servicePersonPerformance 和 managerPerformance
  allocationData.value.forEach((item: any) => {
    if (item.type === 'servicePerson') {
      const perf = servicePersonPerformance.value.find(
        (p: any) => String(p.employeeId) === String(item.employeeId),
      );
      if (perf) {
        perf.performanceWage = item.performanceWage;
        perf.personCount = item.personCount;
      }
    } else if (item.type === 'manager') {
      const perf = managerPerformance.value.find(
        (p: any) => String(p.employeeId) === String(item.employeeId),
      );
      if (perf) {
        perf.performanceWage = item.performanceWage;
        perf.personCount = item.personCount;
      }
    }
  });
  allocationDialogVisible.value = false;
  ElMessage.success('业绩分配已保存');
};

// ===== 人次设置弹窗 =====
const openPersonCountDialog = () => {
  if (performanceData.value.length === 0) {
    ElMessage.warning('请先选择服务人/管理人');
    return;
  }
  personCountData.value = performanceData.value.map((item: any) => ({
    ...item,
    personCount: item.personCount || 0,
  }));
  personCountDialogVisible.value = true;
};

const savePersonCount = () => {
  personCountData.value.forEach((item: any) => {
    if (item.type === 'servicePerson') {
      const perf = servicePersonPerformance.value.find(
        (p: any) => String(p.employeeId) === String(item.employeeId),
      );
      if (perf) perf.personCount = item.personCount;
    } else if (item.type === 'manager') {
      const perf = managerPerformance.value.find(
        (p: any) => String(p.employeeId) === String(item.employeeId),
      );
      if (perf) perf.personCount = item.personCount;
    } else if (item.type === 'department') {
      const perf = departmentPerformance.value.find(
        (p: any) => String(p.departmentId) === String(item.departmentId),
      );
      if (perf) perf.personCount = item.personCount;
    }
  });
  personCountDialogVisible.value = false;
  ElMessage.success('人次设置已保存');
};

// ===== 构建订单数据 =====
const buildOrderData = () => {
  const items = selectedCards.value.map((card: any) => {
    const bonusAmount = getCardEffectiveBonus(card);
    return {
      item_type: 'recharge',
      item_id: card.id,
      item_name: card.definition?.card_name || '充值卡充值',
      quantity: 1,
      unit_price: Number(card.recharge_amount || 0),
      total_price: Number(card.recharge_amount || 0),
      extra_data: {
        card_id: card.id,
        card_type: 1,
        recharge_amount: Number(card.recharge_amount || 0),
        bonus_amount: bonusAmount,
      },
    };
  });

  // 构建业绩数据
  const performances = [
    ...servicePersonPerformance.value.map((p: any) => ({
      employee_id: p.employeeId,
      person_type: 'servicePerson',
      ratio: p.ratio,
      sales_performance: p.salesPerformance,
      commissionable_performance: p.commissionablePerformance,
      performance_wage: p.performanceWage || 0,
      person_count: p.personCount || 0,
    })),
    ...managerPerformance.value.map((p: any) => ({
      employee_id: p.employeeId,
      person_type: 'manager',
      ratio: p.ratio,
      sales_performance: p.salesPerformance,
      commissionable_performance: p.commissionablePerformance,
      performance_wage: p.performanceWage || 0,
      person_count: p.personCount || 0,
    })),
    ...departmentPerformance.value
      .filter((d: any) => d.salesPerformance > 0)
      .map((p: any) => ({
        department_id: p.departmentId,
        person_type: 'department',
        ratio: p.ratio,
        sales_performance: p.salesPerformance,
        commissionable_performance: p.commissionablePerformance,
        person_count: p.personCount || 0,
      })),
  ];

  return {
    customer_id: props.customerId,
    department_id: props.departmentId,
    consume_type: 'recharge',
    payment_method: paymentMethod.value,
    total_amount: totalAmount.value,
    paid_amount: paidAmount.value || totalAmount.value,
    discount: 100,
    items,
    performances,
    person_counts: [],
    remark: remark.value,
  };
};

// ===== 提交结算 =====
const handleSubmit = async () => {
  if (!props.customerId) {
    ElMessage.warning('请先创建或选择客户');
    return;
  }
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请选择充值卡');
    return;
  }
  // 校验每张卡的充值金额
  for (let i = 0; i < selectedCards.value.length; i++) {
    const card = selectedCards.value[i];
    if (Number(card.recharge_amount) <= 0) {
      ElMessage.warning(`第 ${i + 1} 张卡充值金额必须大于 0`);
      return;
    }
  }
  if (!props.customerId || !props.departmentId) {
    ElMessage.warning('顾客或部门信息缺失');
    return;
  }

  submitting.value = true;
  try {
    const orderData = buildOrderData();
    if (isEditMode.value) {
      const res = await CashierOrderService.updateRechargeOrder(
        props.orderId!,
        orderData,
      );
      ElMessage.success('订单修改成功');
      emit('order-updated', res);
    } else {
      const res = await CashierOrderService.createRechargeOrder(orderData);
      lastCreatedOrder.value = res?.data ?? res;
      printData.value = buildPrintData(lastCreatedOrder.value);
      printVisible.value = true;
      ElMessage.success('充值划卡下单成功');
      emit('order-created', res);
      // 重置表单
      selectedCards.value = [];
      paidAmount.value = 0;
      remark.value = '';
      servicePersonPerformance.value = [];
      managerPerformance.value = [];
      departmentPerformance.value = [];
      // 刷新卡余额
      await loadCustomerCards();
    }
  } catch (e: any) {
    ElMessage.error(e?.message || '操作失败');
  } finally {
    submitting.value = false;
  }
};

// ===== 挂单 =====
const handlePending = async () => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择充值卡');
    return;
  }
  submitting.value = true;
  try {
    const orderData = buildOrderData();
    await CashierOrderService.savePendingOrder({
      ...orderData,
      order_type: 'recharge',
    });
    ElMessage.success('挂单成功');
    selectedCards.value = [];
    paidAmount.value = 0;
    remark.value = '';
    servicePersonPerformance.value = [];
    managerPerformance.value = [];
    departmentPerformance.value = [];
    emit('order-pending');
  } catch (e: any) {
    ElMessage.error(e?.message || '挂单失败');
  } finally {
    submitting.value = false;
  }
};

// ===== 改单模式：加载原订单 =====
const loadOrderForEdit = async () => {
  if (!props.orderId) return;
  try {
    const res = await CashierOrderService.get(props.orderId);
    const order = res?.data ?? res;
    if (!order) return;

    // 加载顾客卡
    await loadCustomerCards();

    // 还原 selectedCards 数组（遍历 order.items）
    const items = order.orderItem || order.items || [];
    const restoredCards: any[] = [];
    items.forEach((item: any) => {
      const extra = item.extra_data || {};
      if (extra.card_id) {
        const card = customerCards.value.find(
          (c: any) => String(c.id) === String(extra.card_id),
        );
        if (card) {
          const restored = initCardData(card);
          restored.recharge_amount = Number(extra.recharge_amount || 0);
          if (
            extra.bonus_amount !== undefined &&
            extra.bonus_amount !== null
          ) {
            restored.bonus_amount = Number(extra.bonus_amount);
            restored.custom_bonus = true;
          }
          restored.auto_bonus = calcAutoBonus(restored);
          restoredCards.push(restored);
        }
      }
    });
    selectedCards.value = restoredCards;

    // 还原支付方式和备注
    paymentMethod.value = order.payment_method || 'cash';
    paidAmount.value = Number(order.paid_amount || order.total_amount || 0);
    remark.value = order.remark || '';

    // 重新计算业绩
    autoCalculatePerformance();
  } catch (e) {
    console.error('加载订单失败', e);
  }
};

// ===== 构建小票数据 =====
const buildPrintData = (order: any) => {
  const enterpriseName = siteConfigStore.siteConfig?.name || '美容院';
  const storeName = currentStoreInfo.value?.name || '示例美容院';
  const paymentMethodMap: Record<string, string> = {
    cash: '现金',
    wechat: '微信',
    alipay: '支付宝',
    bank: '银行卡',
  };

  const items = selectedCards.value.map((card: any) => ({
    name: card.definition?.card_name || '充值卡充值',
    quantity: 1,
    originalPrice: Number(card.recharge_amount || 0),
    price: Number(card.recharge_amount || 0),
  }));

  const firstCard = selectedCards.value[0];

  return {
    storeName: `${enterpriseName}（${storeName}）`,
    orderNo: order?.order_no ?? '',
    customerName: props.customer?.real_name ?? '',
    customerPhone: props.customer?.phone ?? '',
    paymentMethod:
      paymentMethodMap[paymentMethod.value] || paymentMethod.value,
    printTime: new Date().toLocaleString(),
    remark: remark.value,
    items,
    totalAmount: totalAmount.value,
    actualAmount: paidAmount.value || totalAmount.value,
    rechargeAmount: totalAmount.value,
    giftAmount: totalBonus.value,
    cardName: firstCard?.definition?.card_name ?? '',
    cardType: '充值卡',
    cardNo: firstCard?.card_no ?? '',
    cardBalance:
      Number(firstCard?.balance || 0) +
      Number(firstCard?.recharge_amount || 0) +
      Number(firstCard?.bonus_balance || 0) +
      getCardEffectiveBonus(firstCard),
    remainingTimes: 0,
  };
};

const openPrintDialog = () => {
  if (selectedCards.value.length === 0) {
    ElMessage.warning('请先选择充值卡');
    return;
  }
  printData.value = buildPrintData(lastCreatedOrder.value || {});
  printVisible.value = true;
};

// 监听实收金额变化，更新业绩
watch(paidAmount, () => {
  updatePerformanceData();
});

// ===== 生命周期 =====
watch(
  () => props.customerId,
  () => {
    if (!isEditMode.value) {
      loadCustomerCards();
    }
  },
  { immediate: true },
);

watch(
  () => storeStore.currentStoreId,
  () => {
    loadCurrentStoreInfo();
  },
  { immediate: true },
);

// ===== 当前结算模式：recharge=充值结算, swipe=划卡结算 =====
const currentMode = ref<'recharge' | 'swipe'>('recharge');

// ===== 划卡（选卡弹窗 + 主面板结算） =====
const swipeDialogVisible = ref(false);
const swipeRechargeCards = ref<any[]>([]);
const swipeCardOptions = ref<any[]>([]);
const swipeLoading = ref(false);
const swipeSubmitting = ref(false);

const swipeTypeFilter = ref<number | 0>(0);
const swipeSearchKeyword = ref('');

// 弹窗临时选择（确认前）
const tempSwipePaymentIds = ref<string[]>([]);
const tempSwipePurchasedDefIds = ref<string[]>([]);

// 主面板划卡结算状态（确认后填充）
const swipeSelectedPaymentCards = ref<any[]>([]);
const swipePurchasedList = ref<any[]>([]);
const swipePaymentAmounts = ref<Record<string, number>>({});
const swipePurchaseQty = ref<Record<string, number>>({});
const swipeRemark = ref('');

// 卡类型辅助函数
const SWIPE_CARD_TYPE_MAP: Record<number, { label: string; color: string; tagType: any }> = {
  1: { label: '充值卡', color: '#67c23a', tagType: 'success' },
  2: { label: '疗程卡', color: '#e6a23c', tagType: 'warning' },
  3: { label: '套餐卡', color: '#409eff', tagType: 'primary' },
  4: { label: '时效卡', color: '#909399', tagType: 'info' },
};
const getSwipeCardTypeLabel = (t: number) => SWIPE_CARD_TYPE_MAP[t]?.label || '未知';
const getSwipeCardTypeTag = (t: number) => SWIPE_CARD_TYPE_MAP[t]?.tagType || 'info';
const getSwipeCardTypeColor = (t: number) => SWIPE_CARD_TYPE_MAP[t]?.color || '#909399';
const getSwipeCardTypeIcon = (t: number) => {
  switch (Number(t)) {
    case 1: return Coins;
    case 2: return PieChart;
    case 3: return ShoppingBag;
    case 4: return CreditCard;
    default: return CreditCard;
  }
};

// 计算属性
const filteredSwipeCardOptions = computed(() => {
  let list = swipeCardOptions.value;
  if (swipeTypeFilter.value !== 0) {
    list = list.filter((d: any) => Number(d.card_type) === swipeTypeFilter.value);
  }
  if (swipeSearchKeyword.value) {
    const kw = swipeSearchKeyword.value.toLowerCase();
    list = list.filter(
      (d: any) =>
        (d.card_name || '').toLowerCase().includes(kw) ||
        (d.card_code || '').toLowerCase().includes(kw),
    );
  }
  return list;
});

const getSwipeCardAvailable = (c: any): number =>
  Number(c.balance || 0) + Number(c.bonus_balance || 0);

// 解析赠金规则文本
const getSwipeBonusRuleText = (card: any): string => {
  const rule = card?.definition?.bonus_rule;
  if (!rule) return '-';
  let parsed = rule;
  if (typeof rule === 'string') {
    try {
      parsed = JSON.parse(rule);
    } catch {
      return '-';
    }
  }
  const threshold = Number(parsed?.threshold || 0);
  const bonus = Number(parsed?.bonus_amount || 0);
  if (threshold > 0 && bonus > 0) return `满${threshold}送${bonus}`;
  return '-';
};

// 折扣率格式化
const getSwipeDiscountText = (card: any): string => {
  const rate = Number(card?.definition?.discount_rate || 0);
  if (rate <= 0 || rate >= 100) return '无';
  return `${rate}%`;
};

// 统计卡种包含的服务项目列表（item_type=1）
const getSwipeDefServices = (def: any): any[] => {
  const items = def.items || [];
  return items.filter((it: any) => Number(it.item_type) === 1);
};

// 统计卡种包含的产品列表（item_type=2）
const getSwipeDefProducts = (def: any): any[] => {
  const items = def.items || [];
  return items.filter((it: any) => Number(it.item_type) === 2);
};

// 时效卡的绑定项目列表
const getSwipeDefBinds = (def: any): any[] => {
  return def.binds || [];
};

// 构建可购买卡种的单行包含摘要
const buildSwipePurchaseSummary = (def: any): string => {
  const type = Number(def.card_type);
  if (type === 2) {
    const services = getSwipeDefServices(def);
    if (services.length === 0) return '';
    if (services.length === 1) {
      return `${services[0].service_name || '-'} ×${services[0].times || 1}`;
    }
    return `${services.length} 个服务项目`;
  }
  if (type === 3) {
    const services = getSwipeDefServices(def);
    const products = getSwipeDefProducts(def);
    const parts: string[] = [];
    if (services.length > 0) parts.push(`${services.length} 个服务`);
    if (products.length > 0) parts.push(`${products.length} 个产品`);
    return parts.join(' / ');
  }
  if (type === 4) {
    const binds = getSwipeDefBinds(def);
    if (binds.length === 0) return '';
    if (binds.length === 1) {
      return binds[0].service_name || binds[0].product_name || '-';
    }
    return `${binds.length} 个绑定项目`;
  }
  return '';
};

// 构建可购买卡种的完整项目/产品 tooltip 内容
const buildSwipePurchaseTooltip = (def: any): string[] => {
  const type = Number(def.card_type);
  const lines: string[] = [];
  if (type === 2 || type === 3) {
    const services = getSwipeDefServices(def);
    const products = getSwipeDefProducts(def);
    services.forEach((it: any) => {
      lines.push(`项目：${it.service_name || '-'} ×${it.times || 1}`);
    });
    products.forEach((it: any) => {
      lines.push(`产品：${it.product_name || '-'} ×${it.qty || 1}`);
    });
  }
  if (type === 4) {
    const binds = getSwipeDefBinds(def);
    binds.forEach((bd: any) => {
      const label = bd.service_id ? '项目' : '产品';
      const name = bd.service_name || bd.product_name || '-';
      lines.push(`${label}：${name}`);
    });
  }
  return lines;
};

const isTempSwipePaymentSelected = (id: any): boolean =>
  tempSwipePaymentIds.value.includes(String(id));

const isSwipePaymentLocked = (id: any): boolean =>
  swipeSelectedPaymentCards.value.some((c: any) => String(c.id) === String(id));

const isTempSwipePurchased = (id: any): boolean =>
  tempSwipePurchasedDefIds.value.includes(String(id));

const swipeTotalPurchaseAmount = computed(() =>
  swipePurchasedList.value.reduce(
    (sum: number, d: any) =>
      sum + Number(d.sale_price || 0) * (swipePurchaseQty.value[d.id] || 1),
    0,
  ),
);

const swipeTotalPayment = computed(() =>
  swipeSelectedPaymentCards.value.reduce(
    (sum: number, c: any) =>
      sum + Number(swipePaymentAmounts.value[c.id] || 0),
    0,
  ),
);

const swipeShortAmount = computed(() =>
  Math.max(0, swipeTotalPurchaseAmount.value - swipeTotalPayment.value),
);

const swipeCanSubmit = computed(
  () =>
    swipePurchasedList.value.length > 0 &&
    swipeSelectedPaymentCards.value.length > 0 &&
    swipeTotalPayment.value >= swipeTotalPurchaseAmount.value &&
    swipeTotalPurchaseAmount.value > 0 &&
    !swipeSubmitting.value,
);

// 数据加载
const loadSwipeData = async () => {
  if (!props.customerId) return;
  swipeLoading.value = true;
  try {
    const [cardsRes, optionsRes] = await Promise.all([
      CashierOrderService.getCustomerRechargeCardsForSwipe(props.customerId),
      CashierOrderService.getCardOptionsForSwipe(),
    ]);
    swipeRechargeCards.value = cardsRes?.data ?? cardsRes ?? [];
    swipeCardOptions.value = optionsRes?.data ?? optionsRes ?? [];
  } catch (e) {
    console.error('加载划卡数据失败', e);
    swipeRechargeCards.value = [];
    swipeCardOptions.value = [];
  } finally {
    swipeLoading.value = false;
  }
};

// 打开划卡选卡弹窗
const openSwipeDialog = async () => {
  currentMode.value = 'swipe';
  tempSwipePaymentIds.value = swipeSelectedPaymentCards.value.map((c: any) => String(c.id));
  tempSwipePurchasedDefIds.value = swipePurchasedList.value.map((d: any) => String(d.id));
  swipeTypeFilter.value = 0;
  swipeSearchKeyword.value = '';
  swipeDialogVisible.value = true;
  await loadSwipeData();
};

// 弹窗内切换临时选择
const toggleTempSwipePayment = (id: any) => {
  const sid = String(id);
  const idx = tempSwipePaymentIds.value.indexOf(sid);
  if (idx >= 0) tempSwipePaymentIds.value.splice(idx, 1);
  else tempSwipePaymentIds.value.push(sid);
};

const toggleTempSwipePurchase = (id: any) => {
  const sid = String(id);
  const idx = tempSwipePurchasedDefIds.value.indexOf(sid);
  if (idx >= 0) tempSwipePurchasedDefIds.value.splice(idx, 1);
  else tempSwipePurchasedDefIds.value.push(sid);
};

// 确认选卡：把临时选择落到主面板结算状态
const confirmSwipeSelection = () => {
  // 支付卡：保留已有分摊金额，新增的初始化为 0
  const newPaymentCards = swipeRechargeCards.value.filter((c: any) =>
    tempSwipePaymentIds.value.includes(String(c.id)),
  );
  const newPaymentIds = newPaymentCards.map((c: any) => String(c.id));
  swipeSelectedPaymentCards.value = swipeSelectedPaymentCards.value.filter((c: any) =>
    newPaymentIds.includes(String(c.id)),
  );
  newPaymentCards.forEach((c: any) => {
    if (!swipeSelectedPaymentCards.value.find((x: any) => String(x.id) === String(c.id))) {
      swipeSelectedPaymentCards.value.push(c);
      swipePaymentAmounts.value[c.id] = 0;
    }
  });

  // 购买卡：保留已有数量，新增的初始化为 1
  const newPurchased = swipeCardOptions.value.filter((d: any) =>
    tempSwipePurchasedDefIds.value.includes(String(d.id)),
  );
  const newPurchasedIds = newPurchased.map((d: any) => String(d.id));
  swipePurchasedList.value = swipePurchasedList.value.filter((d: any) =>
    newPurchasedIds.includes(String(d.id)),
  );
  newPurchased.forEach((d: any) => {
    if (!swipePurchasedList.value.find((x: any) => String(x.id) === String(d.id))) {
      swipePurchasedList.value.push({
        ...d,
        employee_ids: [] as any[],
        manager_ids: [] as any[],
      });
      swipePurchaseQty.value[d.id] = 1;
    }
  });

  swipeDialogVisible.value = false;
};

// 主面板上移除单张
const removeSwipePurchase = (def: any) => {
  const id = String(def.id);
  swipePurchasedList.value = swipePurchasedList.value.filter(
    (d: any) => String(d.id) !== id,
  );
  delete swipePurchaseQty.value[id];
  const idx = tempSwipePurchasedDefIds.value.indexOf(id);
  if (idx >= 0) tempSwipePurchasedDefIds.value.splice(idx, 1);
};

const removeSwipePayment = (card: any) => {
  const id = String(card.id);
  swipeSelectedPaymentCards.value = swipeSelectedPaymentCards.value.filter(
    (c: any) => String(c.id) !== id,
  );
  delete swipePaymentAmounts.value[id];
  const idx = tempSwipePaymentIds.value.indexOf(id);
  if (idx >= 0) tempSwipePaymentIds.value.splice(idx, 1);
};

const setSwipeMaxAmount = (card: any) => {
  const id = String(card.id);
  const currentAlloc = Number(swipePaymentAmounts.value[id] || 0);
  const remaining = swipeTotalPurchaseAmount.value - swipeTotalPayment.value + currentAlloc;
  const max = Math.min(getSwipeCardAvailable(card), Math.max(0, remaining));
  swipePaymentAmounts.value[id] = Number(max.toFixed(2));
};

const resetSwipeAll = () => {
  swipeSelectedPaymentCards.value = [];
  swipePurchasedList.value = [];
  swipePaymentAmounts.value = {};
  swipePurchaseQty.value = {};
  tempSwipePaymentIds.value = [];
  tempSwipePurchasedDefIds.value = [];
  swipeRemark.value = '';
};

// 划卡提交
const handleSwipeSubmit = async () => {
  if (!swipeCanSubmit.value) return;
  if (swipeTotalPayment.value < swipeTotalPurchaseAmount.value) {
    ElMessage.warning(`支付金额不足，还差 ¥${swipeShortAmount.value.toFixed(2)}`);
    return;
  }
  const items = swipePurchasedList.value.map((d: any) => ({
    item_type: 'card',
    item_id: d.id,
    item_name: d.card_name,
    unit_price: Number(d.sale_price || 0),
    qty: swipePurchaseQty.value[d.id] || 1,
    total_price: Number(d.sale_price || 0) * (swipePurchaseQty.value[d.id] || 1),
    employee_ids: d.employee_ids || [],
    extra_data: {
      def_id: d.id,
      is_free_card: false,
      card_type: d.card_type,
      card_name: d.card_name,
      sale_price: Number(d.sale_price || 0),
    },
  }));
  const paymentRechargeCards = swipeSelectedPaymentCards.value.map((c: any) => ({
    card_id: c.id,
    amount: Number(swipePaymentAmounts.value[c.id] || 0),
  }));

  swipeSubmitting.value = true;
  try {
    const res = await CashierOrderService.createRechargeSwipeOrder({
      customer_id: props.customerId,
      department_id: props.departmentId,
      store_id: storeStore.currentStoreId || undefined,
      consume_type: 'recharge_swipe',
      payment_method: 'recharge_card',
      total_amount: swipeTotalPurchaseAmount.value,
      paid_amount: swipeTotalPayment.value,
      discount: 100,
      items,
      payment_recharge_cards: paymentRechargeCards,
      performances: [],
      person_counts: [],
      remark: swipeRemark.value,
    });
    ElMessage.success('划卡成功');
    emit('order-created', res);
    resetSwipeAll();
    currentMode.value = 'recharge';
    await loadCustomerCards();
  } catch (e: any) {
    ElMessage.error(e?.message || '划卡失败');
  } finally {
    swipeSubmitting.value = false;
  }
};

// 划卡挂单
const handleSwipePending = async () => {
  if (swipePurchasedList.value.length === 0) {
    ElMessage.warning('请先选择要购买的卡');
    return;
  }
  swipeSubmitting.value = true;
  try {
    const items = swipePurchasedList.value.map((d: any) => ({
      item_type: 'card',
      item_id: d.id,
      item_name: d.card_name,
      unit_price: Number(d.sale_price || 0),
      qty: swipePurchaseQty.value[d.id] || 1,
      total_price: Number(d.sale_price || 0) * (swipePurchaseQty.value[d.id] || 1),
      employee_ids: [] as any[],
      extra_data: {
        def_id: d.id,
        is_free_card: false,
        card_type: d.card_type,
        card_name: d.card_name,
        sale_price: Number(d.sale_price || 0),
      },
    }));
    const paymentRechargeCards = swipeSelectedPaymentCards.value.map((c: any) => ({
      card_id: c.id,
      amount: Number(swipePaymentAmounts.value[c.id] || 0),
    }));
    await CashierOrderService.savePendingOrder({
      customer_id: props.customerId,
      department_id: props.departmentId,
      store_id: storeStore.currentStoreId || undefined,
      consume_type: 'recharge_swipe',
      order_type: 'recharge_swipe',
      payment_method: 'recharge_card',
      total_amount: swipeTotalPurchaseAmount.value,
      paid_amount: swipeTotalPayment.value,
      discount: 100,
      items,
      payment_recharge_cards: paymentRechargeCards,
      performances: [],
      person_counts: [],
      remark: swipeRemark.value,
    } as any);
    ElMessage.success('挂单成功');
    emit('order-pending');
    resetSwipeAll();
    currentMode.value = 'recharge';
  } catch (e: any) {
    ElMessage.error(e?.message || '挂单失败');
  } finally {
    swipeSubmitting.value = false;
  }
};

// 划卡挂单恢复
const restoreSwipePending = async () => {
  currentMode.value = 'swipe';
  await loadSwipeData();
  const items = props.pendingData?.items || [];
  items.forEach((item: any) => {
    const def = swipeCardOptions.value.find(
      (d: any) => String(d.id) === String(item.item_id),
    );
    if (def) {
      if (!swipePurchasedList.value.find((x: any) => String(x.id) === String(def.id))) {
        swipePurchasedList.value.push(def);
        swipePurchaseQty.value[def.id] = Number(item.qty || 1);
      }
      if (!tempSwipePurchasedDefIds.value.includes(String(def.id))) {
        tempSwipePurchasedDefIds.value.push(String(def.id));
      }
    }
  });
  const paymentCards = props.pendingData?.payment_recharge_cards || [];
  paymentCards.forEach((p: any) => {
    const card = swipeRechargeCards.value.find(
      (c: any) => String(c.id) === String(p.card_id),
    );
    if (card) {
      if (!swipeSelectedPaymentCards.value.find((x: any) => String(x.id) === String(card.id))) {
        swipeSelectedPaymentCards.value.push(card);
        swipePaymentAmounts.value[card.id] = Number(p.amount || 0);
      }
      if (!tempSwipePaymentIds.value.includes(String(card.id))) {
        tempSwipePaymentIds.value.push(String(card.id));
      }
    }
  });
  swipeRemark.value = props.pendingData?.remark || '';
};

onMounted(() => {
  loadBaseData();
  loadCurrentStoreInfo();
  if (isEditMode.value) {
    loadOrderForEdit();
  } else if (props.customerId) {
    loadCustomerCards();
  }
  // 划卡挂单恢复
  if (props.pendingData?.consume_type === 'recharge_swipe') {
    restoreSwipePending();
    return;
  }
  // 充值挂单恢复
  if (props.pendingData?.items) {
    const restoredCards: any[] = [];
    props.pendingData.items.forEach((item: any) => {
      const extra = item.extra_data || {};
      if (extra.card_id) {
        const card = customerCards.value.find(
          (c: any) => String(c.id) === String(extra.card_id),
        );
        if (card) {
          const restored = initCardData(card);
          restored.recharge_amount = Number(extra.recharge_amount || 0);
          if (
            extra.bonus_amount !== undefined &&
            extra.bonus_amount !== null
          ) {
            restored.bonus_amount = Number(extra.bonus_amount);
            restored.custom_bonus = true;
          }
          restored.auto_bonus = calcAutoBonus(restored);
          restoredCards.push(restored);
        }
      }
    });
    selectedCards.value = restoredCards;
    paymentMethod.value = props.pendingData.payment_method || 'cash';
    paidAmount.value = Number(props.pendingData.paid_amount || 0);
    remark.value = props.pendingData.remark || '';
    if (restoredCards.length > 0) {
      autoCalculatePerformance();
    }
  }
});
</script>

<template>
  <div v-loading="cardLoading" class="recharge-panel">
    <!-- 编辑模式只读信息条 -->
    <ElAlert
      v-if="isEditMode"
      :closable="false"
      class="mb-3"
      show-icon
      title="您正在修改订单"
      type="warning"
    >
      <template #default>
        <div class="edit-info-bar">
          <span>订单ID：{{ orderId }}</span>
          <span>消费类型：充值划卡</span>
        </div>
      </template>
    </ElAlert>

    <ElRow v-if="currentMode === 'recharge'" :gutter="12" class="main-row">
      <!-- 左侧：充值卡选择 + 业绩分成 (70%) -->
      <ElCol :span="17" class="left-column">
        <!-- 充值卡选择卡片 -->
        <ElCard class="selection-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span>充值卡项</span>
              <div class="card-buttons">
                <ElButton
                  v-if="selectedCards.length >= 2"
                  size="small"
                  @click="openBatchEmployeeSelector('servicePerson')"
                >
                  <UserRound style="width: 14px; height: 14px" />
                  批量服务人
                </ElButton>
                <ElButton
                  v-if="selectedCards.length >= 2"
                  size="small"
                  @click="openBatchEmployeeSelector('manager')"
                >
                  <UserRound style="width: 14px; height: 14px" />
                  批量管理人
                </ElButton>
                <ElButton type="primary" size="small" @click="openCardSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  充值
                </ElButton>
                <ElButton type="warning" size="small" @click="openSwipeDialog">
                  <CreditCard style="width: 14px; height: 14px; margin-right: 4px" />
                  划卡
                </ElButton>
              </div>
            </div>
          </template>

          <div class="selected-list">
            <ElEmpty
              v-if="selectedCards.length === 0"
              description="请选择充值卡"
              :image-size="60"
            />
            <div v-else class="selected-cards-list">
              <div
                v-for="(card, index) in selectedCards"
                :key="card.uid"
                class="selected-card-item"
              >
                <!-- 卡片头部：图标 + 卡名 + 卡号 + 余额 + 删除 -->
                <div class="selected-card-header">
                  <div class="selected-card-title">
                    <div
                      class="card-type-icon"
                      style="background-color: rgba(103, 194, 58, 0.2); color: #67c23a"
                    >
                      <Coins style="width: 18px; height: 18px" />
                    </div>
                    <span class="card-name-text">{{ card.definition?.card_name || '充值卡' }}</span>
                    <ElTag type="success" size="small" effect="light">充值卡</ElTag>
                    <span class="card-no-text">{{ card.card_no || '-' }}</span>
                    <span class="card-balance-text">
                      余额 ¥{{ formatPrice(card.balance) }}
                    </span>
                  </div>
                  <ElButton type="danger" size="small" link @click="removeCard(index)">
                    <Trash2 style="width: 16px; height: 16px" />
                  </ElButton>
                </div>

                <!-- 卡片底部：充值金额 + 赠金 + 充值后余额 + 服务人/管理人 -->
                <div class="selected-card-footer">
                  <div class="footer-fields">
                    <div class="field-item">
                      <span class="field-label">充值金额</span>
                      <ElInputNumber
                        v-model="card.recharge_amount"
                        :min="0.01"
                        :precision="2"
                        :step="100"
                        :controls="false"
                        size="small"
                        class="field-input"
                        @focus="selectAllOnFocus"
                        @change="onRechargeAmountChange(card)"
                      />
                    </div>
                    <div class="field-item">
                      <span class="field-label">赠送金额</span>
                      <ElInputNumber
                        v-if="card.custom_bonus"
                        v-model="card.bonus_amount"
                        :min="0"
                        :precision="2"
                        :step="10"
                        :controls="false"
                        size="small"
                        class="field-input"
                        @focus="selectAllOnFocus"
                      />
                      <span v-else class="field-value">
                        ¥{{ formatPrice(calcAutoBonus(card)) }}
                        <ElTag
                          v-if="calcAutoBonus(card) > 0"
                          type="warning"
                          size="small"
                          effect="light"
                          style="margin-left: 4px"
                        >
                          <Gift style="width: 10px; height: 10px; margin-right: 2px" />
                          自动
                        </ElTag>
                      </span>
                      <ElButton
                        link
                        type="primary"
                        size="small"
                        style="margin-left: 6px"
                        @click="handleCustomBonusToggle(card)"
                      >
                        {{ card.custom_bonus ? '自动' : '手动' }}
                      </ElButton>
                    </div>
                    <div class="field-item">
                      <span class="field-label">充值后余额</span>
                      <span class="field-value amount-warning">
                        ¥{{ formatPrice(Number(card.balance) + Number(card.recharge_amount)) }}
                      </span>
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
          </div>
        </ElCard>

        <!-- 业绩分成卡片 -->
        <ElCard class="performance-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><PieChart style="width: 16px; height: 16px" /> 业绩分成</span>
              <div class="header-buttons">
                <ElButton type="primary" size="small" @click="openPersonCountDialog">
                  <UserRound style="width: 14px; height: 14px; margin-right: 4px" />
                  人次设置
                </ElButton>
                <ElButton type="primary" size="small" @click="openAllocationDialog">
                  <PieChart style="width: 14px; height: 14px; margin-right: 4px" />
                  业绩设置
                </ElButton>
              </div>
            </div>
          </template>

          <div class="performance-content">
            <ElTable
              v-if="performanceData.length > 0"
              :data="performanceData"
              size="small"
              border
              max-height="300"
            >
              <ElTableColumn label="姓名" min-width="80">
                <template #default="{ row }">
                  <span class="performance-name">{{ row.employeeName || row.departmentName }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="类别" min-width="70">
                <template #default="{ row }">
                  <ElTag
                    :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
                    size="small"
                  >
                    {{ row.typeName }}
                  </ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn label="业绩比例" min-width="80">
                <template #default="{ row }">
                  <span>{{ row.ratio || 0 }}%</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="销售业绩" min-width="90">
                <template #default="{ row }">
                  <span>{{ row.salesPerformance }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="入账业绩" min-width="90">
                <template #default="{ row }">
                  <span>{{ row.commissionablePerformance }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="人次" min-width="60">
                <template #default="{ row }">
                  <span>{{ row.personCount || 0 }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="业绩工资" min-width="80">
                <template #default="{ row }">
                  <span v-if="row.type !== 'department'">{{ row.performanceWage }}</span>
                  <span v-else class="text-gray">-</span>
                </template>
              </ElTableColumn>
            </ElTable>
            <ElEmpty v-else description="暂无业绩分成数据" :image-size="60" />
          </div>
        </ElCard>
      </ElCol>

      <!-- 右侧：结算信息 (30%) -->
      <ElCol :span="7">
        <ElCard class="payment-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><Wallet style="width: 16px; height: 16px" /> 结算信息</span>
              <div class="header-buttons">
                <ElButton type="success" size="small" @click="openPrintDialog">
                  <Printer style="width: 14px; height: 14px; margin-right: 4px" />
                  打印小票
                </ElButton>
              </div>
            </div>
          </template>

          <div class="payment-content">
            <!-- 付款方式 -->
            <div class="payment-methods">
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
                  <span class="amount-label">赠送总额</span>
                  <span class="amount-value warning">{{ formatMoney(totalBonus) }}</span>
                </div>
              </div>

              <div class="amount-row">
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
                    <ElTooltip content="填入合计金额" placement="top">
                      <ElButton
                        type="primary"
                        size="small"
                        link
                        class="fill-amount-btn"
                        @click="paidAmount = totalAmount"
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
              </div>
            </div>

            <!-- 订单备注 -->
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
              <ElButton
                type="primary"
                size="default"
                class="btn-confirm"
                :loading="submitting"
                @click="handleSubmit"
              >
                <Check class="btn-icon" />
                {{ isEditMode ? '保存修改' : '确认结算' }}
              </ElButton>
              <ElButton
                v-if="!isEditMode"
                size="default"
                class="btn-pending"
                :disabled="submitting"
                @click="handlePending"
              >
                <FileCheck class="btn-icon" />
                挂单
              </ElButton>
            </div>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- 划卡结算区 -->
    <ElRow v-else-if="currentMode === 'swipe'" :gutter="12" class="main-row">
      <ElCol :span="17" class="left-column">
        <!-- 已选购买卡结算列表 -->
        <ElCard class="selection-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><CreditCard style="width: 16px; height: 16px" /> 已选购买卡</span>
              <div class="card-buttons">
                <ElButton
                  v-if="swipePurchasedList.length >= 2"
                  size="small"
                  @click="openSwipeBatchEmployeeSelector('servicePerson')"
                >
                  <UserRound style="width: 14px; height: 14px" />
                  批量服务人
                </ElButton>
                <ElButton
                  v-if="swipePurchasedList.length >= 2"
                  size="small"
                  @click="openSwipeBatchEmployeeSelector('manager')"
                >
                  <UserRound style="width: 14px; height: 14px" />
                  批量管理人
                </ElButton>
                <ElButton type="primary" size="small" @click="openCardSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  充值
                </ElButton>
                <ElButton type="warning" size="small" @click="openSwipeDialog">
                  <CreditCard style="width: 14px; height: 14px; margin-right: 4px" />
                  划卡
                </ElButton>
              </div>
            </div>
          </template>
          <ElEmpty
            v-if="swipePurchasedList.length === 0"
            description="请点击「划卡」按钮选择要购买的卡"
            :image-size="60"
          />
          <div v-else class="swipe-items-list">
            <div
              v-for="def in swipePurchasedList"
              :key="def.id"
              class="swipe-item-row"
            >
              <div class="swipe-item-info">
                <component
                  :is="getSwipeCardTypeIcon(def.card_type)"
                  style="width: 14px; height: 14px; flex-shrink: 0"
                  :style="{ color: getSwipeCardTypeColor(def.card_type) }"
                />
                <span class="swipe-item-name" :title="def.card_name">{{ def.card_name }}</span>
                <ElTag size="small" :type="getSwipeCardTypeTag(def.card_type)">
                  {{ getSwipeCardTypeLabel(def.card_type) }}
                </ElTag>
              </div>
              <div class="swipe-item-bottom">
              <div class="swipe-item-meta">
                <span class="swipe-item-price">¥{{ formatPrice(Number(def.sale_price || 0)) }}</span>
                <span class="swipe-qty-label">数量</span>
                <ElInputNumber
                  v-model="swipePurchaseQty[def.id]"
                  :min="1"
                  :max="99"
                  size="small"
                  controls-position="right"
                />
                <span class="swipe-item-subtotal">
                  ¥{{ formatPrice(Number(def.sale_price || 0) * (swipePurchaseQty[def.id] || 1)) }}
                </span>
                <ElButton type="danger" size="small" link @click="removeSwipePurchase(def)">
                  <Trash2 style="width: 14px; height: 14px" />
                </ElButton>
              </div>
              <div class="swipe-item-employees">
                <ElButton
                  size="small"
                  link
                  :type="(def.employee_ids || []).length > 0 ? 'primary' : 'info'"
                  @click="openSwipeEmployeeSelector(def, 'servicePerson')"
                >
                  <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                  {{ getEmployeeNames(def.employee_ids || [], '选择服务人') }}
                </ElButton>
                <ElButton
                  size="small"
                  link
                  :type="(def.manager_ids || []).length > 0 ? 'primary' : 'info'"
                  @click="openSwipeEmployeeSelector(def, 'manager')"
                >
                  <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                  {{ getEmployeeNames(def.manager_ids || [], '选择管理人') }}
                </ElButton>
              </div>
              </div>
            </div>
          </div>
        </ElCard>

        <!-- 已选支付用充值卡分摊 -->
        <ElCard class="selection-card" shadow="hover" style="margin-top: 12px">
          <template #header>
            <div class="card-header">
              <span>已选支付用充值卡</span>
            </div>
          </template>
          <ElEmpty
            v-if="swipeSelectedPaymentCards.length === 0"
            description="请点击「划卡」按钮选择支付用充值卡"
            :image-size="60"
          />
          <div v-else class="swipe-payment-alloc-list">
            <div
              v-for="card in swipeSelectedPaymentCards"
              :key="card.id"
              class="swipe-alloc-row"
            >
              <div class="swipe-alloc-info">
                <Coins style="width: 14px; height: 14px; color: #67c23a; flex-shrink: 0" />
                <span class="swipe-alloc-name" :title="card.definition?.card_name || '充值卡'">
                  {{ card.definition?.card_name || '充值卡' }}
                </span>
                <span class="swipe-alloc-balance">
                  可用 ¥{{ formatPrice(getSwipeCardAvailable(card)) }}
                </span>
              </div>
              <div class="swipe-alloc-action">
                <span class="swipe-alloc-label">拟付</span>
                <ElInputNumber
                  v-model="swipePaymentAmounts[card.id]"
                  :min="0"
                  :max="getSwipeCardAvailable(card)"
                  :precision="2"
                  :step="100"
                  size="small"
                  controls-position="right"
                  style="width: 100px"
                />
                <ElButton link type="primary" size="small" @click="setSwipeMaxAmount(card)">
                  全付
                </ElButton>
                <ElButton type="danger" size="small" link @click="removeSwipePayment(card)">
                  <Trash2 style="width: 14px; height: 14px" />
                </ElButton>
              </div>
            </div>
          </div>
        </ElCard>

        <!-- 业绩分成（占位） -->
        <ElCard class="performance-card" shadow="hover" style="margin-top: 12px">
          <template #header><span class="card-title"><PieChart style="width: 16px; height: 16px" /> 业绩分成</span></template>
          <ElEmpty description="划卡场景业绩分成暂未启用" :image-size="50" />
        </ElCard>
      </ElCol>

      <ElCol :span="7">
        <!-- 划卡结算信息 -->
        <ElCard class="settlement-card" shadow="never">
          <template #header>
            <div class="card-header"><span class="card-title"><Wallet style="width: 16px; height: 16px" /> 结算信息</span></div>
          </template>
          <div class="payment-content">
            <div class="amount-section">
              <div class="amount-row">
                <div class="amount-item">
                  <span class="amount-label">应付合计</span>
                  <span class="amount-value primary">{{ formatMoney(swipeTotalPurchaseAmount) }}</span>
                </div>
                <div class="amount-item">
                  <span class="amount-label">已分配</span>
                  <span
                    class="amount-value"
                    :class="{ 'is-short': swipeTotalPayment < swipeTotalPurchaseAmount }"
                  >
                    {{ formatMoney(swipeTotalPayment) }}
                  </span>
                </div>
              </div>
              <div class="amount-row">
                <div class="amount-item">
                  <span class="amount-label">欠款</span>
                  <span class="amount-value danger">{{ formatMoney(swipeShortAmount) }}</span>
                </div>
              </div>
            </div>
            <div class="remark-section">
              <div class="remark-label">订单备注</div>
              <ElInput
                v-model="swipeRemark"
                type="textarea"
                :rows="2"
                placeholder="请输入订单备注"
                resize="none"
                class="remark-input"
              />
            </div>
            <div class="action-buttons-compact">
              <ElButton
                type="primary"
                size="default"
                :loading="swipeSubmitting"
                :disabled="!swipeCanSubmit"
                @click="handleSwipeSubmit"
              >
                <Check class="btn-icon" />
                结算划卡
              </ElButton>
              <ElButton
                size="default"
                :disabled="swipeSubmitting || swipePurchasedList.length === 0"
                @click="handleSwipePending"
              >
                <FileCheck class="btn-icon" />
                挂单
              </ElButton>
            </div>
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- 充值卡选择弹窗（卡片化布局） -->
    <ElDialog
      v-model="cardSelectorVisible"
      title="选择充值卡"
      width="900px"
      append-to-body
      class="recharge-card-selector-dialog"
    >
      <div class="selector-toolbar">
        <ElInput
          v-model="cardSearchKeyword"
          placeholder="搜索卡名/卡号"
          clearable
          size="small"
          style="width: 240px"
        />
        <span class="selector-tip">支持多选，可同时为多张充值卡充值</span>
      </div>

      <ElEmpty
        v-if="filteredCustomerCards.length === 0"
        description="暂无可用充值卡，请先开卡"
      />

      <div v-else class="recharge-card-grid">
        <div
          v-for="card in filteredCustomerCards"
          :key="card.id"
          class="recharge-card-item"
          :class="{
            'is-selected': isTempSelected(card.id),
            'is-already': isCardSelected(card.id),
          }"
          @click="!isCardSelected(card.id) && toggleCardSelection(card.id)"
        >
          <!-- 卡头：图标 + 卡名 + 状态 -->
          <div class="rc-item-header">
            <ElIcon class="rc-type-icon"><CreditCard /></ElIcon>
            <span class="rc-card-name">
              {{ card.definition?.card_name || '充值卡' }}
            </span>
            <ElTag
              v-if="isCardSelected(card.id)"
              size="small"
              type="success"
              effect="dark"
            >
              已添加
            </ElTag>
            <ElTag v-else size="small" type="success">正常</ElTag>
          </div>

          <!-- 卡号 -->
          <div class="rc-item-row">
            <span class="rc-label">卡号</span>
            <span class="rc-value rc-card-no">{{ card.card_no || '-' }}</span>
          </div>

          <!-- 余额 -->
          <div class="rc-item-row rc-balance-row">
            <span class="rc-label">本金余额</span>
            <span class="rc-value rc-balance">¥{{ formatPrice(card.balance) }}</span>
          </div>
          <div class="rc-item-row rc-bonus-row">
            <span class="rc-label">赠金余额</span>
            <span class="rc-value rc-bonus">¥{{ formatPrice(card.bonus_balance) }}</span>
          </div>
          <div class="rc-item-row rc-total-row">
            <span class="rc-label">可用合计</span>
            <span class="rc-value rc-total">
              ¥{{ formatPrice(Number(card.balance) + Number(card.bonus_balance)) }}
            </span>
          </div>

          <!-- 卡种规则提示 -->
          <div
            v-if="card.definition && (card.definition.min_recharge_limit > 0 || hasBonusRule(card.definition.bonus_rule))"
            class="rc-item-footer"
          >
            <ElTag
              v-if="Number(card.definition.min_recharge_limit) > 0"
              size="small"
              type="warning"
            >
              最小充值 ¥{{ formatPrice(card.definition.min_recharge_limit) }}
            </ElTag>
            <ElTag
              v-if="hasBonusRule(card.definition.bonus_rule)"
              size="small"
              type="success"
            >
              满{{ getBonusThreshold(card.definition.bonus_rule) }}赠{{
                getBonusAmount(card.definition.bonus_rule)
              }}
            </ElTag>
          </div>

          <!-- 选中状态徽标 -->
          <div v-if="isTempSelected(card.id) && !isCardSelected(card.id)" class="rc-check-mark">
            <ElIcon><Check /></ElIcon>
          </div>
        </div>
      </div>

      <template #footer>
        <span class="dialog-footer-info">
          已勾选 {{ tempSelectedCardIds.length }} 张
        </span>
        <ElButton @click="cardSelectorVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmCardSelection">
          确认选择
        </ElButton>
      </template>
    </ElDialog>

    <!-- 划卡选卡弹窗 -->
    <ElDialog
      v-model="swipeDialogVisible"
      title="划卡选卡"
      width="1100px"
      :close-on-click-modal="false"
      append-to-body
      class="swipe-dialog"
    >
      <!-- 顶部工具栏：筛选 + 搜索 -->
      <div class="swipe-toolbar">
        <ElRadioGroup v-model="swipeTypeFilter" size="small">
          <ElRadioButton :value="0">全部</ElRadioButton>
          <ElRadioButton :value="2">疗程卡</ElRadioButton>
          <ElRadioButton :value="3">套餐卡</ElRadioButton>
          <ElRadioButton :value="4">时效卡</ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="swipeSearchKeyword"
          placeholder="搜索卡名/编码"
          clearable
          size="small"
          style="width: 220px"
        />
        <span class="swipe-toolbar-tip">左:选择支付用充值卡 · 右:选择要购买的卡</span>
      </div>

      <!-- 中部选择区：左 1 : 右 3 -->
      <div v-loading="swipeLoading" class="swipe-select-body">
        <!-- 左：顾客充值卡（1 卡宽，单列） -->
        <ElCard class="swipe-section swipe-payment-section" shadow="never">
          <template #header>
            <div class="swipe-section-title">
              <Coins style="width: 14px; height: 14px" />
              <span>支付用充值卡</span>
              <ElTag size="small" type="primary">多选</ElTag>
            </div>
          </template>
          <ElEmpty
            v-if="swipeRechargeCards.length === 0"
            description="暂无可用充值卡，请先开卡"
            :image-size="60"
          />
          <div v-else class="swipe-payment-list">
            <ElTooltip
              v-for="card in swipeRechargeCards"
              :key="card.id"
              placement="top"
              :show-after="300"
            >
              <template #content>
                <div class="swipe-card-tooltip">
                  <div>卡号：{{ card.card_no || '-' }}</div>
                  <div>本金：¥{{ formatPrice(card.balance) }}</div>
                  <div>赠金：¥{{ formatPrice(card.bonus_balance) }}</div>
                  <div>可用：¥{{ formatPrice(getSwipeCardAvailable(card)) }}</div>
                  <div>折扣：{{ getSwipeDiscountText(card) }}</div>
                  <div>赠金规则：{{ getSwipeBonusRuleText(card) }}</div>
                </div>
              </template>
              <div
                class="swipe-card-item swipe-payment-item"
                :class="{
                  'is-selected': isTempSwipePaymentSelected(card.id),
                  'is-insufficient': getSwipeCardAvailable(card) <= 0,
                }"
                @click="!isSwipePaymentLocked(card.id) && toggleTempSwipePayment(card.id)"
              >
                <div class="swipe-item-header">
                  <Coins style="width: 14px; height: 14px; color: #67c23a" />
                  <span class="swipe-card-name">{{ card.definition?.card_name || '充值卡' }}</span>
                  <ElTag v-if="isTempSwipePaymentSelected(card.id)" size="small" type="success">已选</ElTag>
                </div>
                <div class="swipe-item-row">
                  <span class="swipe-row-label">本金</span>
                  <span class="swipe-row-value">¥{{ formatPrice(card.balance) }}</span>
                </div>
                <div class="swipe-item-row">
                  <span class="swipe-row-label">赠金</span>
                  <span class="swipe-row-value">¥{{ formatPrice(card.bonus_balance) }}</span>
                </div>
                <div class="swipe-item-row swipe-total-row">
                  <span class="swipe-row-label">可用</span>
                  <span class="swipe-row-value swipe-balance">¥{{ formatPrice(getSwipeCardAvailable(card)) }}</span>
                </div>
                <div class="swipe-item-row">
                  <span class="swipe-row-label">折扣</span>
                  <span class="swipe-row-value">{{ getSwipeDiscountText(card) }}</span>
                </div>
              </div>
            </ElTooltip>
          </div>
        </ElCard>

        <!-- 右：可购买卡种（3 卡宽，3 列网格） -->
        <ElCard class="swipe-section swipe-purchase-section" shadow="never">
          <template #header>
            <div class="swipe-section-title">
              <ShoppingBag style="width: 14px; height: 14px" />
              <span>可购买卡种</span>
              <ElTag size="small" type="info">疗程 / 套餐 / 时效</ElTag>
            </div>
          </template>
          <ElEmpty
            v-if="filteredSwipeCardOptions.length === 0"
            description="暂无可购买卡种"
            :image-size="60"
          />
          <div v-else class="swipe-purchase-grid">
            <ElTooltip
              v-for="def in filteredSwipeCardOptions"
              :key="def.id"
              placement="top"
              :show-after="300"
              :disabled="buildSwipePurchaseTooltip(def).length === 0"
            >
              <template #content>
                <div class="swipe-card-tooltip">
                  <div v-for="(line, idx) in buildSwipePurchaseTooltip(def)" :key="idx">{{ line }}</div>
                </div>
              </template>
              <div
                class="swipe-card-item swipe-purchase-item"
                :class="{ 'is-selected': isTempSwipePurchased(def.id) }"
                @click="toggleTempSwipePurchase(def.id)"
              >
                <div class="swipe-item-header">
                  <component
                    :is="getSwipeCardTypeIcon(def.card_type)"
                    style="width: 14px; height: 14px"
                    :style="{ color: getSwipeCardTypeColor(def.card_type) }"
                  />
                  <span class="swipe-card-name">{{ def.card_name }}</span>
                  <ElTag size="small" :type="getSwipeCardTypeTag(def.card_type)">
                    {{ getSwipeCardTypeLabel(def.card_type) }}
                  </ElTag>
                </div>
                <div class="swipe-item-row">
                  <span class="swipe-row-label">售价</span>
                  <span class="swipe-row-value swipe-price">¥{{ formatPrice(def.sale_price) }}</span>
                </div>
                <div v-if="def.valid_days" class="swipe-item-row">
                  <span class="swipe-row-label">有效期</span>
                  <span class="swipe-row-value">{{ def.valid_days }} 天</span>
                </div>
                <div v-if="buildSwipePurchaseSummary(def)" class="swipe-item-row swipe-content-row">
                  <span class="swipe-row-label">包含</span>
                  <span class="swipe-row-value swipe-summary">{{ buildSwipePurchaseSummary(def) }}</span>
                </div>

                <div v-if="isTempSwipePurchased(def.id)" class="swipe-check-mark">
                  <Check style="width: 12px; height: 12px" />
                </div>
              </div>
            </ElTooltip>
          </div>
        </ElCard>
      </div>

      <template #footer>
        <span class="dialog-footer-info">
          已选支付卡 {{ tempSwipePaymentIds.length }} 张 · 已选购买卡 {{ tempSwipePurchasedDefIds.length }} 张
        </span>
        <ElButton @click="swipeDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmSwipeSelection">确认选择</ElButton>
      </template>
    </ElDialog>

    <!-- 员工选择弹窗（复用 EmployeeSelectorDialog） -->
    <EmployeeSelectorDialog
      v-model:visible="employeeSelectorVisible"
      :title="employeeDialogTitle"
      :employees="allEmployees"
      :departments="allDepartments"
      :selected-ids="tempSelectedEmployees"
      @confirm="onEmployeeConfirm"
    />

    <!-- 业绩分配弹窗（内联 ElDialog） -->
    <ElDialog v-model="allocationDialogVisible" title="业绩分配" width="1000px">
      <ElTable :data="allocationData" size="small" border max-height="400">
        <ElTableColumn label="卡项" prop="cardName" min-width="100" />
        <ElTableColumn label="姓名" prop="employeeName" min-width="80" />
        <ElTableColumn label="类别" min-width="70">
          <template #default="{ row }">
            <ElTag
              :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
              size="small"
            >
              {{ row.type === 'servicePerson' ? '服务人' : row.type === 'manager' ? '管理人' : '部门' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩比例" width="110">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.ratio"
              :min="0"
              :max="100"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 80px"
            />
            <span style="margin-left: 2px">%</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="销售业绩" prop="salesPerformance" min-width="90" />
        <ElTableColumn label="入账业绩" prop="commissionablePerformance" min-width="90" />
        <ElTableColumn label="人次" width="100">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.personCount"
              :min="0"
              :precision="0"
              :controls="false"
              size="small"
              style="width: 70px"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩工资" width="100">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.performanceWage"
              :min="0"
              :precision="2"
              :controls="false"
              size="small"
              style="width: 80px"
            />
          </template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="allocationDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="saveAllocation">保存</ElButton>
      </template>
    </ElDialog>

    <!-- 人次设置弹窗（内联 ElDialog） -->
    <ElDialog v-model="personCountDialogVisible" title="人次设置" width="500px">
      <ElTable :data="personCountData" size="small">
        <ElTableColumn label="姓名" min-width="100">
          <template #default="{ row }">{{ row.employeeName || row.departmentName }}</template>
        </ElTableColumn>
        <ElTableColumn label="类别" min-width="80">
          <template #default="{ row }">
            <ElTag
              :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
              size="small"
            >
              {{ row.typeName }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="人次" width="120">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.personCount"
              :min="0"
              :precision="0"
              size="small"
            />
          </template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="personCountDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="savePersonCount">保存</ElButton>
      </template>
    </ElDialog>

    <!-- 打印小票弹窗 -->
    <PrintReceiptDialog
      v-model:visible="printVisible"
      consume-type="recharge"
      :receipt-data="printData"
    />
  </div>
</template>

<style scoped>
.recharge-panel {
  padding: 4px 0;
}

.mb-3 {
  margin-bottom: 12px;
}

.edit-info-bar {
  display: flex;
  gap: 24px;
  font-size: 13px;
}

/* ===== 卡片头部 ===== */
.selection-card,
.performance-card,
.payment-card {
  height: auto;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.card-buttons,
.header-buttons {
  display: flex;
  gap: 8px;
  align-items: center;
}

/* ===== 主行布局 ===== */
.main-row {
  display: flex;
  align-items: stretch;
}

.main-row > .el-col {
  display: flex;
  flex-direction: column;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.left-column .selection-card {
  flex: 0 0 auto;
  display: flex;
  flex-direction: column;
  min-height: 100px;
}

.left-column .performance-card {
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  min-height: 200px;
}

.left-column .selection-card :deep(.el-card__body),
.left-column .performance-card :deep(.el-card__body) {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 12px;
}

.left-column .selected-list {
  flex: 1;
  overflow: auto;
}

/* ===== 已选卡项列表 ===== */
.selected-list {
  min-height: 50px;
}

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

.card-no-text {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.card-balance-text {
  font-size: 12px;
  color: var(--el-color-success);
  font-weight: 500;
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
  width: 110px !important;
}

:deep(.field-input .el-input__wrapper) {
  padding: 0 8px;
}

:deep(.field-input .el-input-number__decrease),
:deep(.field-input .el-input-number__increase) {
  display: none;
}

:deep(.field-input .el-input__inner) {
  text-align: left;
}

.amount-warning {
  color: var(--el-color-warning);
  font-weight: 600;
}

.footer-actions {
  display: flex;
  gap: 4px;
}

/* ===== 业绩表格 ===== */
.performance-content {
  flex: 1;
  overflow: visible;
  min-height: 0;
}

:deep(.el-table) {
  font-size: 13px;
}

:deep(.el-table .el-table__cell) {
  padding: 3px 0 !important;
}

:deep(.el-table .el-table__row) {
  height: 34px !important;
}

:deep(.el-table .el-table__header th) {
  padding: 5px 0 !important;
}

.performance-name {
  font-size: 13px;
  color: var(--el-text-color-primary);
}

.text-gray {
  color: var(--el-text-color-secondary);
}

/* ===== 右侧结算信息 ===== */
.payment-card {
  height: 100%;
  display: flex;
  flex-direction: column;
}

.payment-card :deep(.el-card__body) {
  flex: 1;
  overflow: auto;
  padding: 12px;
}

.payment-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: auto;
  gap: 0;
}

/* 付款方式 */
.payment-methods {
  margin-top: 12px;
  margin-bottom: 12px;
}

.payment-methods :deep(.el-radio-group) {
  display: flex;
  width: 100%;
  gap: 4px;
}

.payment-methods :deep(.el-radio-button) {
  flex: 1;
}

.payment-methods :deep(.el-radio-button__inner) {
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

.payment-icon {
  width: 14px;
  height: 14px;
}

.payment-text {
  font-size: 11px;
}

/* 金额信息 */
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
  color: #e6a23c;
}

.amount-value.danger {
  color: #f56c6c;
}

.input-wrapper {
  display: flex;
  align-items: center;
  gap: 4px;
  min-width: 130px;
}

.uniform-input {
  width: 130px !important;
}

.fill-amount-btn {
  padding: 0;
  font-size: 14px;
  margin-left: -3px;
  width: 20px;
  text-align: center;
}

.uniform-input :deep(.el-input__inner) {
  text-align: center;
  font-weight: 600;
  font-size: 14px;
  height: 32px;
}

.uniform-input :deep(.el-input-number__decrease),
.uniform-input :deep(.el-input-number__increase) {
  display: none;
}

/* 备注 */
.remark-section {
  margin-bottom: 12px;
}

.remark-label {
  font-size: 13px;
  color: var(--el-text-color-secondary);
  margin-bottom: 6px;
  font-weight: 500;
}

.remark-input :deep(.el-textarea__inner) {
  min-height: 56px !important;
  padding: 8px;
  font-size: 13px;
}

/* 操作按钮 */
.action-buttons-compact {
  display: flex;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid var(--el-border-color-lighter);
}

.action-buttons-compact .el-button {
  flex: 1;
  height: 36px;
  font-size: 13px;
  padding: 0 12px;
}

.action-buttons-compact .btn-confirm {
  font-weight: 600;
}

.action-buttons-compact .btn-pending {
  --el-button-hover-text-color: var(--el-color-warning);
  --el-button-hover-border-color: var(--el-color-warning-light-7);
  --el-button-hover-bg-color: var(--el-color-warning-light-9);
}

.btn-icon {
  width: 14px;
  height: 14px;
  margin-right: 4px;
}

/* ===== 选择弹窗 ===== */
.selector-toolbar {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.selector-toolbar .el-input {
  width: 200px;
}

.selector-toolbar .el-radio-group {
  flex-wrap: wrap;
}

.selector-tip {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.dialog-footer-info {
  margin-right: auto;
  font-size: 13px;
  color: var(--el-text-color-regular);
}

/* ===== 充值卡卡片化选择器 ===== */
.recharge-card-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  max-height: 60vh;
  overflow-y: auto;
  padding: 4px;
}

.recharge-card-item {
  position: relative;
  padding: 14px 16px;
  border: 1px solid var(--el-border-color);
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
  background: var(--el-bg-color);
}

.recharge-card-item:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.recharge-card-item.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
  box-shadow: 0 0 0 2px var(--el-color-primary-light-7);
}

.recharge-card-item.is-already {
  opacity: 0.55;
  cursor: not-allowed;
  background: var(--el-fill-color-light);
}

.rc-item-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--el-border-color-lighter);
}

.rc-type-icon {
  font-size: 18px;
  color: var(--el-color-primary);
  flex-shrink: 0;
}

.rc-card-name {
  flex: 1;
  font-weight: 600;
  font-size: 14px;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rc-item-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  line-height: 22px;
}

.rc-label {
  color: var(--el-text-color-secondary);
  flex-shrink: 0;
}

.rc-value {
  font-weight: 500;
  color: var(--el-text-color-primary);
  text-align: right;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rc-card-no {
  font-family: 'Courier New', monospace;
  font-size: 12px;
  color: var(--el-text-color-regular);
}

.rc-balance-row .rc-balance {
  color: var(--el-color-primary);
  font-weight: 600;
}

.rc-bonus-row .rc-bonus {
  color: var(--el-color-success);
  font-weight: 600;
}

.rc-total-row {
  margin-top: 4px;
  padding-top: 6px;
  border-top: 1px dashed var(--el-border-color-lighter);
}

.rc-total-row .rc-total {
  color: var(--el-color-warning);
  font-weight: 700;
  font-size: 15px;
}

.rc-item-footer {
  margin-top: 8px;
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.rc-check-mark {
  position: absolute;
  top: 8px;
  right: 8px;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}

/* ===== 划卡选卡弹窗 ===== */
.swipe-dialog .swipe-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}
.swipe-dialog .swipe-toolbar-tip {
  margin-left: auto;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.swipe-dialog .swipe-select-body {
  display: grid;
  grid-template-columns: 1fr 3fr;
  gap: 12px;
}
.swipe-dialog .swipe-section :deep(.el-card__body) {
  max-height: 460px;
  overflow-y: auto;
  padding: 10px;
}
.swipe-dialog .swipe-section-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  font-size: 13px;
}
.swipe-dialog .swipe-payment-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.swipe-dialog .swipe-purchase-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}
.swipe-dialog .swipe-card-item {
  position: relative;
  border: 1px solid var(--el-border-color);
  border-radius: 8px;
  padding: 10px;
  cursor: pointer;
  transition: all 0.15s ease;
  background: var(--el-bg-color);
}
.swipe-dialog .swipe-card-item:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}
.swipe-dialog .swipe-card-item.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}
.swipe-dialog .swipe-card-item.is-insufficient {
  opacity: 0.5;
  cursor: not-allowed;
}
.swipe-dialog .swipe-item-header {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 6px;
}
.swipe-dialog .swipe-card-name {
  flex: 1;
  font-weight: 600;
  font-size: 13px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.swipe-dialog .swipe-item-row {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  margin-bottom: 2px;
}
.swipe-dialog .swipe-row-label {
  color: var(--el-text-color-secondary);
}
.swipe-dialog .swipe-row-value {
  color: var(--el-text-color-regular);
}
.swipe-dialog .swipe-balance {
  font-weight: 600;
  color: var(--el-color-success);
}
.swipe-dialog .swipe-price {
  font-weight: 700;
  color: var(--el-color-danger);
  font-size: 14px;
}
.swipe-dialog .swipe-check-mark {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
}
.swipe-dialog .dialog-footer-info {
  margin-right: auto;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

/* 充值卡总余额行高亮（本金+赠金=可用） */
.swipe-dialog .swipe-payment-item .swipe-total-row {
  border-top: 1px dashed var(--el-border-color-lighter);
  padding-top: 4px;
  margin-top: 2px;
}
.swipe-dialog .swipe-payment-item .swipe-total-row .swipe-balance {
  font-weight: 600;
  color: var(--el-color-success);
}

/* 卡种内容项行（项目/产品明细）字号缩小 */
.swipe-dialog .swipe-purchase-item .swipe-content-row {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
.swipe-dialog .swipe-purchase-item .swipe-content-row .swipe-row-value {
  color: var(--el-text-color-regular);
}

/* 卡片高度统一，避免内容多寡导致高低不齐 */
.swipe-dialog .swipe-card-item {
  height: 150px;
  min-height: 150px;
  max-height: 150px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

/* 卡片内容区域自适应 */
.swipe-dialog .swipe-card-item > div:not(.swipe-check-mark) {
  flex-shrink: 0;
}

/* 摘要文字单行截断 */
.swipe-dialog .swipe-summary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}

/* 划卡卡片悬停 tooltip */
.swipe-card-tooltip {
  max-width: 260px;
  font-size: 12px;
  line-height: 1.7;
}

.swipe-card-tooltip div {
  word-break: break-all;
}

/* ===== 主面板划卡结算区 ===== */
.swipe-items-list,
.swipe-payment-alloc-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.swipe-item-row,
.swipe-alloc-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 10px;
  border: 1px dashed var(--el-border-color-lighter);
  border-radius: 6px;
  background: var(--el-fill-color-blank);
  min-width: 0;
  flex-wrap: wrap;
}

/* 第二行容器：金额/数量在左，员工按钮在右 */
.swipe-item-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  width: 100%;
  padding-top: 6px;
  border-top: 1px dashed var(--el-border-color-lighter);
  margin-top: 4px;
  flex-wrap: wrap;
}

/* 员工选择按钮区（位于第二行右侧） */
.swipe-item-employees {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

.swipe-item-employees .el-button {
  white-space: nowrap;
}

/* 左侧信息组：图标 + 名称 + 标签/余额 */
.swipe-item-info,
.swipe-alloc-info {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  flex: 1;
  overflow: hidden;
}

/* 仅购买卡项的信息组独占第一行（划卡结算区专用） */
.swipe-item-info {
  flex: 0 0 100%;
}

/* 右侧操作组：价格/数量/小计/按钮 */
.swipe-item-meta,
.swipe-alloc-action {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

/* 购买卡项的操作组：按内容自适应，避免数量输入框被拉伸 */
.swipe-item-meta {
  flex: 0 0 auto;
  min-width: 0;
}

.swipe-item-name,
.swipe-alloc-name {
  font-weight: 500;
  font-size: 13px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  min-width: 0;
}

.swipe-item-price,
.swipe-alloc-balance {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

.swipe-qty-label,
.swipe-alloc-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

/* 划卡购买卡数量输入框宽度 */
.swipe-item-meta .el-input-number {
  width: 60px !important;
}

.swipe-item-subtotal {
  font-weight: 600;
  color: var(--el-color-danger);
  font-size: 13px;
  white-space: nowrap;
  min-width: 60px;
  text-align: right;
}

.amount-value.is-short {
  color: var(--el-color-danger);
}
</style>
