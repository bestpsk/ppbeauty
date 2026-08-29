<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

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
  AlertTriangle,
  ArrowRightLeft,
  Check,
  Coins,
  CreditCard,
  FileCheck,
  Gift,
  Info,
  Layers,
  MessageSquare,
  PieChart,
  Plus,
  ScanLine,
  Sparkles,
  Trash2,
  UserRound,
  Wallet,
  X,
} from 'lucide-vue-next';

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
const CARD_TYPE_MAP: Record<number, { label: string; tagType: 'success' | 'warning' | 'primary' | 'info' | 'danger'; color: string }> = {
  1: { label: '充值卡', tagType: 'success', color: '#67c23a' },
  2: { label: '疗程卡', tagType: 'warning', color: '#e6a23c' },
  3: { label: '套餐卡', tagType: 'primary', color: '#409eff' },
  4: { label: '时效卡', tagType: 'info', color: '#909399' },
};

const getCardTypeLabel = (t: number) => CARD_TYPE_MAP[t]?.label || '未知';
const getCardTypeTag = (t: number): 'success' | 'warning' | 'primary' | 'info' | 'danger' =>
  CARD_TYPE_MAP[t]?.tagType || 'info';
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
const cardOptions = ref<any[]>([]);          // 可购新卡种（getCardOptionsForUpgrade）
const customerOldCards = ref<any[]>([]); // 顾客可转旧卡（getCustomerOldCardsForUpgrade）
const dataLoading = ref(false);
const cardLoading = ref(false);
const submitting = ref(false);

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

// 加载基础数据（员工/部门/服务/产品/可购新卡种）
const loadBaseData = async () => {
  dataLoading.value = true;
  try {
    const [cardRes, deptRes, empRes, svcRes, prodRes] = await Promise.all([
      CashierOrderService.getCardOptionsForUpgrade(),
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
    console.error('加载转卡升级基础数据失败', e);
  } finally {
    dataLoading.value = false;
  }
};

// 加载顾客可转旧卡列表
const loadCustomerOldCards = async () => {
  if (!props.customerId) {
    customerOldCards.value = [];
    return;
  }
  cardLoading.value = true;
  try {
    const res = await CashierOrderService.getCustomerOldCardsForUpgrade(
      props.customerId,
    );
    customerOldCards.value = extractList(res);
  } catch (e) {
    console.error('加载顾客旧卡失败', e);
    customerOldCards.value = [];
  } finally {
    cardLoading.value = false;
  }
};

// ===== 已选旧卡（多张）=====
// 每张含：id(card_id), card_no, card_type, card_name, remaining_value(折算价，可手动调整), _original(原始折算价)
const selectedOldCards = ref<any[]>([]);

// ===== 已选新卡（仅1张）=====
const selectedNewCard = ref<any | null>(null);

// ===== 对话框 =====
const cardUpgradeSelectorVisible = ref(false);  // 转卡选择合并弹窗（左旧卡多选/右新卡单选）
const employeeDialogVisible = ref(false);
const allocationDialogVisible = ref(false);
const personCountDialogVisible = ref(false);

// ===== 转卡选择弹窗 =====
const tempSelectedOldCardIds = ref<string[]>([]);
const tempSelectedNewCard = ref<any | null>(null);  // 新卡临时对象（固定卡或自由卡）
const calcLoading = ref(false);                     // 折算确认 loading

const openCardUpgradeSelector = () => {
  if (!props.customerId) {
    ElMessage.warning('请先选择顾客');
    return;
  }
  tempSelectedOldCardIds.value = selectedOldCards.value.map((c: any) => c.id);
  tempSelectedNewCard.value = selectedNewCard.value
    ? { ...selectedNewCard.value }
    : null;
  cardSearchKeyword.value = '';
  cardTypeFilter.value = 'all';
  cardUpgradeSelectorVisible.value = true;
};

const toggleOldCardSelection = (cardId: any) => {
  // 已加入已选列表的不可再选
  if (selectedOldCards.value.find((c: any) => c.id === cardId)) return;
  const idx = tempSelectedOldCardIds.value.indexOf(cardId);
  if (idx > -1) tempSelectedOldCardIds.value.splice(idx, 1);
  else tempSelectedOldCardIds.value.push(cardId);
};

// ===== 卡片展示通用工具方法 =====

// 获取旧卡/新卡的显示卡名（旧卡本身无 card_name，优先取 def_name）
const getCardDisplayName = (card: any) => {
  return (
    card?.def_name ||
    card?.definition?.card_name ||
    card?.card_name ||
    '未命名卡'
  );
};

// 判断旧卡是否已在主面板 selectedOldCards 中（避免弹窗内重复选择）
const isOldCardAlreadySelected = (cardId: any) => {
  return selectedOldCards.value.some((c: any) => c.id === cardId);
};

// 构建卡片包含项目单行摘要（旧卡/新卡结构兼容）
const buildItemsSummary = (card: any): string => {
  if (!card) return '-';
  const type = Number(card.card_type);
  const items: string[] = [];

  if (type === 1) {
    // 充值卡：折扣 + 起充
    const discount = Number(
      card.discount_rate || card.definition?.discount_rate || 1,
    );
    if (discount > 0 && discount < 1) {
      items.push(`${(discount * 10).toFixed(discount < 0.1 ? 2 : 1)}折`);
    }
    const minRecharge = Number(
      card.min_recharge_limit || card.definition?.min_recharge_limit || 0,
    );
    if (minRecharge > 0) {
      items.push(`起充¥${minRecharge.toFixed(0)}`);
    }
    return items.length ? items.join(' · ') : '储值消费';
  }

  // 服务项目
  const serviceItems =
    card.serviceItems || card.items?.filter((i: any) => i.item_type === 1) || [];
  serviceItems.forEach((it: any) => {
    const name =
      it.service?.name || it.service_name || getServiceName(it.service_id);
    const times = it.times ?? it.remaining_times ?? it.total_times ?? 0;
    if (name) items.push(`${name}×${times}`);
  });

  // 产品项目
  const productItems =
    card.productItems || card.items?.filter((i: any) => i.item_type === 2) || [];
  productItems.forEach((it: any) => {
    const name =
      it.product?.name || it.product_name || getProductName(it.product_id);
    const qty = it.qty ?? it.remaining_qty ?? it.total_qty ?? 0;
    if (name) items.push(`${name}×${qty}`);
  });

  // 储值项（套餐卡内可能包含）
  const balanceItems =
    card.items?.filter((i: any) => i.item_type === 3) || [];
  balanceItems.forEach((it: any) => {
    const amount = Number(it.balance_amount || 0);
    if (amount > 0) items.push(`储值¥${amount.toFixed(0)}`);
  });

  // 部门权限（时效卡）
  const deptItems =
    card.deptAccessList ||
    card.items?.filter((i: any) => i.item_type === 4) ||
    [];
  deptItems.forEach((it: any) => {
    const name =
      it.department?.name || it.dept_name || getDeptName(it.dept_id);
    const limit = it.limit_times ?? 0;
    if (name) items.push(`${name}${limit > 0 ? `(限${limit}次)` : '(不限)'}`);
  });

  if (items.length === 0) return '-';
  const text = items.join('、');
  return text.length > 22 ? `${text.slice(0, 22)}...` : text;
};

// 构建卡片完整详情（用于 tooltip 悬停展示）
const buildItemsDetail = (card: any): string[] => {
  if (!card) return [];
  const type = Number(card.card_type);
  const lines: string[] = [];

  if (type === 1) {
    const discount = Number(
      card.discount_rate || card.definition?.discount_rate || 1,
    );
    if (discount > 0 && discount < 1) {
      lines.push(`折扣率：${(discount * 10).toFixed(2)}折`);
    }
    const minRecharge = Number(
      card.min_recharge_limit || card.definition?.min_recharge_limit || 0,
    );
    if (minRecharge > 0) {
      lines.push(`最小充值：¥${minRecharge.toFixed(2)}`);
    }
    const bonus = card.bonus_rule || card.definition?.bonus_rule;
    if (
      bonus &&
      (Number(bonus.threshold) > 0 || Number(bonus.bonus_amount) > 0)
    ) {
      lines.push(
        `赠送规则：满¥${Number(bonus.threshold || 0).toFixed(0)}赠¥${Number(bonus.bonus_amount || 0).toFixed(0)}`,
      );
    }
    return lines;
  }

  if (type === 4) {
    const ruleType = Number(
      card.use_rule_type || card.definition?.use_rule_type || 1,
    );
    lines.push(`使用规则：${getUseRuleText(ruleType)}`);
    if (ruleType === 2) {
      const maxCount = Number(
        card.max_use_count || card.definition?.max_use_count || 0,
      );
      lines.push(`最大使用次数：${maxCount}次`);
    }
    if (ruleType === 3) {
      const interval = Number(
        card.use_interval || card.definition?.use_interval || 0,
      );
      lines.push(`使用间隔：${interval}小时`);
    }
    const bindType = Number(
      card.project_bind_type || card.definition?.project_bind_type || 1,
    );
    lines.push(`项目绑定：${getBindTypeText(bindType)}`);
  }

  const serviceItems =
    card.serviceItems || card.items?.filter((i: any) => i.item_type === 1) || [];
  if (serviceItems.length) {
    lines.push('【服务项目】');
    serviceItems.forEach((it: any) => {
      const name =
        it.service?.name || it.service_name || getServiceName(it.service_id);
      const times = it.times ?? it.remaining_times ?? it.total_times ?? 0;
      if (name) lines.push(`  ${name} × ${times}`);
    });
  }

  const productItems =
    card.productItems || card.items?.filter((i: any) => i.item_type === 2) || [];
  if (productItems.length) {
    lines.push('【产品项目】');
    productItems.forEach((it: any) => {
      const name =
        it.product?.name || it.product_name || getProductName(it.product_id);
      const qty = it.qty ?? it.remaining_qty ?? it.total_qty ?? 0;
      if (name) lines.push(`  ${name} × ${qty}`);
    });
  }

  const balanceItems =
    card.items?.filter((i: any) => i.item_type === 3) || [];
  if (balanceItems.length) {
    lines.push('【内含储值】');
    balanceItems.forEach((it: any) => {
      lines.push(`  ¥${Number(it.balance_amount || 0).toFixed(2)}`);
    });
  }

  const deptItems =
    card.deptAccessList ||
    card.items?.filter((i: any) => i.item_type === 4) ||
    [];
  if (deptItems.length) {
    lines.push('【部门权限】');
    deptItems.forEach((it: any) => {
      const name =
        it.department?.name || it.dept_name || getDeptName(it.dept_id);
      const limit = it.limit_times ?? 0;
      if (name) {
        lines.push(`  ${name} ${limit > 0 ? `(限${limit}次)` : '(不限)'}`);
      }
    });
  }

  return lines;
};

// 旧卡有效期文本
const getOldCardValidityText = (card: any): string => {
  const expireTime = Number(card.expire_time || 0);
  if (!expireTime || expireTime <= 0) return '长期有效';
  const now = Math.floor(Date.now() / 1000);
  const diffDays = Math.ceil((expireTime - now) / 86400);
  if (diffDays <= 0) return '已过期';
  return `剩 ${diffDays} 天`;
};

// 清除弹窗内新卡临时选择
const clearTempNewCard = () => {
  tempSelectedNewCard.value = null;
};

// 确认转卡选择：旧卡调 calc API 折算 + 新卡落地，关闭弹窗后联动业绩
const confirmCardUpgradeSelection = async () => {
  const ids = tempSelectedOldCardIds.value;
  calcLoading.value = true;
  try {
    // 1. 旧卡：有选择则折算，无选择则清空（允许只选新卡）
    if (ids.length > 0) {
      const res = await CashierOrderService.cardUpgradeCalc(ids);
      const data = res?.data ?? res;
      // data.cards: [{card_id, card_no, card_type, card_name, remaining_value, details}]
      selectedOldCards.value = (data.cards || []).map((c: any) => ({
        ...c,
        id: c.card_id,                              // 统一 id 字段
        remaining_value: Number(c.remaining_value || 0),
        _original: Number(c.remaining_value || 0),   // 原始折算价，用于判断是否手动调整
      }));
    } else {
      selectedOldCards.value = [];
    }

    // 2. 新卡：落地临时选择（允许只选旧卡）
    selectedNewCard.value = tempSelectedNewCard.value;
    if (!selectedNewCard.value) {
      // 新卡被清空时同步清空业绩
      servicePersonPerformance.value = [];
      managerPerformance.value = [];
      departmentPerformance.value = [];
      itemPerformances.value = [];
      personCounts.value = [];
    }

    // 3. 关闭弹窗
    cardUpgradeSelectorVisible.value = false;

    // 4. 提示 + 业绩联动
    const oldCnt = selectedOldCards.value.length;
    const hasNew = !!selectedNewCard.value;
    if (oldCnt > 0) {
      ElMessage.success(`已选 ${oldCnt} 张旧卡${hasNew ? '，新卡已确认' : ''}`);
    } else if (hasNew) {
      ElMessage.success('新卡已确认');
    }
    if (
      selectedNewCard.value &&
      ((selectedNewCard.value.employee_ids || []).length > 0 ||
        (selectedNewCard.value.manager_ids || []).length > 0)
    ) {
      autoCalculatePerformance();
    }
  } catch (e: any) {
    ElMessage.error(e?.message || '折算失败');
  } finally {
    calcLoading.value = false;
  }
};

const removeOldCard = (index: number) => {
  selectedOldCards.value.splice(index, 1);
};

// 手动调整某张旧卡折算价（ElInputNumber @change）
const onRemainingValueChange = (_card?: any) => {
  // 允许手动微调，无需重新调 API（后端 create 会用前端传的 remaining_value）
  // receivableAmount 为 computed，会自动联动
};

// 旧卡折算价是否被手动调整
const isOldCardAdjusted = (card: any) => {
  return Number(card.remaining_value || 0) !== Number(card._original || 0);
};

// ===== 新卡选择（合并弹窗右列） =====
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

// 单选模式：点击固定卡种设置临时新卡，再次点击同一卡取消选择
const toggleCardSelection = (cardId: any) => {
  const def = cardOptions.value.find((c: any) => c.id === cardId);
  if (!def) return;
  if (
    tempSelectedNewCard.value &&
    !tempSelectedNewCard.value.is_free_card &&
    tempSelectedNewCard.value.def_id === cardId
  ) {
    tempSelectedNewCard.value = null;
    return;
  }
  tempSelectedNewCard.value = initCardData(def);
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

const removeNewCard = () => {
  selectedNewCard.value = null;
  // 同时清空业绩分成
  servicePersonPerformance.value = [];
  managerPerformance.value = [];
  departmentPerformance.value = [];
  itemPerformances.value = [];
  personCounts.value = [];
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

// 确认自由组卡 - 覆盖新卡选择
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
  // 转卡升级仅1张新卡：写入合并弹窗临时新卡（待确认后落地 selectedNewCard）
  tempSelectedNewCard.value = newCard;
  freeCardDialogVisible.value = false;
  ElMessage.success('自由组卡已设为新卡，请在转卡选择弹窗中确认');
};

// ===== 员工选择对话框 =====
const tempSelectedEmployees = ref<any[]>([]);
const currentSelectorType = ref<'manager' | 'servicePerson'>('servicePerson');

// 转卡升级仅1张新卡，不需要 card 参数
const openEmployeeSelector = (selectorType: 'manager' | 'servicePerson') => {
  if (!selectedNewCard.value) {
    ElMessage.warning('请先选择新卡');
    return;
  }
  currentSelectorType.value = selectorType;
  if (selectorType === 'manager') {
    tempSelectedEmployees.value = [...(selectedNewCard.value.manager_ids || [])];
  } else {
    tempSelectedEmployees.value = [...(selectedNewCard.value.employee_ids || [])];
  }
  employeeDialogVisible.value = true;
};

// 员工选择确认：直接修改 selectedNewCard
const onEmployeeConfirm = (ids: string[]) => {
  if (!selectedNewCard.value) {
    employeeDialogVisible.value = false;
    return;
  }
  const card = { ...selectedNewCard.value };
  if (currentSelectorType.value === 'manager') {
    card.manager_ids = ids;
  } else {
    card.employee_ids = ids;
  }
  selectedNewCard.value = card;
  employeeDialogVisible.value = false;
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
const paidAmount = ref(0);
const paymentMethod = ref('cash');
const remark = ref('');

// 多余金额处理方式：debt（挂账预收，默认）/ cash（现金退还）/ to_balance（转新卡余额）
const excessHandleType = ref<'debt' | 'cash' | 'to_balance'>('debt');
// 现金退还时的退款方式（仅 cash 类型使用）
const excessRefundMethod = ref<'cash' | 'wechat' | 'alipay'>('cash');

// 新卡售价（议价后）
const newCardPrice = computed(() => {
  if (!selectedNewCard.value) return 0;
  return Number(selectedNewCard.value.sale_price || 0);
});

// 旧卡折算总额
const totalConversion = computed(() =>
  selectedOldCards.value.reduce(
    (sum, c: any) => sum + Number(c.remaining_value || 0),
    0,
  ),
);

// 应收补差 = max(0, 新卡价 - 折算总额)
const receivableAmount = computed(() => {
  const diff = newCardPrice.value - totalConversion.value;
  return diff > 0 ? Math.round(diff * 100) / 100 : 0;
});

// 多余金额（旧卡折算 > 新卡售价 时为正）
const excessAmount = computed(() => {
  const diff = totalConversion.value - newCardPrice.value;
  return diff > 0 ? Math.round(diff * 100) / 100 : 0;
});

// 是否存在多余金额（控制处理选项区块的显隐）
const hasExcessAmount = computed(() => excessAmount.value > 0);

// 新卡是否为充值卡（决定 to_balance 选项是否可选）
const isNewCardRecharge = computed(() => {
  return selectedNewCard.value && Number(selectedNewCard.value.card_type) === 1;
});

// 欠款 = max(0, 应收补差 - 实付)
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

// 聚合业绩数据 —— 业绩分成卡片展示用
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

// 欠款联动更新业绩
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

  // 转卡升级仅1张新卡，业绩基数 = receivableAmount
  const adjustedTotal = receivableAmount.value * (1 - debtRatio);

  const card = selectedNewCard.value;

  // 服务人：检查 isRatioModified，保留用户修改的比例
  servicePersonPerformance.value.forEach((item: any) => {
    let autoSalesPerformance = 0;
    if (card && (card.employee_ids || []).includes(item.employeeId)) {
      const count = (card.employee_ids || []).length;
      const perPersonAmount = receivableAmount.value / count;
      const adjustedAmount = perPersonAmount * (1 - debtRatio);
      autoSalesPerformance +=
        Math.round(adjustedAmount * 100) / 100;
    }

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
    if (card && (card.manager_ids || []).includes(item.employeeId)) {
      const count = (card.manager_ids || []).length;
      const perPersonAmount = receivableAmount.value / count;
      const adjustedAmount = perPersonAmount * (1 - debtRatio);
      autoSalesPerformance +=
        Math.round(adjustedAmount * 100) / 100;
    }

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

// 自动计算业绩分配（选择服务人/管理人后调用）
// 业绩基数 = receivableAmount（补差金额）
const autoCalculatePerformance = () => {
  const card = selectedNewCard.value;
  if (!card) {
    servicePersonPerformance.value = [];
    managerPerformance.value = [];
    departmentPerformance.value = [];
    return;
  }

  const total = receivableAmount.value;

  // 收集服务人及其对应卡项的累计金额（仅1张新卡）
  const servicePersonMap = new Map<
    any,
    { name: string; totalAmount: number }
  >();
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
      servicePersonCount > 0 ? total / servicePersonCount : 0;
  });

  // 收集管理人（仅1张新卡）
  const managerMap = new Map<any, { name: string; totalAmount: number }>();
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
    person.totalAmount += managerCount > 0 ? total / managerCount : 0;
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

  // 计算后应用欠款扣减
  updatePerformanceData();
};

const openAllocationDialog = () => {
  if (!selectedNewCard.value) {
    ElMessage.warning('请先选择新卡');
    return;
  }
  if (receivableAmount.value <= 0) {
    ElMessage.warning('无补差金额，无需业绩分成');
    return;
  }
  const card = selectedNewCard.value;
  const data: any[] = [];
  // 转卡升级：业绩基数 = receivableAmount（补差金额）
  // debtRatio 仅在 updatePerformanceData（欠款联动）中应用
  const baseAmount = receivableAmount.value;

  const empCount = (card.employee_ids || []).length;
  const mgrCount = (card.manager_ids || []).length;
  const cardName = card.card_name || '';

  (card.employee_ids || []).forEach((empId: any) => {
    const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
    const count = empCount || 1;
    // 从 servicePersonPerformance 读取用户已设置的 personCount/performanceWage
    const perfItem = servicePersonPerformance.value.find(
      (p: any) => p.employeeId === empId,
    );
    const perPersonAmount = Math.round((baseAmount / count) * 100) / 100;
    data.push({
      cardId: card.uid,
      cardName,
      type: 'servicePerson',
      employeeId: empId,
      employeeName: emp?.real_name || emp?.name || '',
      ratio: Math.round((100 / count) * 100) / 100,
      salesPerformance: perPersonAmount,
      commissionablePerformance: perPersonAmount,
      performanceWage: perfItem?.performanceWage || 0,
      personCount: perfItem?.personCount || 0,
      consumption: perPersonAmount,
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
    const perPersonAmount = Math.round((baseAmount / count) * 100) / 100;
    data.push({
      cardId: card.uid,
      cardName,
      type: 'manager',
      employeeId: empId,
      employeeName: emp?.real_name || emp?.name || '',
      ratio: Math.round((100 / count) * 100) / 100,
      salesPerformance: perPersonAmount,
      commissionablePerformance: perPersonAmount,
      performanceWage: perfItem?.performanceWage || 0,
      personCount: perfItem?.personCount || 0,
      consumption: perPersonAmount,
      manualWage: 0,
      projectCount: 1,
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
  // 业绩基数 = receivableAmount（补差金额）
  if (row.type === 'department') {
    row.salesPerformance = Math.round(((receivableAmount.value * ratio) / 100) * 100) / 100;
    row.commissionablePerformance = row.salesPerformance;
    row.consumption = row.salesPerformance;
    return;
  }
  row.salesPerformance = Math.round(((receivableAmount.value * ratio) / 100) * 100) / 100;
  row.commissionablePerformance = row.salesPerformance;
  row.consumption = row.salesPerformance;
};

// 业绩分配表格合并单元格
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

// ===== 人次设置弹窗 =====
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
  const card = selectedNewCard.value;
  if (!card) return null;

  let newItem: any;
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
    newItem = {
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
  } else {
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
    newItem = {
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
  }

  // 旧卡数组
  const oldCards = selectedOldCards.value.map((c: any) => ({
    card_id: c.id,
    remaining_value: Number(c.remaining_value || 0),
  }));

  // 业绩（与 open-card-panel.vue 一致）
  const performances = (itemPerformances.value || []).map((ip: any) => {
    // 从聚合数组查 personCount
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

  return {
    customer_id: props.customerId || null,
    customer_name: props.customer?.real_name || props.customer?.name || null,
    customer_phone: props.customer?.phone || null,
    store_id: storeStore.currentStoreId || null,
    consume_type: 'card_upgrade',
    department_id: props.departmentId || null,
    items: [newItem],           // 仅1张新卡
    old_cards: oldCards,         // 多张旧卡
    payment_method: paymentMethod.value,
    total_amount: newCardPrice.value,
    receivable_amount: receivableAmount.value,
    paid_amount: paidAmount.value || 0,
    debt_amount: debtAmount.value || 0,
    payment_info: JSON.stringify({
      conversion_total: totalConversion.value,
      old_card_count: oldCards.length,
      new_card_price: newCardPrice.value,
      excess_amount: excessAmount.value,
      excess_handle_type: excessAmount.value > 0 ? excessHandleType.value : 'none',
      excess_refund_method:
        excessAmount.value > 0 && excessHandleType.value === 'cash'
          ? excessRefundMethod.value
          : null,
    }),
    // 多余金额处理参数（仅 excessAmount > 0 时传递，后端按此处理）
    ...(excessAmount.value > 0
      ? {
          excess_handle_type: excessHandleType.value,
          ...(excessHandleType.value === 'cash'
            ? { excess_refund_method: excessRefundMethod.value }
            : {}),
        }
      : {}),
    performances,
    person_counts: personCounts.value || [],
    remark: remark.value,
  };
};

// ===== 提交 =====
const handleSubmit = async () => {
  // 校验
  if (!props.customerId) {
    ElMessage.warning('请先创建或选择客户');
    return;
  }
  if (selectedOldCards.value.length === 0) {
    ElMessage.warning('请选择要转卡的旧卡');
    return;
  }
  if (!selectedNewCard.value) {
    ElMessage.warning('请选择要购买的新卡');
    return;
  }
  if (
    (selectedNewCard.value.employee_ids || []).length === 0 &&
    receivableAmount.value > 0
  ) {
    ElMessage.warning('请为新卡选择服务人');
    return;
  }
  if (receivableAmount.value > 0 && Number(paidAmount.value || 0) <= 0) {
    ElMessage.warning('请输入实付金额');
    return;
  }

  submitting.value = true;
  try {
    const orderData = buildOrderData();
    if (!orderData) {
      ElMessage.warning('订单数据构造失败');
      return;
    }
    const res = await CashierOrderService.createCardUpgradeOrder(orderData);
    const resData = res?.data ?? res;
    const orderNoStr = resData?.order_no || '';
    const newCardId = resData?.new_card_id || '';
    ElMessage.success(
      `转卡升级成功${orderNoStr ? `,订单号:${orderNoStr}` : ''}${newCardId ? `,新卡ID:${newCardId}` : ''}`,
    );
    emit('order-created', res);
    handleReset();
    // 刷新顾客旧卡列表（已作废的卡会消失）
    await loadCustomerOldCards();
  } catch (error: any) {
    ElMessage.error(error?.message || '转卡升级失败');
  } finally {
    submitting.value = false;
  }
};

const handlePending = async () => {
  if (selectedOldCards.value.length === 0 && !selectedNewCard.value) {
    ElMessage.warning('请先选择旧卡或新卡');
    return;
  }
  submitting.value = true;
  try {
    const deptName =
      allDepartments.value.find(
        (d: any) => String(d.id) === String(props.departmentId),
      )?.name || '';
    const orderData = buildOrderData();
    if (!orderData) {
      ElMessage.warning('订单数据构造失败');
      submitting.value = false;
      return;
    }
    const pendingPayload = {
      ...orderData,
      customer_name: props.customer?.real_name || props.customer?.name || null,
      customer_phone: props.customer?.phone || null,
      order_type: 'card_upgrade',
      cashier_data: {
        old_cards: selectedOldCards.value,
        new_card: selectedNewCard.value,
        paymentMethod: paymentMethod.value,
        paidAmount: paidAmount.value || 0,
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
    await CashierOrderService.savePendingOrder(pendingPayload as any);
    ElMessage.success('挂单成功');
    handleReset();
    emit('order-pending');
  } catch (error: any) {
    ElMessage.error(error?.message || '挂单失败');
  } finally {
    submitting.value = false;
  }
};

const handleCancel = () => {
  handleReset();
};

const handleReset = () => {
  selectedOldCards.value = [];
  selectedNewCard.value = null;
  paidAmount.value = 0;
  paymentMethod.value = 'cash';
  remark.value = '';
  servicePersonPerformance.value = [];
  managerPerformance.value = [];
  departmentPerformance.value = [];
  itemPerformances.value = [];
  personCounts.value = [];
};

// ===== 生命周期 =====
onMounted(() => {
  loadBaseData();
});

// customerId 变化时重新加载顾客旧卡
watch(
  () => props.customerId,
  () => {
    loadCustomerOldCards();
  },
  { immediate: true },
);

// 监听欠款变化，实时更新业绩分成数据
watch(debtAmount, () => {
  updatePerformanceData();
});

// 监听应收补差变化（旧卡折算调整或新卡售价变化时），重新计算业绩
watch(receivableAmount, () => {
  if (
    servicePersonPerformance.value.length > 0 ||
    managerPerformance.value.length > 0 ||
    departmentPerformance.value.length > 0
  ) {
    autoCalculatePerformance();
  }
});

// 新卡切换为非充值卡时，若当前选了 to_balance 则自动回退到 debt
watch(isNewCardRecharge, (isRecharge) => {
  if (!isRecharge && excessHandleType.value === 'to_balance') {
    excessHandleType.value = 'debt';
    ElMessage.warning('当前新卡非充值卡，已切换为挂账预收');
  }
});

// 多余金额消失时（如调整旧卡折算价）重置处理方式
watch(hasExcessAmount, (has) => {
  if (!has) {
    excessHandleType.value = 'debt';
  }
});
</script>

<template>
  <div v-loading="dataLoading || cardLoading" class="transfer-card-panel">
    <ElRow :gutter="12" class="main-row">
      <!-- 左侧:旧卡折算 + 新卡选择 + 业绩 -->
      <ElCol :span="17" class="left-column">
        <!-- 转卡折算（旧卡 + 新卡 统一区块） -->
        <ElCard class="selection-card">
          <template #header>
            <div class="card-header">
              <span class="card-title">
                <ArrowRightLeft style="width: 16px; height: 16px" />
                转卡折算
                <ElTag v-if="selectedOldCards.length > 0" type="warning" size="small" effect="light">
                  旧卡 {{ selectedOldCards.length }} 张
                </ElTag>
                <ElTag v-if="selectedNewCard" type="primary" size="small" effect="light">
                  新卡已选
                </ElTag>
              </span>
              <div class="header-actions">
                <ElButton type="primary" size="small" @click="openCardUpgradeSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  选择旧卡/新卡
                </ElButton>
              </div>
            </div>
          </template>

          <ElEmpty
            v-if="selectedOldCards.length === 0 && !selectedNewCard"
            description="请选择要折算的旧卡和新卡"
            :image-size="60"
          />

          <div v-else>
            <ElRow :gutter="12">
              <!-- 左：旧卡列表 -->
              <ElCol :span="14">
                <div v-if="selectedOldCards.length === 0" class="empty-sub">未选择旧卡</div>
                <div v-else class="selected-cards-list">
                  <div
                    v-for="(card, index) in selectedOldCards"
                    :key="card.id"
                    class="selected-card-item old-card-item"
                  >
                    <!-- 旧卡头部：图标 + 名称 + 类型标签 + 卡号 + 删除按钮 -->
                    <div class="selected-card-header">
                      <div class="selected-card-title">
                        <div class="card-type-icon" :style="{ backgroundColor: getCardTypeColor(card.card_type) + '20', color: getCardTypeColor(card.card_type) }">
                          <component :is="getCardTypeIcon(card.card_type)" style="width: 18px; height: 18px" />
                        </div>
                        <span class="card-name-text">{{ card.card_name || '未命名卡' }}</span>
                        <ElTag :type="getCardTypeTag(card.card_type)" size="small" effect="light">
                          {{ getCardTypeLabel(card.card_type) }}
                        </ElTag>
                        <span class="card-no-text">卡号：{{ card.card_no || card.id }}</span>
                      </div>
                      <ElButton type="danger" size="small" link @click="removeOldCard(index)">
                        <Trash2 style="width: 16px; height: 16px" />
                      </ElButton>
                    </div>

                    <!-- 旧卡底部：折算价 -->
                    <div class="selected-card-footer">
                      <div class="footer-fields">
                        <div class="field-item">
                          <span class="field-label">原始折算</span>
                          <span class="field-value muted">¥{{ Number(card._original || 0).toFixed(2) }}</span>
                        </div>
                        <div class="field-item">
                          <span class="field-label">折算价</span>
                          <ElInputNumber
                            v-model="card.remaining_value"
                            :min="0"
                            :precision="2"
                            :step="1"
                            :controls="false"
                            size="small"
                            class="field-input"
                            @change="onRemainingValueChange(card)"
                            @focus="selectAllOnFocus"
                          />
                          <ElTag v-if="isOldCardAdjusted(card)" type="warning" size="small" effect="dark" style="margin-left: 4px">
                            已调整
                          </ElTag>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </ElCol>

              <!-- 右：新卡展示 -->
              <ElCol :span="10">
                <div v-if="!selectedNewCard" class="empty-sub">未选择新卡</div>
                <div v-else class="selected-cards-list">
                  <div
                    class="selected-card-item"
                    :class="{ 'is-free': selectedNewCard.is_free_card }"
                  >
                    <!-- 卡片头部：图标 + 名称 + 类型标签 + 删除按钮 -->
                    <div class="selected-card-header">
                      <div class="selected-card-title">
                        <div class="card-type-icon" :style="{ backgroundColor: getCardTypeColor(selectedNewCard.card_type) + '20', color: getCardTypeColor(selectedNewCard.card_type) }">
                          <component :is="getCardTypeIcon(selectedNewCard.card_type)" style="width: 18px; height: 18px" />
                        </div>
                        <span class="card-name-text">{{ selectedNewCard.card_name }}</span>
                        <ElTag :type="getCardTypeTag(selectedNewCard.card_type)" size="small" effect="light">
                          {{ getCardTypeLabel(selectedNewCard.card_type) }}
                        </ElTag>
                        <ElTag v-if="selectedNewCard.is_free_card" type="danger" size="small" effect="dark">
                          <Sparkles style="width: 10px; height: 10px; margin-right: 2px" />
                          自由组卡
                        </ElTag>
                      </div>
                      <ElButton type="danger" size="small" link @click="removeNewCard">
                        <Trash2 style="width: 16px; height: 16px" />
                      </ElButton>
                    </div>

                    <!-- 卡片内容：包含项摘要 -->
                    <div v-if="selectedNewCard.items && selectedNewCard.items.length > 0" class="selected-card-items">
                      <template v-if="selectedNewCard.card_type === 1">
                        <span class="item-summary-tag" v-if="selectedNewCard.bonus_rule">
                          <Gift style="width: 11px; height: 11px" /> 赠送规则已配置
                        </span>
                        <span v-else class="item-summary-tag muted">无赠送规则</span>
                      </template>
                      <template v-else-if="selectedNewCard.card_type === 2">
                        <span class="item-summary-tag" v-for="(it, i) in selectedNewCard.items.filter((x: any) => x.item_type === 1)" :key="i">
                          {{ it.service?.name || getServiceName(it.service_id) }} ×{{ it.times }}
                        </span>
                      </template>
                      <template v-else-if="selectedNewCard.card_type === 3">
                        <span class="item-summary-tag" v-for="(it, i) in selectedNewCard.items.filter((x: any) => x.item_type === 1)" :key="`s${i}`">
                          {{ it.service?.name || getServiceName(it.service_id) }} ×{{ it.times }}
                        </span>
                        <span class="item-summary-tag" v-for="(it, i) in selectedNewCard.items.filter((x: any) => x.item_type === 2)" :key="`p${i}`">
                          {{ it.product?.name || getProductName(it.product_id) }} ×{{ it.qty }}
                        </span>
                        <span class="item-summary-tag" v-for="(it, i) in selectedNewCard.items.filter((x: any) => x.item_type === 3)" :key="`b${i}`">
                          储值 ¥{{ Number(it.balance_amount || 0).toFixed(0) }}
                        </span>
                      </template>
                      <template v-else-if="selectedNewCard.card_type === 4">
                        <span class="item-summary-tag" v-for="(it, i) in selectedNewCard.items.filter((x: any) => x.item_type === 4)" :key="i">
                          {{ getDeptName(it.dept_id) }} {{ it.limit_times > 0 ? `(限${it.limit_times}次)` : '(不限)' }}
                        </span>
                      </template>
                    </div>

                    <!-- 卡片底部：金额 + 员工选择 -->
                    <div class="selected-card-footer">
                      <div class="footer-fields">
                        <div class="field-item">
                          <span class="field-label">原价</span>
                          <span class="field-value muted">¥{{ Number(selectedNewCard.original_price || 0).toFixed(2) }}</span>
                        </div>
                        <div class="field-item">
                          <span class="field-label">售价</span>
                          <ElInputNumber
                            v-model="selectedNewCard.sale_price"
                            :min="0"
                            :precision="2"
                            :step="1"
                            :controls="false"
                            size="small"
                            class="field-input"
                            :disabled="!selectedNewCard.is_modifiable"
                            @focus="selectAllOnFocus"
                          />
                        </div>
                        <div class="field-item" v-if="selectedNewCard.card_type === 1">
                          <span class="field-label">赠送</span>
                          <ElInputNumber
                            v-model="selectedNewCard.gift_amount"
                            :min="0"
                            :precision="2"
                            :step="1"
                            :controls="false"
                            size="small"
                            class="field-input"
                            :disabled="selectedNewCard.is_gift_forbidden"
                            @focus="selectAllOnFocus"
                          />
                        </div>
                        <div class="field-item">
                          <span class="field-label">有效期</span>
                          <span class="field-value">{{ selectedNewCard.valid_days }}天</span>
                        </div>
                      </div>
                      <div class="footer-actions">
                        <ElButton
                          size="small"
                          link
                          :type="(selectedNewCard.employee_ids || []).length > 0 ? 'primary' : 'info'"
                          @click="openEmployeeSelector('servicePerson')"
                        >
                          <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                          {{ getEmployeeNames(selectedNewCard.employee_ids, '选择服务人') }}
                        </ElButton>
                        <ElButton
                          size="small"
                          link
                          :type="(selectedNewCard.manager_ids || []).length > 0 ? 'primary' : 'info'"
                          @click="openEmployeeSelector('manager')"
                        >
                          <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                          {{ getEmployeeNames(selectedNewCard.manager_ids, '选择管理人') }}
                        </ElButton>
                      </div>
                    </div>
                  </div>
                </div>
              </ElCol>
            </ElRow>

            <!-- 汇总行 -->
            <div class="conversion-summary">
              <span class="summary-item">
                <span class="summary-label">旧卡折算合计</span>
                <b class="amount-warning">¥{{ totalConversion.toFixed(2) }}</b>
              </span>
              <span class="summary-item">
                <span class="summary-label">新卡售价</span>
                <b class="summary-value-primary">¥{{ newCardPrice.toFixed(2) }}</b>
              </span>
              <span class="summary-item">
                <span class="summary-label">应收补差</span>
                <b class="summary-value-highlight">¥{{ receivableAmount.toFixed(2) }}</b>
              </span>
            </div>
          </div>
        </ElCard>

        <!-- 业绩分成 -->
        <ElCard class="performance-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><PieChart style="width: 16px; height: 16px" /> 业绩分成</span>
              <div class="header-actions">
                <ElButton size="small" @click="openPersonCountDialog" :disabled="receivableAmount === 0">
                  <UserRound style="width: 14px; height: 14px; margin-right: 4px" />
                  人次设置
                </ElButton>
                <ElButton type="primary" size="small" @click="openAllocationDialog" :disabled="receivableAmount === 0">
                  业绩分配
                </ElButton>
              </div>
            </div>
          </template>
          <!-- 无补差金额时提示 -->
          <ElAlert
            v-if="receivableAmount === 0"
            type="info"
            :closable="false"
            show-icon
          >
            <template #title>
              <span style="display: inline-flex; align-items: center; gap: 4px;">
                <Info style="width: 14px; height: 14px" />
                无补差金额，无需业绩分成
              </span>
            </template>
            <template #default>
              旧卡折算总额已抵扣新卡售价，客户无需补差，故不产生业绩。
            </template>
          </ElAlert>
          <template v-else>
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
          </template>
        </ElCard>
      </ElCol>

      <!-- 右侧:结算信息 -->
      <ElCol :span="7">
        <ElCard class="payment-card" shadow="hover">
          <template #header>
            <span class="card-title"><Wallet style="width: 16px; height: 16px" /> 结算信息</span>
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
                  <span class="amount-label">新卡售价</span>
                  <span class="amount-value primary">{{ formatMoney(newCardPrice) }}</span>
                </div>
                <div class="amount-item">
                  <span class="amount-label">旧卡折算</span>
                  <span class="amount-value warning">{{ formatMoney(totalConversion) }}</span>
                </div>
              </div>

              <div class="amount-row">
                <div class="amount-item">
                  <span class="amount-label">应收补差</span>
                  <span class="amount-value primary amount-highlight">{{ formatMoney(receivableAmount) }}</span>
                </div>
                <div class="amount-item">
                  <span class="amount-label">实付金额</span>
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
                    <ElTooltip content="填入应收补差" placement="top">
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
              </div>

              <!-- 多余金额处理（仅 excessAmount > 0 时显示） -->
              <template v-if="hasExcessAmount">
                <div class="amount-row excess-row">
                  <div class="amount-item">
                    <span class="amount-label">
                      <AlertTriangle style="width: 14px; height: 14px; vertical-align: middle" />
                      多余金额
                    </span>
                    <span class="amount-value excess-value">+{{ formatMoney(excessAmount) }}</span>
                  </div>
                </div>

                <div class="excess-handle-block">
                  <div class="excess-handle-title">处理方式</div>
                  <ElRadioGroup v-model="excessHandleType" size="small">
                    <ElRadioButton value="debt">挂账预收</ElRadioButton>
                    <ElRadioButton value="cash">现金退还</ElRadioButton>
                    <ElRadioButton
                      value="to_balance"
                      :disabled="!isNewCardRecharge"
                    >
                      转新卡余额
                    </ElRadioButton>
                  </ElRadioGroup>

                  <!-- 退款方式（仅 cash 时显示） -->
                  <div v-if="excessHandleType === 'cash'" class="refund-method-row">
                    <span class="refund-label">退款方式</span>
                    <ElSelect v-model="excessRefundMethod" size="small" style="width: 130px">
                      <ElOption label="现金" value="cash" />
                      <ElOption label="微信" value="wechat" />
                      <ElOption label="支付宝" value="alipay" />
                    </ElSelect>
                  </div>

                  <!-- 处理方式说明 -->
                  <div class="excess-tip">
                    <span v-if="excessHandleType === 'debt'">挂账至顾客欠款台账（退卡待付），由财务后续核销</span>
                    <span v-else-if="excessHandleType === 'cash'">记录退款方式，由财务后续审核付款</span>
                    <span v-else-if="excessHandleType === 'to_balance'">直接加到新卡余额（仅充值卡可用）</span>
                  </div>
                </div>
              </template>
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
              <ElButton
                type="primary"
                size="default"
                class="btn-confirm"
                :loading="submitting"
                @click="handleSubmit"
              >
                <Check class="btn-icon" />
                确认结算
              </ElButton>
              <ElButton
                size="default"
                class="btn-cancel"
                :disabled="submitting"
                @click="handleCancel"
              >
                <X class="btn-icon" />
                取消
              </ElButton>
              <ElButton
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

    <!-- 转卡选择对话框（左旧卡多选 / 右新卡单选 + 自由组卡） -->
    <ElDialog
      v-model="cardUpgradeSelectorVisible"
      title="转卡选择"
      width="1100px"
      :close-on-click-modal="false"
    >
      <ElRow :gutter="16">
        <!-- 左：旧卡多选 -->
        <ElCol :span="12">
          <div class="selector-col-title">
            <Coins style="width: 14px; height: 14px" />
            选择旧卡（多选）
            <span class="selector-col-tip">共 {{ customerOldCards.length }} 张 / 已选 {{ tempSelectedOldCardIds.length }} 张</span>
          </div>
          <ElEmpty v-if="customerOldCards.length === 0" description="该顾客暂无可转旧卡" :image-size="60" />
          <div v-else class="card-selector-grid old-card-grid">
            <ElTooltip
              v-for="card in customerOldCards"
              :key="card.id"
              placement="top"
              :show-after="300"
              :disabled="buildItemsDetail(card).length === 0"
            >
              <template #content>
                <div class="card-tooltip-content">
                  <div v-for="(line, idx) in buildItemsDetail(card)" :key="idx">{{ line }}</div>
                </div>
              </template>
              <div
                class="card-selector-item"
                :class="{
                  'is-selected': tempSelectedOldCardIds.includes(card.id),
                  'is-disabled': isOldCardAlreadySelected(card.id),
                }"
                @click="!isOldCardAlreadySelected(card.id) && toggleOldCardSelection(card.id)"
              >
                <div class="selector-item-header">
                  <div
                    class="selector-item-icon"
                    :style="{
                      backgroundColor: getCardTypeColor(card.card_type) + '20',
                      color: getCardTypeColor(card.card_type),
                    }"
                  >
                    <component :is="getCardTypeIcon(card.card_type)" style="width: 20px; height: 20px" />
                  </div>
                  <div class="selector-item-info">
                    <div class="selector-item-name">{{ getCardDisplayName(card) }}</div>
                    <ElTag :type="getCardTypeTag(card.card_type)" size="small" effect="light">
                      {{ getCardTypeLabel(card.card_type) }}
                    </ElTag>
                  </div>
                  <div v-if="tempSelectedOldCardIds.includes(card.id)" class="selector-check">
                    <Check style="width: 16px; height: 16px" />
                  </div>
                </div>
                <div class="selector-item-body">
                  <div class="selector-item-price">
                    <span class="price-label">余额</span>
                    <span class="price-value">¥{{ Number(card.balance || card.remaining_value || 0).toFixed(2) }}</span>
                  </div>
                  <div class="selector-item-meta">
                    <span>{{ getOldCardValidityText(card) }}</span>
                  </div>
                </div>
                <div class="selector-item-summary">
                  <span class="summary-label">包含：</span>
                  <span class="summary-text" :title="buildItemsDetail(card).join('\n')">
                    {{ buildItemsSummary(card) }}
                  </span>
                </div>
                <div class="selector-item-tags">
                  <span class="tag-mini">卡号 {{ card.card_no || card.id }}</span>
                </div>
                <div v-if="isOldCardAlreadySelected(card.id)" class="card-disabled-mask">
                  <span>已选择</span>
                </div>
              </div>
            </ElTooltip>
          </div>
        </ElCol>

        <!-- 右：新卡单选 + 自由组卡 -->
        <ElCol :span="12">
          <div class="selector-col-title">
            <Sparkles style="width: 14px; height: 14px" />
            选择新卡（单选）
            <ElButton size="small" type="warning" plain @click="openFreeCardDialog">
              <Sparkles style="width: 12px; height: 12px; margin-right: 4px" />
              自由组卡
            </ElButton>
          </div>

          <!-- 已选新卡预览（固定卡或自由卡） -->
          <div v-if="tempSelectedNewCard" class="temp-new-card-preview">
            <div class="card-type-icon" :style="{ backgroundColor: getCardTypeColor(tempSelectedNewCard.card_type) + '20', color: getCardTypeColor(tempSelectedNewCard.card_type) }">
              <component :is="getCardTypeIcon(tempSelectedNewCard.card_type)" style="width: 16px; height: 16px" />
            </div>
            <span class="preview-name">{{ tempSelectedNewCard.card_name }}</span>
            <ElTag :type="getCardTypeTag(tempSelectedNewCard.card_type)" size="small" effect="light">
              {{ getCardTypeLabel(tempSelectedNewCard.card_type) }}
            </ElTag>
            <ElTag v-if="tempSelectedNewCard.is_free_card" type="danger" size="small" effect="dark">
              自由组卡
            </ElTag>
            <span class="preview-price">¥{{ Number(tempSelectedNewCard.sale_price || 0).toFixed(2) }}</span>
            <ElButton link type="danger" size="small" @click="clearTempNewCard">
              <X style="width: 14px; height: 14px" />
            </ElButton>
          </div>

          <!-- 类型筛选 + 搜索 -->
          <div class="card-selector-toolbar">
            <ElRadioGroup v-model="cardTypeFilter" size="small" class="type-tabs">
              <ElRadioButton value="all">全部</ElRadioButton>
              <ElRadioButton :value="1">充值卡</ElRadioButton>
              <ElRadioButton :value="2">疗程卡</ElRadioButton>
              <ElRadioButton :value="3">套餐卡</ElRadioButton>
              <ElRadioButton :value="4">时效卡</ElRadioButton>
            </ElRadioGroup>
            <ElInput
              v-model="cardSearchKeyword"
              placeholder="搜索卡名称/编码"
              size="small"
              clearable
              class="search-input"
            />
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
                  <div v-for="(line, idx) in buildItemsDetail(card)" :key="idx">{{ line }}</div>
                  <div v-if="card.card_code">卡编码：{{ card.card_code }}</div>
                  <div v-if="card.sale_department_ids?.length">限定销售部门：{{ card.sale_department_ids.map((id:any) => getDeptName(id)).join('、') }}</div>
                  <div v-if="card.consume_department_ids?.length">限定消费部门：{{ card.consume_department_ids.map((id:any) => getDeptName(id)).join('、') }}</div>
                  <div v-if="card.description">说明：{{ card.description }}</div>
                </div>
              </template>
              <div
                class="card-selector-item"
                :class="{
                  'is-selected': tempSelectedNewCard && !tempSelectedNewCard.is_free_card && tempSelectedNewCard.def_id === card.id,
                }"
                @click="toggleCardSelection(card.id)"
              >
                <div class="selector-item-header">
                  <div class="selector-item-icon" :style="{ backgroundColor: getCardTypeColor(card.card_type) + '20', color: getCardTypeColor(card.card_type) }">
                    <component :is="getCardTypeIcon(card.card_type)" style="width: 20px; height: 20px" />
                  </div>
                  <div class="selector-item-info">
                    <div class="selector-item-name">{{ getCardDisplayName(card) }}</div>
                    <ElTag :type="getCardTypeTag(card.card_type)" size="small" effect="light">
                      {{ getCardTypeLabel(card.card_type) }}
                    </ElTag>
                  </div>
                  <div v-if="tempSelectedNewCard && !tempSelectedNewCard.is_free_card && tempSelectedNewCard.def_id === card.id" class="selector-check">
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
                <div class="selector-item-summary">
                  <span class="summary-label">包含：</span>
                  <span class="summary-text" :title="buildItemsDetail(card).join('\n')">
                    {{ buildItemsSummary(card) }}
                  </span>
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
                <div class="selector-item-rules">
                  <ElTag v-if="card.card_type === 4" size="small" type="info" effect="plain">
                    {{ getUseRuleText(card.use_rule_type) }}
                  </ElTag>
                  <ElTag v-if="card.card_type === 4 && Number(card.max_use_count) > 0" size="small" type="info" effect="plain">
                    限{{ card.max_use_count }}次
                  </ElTag>
                  <ElTag v-if="card.card_type === 4 && Number(card.use_interval) > 0" size="small" type="info" effect="plain">
                    间隔{{ card.use_interval }}小时
                  </ElTag>
                </div>
                <div v-if="card.description" class="selector-item-desc">
                  {{ card.description }}
                </div>
              </div>
            </ElTooltip>
          </div>
        </ElCol>
      </ElRow>
      <template #footer>
        <ElButton @click="cardUpgradeSelectorVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="calcLoading" @click="confirmCardUpgradeSelection">
          确认选择（旧卡 {{ tempSelectedOldCardIds.length }} 张 / 新卡 {{ tempSelectedNewCard ? '已选' : '未选' }}）
        </ElButton>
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
      <ElAlert
        type="warning"
        :closable="false"
        show-icon
        style="margin-bottom: 12px"
      >
        <template #title>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <Info style="width: 14px; height: 14px" />
            转卡升级仅允许1张新卡，确认后将覆盖之前的新卡选择
          </span>
        </template>
      </ElAlert>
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
                    <ElButton type="danger" size="default" link @click="removeFreeCardItem(Number(i))">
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
      <ElAlert
        type="info"
        :closable="false"
        show-icon
        style="margin-bottom: 12px"
      >
        <template #title>
          <span style="display: inline-flex; align-items: center; gap: 4px;">
            <Info style="width: 14px; height: 14px" />
            业绩基数 = 应收补差金额 ¥{{ receivableAmount.toFixed(2) }}（非新卡全价）
          </span>
        </template>
      </ElAlert>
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
.transfer-card-panel {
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

.card-name-text {
  font-weight: 500;
}

.card-no-text {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  font-family: 'Courier New', monospace;
}

.amount-warning {
  color: var(--el-color-warning);
  font-weight: 600;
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

.old-card-item {
  border-left: 3px solid var(--el-color-warning);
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
  width: 110px !important;
}

:deep(.field-input .el-input__wrapper) {
  padding: 0 8px;
}

.footer-actions {
  display: flex;
  gap: 4px;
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

.amount-highlight {
  font-size: 18px;
  position: relative;
}

.amount-highlight::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -2px;
  height: 2px;
  background: var(--el-color-primary);
  border-radius: 1px;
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

/* ===== 卡种选择器 ===== */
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

/* ===== 合并弹窗：左右列小标题 ===== */
.selector-col-title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  margin-bottom: 10px;
}

.selector-col-tip {
  font-size: 12px;
  font-weight: 400;
  color: var(--el-text-color-secondary);
  margin-left: 4px;
}

/* ===== 合并弹窗右列：已选新卡预览条 ===== */
.temp-new-card-preview {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  margin-bottom: 10px;
  background: var(--el-color-primary-light-9);
  border: 1px solid var(--el-color-primary-light-7);
  border-radius: 8px;
  font-size: 13px;
}

.temp-new-card-preview .card-type-icon {
  width: 26px;
  height: 26px;
  border-radius: 6px;
}

.preview-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.preview-price {
  margin-left: auto;
  font-weight: 600;
  color: var(--el-color-primary);
}

/* ===== 主面板统一区块：子空态 / 汇总行 ===== */
.empty-sub {
  text-align: center;
  color: var(--el-text-color-placeholder);
  font-size: 13px;
  padding: 32px 0;
  background: var(--el-fill-color-light);
  border-radius: 8px;
}

.conversion-summary {
  display: flex;
  gap: 32px;
  align-items: center;
  flex-wrap: wrap;
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px dashed var(--el-border-color-lighter);
  font-size: 13px;
}

.summary-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

.summary-label {
  color: var(--el-text-color-secondary);
}

.summary-value-primary {
  color: var(--el-color-primary);
  font-weight: 600;
}

.summary-value-highlight {
  color: var(--el-color-danger);
  font-weight: 600;
  font-size: 15px;
}

.card-selector-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
  max-height: 380px;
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
  opacity: 0.6;
  cursor: not-allowed;
  background: var(--el-fill-color-light);
}

.card-selector-item.is-disabled:hover {
  transform: none;
  box-shadow: none;
  border-color: var(--el-border-color);
}

.card-disabled-mask {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.06);
  border-radius: 8px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
  pointer-events: none;
}

.old-card-grid {
  grid-template-columns: repeat(1, 1fr);
  max-height: 460px;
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
  line-height: 1.7;
  font-size: 12px;
  max-width: 280px;
}

.card-tooltip-content div {
  word-break: break-all;
}

.selector-item-summary {
  display: flex;
  gap: 4px;
  align-items: baseline;
  margin-top: 8px;
  padding-top: 8px;
  border-top: 1px dashed var(--el-border-color-lighter);
  font-size: 12px;
  line-height: 1.5;
}

.selector-item-summary .summary-label {
  color: var(--el-text-color-secondary);
  white-space: nowrap;
  flex-shrink: 0;
}

.selector-item-summary .summary-text {
  color: var(--el-text-color-regular);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  min-width: 0;
}

.selector-item-rules {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  margin-top: 8px;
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

/* ===== 业绩表格 ===== */
.performance-name {
  font-size: 13px;
  color: var(--el-text-color-primary);
}

.text-gray {
  color: var(--el-text-color-secondary);
}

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

/* 业绩分成卡片 header 按钮组间距 */
.performance-card .header-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* ===== 多余金额处理区块 ===== */
.excess-row {
  background: #fff7e6;
  border: 1px dashed #faad14;
  border-radius: 4px;
  padding: 6px 10px;
}

.excess-value {
  color: #faad14;
  font-weight: 600;
}

.excess-handle-block {
  margin: 8px 0 12px;
  padding: 10px 12px;
  background: #fafafa;
  border-radius: 6px;
}

.excess-handle-title {
  font-size: 13px;
  color: #666;
  margin-bottom: 8px;
}

.refund-method-row {
  margin-top: 8px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.refund-label {
  font-size: 13px;
  color: #666;
}

.excess-tip {
  margin-top: 8px;
  font-size: 12px;
  color: #999;
}

</style>
