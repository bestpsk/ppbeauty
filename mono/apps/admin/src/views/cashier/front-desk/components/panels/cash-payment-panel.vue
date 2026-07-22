<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';

import {
  ElAlert,
  ElAvatar,
  ElButton,
  ElCard,
  ElCol,
  ElDialog,
  ElEmpty,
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
  AlertTriangle,
  Banknote,
  Building2,
  Check,
  CircleUser,
  Coins,
  CreditCard,
  FileCheck,
  FileText,
  LayoutGrid,
  MessageSquare,
  PencilLine,
  PieChart,
  Plus,
  Printer,
  ScanLine,
  Ticket,
  Trash2,
  User,
  UserRound,
  Wallet,
  Wrench,
  X,
} from 'lucide-vue-next';

import { CashierOrderService } from '#/api/cashier/order';
import { requestClient } from '#/api/request';
import { StoreService } from '#/api/system/store';
import { useSiteConfigStore } from '#/store/modules/site-config';
import { useStoreStore } from '#/store/modules/store';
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

// 加载当前门店详情（地址、电话等）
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
    console.error('加载门店详情失败', e);
    currentStoreInfo.value = {};
  }
};

// 当前门店变化时重新加载门店详情
watch(
  () => storeStore.currentStoreId,
  () => {
    loadCurrentStoreInfo();
  },
  { immediate: true },
);

// ===== 编辑模式：加载订单回填 =====
const editOrderData = ref<any>(null);

// ===== 数据加载 =====
const allProjects = ref<any[]>([]);
const allProducts = ref<any[]>([]);
const allEmployees = ref<any[]>([]);
const allDepartments = ref<any[]>([]);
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
    const [projectRes, productRes, deptRes] = await Promise.all([
      requestClient.get('/catalog/service', { params: { page: 1, page_size: 999 } }),
      requestClient.get('/catalog/product', { params: { page: 1, page_size: 999 } }),
      requestClient.get('/hr/dept'),
    ]);
    allProjects.value = extractList(projectRes);
    allProducts.value = extractList(productRes);
    allDepartments.value = extractList(deptRes);
    await loadEmployees();
  } catch (e) {
    console.error('加载数据失败', e);
  } finally {
    dataLoading.value = false;
  }
};

const loadEmployees = async () => {
  try {
    const params: Record<string, any> = { page: 1, limit: 999 };
    const res = await requestClient.get('/hr/employee', { params });
    allEmployees.value = extractList(res);
  } catch (e) {
    console.error('加载员工列表失败', e);
    allEmployees.value = [];
  }
};

// ===== 已选项目/产品 =====
const selectedProjects = ref<any[]>([]);
const selectedProducts = ref<any[]>([]);

// ===== 对话框可见性 =====
const projectDialogVisible = ref(false);
const productDialogVisible = ref(false);
const employeeDialogVisible = ref(false);
const consultantDialogVisible = ref(false);
const allocationDialogVisible = ref(false);
const personCountDialogVisible = ref(false);
const showCalculator = ref(false);
const showPrintDialog = ref(false);

// ===== 临时选择 =====
const tempSelectedProjects = ref<any[]>([]);
const tempSelectedProducts = ref<any[]>([]);
const tempSelectedEmployees = ref<any[]>([]);
const tempSelectedConsultant = ref<any>(null);
const allocationData = ref<any[]>([]);
const personCountData = ref<any[]>([]);

// ===== 员工选择状态 =====
const currentEmployeeTarget = ref<any>(null);
const currentEmployeeTargetType = ref<'project' | 'product'>('project');
const currentSelectorType = ref<'manager' | 'servicePerson'>('servicePerson');

// ===== 搜索/筛选 =====
const projectSearchKeyword = ref('');
const projectCategoryFilterType = ref('all');
const productSearchKeyword = ref('');
const productCategoryFilterType = ref('all');
const employeeSearchKeyword = ref('');
const departmentFilterType = ref('all');

// ===== 计算器 =====
const calcDisplay = ref('0');
const calcCurrent = ref('');
const calcPrevious = ref('');
const calcOperator = ref('');
const calcJustCalculated = ref(false);

// ===== 结算信息 =====
const discount = ref(100);
const paidAmount = ref(0);
const paymentMethod = ref('cash');
const voucherNo = ref('');
const remark = ref('');
const consultantId = ref<any>(null);
const consultantName = ref('');
const orderNo = ref('');

// ===== 业绩数据 =====
const servicePersonPerformance = ref<any[]>([]);
const managerPerformance = ref<any[]>([]);
const departmentPerformance = ref<any[]>([]);
const itemPerformances = ref<any[]>([]);
const personCounts = ref<any[]>([]);

// ===== 初始化项目数据 =====
const initProjectData = (project: any) => {
  const quantity = project.quantity || 1;
  const unitPrice = project.unitPrice || project.standard_price || project.price || 0;
  const totalPrice = quantity * unitPrice;
  return {
    ...project,
    itemType: 'project',
    uniqueId:
      project.uniqueId ||
      `project-${Date.now()}-${Math.random().toString(36).slice(2, 11)}`,
    quantity,
    unitPrice,
    totalPrice,
    accountPrice: project.accountPrice ?? totalPrice,
    cardConsumption: totalPrice,
    manualFee: project.manualFee || 0,
    employeeIds: project.employeeIds || [],
    managerIds: project.managerIds || [],
  };
};

// ===== 初始化产品数据 =====
const initProductData = (product: any) => {
  const quantity = product.quantity || 1;
  const unitPrice = product.unitPrice || product.sale_price || product.price || 0;
  const totalPrice = quantity * unitPrice;
  return {
    ...product,
    itemType: 'product',
    quantity,
    unitPrice,
    totalPrice,
    accountPrice: product.accountPrice ?? totalPrice,
    cardConsumption: product.cardConsumption ?? totalPrice,
    manualFee: product.manualFee || 0,
    employeeIds: product.employeeIds || [],
    managerIds: product.managerIds || [],
  };
};

// ===== 编辑模式：加载订单并回填表单 =====
const loadOrderForEdit = async (orderId: string) => {
  if (!orderId) return;
  try {
    const res = await CashierOrderService.get(orderId);
    const order = res?.data ?? res;
    if (!order) return;

    editOrderData.value = order;

    // 映射订单明细 → 已选项目/产品
    const items = order.order_item || order.orderItem || [];
    const projects: any[] = [];
    const products: any[] = [];
    items.forEach((item: any) => {
      const mapped = {
        id: item.item_id,
        uniqueId: `${item.item_type}-${item.id || item.item_id}`,
        project_name: item.item_name,
        product_name: item.item_name,
        name: item.item_name,
        code: item.item_code,
        quantity: Number(item.quantity) || 1,
        unitPrice: Number(item.unit_price) || 0,
        totalPrice: Number(item.total_price) || 0,
        accountPrice: Number(item.account_price) || 0,
        cardConsumption: Number(item.card_consumption) || 0,
        employeeIds: Array.isArray(item.employee_ids) ? item.employee_ids : [],
        managerIds: Array.isArray(item.manager_ids) ? item.manager_ids : [],
      };
      if (item.item_type === 'product') {
        products.push(initProductData(mapped));
      } else {
        projects.push(initProjectData(mapped));
      }
    });
    selectedProjects.value = projects;
    selectedProducts.value = products;

    // 映射业绩分成 → itemPerformances
    const perfs = order.performance || [];
    itemPerformances.value = perfs.map((p: any) => ({
      type: p.person_type,
      projectId: p.item_id,
      itemType: p.item_type,
      employeeId: p.employee_id,
      employeeName: p.employee_name || '',
      departmentId: p.department_id || null,
      departmentName: p.department_name || '',
      projectName: p.item_name || '',
      ratio: Number(p.ratio) || 0,
      salesPerformance: Number(p.sales_performance) || 0,
      commissionablePerformance: Number(p.commissionable_performance) || 0,
      performanceWage: Number(p.performance_wage) || 0,
      consumption: Number(p.consumption) || 0,
      manualWage: Number(p.manual_wage) || 0,
      projectCount: Number(p.project_count) || 0,
    }));

    // 回填主表字段
    discount.value = Number(order.discount) || 100;
    paidAmount.value = Number(order.paid_amount) || 0;
    paymentMethod.value = order.payment_method || 'wechat';
    voucherNo.value = order.voucher_no || '';
    remark.value = order.remark || '';

    // 清空人次统计（由用户重新分配或保留原值）
    personCounts.value = order.person_counts || [];
  } catch (e) {
    console.error('加载订单详情失败', e);
    ElMessage.error('加载订单详情失败');
  }
};

// ===== 金额联动计算 =====
const calculateProjectAmounts = (project: any, field: string, value: number) => {
  const index = selectedProjects.value.findIndex(
    (p) => p.uniqueId === project.uniqueId,
  );
  if (index === -1) return;
  const originalProject = selectedProjects.value[index];

  if (field === 'quantity') {
    const newQuantity = Math.max(1, value || 1);
    const unitPrice = originalProject.unitPrice || 0;
    originalProject.quantity = newQuantity;
    originalProject.totalPrice = newQuantity * unitPrice;
    originalProject.cardConsumption = originalProject.totalPrice;
    originalProject.accountPrice = newQuantity * unitPrice;
  } else if (field === 'unitPrice') {
    originalProject.unitPrice = Math.max(0, value || 0);
    originalProject.totalPrice =
      (originalProject.quantity || 1) * originalProject.unitPrice;
    originalProject.cardConsumption = originalProject.totalPrice;
    originalProject.accountPrice = originalProject.totalPrice;
  } else if (field === 'totalPrice') {
    originalProject.totalPrice = Math.max(0, value || 0);
    originalProject.unitPrice =
      originalProject.quantity > 0
        ? originalProject.totalPrice / originalProject.quantity
        : 0;
    originalProject.cardConsumption = originalProject.totalPrice;
    originalProject.accountPrice = originalProject.totalPrice;
  } else if (field === 'cardConsumption') {
    originalProject.cardConsumption = Math.max(0, value || 0);
  } else if (field === 'manualFee') {
    originalProject.manualFee = Math.max(0, value || 0);
  }

  selectedProjects.value = [...selectedProjects.value];
};

const calculateProductAmounts = (product: any, field: string, value: number) => {
  const index = selectedProducts.value.findIndex((p) => p.id === product.id);
  if (index === -1) return;
  const originalProduct = selectedProducts.value[index];

  if (field === 'quantity') {
    originalProduct.quantity = Math.max(1, value || 1);
    originalProduct.totalPrice =
      originalProduct.quantity * (originalProduct.unitPrice || 0);
  } else if (field === 'unitPrice') {
    originalProduct.unitPrice = Math.max(0, value || 0);
    originalProduct.totalPrice =
      (originalProduct.quantity || 1) * originalProduct.unitPrice;
  } else if (field === 'totalPrice') {
    originalProduct.totalPrice = Math.max(0, value || 0);
    originalProduct.unitPrice =
      originalProduct.quantity > 0
        ? originalProduct.totalPrice / originalProduct.quantity
        : 0;
  } else if (field === 'manualFee') {
    originalProduct.manualFee = Math.max(0, value || 0);
  } else if (field === 'cardConsumption') {
    originalProduct.cardConsumption = Math.max(0, value || 0);
  }

  selectedProducts.value = [...selectedProducts.value];
};

const isProject = (row: any) => row.itemType === 'project';

const handleAccountPriceChange = (row: any, value: number) => {
  row.accountPrice = value;
  selectedProjects.value = [...selectedProjects.value];
  selectedProducts.value = [...selectedProducts.value];
};

// ===== 格式化函数 =====
const formatAmount = (value: number) => {
  if (value === null || value === undefined) return '';
  if (Number.isInteger(value)) return String(value);
  return value.toFixed(2);
};

const formatNumber = (value: number) => {
  if (value === null || value === undefined || value === '') return '';
  const num = Number(value);
  if (Number.isNaN(num)) return '';
  if (Number.isInteger(num)) return String(num);
  return num.toFixed(2);
};

const parseNumber = (value: string) => {
  if (!value) return 0;
  const num = parseFloat(value);
  return Number.isNaN(num) ? 0 : num;
};

const parseAmount = (value: string) => {
  if (!value) return 0;
  const num = parseFloat(value);
  return Number.isNaN(num) ? 0 : num;
};

const selectAllOnFocus = (event: FocusEvent) => {
  const input = event.target as HTMLInputElement;
  if (input) input.select();
};

const formatInteger = (value: number) => {
  if (value === null || value === undefined) return '';
  return String(Math.floor(value));
};

const parseInteger = (value: string) => {
  if (!value) return 0;
  const num = parseInt(value, 10);
  return Number.isNaN(num) ? 0 : num;
};

const formatMoney = (amount: null | number | string | undefined) => {
  const num = Number(amount) || 0;
  return `¥${num % 1 === 0 ? num : num.toFixed(2)}`;
};

// ===== 计算属性 =====
const projectTotal = computed(() => {
  return selectedProjects.value.reduce(
    (sum, item) => sum + (item.totalPrice || 0),
    0,
  );
});

const productTotal = computed(() => {
  return selectedProducts.value.reduce(
    (sum, item) => sum + (item.totalPrice || 0),
    0,
  );
});

const projectAccountTotal = computed(() => {
  return selectedProjects.value.reduce(
    (sum, item) => sum + (item.accountPrice || item.totalPrice || 0),
    0,
  );
});

const productAccountTotal = computed(() => {
  return selectedProducts.value.reduce(
    (sum, item) => sum + (item.accountPrice || item.totalPrice || 0),
    0,
  );
});

const totalCardConsumption = computed(() => {
  return selectedProjects.value.reduce(
    (sum, item) => sum + (item.cardConsumption || 0),
    0,
  );
});

const totalManualFee = computed(() => {
  const projectManual = selectedProjects.value.reduce(
    (sum, item) => sum + (item.manualFee || 0),
    0,
  );
  const productManual = selectedProducts.value.reduce(
    (sum, item) => sum + (item.manualFee || 0),
    0,
  );
  return projectManual + productManual;
});

const totalAmount = computed(() => {
  return projectAccountTotal.value + productAccountTotal.value;
});

const combinedItems = computed(() => {
  const items: any[] = [];
  selectedProjects.value.forEach((project) => items.push(project));
  selectedProducts.value.forEach((product) => items.push(product));
  return items;
});

const receivableAmount = computed(() => {
  const d = discount.value || 100;
  return Math.round(((totalAmount.value * d) / 100) * 100) / 100;
});

const debtAmount = computed(() => {
  const debt = receivableAmount.value - (paidAmount.value || 0);
  return debt > 0 ? debt : 0;
});

const fillReceivableAmount = () => {
  paidAmount.value = receivableAmount.value;
};

// ===== 业绩分成计算 =====
const calculateServicePersonPerformance = () => {
  const performanceMap = new Map();
  const debtRatio =
    receivableAmount.value > 0
      ? debtAmount.value / receivableAmount.value
      : 0;

  selectedProjects.value.forEach((project) => {
    const employeeIds = project.employeeIds || [];
    if (employeeIds.length === 0) return;

    const adjustedTotalPrice = project.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (project.accountPrice || project.totalPrice) * (1 - debtRatio);
    const perPersonAmount =
      Math.round((adjustedTotalPrice / employeeIds.length) * 100) / 100;
    const perPersonCommissionable =
      Math.round((adjustedAccountPrice / employeeIds.length) * 100) / 100;
    const originalAccountPrice = project.accountPrice || project.totalPrice;
    const perPersonConsumption =
      Math.round((originalAccountPrice / employeeIds.length) * 100) / 100;
    const perPersonProjectCount =
      Math.round(((project.quantity || 1) / employeeIds.length) * 10) / 10;

    employeeIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualCommission: project.manualCommissionPercent || 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.salesPerformance += perPersonAmount;
      record.commissionablePerformance += perPersonCommissionable;
      record.consumption += perPersonConsumption;
      record.projectCount += perPersonProjectCount;
    });
  });

  selectedProducts.value.forEach((product) => {
    const employeeIds = product.employeeIds || [];
    if (employeeIds.length === 0) return;

    const adjustedTotalPrice = product.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (product.accountPrice || product.totalPrice) * (1 - debtRatio);
    const perPersonAmount =
      Math.round((adjustedTotalPrice / employeeIds.length) * 100) / 100;
    const perPersonCommissionable =
      Math.round((adjustedAccountPrice / employeeIds.length) * 100) / 100;

    employeeIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualCommission: 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.salesPerformance += perPersonAmount;
      record.commissionablePerformance += perPersonCommissionable;
    });
  });

  return Array.from(performanceMap.values());
};

const calculateManagerPerformance = () => {
  const performanceMap = new Map();
  const debtRatio =
    receivableAmount.value > 0
      ? debtAmount.value / receivableAmount.value
      : 0;

  selectedProjects.value.forEach((project) => {
    const managerIds = project.managerIds || [];
    if (managerIds.length === 0) return;

    const adjustedTotalPrice = project.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (project.accountPrice || project.totalPrice) * (1 - debtRatio);
    const perPersonAmount =
      Math.round((adjustedTotalPrice / managerIds.length) * 100) / 100;
    const perPersonCommissionable =
      Math.round((adjustedAccountPrice / managerIds.length) * 100) / 100;
    const originalAccountPrice = project.accountPrice || project.totalPrice;
    const perPersonConsumption =
      Math.round((originalAccountPrice / managerIds.length) * 100) / 100;
    const perPersonProjectCount =
      Math.round(((project.quantity || 1) / managerIds.length) * 10) / 10;

    managerIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualCommission: project.manualCommissionPercent || 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.salesPerformance += perPersonAmount;
      record.commissionablePerformance += perPersonCommissionable;
      record.consumption += perPersonConsumption;
      record.projectCount += perPersonProjectCount;
    });
  });

  selectedProducts.value.forEach((product) => {
    const managerIds = product.managerIds || [];
    if (managerIds.length === 0) return;

    const adjustedTotalPrice = product.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (product.accountPrice || product.totalPrice) * (1 - debtRatio);
    const perPersonAmount =
      Math.round((adjustedTotalPrice / managerIds.length) * 100) / 100;
    const perPersonCommissionable =
      Math.round((adjustedAccountPrice / managerIds.length) * 100) / 100;

    managerIds.forEach((empId: any) => {
      if (!performanceMap.has(empId)) {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        performanceMap.set(empId, {
          employeeId: empId,
          employeeName: emp?.real_name || emp?.name || '',
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualCommission: 0,
          manualWage: 0,
          projectCount: 0,
          isRatioModified: false,
        });
      }
      const record = performanceMap.get(empId);
      record.salesPerformance += perPersonAmount;
      record.commissionablePerformance += perPersonCommissionable;
    });
  });

  return Array.from(performanceMap.values());
};

const calculateDepartmentPerformance = () => {
  const depts = allDepartments.value || [];
  const debtRatio =
    receivableAmount.value > 0
      ? debtAmount.value / receivableAmount.value
      : 0;

  const projectTotalCount = selectedProjects.value.reduce(
    (sum: number, project: any) => sum + (project.quantity || 1),
    0,
  );

  const projectConsumption = totalCardConsumption.value;
  const productConsumption = selectedProducts.value.reduce(
    (sum: number, p: any) => sum + (p.accountPrice || p.totalPrice || 0),
    0,
  );
  const totalConsumption = projectConsumption + productConsumption;
  const adjustedTotalSales = receivableAmount.value * (1 - debtRatio);

  return depts.map((d: any) => {
    const isSelected = String(d.id) === String(props.departmentId);
    return {
      departmentId: d.id,
      departmentName: d.name,
      ratio: isSelected ? 100 : 0,
      salesPerformance: isSelected ? adjustedTotalSales : 0,
      commissionablePerformance: isSelected ? adjustedTotalSales : 0,
      performanceWage: 0,
      consumption: isSelected ? totalConsumption : 0,
      projectCount: isSelected ? projectTotalCount : 0,
    };
  });
};

// ===== 更新业绩数据 =====
const updatePerformanceData = () => {
  // 编辑模式下查找保存的业绩数据
  const findSavedPerf = (type: string, key: string, keyVal: string) =>
    props.mode === 'edit'
      ? (itemPerformances.value || []).find(
          (ip: any) => ip.type === type && String(ip[key]) === String(keyVal),
        )
      : null;

  const servicePersonData = calculateServicePersonPerformance();
  servicePersonPerformance.value = servicePersonData.map((p) => {
    const existing = (servicePersonPerformance.value || []).find(
      (ep: any) => String(ep.employeeId) === String(p.employeeId),
    );
    const saved = findSavedPerf('servicePerson', 'employeeId', p.employeeId);
    const savedConsumption = saved ? saved.consumption : null;
    const consumption = savedConsumption !== null && savedConsumption !== undefined
      ? savedConsumption
      : (p.consumption || 0);
    const result: any = {
      ...p,
      consumption,
      ratio: existing?.isRatioModified
        ? existing.ratio
        : p.salesPerformance > 0
          ? Math.round((p.salesPerformance / receivableAmount.value) * 100 * 100) / 100
          : 0,
      manualCommission: existing?.manualCommission || p.manualCommission || 0,
      manualWage: existing?.manualWage || 0,
      isRatioModified: existing?.isRatioModified || false,
      _original: {
        ratio: existing?.isRatioModified
          ? existing?.ratio || 0
          : p.salesPerformance > 0
            ? Math.round((p.salesPerformance / receivableAmount.value) * 100 * 100) / 100
            : 0,
        salesPerformance: p.salesPerformance || 0,
        commissionablePerformance: p.commissionablePerformance || 0,
        performanceWage: existing?.performanceWage || 0,
        consumption,
        manualWage: existing?.manualWage || 0,
        projectCount: p.projectCount || 0,
        personCount: existing?._original?.personCount,
      },
    };
    if (existing && existing.personCount !== undefined && existing.personCount > 0) {
      result.personCount = existing.personCount;
    } else {
      result.personCount = p.projectCount || 0;
    }
    return result;
  });

  const managerData = calculateManagerPerformance();
  managerPerformance.value = managerData.map((p) => {
    const existing = (managerPerformance.value || []).find(
      (ep: any) => String(ep.employeeId) === String(p.employeeId),
    );
    const saved = findSavedPerf('manager', 'employeeId', p.employeeId);
    const savedConsumption = saved ? saved.consumption : null;
    const consumption = savedConsumption !== null && savedConsumption !== undefined
      ? savedConsumption
      : (p.consumption || 0);
    const result: any = {
      ...p,
      consumption,
      ratio: existing?.isRatioModified
        ? existing.ratio
        : p.salesPerformance > 0
          ? Math.round((p.salesPerformance / receivableAmount.value) * 100 * 100) / 100
          : 0,
      manualCommission: existing?.manualCommission || p.manualCommission || 0,
      manualWage: existing?.manualWage || 0,
      isRatioModified: existing?.isRatioModified || false,
      _original: {
        ratio: existing?.isRatioModified
          ? existing?.ratio || 0
          : p.salesPerformance > 0
            ? Math.round((p.salesPerformance / receivableAmount.value) * 100 * 100) / 100
            : 0,
        salesPerformance: p.salesPerformance || 0,
        commissionablePerformance: p.commissionablePerformance || 0,
        performanceWage: existing?.performanceWage || 0,
        consumption,
        manualWage: existing?.manualWage || 0,
        projectCount: p.projectCount || 0,
        personCount: existing?._original?.personCount,
      },
    };
    if (existing && existing.personCount !== undefined && existing.personCount > 0) {
      result.personCount = existing.personCount;
    } else {
      result.personCount = p.projectCount || 0;
    }
    return result;
  });

  const deptData = calculateDepartmentPerformance();
  departmentPerformance.value = deptData.map((p) => {
    const existing = (departmentPerformance.value || []).find(
      (ep: any) => String(ep.departmentId) === String(p.departmentId),
    );
    const saved = findSavedPerf('department', 'departmentId', p.departmentId);
    const savedConsumption = saved ? saved.consumption : null;
    const consumption = savedConsumption !== null && savedConsumption !== undefined
      ? savedConsumption
      : (p.consumption || 0);
    const result: any = {
      ...p,
      consumption,
      _original: {
        ratio: p.ratio || 0,
        salesPerformance: p.salesPerformance || 0,
        commissionablePerformance: p.commissionablePerformance || 0,
        performanceWage: p.performanceWage || 0,
        consumption,
        projectCount: p.projectCount || 0,
      },
    };
    if (
      existing &&
      existing.personCount !== undefined &&
      existing.personCount !== null
    ) {
      result.personCount = existing.personCount;
      result._original.personCount = existing.personCount;
    } else {
      result.personCount = 0;
      result._original.personCount = 0;
    }
    return result;
  });
};

// ===== 合并业绩展示数据 =====
const allPerformanceData = computed(() => {
  const data: any[] = [];

  const servicePersonProjectCounts: Record<string, number> = {};
  selectedProjects.value.forEach((project) => {
    const employeeCount = (project.employeeIds || []).length;
    (project.employeeIds || []).forEach((empId: any) => {
      if (!servicePersonProjectCounts[empId]) servicePersonProjectCounts[empId] = 0;
      servicePersonProjectCounts[empId] += employeeCount > 0 ? 1 / employeeCount : 0;
    });
  });
  const totalServicePersonCount = Object.values(
    servicePersonProjectCounts,
  ).reduce((a, b) => a + b, 0);

  const managerProjectCounts: Record<string, number> = {};
  selectedProjects.value.forEach((project) => {
    const managerCount = (project.managerIds || []).length;
    (project.managerIds || []).forEach((empId: any) => {
      if (!managerProjectCounts[empId]) managerProjectCounts[empId] = 0;
      managerProjectCounts[empId] += managerCount > 0 ? 1 / managerCount : 0;
    });
  });
  const totalManagerCount = Object.values(managerProjectCounts).reduce(
    (a, b) => a + b,
    0,
  );

  (servicePersonPerformance.value || []).forEach((item, index) => {
    const defaultPersonCount =
      totalServicePersonCount > 0
        ? Math.round(
            ((servicePersonProjectCounts[item.employeeId] || 0) /
              totalServicePersonCount) *
              100,
          ) / 100
        : 0;
    const personCount =
      item.personCount !== undefined ? item.personCount : defaultPersonCount;

    data.push({
      type: 'servicePerson',
      typeName: '服务人',
      originalIndex: index,
      employeeId: item.employeeId,
      employeeName: item.employeeName,
      ratio: item._original?.ratio || item.ratio || 0,
      salesPerformance: item._original?.salesPerformance || item.salesPerformance || 0,
      commissionablePerformance:
        item._original?.commissionablePerformance || item.commissionablePerformance || 0,
      performanceWage: item._original?.performanceWage || item.performanceWage || 0,
      consumption: item._original?.consumption || item.consumption || 0,
      manualCommission: item._original?.manualCommission || item.manualCommission || 0,
      manualWage: item._original?.manualWage || item.manualWage || 0,
      personCount,
      projectCount: item._original?.projectCount || item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  (managerPerformance.value || []).forEach((item, index) => {
    const defaultPersonCount =
      totalManagerCount > 0
        ? Math.round(
            ((managerProjectCounts[item.employeeId] || 0) / totalManagerCount) * 100,
          ) / 100
        : 0;
    const personCount =
      item.personCount !== undefined ? item.personCount : defaultPersonCount;

    data.push({
      type: 'manager',
      typeName: '管理人',
      originalIndex: index,
      employeeId: item.employeeId,
      employeeName: item.employeeName,
      ratio: item._original?.ratio || item.ratio || 0,
      salesPerformance: item._original?.salesPerformance || item.salesPerformance || 0,
      commissionablePerformance:
        item._original?.commissionablePerformance || item.commissionablePerformance || 0,
      performanceWage: item._original?.performanceWage || item.performanceWage || 0,
      consumption: item._original?.consumption || item.consumption || 0,
      manualCommission: item._original?.manualCommission || item.manualCommission || 0,
      manualWage: item._original?.manualWage || item.manualWage || 0,
      personCount,
      projectCount: item._original?.projectCount || item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  (departmentPerformance.value || []).forEach((item, index) => {
    const isCurrentDepartment = String(props.departmentId) === String(item.departmentId);
    const savedPersonCount = item._original?.personCount ?? item.personCount;
    const personCount =
      savedPersonCount !== undefined && savedPersonCount !== null
        ? savedPersonCount
        : isCurrentDepartment
          ? 1
          : 0;

    data.push({
      type: 'department',
      typeName: '部门',
      originalIndex: index,
      departmentId: item.departmentId,
      departmentName: item.departmentName,
      ratio: item._original?.ratio || item.ratio || 0,
      salesPerformance: item._original?.salesPerformance || item.salesPerformance || 0,
      commissionablePerformance:
        item._original?.commissionablePerformance || item.commissionablePerformance || 0,
      performanceWage: item._original?.performanceWage || item.performanceWage || 0,
      consumption: item._original?.consumption || item.consumption || 0,
      personCount,
      projectCount: item._original?.projectCount || item.projectCount || 0,
      _original: item._original || { ...item, personCount },
    });
  });

  return data;
});

// ===== 人次设置 =====
const servicePersonTotalCount = computed(() => {
  return personCountData.value
    .filter((item) => item.type === 'servicePerson')
    .reduce((sum, item) => sum + (item.personCount || 0), 0);
});

const managerTotalCount = computed(() => {
  return personCountData.value
    .filter((item) => item.type === 'manager')
    .reduce((sum, item) => sum + (item.personCount || 0), 0);
});

const departmentTotalCount = computed(() => {
  return personCountData.value
    .filter((item) => item.type === 'department')
    .reduce((sum, item) => sum + (item.personCount || 0), 0);
});

const isPersonCountValid = computed(() => {
  const hasServicePerson = personCountData.value.some(
    (item) => item.type === 'servicePerson',
  );
  const hasManager = personCountData.value.some((item) => item.type === 'manager');
  const hasDepartment = personCountData.value.some(
    (item) => item.type === 'department',
  );
  const servicePersonValid =
    !hasServicePerson || Math.abs(servicePersonTotalCount.value - 1) < 0.01;
  const managerValid = !hasManager || Math.abs(managerTotalCount.value - 1) < 0.01;
  const departmentValid =
    !hasDepartment || Math.abs(departmentTotalCount.value - 1) < 0.01;
  return servicePersonValid && managerValid && departmentValid;
});

const personCountValidationError = computed(() => {
  const errors: string[] = [];
  if (
    personCountData.value.some((item) => item.type === 'servicePerson') &&
    Math.abs(servicePersonTotalCount.value - 1) >= 0.01
  ) {
    errors.push(`服务人总人次 ${servicePersonTotalCount.value.toFixed(2)}，需等于1`);
  }
  if (
    personCountData.value.some((item) => item.type === 'manager') &&
    Math.abs(managerTotalCount.value - 1) >= 0.01
  ) {
    errors.push(`管理人总人次 ${managerTotalCount.value.toFixed(2)}，需等于1`);
  }
  if (
    personCountData.value.some((item) => item.type === 'department') &&
    Math.abs(departmentTotalCount.value - 1) >= 0.01
  ) {
    errors.push(`部门总人次 ${departmentTotalCount.value.toFixed(2)}，需等于1`);
  }
  return errors.join('；');
});

const openPersonCountDialog = () => {
  const data: any[] = [];

  const servicePersonIds = new Set<any>();
  selectedProjects.value.forEach((project) => {
    (project.employeeIds || []).forEach((empId: any) => {
      if (!servicePersonIds.has(empId)) {
        servicePersonIds.add(empId);
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        if (emp) {
          const existing = (servicePersonPerformance.value || []).find(
            (p: any) => String(p.employeeId) === String(empId),
          );
          data.push({
            id: empId,
            name: emp.real_name || emp.name,
            type: 'servicePerson',
            personCount: existing?.personCount || 0,
          });
        }
      }
    });
  });

  const managerIds = new Set<any>();
  selectedProjects.value.forEach((project) => {
    (project.managerIds || []).forEach((empId: any) => {
      if (!managerIds.has(empId)) {
        managerIds.add(empId);
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
        if (emp) {
          const existing = (managerPerformance.value || []).find(
            (p: any) => String(p.employeeId) === String(empId),
          );
          data.push({
            id: empId,
            name: emp.real_name || emp.name,
            type: 'manager',
            personCount: existing?.personCount || 0,
          });
        }
      }
    });
  });

  const hasPersonCount = data.some((item) => item.personCount > 0);
  if (!hasPersonCount && data.length > 0) {
    const servicePersonProjectCounts: Record<string, number> = {};
    selectedProjects.value.forEach((project) => {
      const employeeCount = (project.employeeIds || []).length;
      (project.employeeIds || []).forEach((empId: any) => {
        if (!servicePersonProjectCounts[empId]) servicePersonProjectCounts[empId] = 0;
        servicePersonProjectCounts[empId] += employeeCount > 0 ? 1 / employeeCount : 0;
      });
    });
    const totalServicePersonCount = Object.values(
      servicePersonProjectCounts,
    ).reduce((a, b) => a + b, 0);
    if (totalServicePersonCount > 0) {
      data
        .filter((item) => item.type === 'servicePerson')
        .forEach((item) => {
          item.personCount =
            Math.round(
              ((servicePersonProjectCounts[item.id] || 0) /
                totalServicePersonCount) *
                100,
            ) / 100;
        });
    }

    const managerProjectCounts: Record<string, number> = {};
    selectedProjects.value.forEach((project) => {
      const managerCount = (project.managerIds || []).length;
      (project.managerIds || []).forEach((empId: any) => {
        if (!managerProjectCounts[empId]) managerProjectCounts[empId] = 0;
        managerProjectCounts[empId] += managerCount > 0 ? 1 / managerCount : 0;
      });
    });
    const totalManagerCount = Object.values(managerProjectCounts).reduce(
      (a, b) => a + b,
      0,
    );
    if (totalManagerCount > 0) {
      data
        .filter((item) => item.type === 'manager')
        .forEach((item) => {
          item.personCount =
            Math.round(((managerProjectCounts[item.id] || 0) / totalManagerCount) * 100) /
            100;
        });
    }
  }

  if (allDepartments.value.length > 0) {
    allDepartments.value.forEach((dept: any) => {
      const existing = (departmentPerformance.value || []).find(
        (p: any) => String(p.departmentId) === String(dept.id),
      );
      const savedPersonCount = existing?._original?.personCount ?? existing?.personCount;
      data.push({
        id: dept.id,
        name: dept.name,
        type: 'department',
        personCount: savedPersonCount !== undefined ? savedPersonCount : 0,
      });
    });
  }

  personCountData.value = data;
  personCountDialogVisible.value = true;
};

const savePersonCountSettings = () => {
  if (!isPersonCountValid.value) {
    ElMessage.warning(personCountValidationError.value || '人次设置不正确');
    return;
  }

  personCountData.value.forEach((item) => {
    if (item.type === 'servicePerson') {
      let sp = (servicePersonPerformance.value || []).find(
        (p: any) => String(p.employeeId) === String(item.id),
      );
      if (!sp) {
        sp = {
          employeeId: item.id,
          employeeName: item.name,
          ratio: 0,
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualWage: 0,
          projectCount: 0,
          manualCommission: 0,
          isRatioModified: false,
        };
        servicePersonPerformance.value.push(sp);
      }
      sp.personCount = item.personCount;
    } else if (item.type === 'manager') {
      let mgr = (managerPerformance.value || []).find(
        (p: any) => String(p.employeeId) === String(item.id),
      );
      if (!mgr) {
        mgr = {
          employeeId: item.id,
          employeeName: item.name,
          ratio: 0,
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          manualWage: 0,
          projectCount: 0,
          manualCommission: 0,
          isRatioModified: false,
        };
        managerPerformance.value.push(mgr);
      }
      mgr.personCount = item.personCount;
    } else if (item.type === 'department') {
      let dept = (departmentPerformance.value || []).find(
        (d: any) => String(d.departmentId) === String(item.id),
      );
      if (!dept) {
        dept = {
          departmentId: item.id,
          departmentName: item.name,
          ratio: 0,
          salesPerformance: 0,
          commissionablePerformance: 0,
          performanceWage: 0,
          consumption: 0,
          projectCount: 0,
        };
        departmentPerformance.value.push(dept);
      }
      dept.personCount = item.personCount;
      if (!dept._original) dept._original = {};
      dept._original.personCount = item.personCount;
    }
  });

  updatePersonCountsRef();
  personCountDialogVisible.value = false;
  ElMessage.success('人次设置已保存');
};

const updatePersonCountsRef = () => {
  const spCounts = (servicePersonPerformance.value || []).map((p: any) => ({
    person_type: 'servicePerson',
    employee_id: p.employeeId,
    employee_name: p.employeeName || '',
    department_id: null,
    department_name: null,
    person_count: p.personCount || 0,
  }));
  const mgrCounts = (managerPerformance.value || []).map((p: any) => ({
    person_type: 'manager',
    employee_id: p.employeeId,
    employee_name: p.employeeName || '',
    department_id: null,
    department_name: null,
    person_count: p.personCount || 0,
  }));
  const deptCounts = (departmentPerformance.value || [])
    .map((p: any) => ({
      person_type: 'department',
      employee_id: null,
      employee_name: null,
      department_id: p.departmentId,
      department_name: p.departmentName || '',
      person_count: p.personCount || 0,
    }))
    .filter((p: any) => p.person_count > 0);
  personCounts.value = [...spCounts, ...mgrCounts, ...deptCounts];
};

// ===== 业绩分配对话框 =====
const openAllocationDialog = () => {
  const data: any[] = [];
  const debtRatio =
    receivableAmount.value > 0 ? debtAmount.value / receivableAmount.value : 0;

  selectedProjects.value.forEach((project) => {
    const employeeCount = (project.employeeIds || []).length;
    const managerCount = (project.managerIds || []).length;
    const projectName =
      project.project_name || project.projectName || project.name || '';
    const projectId = project.uniqueId || project.id;
    const adjustedTotalPrice = project.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (project.accountPrice || project.totalPrice) * (1 - debtRatio);
    const originalAccountPrice = project.accountPrice || project.totalPrice;

    (project.employeeIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = employeeCount || 1;
      data.push({
        projectId,
        projectName,
        itemType: 'project',
        type: 'servicePerson',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((adjustedTotalPrice / count) * 100) / 100,
        commissionablePerformance:
          Math.round((adjustedAccountPrice / count) * 100) / 100,
        performanceWage: 0,
        consumption: Math.round((originalAccountPrice / count) * 100) / 100,
        manualWage: 0,
        projectCount: Math.round(((project.quantity || 1) / count) * 100) / 100,
      });
    });

    (project.managerIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = managerCount || 1;
      data.push({
        projectId,
        projectName,
        itemType: 'project',
        type: 'manager',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((adjustedTotalPrice / count) * 100) / 100,
        commissionablePerformance:
          Math.round((adjustedAccountPrice / count) * 100) / 100,
        performanceWage: 0,
        consumption: Math.round((originalAccountPrice / count) * 100) / 100,
        manualWage: 0,
        projectCount: Math.round(((project.quantity || 1) / count) * 100) / 100,
      });
    });
  });

  selectedProducts.value.forEach((product) => {
    const employeeCount = (product.employeeIds || []).length;
    const managerCount = (product.managerIds || []).length;
    const productName =
      product.product_name || product.productName || product.name || '';
    const adjustedTotalPrice = product.totalPrice * (1 - debtRatio);
    const adjustedAccountPrice =
      (product.accountPrice || product.totalPrice) * (1 - debtRatio);

    (product.employeeIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = employeeCount || 1;
      data.push({
        projectId: product.id,
        projectName: productName,
        itemType: 'product',
        type: 'servicePerson',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((adjustedTotalPrice / count) * 100) / 100,
        commissionablePerformance:
          Math.round((adjustedAccountPrice / count) * 100) / 100,
        performanceWage: 0,
        consumption: 0,
        manualWage: 0,
        projectCount: 0,
      });
    });

    (product.managerIds || []).forEach((empId: any) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(empId));
      const count = managerCount || 1;
      data.push({
        projectId: product.id,
        projectName: productName,
        itemType: 'product',
        type: 'manager',
        employeeId: empId,
        employeeName: emp?.real_name || emp?.name || '',
        ratio: Math.round((100 / count) * 100) / 100,
        salesPerformance: Math.round((adjustedTotalPrice / count) * 100) / 100,
        commissionablePerformance:
          Math.round((adjustedAccountPrice / count) * 100) / 100,
        performanceWage: 0,
        consumption: 0,
        manualWage: 0,
        projectCount: 0,
      });
    });
  });

  const projectTotalCount = selectedProjects.value.reduce(
    (sum: number, project: any) => sum + (project.quantity || 1),
    0,
  );
  const totalSales =
    selectedProjects.value.reduce(
      (sum: number, project: any) => sum + project.totalPrice,
      0,
    ) +
    selectedProducts.value.reduce(
      (sum: number, product: any) => sum + product.totalPrice,
      0,
    );
  const totalAccountPrice =
    selectedProjects.value.reduce(
      (sum: number, project: any) => sum + (project.accountPrice || project.totalPrice),
      0,
    ) +
    selectedProducts.value.reduce(
      (sum: number, product: any) => sum + (product.accountPrice || product.totalPrice),
      0,
    );
  const adjustedTotalSales = totalSales * (1 - debtRatio);
  const adjustedTotalAccountPrice = totalAccountPrice * (1 - debtRatio);

  allDepartments.value.forEach((dept: any) => {
    const isSelected = String(dept.id) === String(props.departmentId);
    data.push({
      projectId: null,
      projectName: '部门业绩',
      itemType: null,
      type: 'department',
      departmentId: dept.id,
      departmentName: dept.name,
      ratio: isSelected ? 100 : 0,
      salesPerformance: isSelected ? Math.round(adjustedTotalSales * 100) / 100 : 0,
      commissionablePerformance: isSelected
        ? Math.round(adjustedTotalAccountPrice * 100) / 100
        : 0,
      performanceWage: 0,
      consumption: isSelected ? Math.round(totalAccountPrice * 100) / 100 : 0,
      manualWage: 0,
      projectCount: isSelected ? projectTotalCount : 0,
    });
  });

  allocationData.value = data;
  allocationDialogVisible.value = true;
};

const getProjectAmounts = (row: any) => {
  const project = selectedProjects.value.find(
    (p: any) => p.uniqueId === row.projectId || p.id === row.projectId,
  );
  const product = selectedProducts.value.find((p: any) => p.id === row.projectId);
  const item = project || product;
  if (!item) return { totalPrice: 0, accountPrice: 0 };
  return {
    totalPrice: item.totalPrice || 0,
    accountPrice: item.accountPrice || 0,
  };
};

const onRatioChange = (row: any) => {
  const ratio = row.ratio || 0;
  if (row.type === 'department') {
    const totalSales =
      selectedProjects.value.reduce((sum, p) => sum + (p.totalPrice || 0), 0) +
      selectedProducts.value.reduce((sum, p) => sum + (p.totalPrice || 0), 0);
    const totalConsumption =
      selectedProjects.value.reduce((sum, p) => sum + (p.accountPrice || 0), 0) +
      selectedProducts.value.reduce((sum, p) => sum + (p.accountPrice || 0), 0);
    row.salesPerformance = Math.round(((totalSales * ratio) / 100) * 100) / 100;
    row.commissionablePerformance =
      Math.round(((totalConsumption * ratio) / 100) * 100) / 100;
    row.consumption = Math.round(((totalConsumption * ratio) / 100) * 100) / 100;
    return;
  }
  const amounts = getProjectAmounts(row);
  row.salesPerformance = Math.round(((amounts.totalPrice * ratio) / 100) * 100) / 100;
  row.commissionablePerformance =
    Math.round(((amounts.accountPrice * ratio) / 100) * 100) / 100;
  row.consumption = Math.round(((amounts.accountPrice * ratio) / 100) * 100) / 100;
};

const onSalesPerformanceChange = (row: any) => {
  const amounts = getProjectAmounts(row);
  const salesPerformance = row.salesPerformance || 0;
  let ratio = 0;
  if (amounts.totalPrice > 0) {
    ratio = Math.round((salesPerformance / amounts.totalPrice) * 100 * 100) / 100;
  }
  row.ratio = ratio;
  row.commissionablePerformance =
    Math.round(((amounts.accountPrice * ratio) / 100) * 100) / 100;
  row.consumption = Math.round(((amounts.accountPrice * ratio) / 100) * 100) / 100;
};

const allocationSpanMethod = ({ row, columnIndex, rowIndex }: any) => {
  if (columnIndex === 0) {
    const projectName = row.projectName;
    const data = allocationData.value;
    let startRow = rowIndex;
    while (startRow > 0 && data[startRow - 1].projectName === projectName) {
      startRow--;
    }
    if (startRow === rowIndex) {
      let span = 1;
      for (
        let i = rowIndex + 1;
        i < data.length && data[i].projectName === projectName;
        i++
      ) {
        span++;
      }
      return { rowspan: span, colspan: 1 };
    } else {
      return { rowspan: 0, colspan: 0 };
    }
  }
};

const allocationValidation = computed(() => {
  const result: Record<string, any> = {};
  const allDepartmentItems: any[] = [];
  const projectGroups: Record<string, any> = {};

  allocationData.value.forEach((item) => {
    if (item.type === 'department') {
      allDepartmentItems.push(item);
      return;
    }
    const key = `${item.itemType}-${item.projectId}`;
    if (!projectGroups[key]) {
      const project = selectedProjects.value.find(
        (p: any) => p.id === item.projectId,
      );
      const product = selectedProducts.value.find((p: any) => p.id === item.projectId);
      const foundItem = project || product;
      projectGroups[key] = {
        servicePersonItems: [],
        managerItems: [],
        totalPrice: foundItem?.totalPrice || 0,
        accountPrice: foundItem?.accountPrice || 0,
        isProduct: item.itemType === 'product',
      };
    }
    if (item.type === 'servicePerson') {
      projectGroups[key].servicePersonItems.push(item);
    } else if (item.type === 'manager') {
      projectGroups[key].managerItems.push(item);
    }
  });

  const totalExpectedSales =
    selectedProjects.value.reduce((sum, p) => sum + (p.totalPrice || 0), 0) +
    selectedProducts.value.reduce((sum, p) => sum + (p.totalPrice || 0), 0);
  const totalExpectedCommissionable =
    selectedProjects.value.reduce((sum, p) => sum + (p.accountPrice || 0), 0) +
    selectedProducts.value.reduce((sum, p) => sum + (p.accountPrice || 0), 0);

  const allServicePersonItems: any[] = [];
  const allManagerItems: any[] = [];

  Object.keys(projectGroups).forEach((key) => {
    const group = projectGroups[key];
    allServicePersonItems.push(...group.servicePersonItems);
    allManagerItems.push(...group.managerItems);

    const validateRatio = (items: any[], typeName: string) => {
      if (items.length === 0) return { valid: true, error: undefined };
      const totalRatio = items.reduce((sum, i) => sum + (i.ratio || 0), 0);
      const valid = Math.abs(totalRatio - 100) < 0.1;
      return {
        valid,
        error: !valid
          ? `${typeName}比例总和 ${totalRatio.toFixed(1)}%，需等于100%`
          : undefined,
      };
    };

    const spRatioValid = validateRatio(group.servicePersonItems, '服务人');
    const mgrRatioValid = validateRatio(group.managerItems, '管理人');

    group.servicePersonItems.forEach((item) => {
      const itemKey = `servicePerson-${item.employeeId}`;
      if (!result[itemKey]) {
        result[itemKey] = {
          ratio: true,
          salesPerformance: true,
          commissionablePerformance: true,
          consumption: true,
        };
      }
      result[itemKey].ratio = spRatioValid.valid;
      result[itemKey].ratioError = spRatioValid.error;
    });

    group.managerItems.forEach((item) => {
      const itemKey = `manager-${item.employeeId}`;
      if (!result[itemKey]) {
        result[itemKey] = {
          ratio: true,
          salesPerformance: true,
          commissionablePerformance: true,
          consumption: true,
        };
      }
      result[itemKey].ratio = mgrRatioValid.valid;
      result[itemKey].ratioError = mgrRatioValid.error;
    });
  });

  if (allServicePersonItems.length > 0) {
    const salesValid = Math.abs(
      allServicePersonItems.reduce((sum, i) => sum + (i.salesPerformance || 0), 0) -
        totalExpectedSales,
    ) < 0.01;
    const commissionableValid = Math.abs(
      allServicePersonItems.reduce(
        (sum, i) => sum + (i.commissionablePerformance || 0),
        0,
      ) - totalExpectedCommissionable,
    ) < 0.01;
    allServicePersonItems.forEach((item) => {
      const itemKey = `servicePerson-${item.employeeId}`;
      result[itemKey].salesPerformance = salesValid;
      result[itemKey].commissionablePerformance = commissionableValid;
    });
  }

  if (allManagerItems.length > 0) {
    const salesValid = Math.abs(
      allManagerItems.reduce((sum, i) => sum + (i.salesPerformance || 0), 0) -
        totalExpectedSales,
    ) < 0.01;
    const commissionableValid = Math.abs(
      allManagerItems.reduce(
        (sum, i) => sum + (i.commissionablePerformance || 0),
        0,
      ) - totalExpectedCommissionable,
    ) < 0.01;
    allManagerItems.forEach((item) => {
      const itemKey = `manager-${item.employeeId}`;
      result[itemKey].salesPerformance = salesValid;
      result[itemKey].commissionablePerformance = commissionableValid;
    });
  }

  if (allDepartmentItems.length > 0) {
    const totalRatio = allDepartmentItems.reduce(
      (sum, i) => sum + (i.ratio || 0),
      0,
    );
    const ratioValid = Math.abs(totalRatio - 100) < 0.1;
    allDepartmentItems.forEach((item) => {
      const key = `department-${item.departmentId}`;
      result[key] = {
        ratio: ratioValid,
        salesPerformance: true,
        commissionablePerformance: true,
        consumption: true,
        ratioError: !ratioValid
          ? `部门比例总和 ${totalRatio.toFixed(1)}%，需等于100%`
          : undefined,
      };
    });
  }

  return result;
});

const getAllocationError = (row: any, field: string) => {
  const key =
    row.type === 'department'
      ? `department-${row.departmentId}`
      : `${row.type}-${row.employeeId}`;
  const validation = allocationValidation.value[key];
  if (!validation) return false;
  return !validation[field];
};

const getAllocationErrorTip = (row: any, field: string) => {
  const key =
    row.type === 'department'
      ? `department-${row.departmentId}`
      : `${row.type}-${row.employeeId}`;
  const validation = allocationValidation.value[key];
  if (!validation) return '';
  const errorField = `${field}Error`;
  return validation[errorField] || '';
};

const saveAllocation = () => {
  const groupedData: Record<string, any> = {};
  allocationData.value.forEach((item) => {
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

  const round2 = (n: number) => Math.round(n * 100) / 100;

  servicePersonPerformance.value = Object.values(groupedData)
    .filter((p: any) => p.type === 'servicePerson')
    .map((p: any) => {
      const existing = (servicePersonPerformance.value || []).find(
        (ep: any) => String(ep.employeeId) === String(p.employeeId),
      );
      const result: any = {
        employeeId: p.employeeId,
        employeeName: p.employeeName,
        ratio: round2(p.ratio),
        salesPerformance: round2(p.salesPerformance),
        commissionablePerformance: round2(p.commissionablePerformance),
        performanceWage: round2(p.performanceWage),
        consumption: round2(p.consumption),
        manualWage: round2(p.manualWage),
        projectCount: round2(p.projectCount),
        manualCommission: 0,
        isRatioModified: false,
        _original: {
          ratio: round2(p.ratio),
          salesPerformance: round2(p.salesPerformance),
          commissionablePerformance: round2(p.commissionablePerformance),
          performanceWage: round2(p.performanceWage),
          consumption: round2(p.consumption),
          manualWage: round2(p.manualWage),
          projectCount: round2(p.projectCount),
        },
      };
      if (existing && existing.personCount !== undefined && existing.personCount > 0) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      } else {
        result.personCount = round2(p.projectCount);
        result._original.personCount = round2(p.projectCount);
      }
      return result;
    });

  managerPerformance.value = Object.values(groupedData)
    .filter((p: any) => p.type === 'manager')
    .map((p: any) => {
      const existing = (managerPerformance.value || []).find(
        (ep: any) => String(ep.employeeId) === String(p.employeeId),
      );
      const result: any = {
        employeeId: p.employeeId,
        employeeName: p.employeeName,
        ratio: round2(p.ratio),
        salesPerformance: round2(p.salesPerformance),
        commissionablePerformance: round2(p.commissionablePerformance),
        performanceWage: round2(p.performanceWage),
        consumption: round2(p.consumption),
        manualWage: round2(p.manualWage),
        projectCount: round2(p.projectCount),
        manualCommission: 0,
        isRatioModified: false,
        _original: {
          ratio: round2(p.ratio),
          salesPerformance: round2(p.salesPerformance),
          commissionablePerformance: round2(p.commissionablePerformance),
          performanceWage: round2(p.performanceWage),
          consumption: round2(p.consumption),
          manualWage: round2(p.manualWage),
          projectCount: round2(p.projectCount),
        },
      };
      if (existing && existing.personCount !== undefined && existing.personCount > 0) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      } else {
        result.personCount = round2(p.projectCount);
        result._original.personCount = round2(p.projectCount);
      }
      return result;
    });

  departmentPerformance.value = Object.values(groupedData)
    .filter((p: any) => p.type === 'department')
    .map((p: any) => {
      const existing = (departmentPerformance.value || []).find(
        (ep: any) => String(ep.departmentId) === String(p.departmentId),
      );
      const result: any = {
        departmentId: p.departmentId,
        departmentName: p.departmentName,
        ratio: round2(p.ratio),
        salesPerformance: round2(p.salesPerformance),
        commissionablePerformance: round2(p.commissionablePerformance),
        performanceWage: round2(p.performanceWage),
        consumption: round2(p.consumption),
        projectCount: round2(p.projectCount),
        _original: {
          ratio: round2(p.ratio),
          salesPerformance: round2(p.salesPerformance),
          commissionablePerformance: round2(p.commissionablePerformance),
          performanceWage: round2(p.performanceWage),
          consumption: round2(p.consumption),
          projectCount: round2(p.projectCount),
        },
      };
      if (existing && existing.personCount !== undefined && existing.personCount > 0) {
        result.personCount = existing.personCount;
        result._original.personCount = existing.personCount;
      } else {
        result.personCount = round2(p.projectCount);
        result._original.personCount = round2(p.projectCount);
      }
      return result;
    });

  itemPerformances.value = allocationData.value.map((item) => ({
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

  updatePersonCountsRef();
  allocationDialogVisible.value = false;
};

// ===== 筛选计算属性 =====
const filteredProjects = computed(() => {
  let filtered = allProjects.value;
  if (
    projectCategoryFilterType.value !== 'all' &&
    projectCategoryFilterType.value.startsWith('dept_')
  ) {
    const deptId = projectCategoryFilterType.value.replace('dept_', '');
    filtered = filtered.filter(
      (project: any) => String(project.dept_id) === String(deptId),
    );
  }
  if (projectSearchKeyword.value) {
    const keyword = projectSearchKeyword.value.toLowerCase();
    filtered = filtered.filter(
      (project: any) =>
        (project.project_name || project.name || '')?.toLowerCase().includes(keyword) ||
        (project.code || '')?.toLowerCase().includes(keyword),
    );
  }
  return filtered;
});

const filteredProducts = computed(() => {
  let filtered = allProducts.value;
  if (
    productCategoryFilterType.value !== 'all' &&
    productCategoryFilterType.value.startsWith('dept_')
  ) {
    const deptId = productCategoryFilterType.value.replace('dept_', '');
    filtered = filtered.filter(
      (product: any) =>
        String(product.dept_id) === String(deptId) ||
        String(product.departmentId) === String(deptId),
    );
  }
  if (productSearchKeyword.value) {
    const keyword = productSearchKeyword.value.toLowerCase();
    filtered = filtered.filter((product: any) =>
      (product.product_name || product.name || '')?.toLowerCase().includes(keyword),
    );
  }
  return filtered;
});

const employeesGroupedByPosition = computed(() => {
  const groups: Record<string, any[]> = {};
  let filteredEmps = allEmployees.value;

  if (
    departmentFilterType.value !== 'all' &&
    departmentFilterType.value.startsWith('dept_')
  ) {
    const deptId = departmentFilterType.value.replace('dept_', '');
    filteredEmps = filteredEmps.filter(
      (emp: any) =>
        String(emp.dept_id) === String(deptId) ||
        String(emp.departmentId) === String(deptId) ||
        (emp.depts && emp.depts.some((d: any) => String(d.id) === String(deptId))),
    );
  }

  if (employeeSearchKeyword.value) {
    const keyword = employeeSearchKeyword.value.toLowerCase();
    filteredEmps = filteredEmps.filter((emp: any) => {
      const name = emp.real_name || emp.name || '';
      return name.toLowerCase().includes(keyword);
    });
  }

  filteredEmps.forEach((emp: any) => {
    const positionName =
      emp.positionName ||
      emp.post_name ||
      emp.main_post_name ||
      emp.posts?.[0]?.name ||
      '未分配职位';
    if (!groups[positionName]) groups[positionName] = [];
    groups[positionName].push(emp);
  });

  return groups;
});

// ===== 选择器操作 =====
const openProjectSelector = () => {
  tempSelectedProjects.value = selectedProjects.value.map((p) => p.id);
  projectDialogVisible.value = true;
};

const openProductSelector = () => {
  tempSelectedProducts.value = selectedProducts.value.map((p) => p.id);
  productDialogVisible.value = true;
};

const confirmProjects = () => {
  const newProjects = allProjects.value.filter((p) =>
    tempSelectedProjects.value.includes(p.id),
  );
  selectedProjects.value = newProjects.map((p) => {
    const existing = selectedProjects.value.find(
      (ep) => ep.id === p.id && ep.uniqueId,
    );
    if (existing) {
      return initProjectData({
        ...p,
        uniqueId: existing.uniqueId,
        quantity: existing.quantity,
        unitPrice: existing.unitPrice,
        totalPrice: existing.totalPrice,
        accountPrice: existing.accountPrice,
        employeeIds: existing.employeeIds || [],
        managerIds: existing.managerIds || [],
      });
    }
    return initProjectData(p);
  });
  projectDialogVisible.value = false;
};

const confirmProducts = () => {
  const newProducts = allProducts.value.filter((p) =>
    tempSelectedProducts.value.includes(p.id),
  );
  selectedProducts.value = newProducts.map((p) => {
    const existing = selectedProducts.value.find((ep) => ep.id === p.id);
    if (existing) {
      return initProductData({
        ...p,
        quantity: existing.quantity,
        employeeIds: existing.employeeIds || [],
        managerIds: existing.managerIds || [],
      });
    }
    return initProductData(p);
  });
  productDialogVisible.value = false;
};

const removeProject = (projectId: any) => {
  const index = selectedProjects.value.findIndex(
    (p) => p.id === projectId || p.uniqueId === projectId,
  );
  if (index > -1) selectedProjects.value.splice(index, 1);
};

const removeProduct = (productId: any) => {
  const index = selectedProducts.value.findIndex((p) => p.id === productId);
  if (index > -1) selectedProducts.value.splice(index, 1);
};

const toggleProjectSelection = (projectId: any) => {
  const index = tempSelectedProjects.value.indexOf(projectId);
  if (index > -1) tempSelectedProjects.value.splice(index, 1);
  else tempSelectedProjects.value.push(projectId);
};

const toggleProductSelection = (productId: any) => {
  const index = tempSelectedProducts.value.indexOf(productId);
  if (index > -1) tempSelectedProducts.value.splice(index, 1);
  else tempSelectedProducts.value.push(productId);
};

// ===== 员工选择 =====
const openEmployeeSelector = (
  row: any,
  type: 'product' | 'project',
  selectorType: 'manager' | 'servicePerson' = 'servicePerson',
) => {
  currentEmployeeTarget.value = row;
  currentEmployeeTargetType.value = type;
  currentSelectorType.value = selectorType;
  if (selectorType === 'manager') {
    tempSelectedEmployees.value = [...(row.managerIds || [])];
  } else {
    tempSelectedEmployees.value = [...(row.employeeIds || [])];
  }
  employeeSearchKeyword.value = '';
  employeeDialogVisible.value = true;
};

const openBatchEmployeeSelector = (selectorType: 'manager' | 'servicePerson') => {
  currentEmployeeTarget.value = null;
  currentEmployeeTargetType.value = 'project';
  currentSelectorType.value = selectorType;
  const allEmployeeIds = new Set<any>();
  selectedProjects.value.forEach((project) => {
    if (selectorType === 'manager') {
      (project.managerIds || []).forEach((id: any) => allEmployeeIds.add(id));
    } else {
      (project.employeeIds || []).forEach((id: any) => allEmployeeIds.add(id));
    }
  });
  selectedProducts.value.forEach((product) => {
    if (selectorType === 'manager') {
      (product.managerIds || []).forEach((id: any) => allEmployeeIds.add(id));
    } else {
      (product.employeeIds || []).forEach((id: any) => allEmployeeIds.add(id));
    }
  });
  tempSelectedEmployees.value = Array.from(allEmployeeIds);
  employeeSearchKeyword.value = '';
  employeeDialogVisible.value = true;
};

const toggleEmployeeSelection = (employeeId: any) => {
  const index = tempSelectedEmployees.value.indexOf(employeeId);
  if (index > -1) tempSelectedEmployees.value.splice(index, 1);
  else tempSelectedEmployees.value.push(employeeId);
};

const confirmEmployeeSelection = () => {
  const newIds = [...tempSelectedEmployees.value];
  if (!currentEmployeeTarget.value) {
    selectedProjects.value = selectedProjects.value.map((project) => {
      if (currentSelectorType.value === 'manager') {
        return { ...project, managerIds: [...newIds] };
      }
      return { ...project, employeeIds: [...newIds] };
    });
    selectedProducts.value = selectedProducts.value.map((product) => {
      if (currentSelectorType.value === 'manager') {
        return { ...product, managerIds: [...newIds] };
      }
      return { ...product, employeeIds: [...newIds] };
    });
  } else {
    if (currentSelectorType.value === 'manager') {
      currentEmployeeTarget.value.managerIds = newIds;
      if (currentEmployeeTargetType.value === 'project') {
        const index = selectedProjects.value.findIndex(
          (p) => p.id === currentEmployeeTarget.value.id,
        );
        if (index > -1) {
          const item = selectedProjects.value[index];
          selectedProjects.value.splice(index, 1, { ...item, managerIds: newIds });
        }
      } else if (currentEmployeeTargetType.value === 'product') {
        const index = selectedProducts.value.findIndex(
          (p) => p.id === currentEmployeeTarget.value.id,
        );
        if (index > -1) {
          const item = selectedProducts.value[index];
          selectedProducts.value.splice(index, 1, { ...item, managerIds: newIds });
        }
      }
    } else {
      currentEmployeeTarget.value.employeeIds = newIds;
      if (currentEmployeeTargetType.value === 'project') {
        const index = selectedProjects.value.findIndex(
          (p) => p.id === currentEmployeeTarget.value.id,
        );
        if (index > -1) {
          const item = selectedProjects.value[index];
          selectedProjects.value.splice(index, 1, { ...item, employeeIds: newIds });
        }
      } else if (currentEmployeeTargetType.value === 'product') {
        const index = selectedProducts.value.findIndex(
          (p) => p.id === currentEmployeeTarget.value.id,
        );
        if (index > -1) {
          const item = selectedProducts.value[index];
          selectedProducts.value.splice(index, 1, { ...item, employeeIds: newIds });
        }
      }
    }
  }
  selectedProjects.value = [...selectedProjects.value];
  selectedProducts.value = [...selectedProducts.value];
  employeeDialogVisible.value = false;
};

// ===== 管理顾问 =====
const openConsultantDialog = () => {
  tempSelectedConsultant.value = consultantId.value || null;
  consultantDialogVisible.value = true;
};

const selectConsultant = (employeeId: any) => {
  if (tempSelectedConsultant.value === employeeId) {
    tempSelectedConsultant.value = null;
  } else {
    tempSelectedConsultant.value = employeeId;
  }
};

const confirmConsultantSelection = () => {
  if (tempSelectedConsultant.value) {
    const emp = allEmployees.value.find(
      (e: any) => String(e.id) === String(tempSelectedConsultant.value),
    );
    consultantId.value = tempSelectedConsultant.value;
    consultantName.value = emp?.real_name || emp?.name || '';
  } else {
    consultantId.value = null;
    consultantName.value = '';
  }
  consultantDialogVisible.value = false;
};

const clearConsultant = () => {
  consultantId.value = null;
  consultantName.value = '';
};

// ===== 工具方法 =====
const getEmployeeNames = (employeeIds: any[]) => {
  if (!employeeIds || employeeIds.length === 0) return '';
  return employeeIds
    .map((id) => {
      const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
      return emp?.real_name || emp?.name || '';
    })
    .filter(Boolean)
    .join('、');
};

// ===== 计算器 =====
const calcInput = (num: string) => {
  if (calcJustCalculated.value) {
    calcCurrent.value = '';
    calcJustCalculated.value = false;
  }
  if (num === '.' && calcCurrent.value.includes('.')) return;
  if (calcCurrent.value === '0' && num !== '.') {
    calcCurrent.value = num;
  } else {
    calcCurrent.value += num;
  }
  calcDisplay.value = calcCurrent.value || '0';
};

const calcSetOperator = (op: string) => {
  if (calcCurrent.value === '') return;
  calcPrevious.value = calcCurrent.value;
  calcCurrent.value = '';
  calcOperator.value = op;
  calcDisplay.value = '0';
};

const calcCalculate = () => {
  if (!calcPrevious.value || !calcCurrent.value || !calcOperator.value) return;
  const prev = parseFloat(calcPrevious.value);
  const curr = parseFloat(calcCurrent.value);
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
    calcCalculate();
  } else if (key === 'Escape' || key === 'c' || key === 'C') {
    calcClear();
  } else if (key === 'Backspace') {
    calcCurrent.value = calcCurrent.value.slice(0, -1);
    calcDisplay.value = calcCurrent.value || '0';
  }
};

// ===== 打印小票 =====
const printStoreName = computed(() => {
  const enterpriseName = siteConfigStore.getCurrentConfig().title || '';
  const currentStore = storeStore.storeOptions.find(
    (item) => String(item.value) === String(storeStore.currentStoreId),
  );
  const storeName = currentStore?.label || '';

  if (enterpriseName && storeName) {
    return `${enterpriseName}（${storeName}）`;
  }
  return enterpriseName || storeName || '美容院';
});

const printStoreAddress = computed(() => {
  const info = currentStoreInfo.value || {};
  return [info.province, info.city, info.district, info.address]
    .filter(Boolean)
    .join('') || '';
});

const printStorePhone = computed(() => {
  return currentStoreInfo.value?.contact_phone || '';
});

const printOrderNo = computed(() => {
  if (orderNo.value) return orderNo.value;
  const now = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `ORD${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
});

const printOrderDate = computed(() => new Date().toLocaleString());

const printCustomerName = computed(() => {
  return props.customer?.real_name || props.customer?.name || '散客';
});

const printCustomerPhone = computed(() => {
  return props.customer?.phone || '';
});

const printItems = computed(() => {
  const items: any[] = [];
  selectedProjects.value.forEach((p: any) => {
    items.push({
      id: `project-${p.id}`,
      name: p.project_name || p.projectName || p.name || '未命名项目',
      quantity: 1,
      originalPrice: p.unitPrice || p.standard_price || p.price || 0,
      price: p.accountPrice || p.totalPrice || p.price || 0,
    });
  });
  selectedProducts.value.forEach((p: any) => {
    const quantity = p.quantity || 1;
    items.push({
      id: `product-${p.id}`,
      name: p.product_name || p.productName || p.name || '未命名产品',
      quantity,
      originalPrice: p.unitPrice || p.sale_price || p.price || 0,
      price: p.accountPrice || p.totalPrice || p.price || 0,
    });
  });
  return items;
});

const printPaymentMethodName = computed(() => {
  const methods: Record<string, string> = {
    cash: '现金',
    wechat: '微信',
    alipay: '支付宝',
    bank: '银行卡',
    combined: '组合支付',
    group_buy: '团购',
  };
  return methods[paymentMethod.value] || paymentMethod.value || '现金';
});

const printServicePersonNames = computed(() => {
  const names: string[] = [];
  (servicePersonPerformance.value || []).forEach((p: any) => {
    if (p.employeeName) names.push(p.employeeName);
  });
  return names.join('、') || '-';
});

const getReceiptData = () => ({
  storeName: printStoreName.value,
  storeAddress: printStoreAddress.value,
  storePhone: printStorePhone.value,
  orderNo: printOrderNo.value,
  orderDate: printOrderDate.value,
  printTime: printOrderDate.value,
  customerName: printCustomerName.value,
  customerPhone: printCustomerPhone.value,
  employeeName: printServicePersonNames.value,
  department: allDepartments.value.find((d) => String(d.id) === String(props.departmentId))?.name || '',
  paymentMethod: printPaymentMethodName.value,
  remark: remark.value || '',
  items: printItems.value,
  discount: discount.value || 100,
  receivableAmount: receivableAmount.value,
  totalAmount: totalAmount.value,
  actualAmount: paidAmount.value || 0,
});

const openPrintDialog = () => {
  showPrintDialog.value = true;
};

// ===== 提交 =====
const buildOrderData = () => {
  const items: any[] = [];

  selectedProjects.value.forEach((project) => {
    items.push({
      item_type: 'project',
      item_id: project.id,
      item_name: project.project_name || project.name || project.projectName,
      item_code: project.code,
      quantity: project.quantity || 1,
      unit_price: project.unitPrice || 0,
      total_price: project.totalPrice || 0,
      account_price: project.accountPrice || project.totalPrice || 0,
      card_consumption: project.cardConsumption || 0,
      employee_ids: project.employeeIds || [],
      employee_names: (project.employeeIds || []).map((id: any) => {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
        return emp?.real_name || emp?.name || '';
      }),
      manager_ids: project.managerIds || [],
      manager_names: (project.managerIds || []).map((id: any) => {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
        return emp?.real_name || emp?.name || '';
      }),
    });
  });

  selectedProducts.value.forEach((product) => {
    items.push({
      item_type: 'product',
      item_id: product.id,
      item_name: product.product_name || product.name || product.productName,
      item_code: product.code,
      quantity: product.quantity || 1,
      unit_price: product.unitPrice || 0,
      total_price: product.totalPrice || 0,
      account_price: product.accountPrice || product.totalPrice || 0,
      card_consumption: product.cardConsumption || product.totalPrice || 0,
      employee_ids: product.employeeIds || [],
      employee_names: (product.employeeIds || []).map((id: any) => {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
        return emp?.real_name || emp?.name || '';
      }),
      manager_ids: product.managerIds || [],
      manager_names: (product.managerIds || []).map((id: any) => {
        const emp = allEmployees.value.find((e: any) => String(e.id) === String(id));
        return emp?.real_name || emp?.name || '';
      }),
    });
  });

  const performances: any[] = [];
  const itemPerfs = itemPerformances.value || [];

  itemPerfs.forEach((ip: any) => {
    let realItemId = ip.projectId;
    if (ip.itemType === 'project') {
      const project = selectedProjects.value.find(
        (p: any) => p.uniqueId === ip.projectId || p.id === ip.projectId,
      );
      if (project && project.id && !String(project.id).includes('-')) {
        realItemId = project.id;
      }
    } else if (ip.itemType === 'product') {
      const product = selectedProducts.value.find(
        (p: any) => p.uniqueId === ip.projectId || p.id === ip.projectId,
      );
      if (product && product.id && !String(product.id).includes('-')) {
        realItemId = product.id;
      }
    }

    performances.push({
      person_type: ip.type,
      employee_id: ip.employeeId,
      employee_name: ip.employeeName || '',
      department_id: ip.departmentId || null,
      department_name: ip.departmentName || null,
      item_type: ip.type === 'department' ? null : ip.itemType,
      item_id: ip.type === 'department' ? null : realItemId,
      item_name: ip.type === 'department' ? null : ip.projectName || '',
      ratio: ip.ratio || 0,
      sales_performance: ip.salesPerformance || 0,
      commissionable_performance: ip.commissionablePerformance || 0,
      performance_wage: ip.performanceWage || 0,
      consumption: ip.consumption || 0,
      manual_wage: ip.manualWage || 0,
      project_count: ip.projectCount || 0,
      person_count: 0,
    });
  });

  const deptName =
    allDepartments.value.find((d) => String(d.id) === String(props.departmentId))
      ?.name || '';

  return {
    customer_id: props.customerId || null,
    customer_name: props.customer?.real_name || props.customer?.name || null,
    customer_phone: props.customer?.phone || null,
    store_id: storeStore.currentStoreId || null,
    voucher_no: voucherNo.value,
    consume_type: 'cash',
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

const handleSubmit = async () => {
  if (selectedProjects.value.length === 0 && selectedProducts.value.length === 0) {
    ElMessage.warning('请至少选择一个项目或产品');
    return;
  }

  for (const project of selectedProjects.value) {
    if (!project.employeeIds || project.employeeIds.length === 0) {
      ElMessage.warning(
        `请为项目"${project.project_name || project.name}"选择服务员工`,
      );
      return;
    }
  }

  for (const product of selectedProducts.value) {
    if (!product.employeeIds || product.employeeIds.length === 0) {
      ElMessage.warning(
        `请为产品"${product.product_name || product.name}"选择服务员工`,
      );
      return;
    }
  }

  try {
    const orderData = buildOrderData();
    if (props.mode === 'edit' && props.orderId) {
      const res = await CashierOrderService.updateOrder(props.orderId, orderData);
      ElMessage.success('订单修改成功');
      emit('order-updated', res);
    } else {
      const res = await CashierOrderService.create(orderData);
      const resData = res?.data ?? res;
      const orderNoStr = resData?.order_no || resData?.orderNo || '';
      ElMessage.success(`订单创建成功${orderNoStr ? `，订单号：${orderNoStr}` : ''}`);
      if (resData?.order_no) orderNo.value = resData.order_no;
      emit('order-created', res);
      handleReset();
    }
  } catch (error: any) {
    ElMessage.error(error?.message || '订单保存失败');
  }
};

const handlePending = async () => {
  if (selectedProjects.value.length === 0 && selectedProducts.value.length === 0) {
    ElMessage.warning('请至少选择一个项目或产品');
    return;
  }

  try {
    const deptName =
      allDepartments.value.find((d) => String(d.id) === String(props.departmentId))
        ?.name || '';
    const pendingPayload = {
      customer_id: props.customerId || null,
      customer_name: props.customer?.real_name || props.customer?.name || null,
      order_type: 'cash',
      cashier_data: {
        projects: selectedProjects.value,
        products: selectedProducts.value,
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
        activePaymentTab: 'cash',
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
  selectedProjects.value = [];
  selectedProducts.value = [];
  discount.value = 100;
  paidAmount.value = 0;
  paymentMethod.value = 'cash';
  voucherNo.value = '';
  remark.value = '';
  consultantId.value = null;
  consultantName.value = '';
  servicePersonPerformance.value = [];
  managerPerformance.value = [];
  departmentPerformance.value = [];
  itemPerformances.value = [];
  personCounts.value = [];
};

// ===== 监听器 =====
watch(
  () => props.pendingData,
  (data) => {
    if (!data) return;
    const cashierData = data.cashier_data || data;
    if (cashierData.projects) selectedProjects.value = (cashierData.projects || []).map(initProjectData);
    else if (cashierData.selectedProjects) selectedProjects.value = cashierData.selectedProjects;
    if (cashierData.products) selectedProducts.value = (cashierData.products || []).map(initProductData);
    else if (cashierData.selectedProducts) selectedProducts.value = cashierData.selectedProducts;
    discount.value = cashierData.discount ?? 100;
    paidAmount.value = cashierData.paidAmount ?? 0;
    paymentMethod.value = cashierData.paymentMethod ?? 'wechat';
    voucherNo.value = cashierData.voucherNo ?? '';
    remark.value = cashierData.remark ?? '';
    servicePersonPerformance.value = cashierData.servicePersonPerformance ?? [];
    managerPerformance.value = cashierData.managerPerformance ?? [];
    departmentPerformance.value = cashierData.departmentPerformance ?? [];
    itemPerformances.value = cashierData.itemPerformances ?? [];
    personCounts.value = cashierData.personCounts ?? [];
  },
  { immediate: true },
);

watch(receivableAmount, (newVal, oldVal) => {
  if (oldVal === undefined || newVal < oldVal || newVal > oldVal) {
    paidAmount.value = newVal;
  }
  if (newVal === 0) {
    paidAmount.value = 0;
  }
});

watch(
  [selectedProjects, selectedProducts, discount],
  () => {
    updatePerformanceData();
  },
  { deep: true },
);

watch(debtAmount, () => {
  updatePerformanceData();
});

watch(
  () => props.departmentId,
  () => {
    loadEmployees();
    updatePerformanceData();
  },
);

// ===== 生命周期 =====
onMounted(async () => {
  await loadData();
  if (props.orderId && props.mode === 'edit') {
    await loadOrderForEdit(props.orderId);
  }
});

// 编辑模式下 orderId 变化时重新加载
watch(
  () => props.orderId,
  (id) => {
    if (id && props.mode === 'edit') {
      loadOrderForEdit(id);
    }
  },
);
</script>

<template>
  <div class="cash-payment-panel">
    <!-- 编辑模式只读信息条 -->
    <ElAlert
      v-if="mode === 'edit' && editOrderData"
      :closable="false"
      class="mb-3"
      show-icon
      title="您正在修改订单"
      type="warning"
    >
      <template #default>
        <div class="edit-info-bar">
          <span><strong>订单编号：</strong>{{ editOrderData.order_no || '-' }}</span>
          <span><strong>客户：</strong>{{ editOrderData.customer_name || '散客' }}</span>
          <span><strong>消费类型：</strong>{{ editOrderData.consume_type || '-' }}</span>
          <span><strong>订单日期：</strong>{{ editOrderData.order_date || '-' }}</span>
          <span><strong>当前状态：</strong>待审核</span>
        </div>
      </template>
    </ElAlert>
    <ElRow :gutter="12" class="main-row">
      <!-- 左侧：服务项目 + 业绩分成 -->
      <ElCol :span="17" class="left-column">
        <!-- 服务项目卡片 -->
        <ElCard class="selection-card" shadow="hover">
          <template #header>
            <div class="card-header">
              <span class="card-title"><Wrench style="width: 16px; height: 16px" /> 服务项目</span>
              <div class="card-buttons">
                <ElButton v-if="combinedItems.length >= 2" size="small" @click="openBatchEmployeeSelector('servicePerson')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量服务人
                </ElButton>
                <ElButton v-if="combinedItems.length >= 2" size="small" @click="openBatchEmployeeSelector('manager')">
                  <UserRound style="width: 14px; height: 14px" />
                  批量管理人
                </ElButton>
                <ElButton type="success" size="small" @click="openProductSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  添加产品
                </ElButton>
                <ElButton type="primary" size="small" @click="openProjectSelector">
                  <Plus style="width: 14px; height: 14px; margin-right: 4px" />
                  添加项目
                </ElButton>
              </div>
            </div>
          </template>

          <div class="selected-list">
            <ElEmpty v-if="combinedItems.length === 0" description="暂无数据" :image-size="60" />
            <div v-else class="selected-item-list">
              <div
                v-for="row in combinedItems"
                :key="row.uniqueId || row.id"
                class="selected-item-card"
                :class="{ 'is-project': isProject(row) }"
              >
                <!-- 头部：类型图标 + 名称 + 类别标签 + 删除 -->
                <div class="selected-item-header">
                  <div class="selected-item-title">
                    <div
                      class="item-type-icon"
                      :style="{
                        backgroundColor: isProject(row)
                          ? 'var(--el-color-primary-light-8)'
                          : 'var(--el-color-success-light-8)',
                        color: isProject(row) ? 'var(--el-color-primary)' : 'var(--el-color-success)',
                      }"
                    >
                      <component
                        :is="isProject(row) ? UserRound : FileCheck"
                        style="width: 16px; height: 16px"
                      />
                    </div>
                    <span class="item-name-text">
                      {{
                        row.project_name ||
                        row.projectName ||
                        row.product_name ||
                        row.productName ||
                        row.name
                      }}
                    </span>
                    <ElTag :type="isProject(row) ? 'primary' : 'success'" size="small" effect="light">
                      {{ isProject(row) ? '项目' : '产品' }}
                    </ElTag>
                  </div>
                  <ElButton
                    type="danger"
                    size="small"
                    link
                    @click="isProject(row) ? removeProject(row.id) : removeProduct(row.id)"
                  >
                    <Trash2 style="width: 16px; height: 16px" />
                  </ElButton>
                </div>

                <!-- 中部：数量/单价/总价/入账价/耗卡 -->
                <div class="selected-item-fields">
                  <div class="field-item">
                    <span class="field-label">次数</span>
                    <ElInputNumber
                      v-model="row.quantity"
                      :min="1"
                      :precision="0"
                      :controls="true"
                      controls-position="right"
                      size="small"
                      class="field-input quantity-input"
                      @focus="selectAllOnFocus"
                      @change="
                        isProject(row)
                          ? calculateProjectAmounts(row, 'quantity', row.quantity)
                          : calculateProductAmounts(row, 'quantity', row.quantity)
                      "
                    />
                  </div>
                  <div class="field-item">
                    <span class="field-label">单价</span>
                    <ElInputNumber
                      v-model="row.unitPrice"
                      :min="0"
                      :precision="2"
                      :controls="false"
                      size="small"
                      class="field-input"
                      @focus="selectAllOnFocus"
                      @change="
                        isProject(row)
                          ? calculateProjectAmounts(row, 'unitPrice', row.unitPrice)
                          : calculateProductAmounts(row, 'unitPrice', row.unitPrice)
                      "
                    />
                  </div>
                  <div class="field-item">
                    <span class="field-label">总价</span>
                    <ElInputNumber
                      v-model="row.totalPrice"
                      :min="0"
                      :precision="2"
                      :controls="false"
                      size="small"
                      class="field-input"
                      @focus="selectAllOnFocus"
                      @change="
                        isProject(row)
                          ? calculateProjectAmounts(row, 'totalPrice', row.totalPrice)
                          : calculateProductAmounts(row, 'totalPrice', row.totalPrice)
                      "
                    />
                  </div>
                  <div class="field-item">
                    <span class="field-label">入账价</span>
                    <ElInputNumber
                      v-model="row.accountPrice"
                      :min="0"
                      :precision="2"
                      :controls="false"
                      size="small"
                      class="field-input"
                      @focus="selectAllOnFocus"
                      @change="(val: any) => handleAccountPriceChange(row, val)"
                    />
                  </div>
                  <div class="field-item">
                    <span class="field-label">耗卡</span>
                    <ElInputNumber
                      v-model="row.cardConsumption"
                      :min="0"
                      :precision="2"
                      :controls="false"
                      size="small"
                      class="field-input"
                      @focus="selectAllOnFocus"
                      @change="
                        isProject(row)
                          ? calculateProjectAmounts(row, 'cardConsumption', row.cardConsumption)
                          : calculateProductAmounts(row, 'cardConsumption', row.cardConsumption)
                      "
                    />
                  </div>
                  <div class="field-item field-actions">
                    <ElButton
                      size="small"
                      link
                      :type="row.employeeIds && row.employeeIds.length > 0 ? 'primary' : 'info'"
                      @click="openEmployeeSelector(row, isProject(row) ? 'project' : 'product', 'servicePerson')"
                    >
                      <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                      {{
                        row.employeeIds && row.employeeIds.length > 0
                          ? getEmployeeNames(row.employeeIds)
                          : '选择服务人'
                      }}
                    </ElButton>
                    <ElButton
                      size="small"
                      link
                      :type="row.managerIds && row.managerIds.length > 0 ? 'primary' : 'info'"
                      @click="openEmployeeSelector(row, isProject(row) ? 'project' : 'product', 'manager')"
                    >
                      <UserRound style="width: 13px; height: 13px; margin-right: 3px" />
                      {{
                        row.managerIds && row.managerIds.length > 0
                          ? getEmployeeNames(row.managerIds)
                          : '选择管理人'
                      }}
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
                  <User style="width: 14px; height: 14px; margin-right: 4px" />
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
              v-if="allPerformanceData.length > 0"
              :data="allPerformanceData"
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
                    {{ row.typeName }}
                  </ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn label="业绩比例" min-width="75">
                <template #default="{ row }">
                  <span>{{ row._original.ratio || row.ratio || 0 }}%</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="销售业绩" min-width="80">
                <template #default="{ row }">
                  <span>{{ row._original.salesPerformance }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="入账业绩" min-width="85">
                <template #default="{ row }">
                  <span>{{ row._original.commissionablePerformance }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="消耗" min-width="75">
                <template #default="{ row }">
                  <span>{{ row._original.consumption }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="人次" min-width="60">
                <template #default="{ row }">
                  <span>{{ row.personCount || 0 }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="项目次" min-width="65">
                <template #default="{ row }">
                  <span>{{ row._original.projectCount }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="业绩工资" min-width="80">
                <template #default="{ row }">
                  <span v-if="row.type !== 'department'">{{ row._original.performanceWage }}</span>
                  <span v-else class="text-gray">-</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="手工工资" min-width="80">
                <template #default="{ row }">
                  <span v-if="row.type !== 'department'">{{ row._original.manualWage }}</span>
                  <span v-else class="text-gray">-</span>
                </template>
              </ElTableColumn>
            </ElTable>
            <ElEmpty v-else description="暂无业绩分成数据" :image-size="60" />
          </div>
        </ElCard>
      </ElCol>

      <!-- 右侧：结算信息 -->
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
                <ElButton type="primary" size="small" @click="showCalculator = true">
                  <LayoutGrid style="width: 14px; height: 14px; margin-right: 4px" />
                  计算器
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
              <ElButton type="primary" size="default" class="btn-confirm" @click="handleSubmit">
                <Check class="btn-icon" />
                确认结算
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
          </div>
        </ElCard>
      </ElCol>
    </ElRow>

    <!-- 打印小票弹窗 -->
    <PrintReceiptDialog
      v-model:visible="showPrintDialog"
      consume-type="cash"
      :receipt-data="getReceiptData()"
    />

    <!-- 计算器弹窗 -->
    <ElDialog
      v-model="showCalculator"
      title="计算器"
      width="320px"
      :close-on-click-modal="false"
      @keydown="handleCalcKeydown"
    >
      <div class="calculator">
        <div class="calc-display">{{ calcDisplay }}</div>
        <div class="calc-buttons">
          <ElButton class="calc-btn calc-clear" @click="calcClear">C</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('/')">÷</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('*')">×</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('-')">-</ElButton>
          <ElButton class="calc-btn" @click="calcInput('7')">7</ElButton>
          <ElButton class="calc-btn" @click="calcInput('8')">8</ElButton>
          <ElButton class="calc-btn" @click="calcInput('9')">9</ElButton>
          <ElButton class="calc-btn calc-op" @click="calcSetOperator('+')">+</ElButton>
          <ElButton class="calc-btn" @click="calcInput('4')">4</ElButton>
          <ElButton class="calc-btn" @click="calcInput('5')">5</ElButton>
          <ElButton class="calc-btn" @click="calcInput('6')">6</ElButton>
          <ElButton class="calc-btn calc-eq" @click="calcCalculate">=</ElButton>
          <ElButton class="calc-btn" @click="calcInput('1')">1</ElButton>
          <ElButton class="calc-btn" @click="calcInput('2')">2</ElButton>
          <ElButton class="calc-btn" @click="calcInput('3')">3</ElButton>
          <ElButton class="calc-btn calc-zero" @click="calcInput('0')">0</ElButton>
          <ElButton class="calc-btn" @click="calcInput('.')">.</ElButton>
        </div>
      </div>
    </ElDialog>

    <!-- 项目选择对话框 -->
    <ElDialog
      v-model="projectDialogVisible"
      title="选择服务项目"
      width="900px"
      destroy-on-close
    >
      <div class="mb-4 flex items-center gap-4">
        <ElRadioGroup v-model="projectCategoryFilterType">
          <ElRadioButton value="all">全部</ElRadioButton>
          <ElRadioButton
            v-for="dept in allDepartments"
            :key="dept.id"
            :value="'dept_' + dept.id"
          >
            {{ dept.name }}
          </ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="projectSearchKeyword"
          placeholder="请输入项目名称或编码搜索"
          clearable
          class="flex-1"
        />
        <ElButton @click="projectSearchKeyword = ''">清空</ElButton>
      </div>
      <div class="selector-list max-h-96 overflow-y-auto">
        <div
          v-for="project in filteredProjects"
          :key="project.id"
          class="selector-card"
          :class="{ 'is-selected': tempSelectedProjects.includes(project.id) }"
          @click="toggleProjectSelection(project.id)"
        >
          <div class="selector-card-header">
            <input
              v-model="tempSelectedProjects"
              type="checkbox"
              :value="project.id"
              class="selector-checkbox"
              @click.stop
            />
            <div class="selector-card-title">
              {{ project.project_name || project.name }}
            </div>
          </div>
          <div class="selector-card-info">
            <div class="selector-card-info-item">
              原价: ¥{{ project.original_price || project.price || 0 }}
            </div>
            <div class="selector-card-info-item">
              售卖: ¥{{ project.standard_price || project.price || 0 }}
            </div>
            <div class="selector-card-info-item">
              服务时长: {{ project.duration || project.service_time || 0 }}分钟
            </div>
          </div>
        </div>
        <div v-if="filteredProjects.length === 0" class="selector-empty">
          暂无匹配的项目
        </div>
      </div>
      <template #footer>
        <ElButton @click="projectDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmProjects">确定</ElButton>
      </template>
    </ElDialog>

    <!-- 产品选择对话框 -->
    <ElDialog
      v-model="productDialogVisible"
      title="选择销售产品"
      width="900px"
      destroy-on-close
    >
      <div class="mb-4 flex items-center gap-4">
        <ElRadioGroup v-model="productCategoryFilterType">
          <ElRadioButton value="all">全部</ElRadioButton>
          <ElRadioButton
            v-for="dept in allDepartments"
            :key="dept.id"
            :value="'dept_' + dept.id"
          >
            {{ dept.name }}
          </ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="productSearchKeyword"
          placeholder="请输入产品名称搜索"
          clearable
          class="flex-1"
        />
        <ElButton @click="productSearchKeyword = ''">清空</ElButton>
      </div>
      <div class="selector-list max-h-96 overflow-y-auto">
        <div
          v-for="product in filteredProducts"
          :key="product.id"
          class="selector-card"
          :class="{ 'is-selected': tempSelectedProducts.includes(product.id) }"
          @click="toggleProductSelection(product.id)"
        >
          <div class="selector-card-header">
            <input
              v-model="tempSelectedProducts"
              type="checkbox"
              :value="product.id"
              class="selector-checkbox"
              @click.stop
            />
            <div class="selector-card-title">
              {{ product.product_name || product.name }}
            </div>
          </div>
          <div class="selector-card-info">
            <div class="selector-card-info-item">
              原价: ¥{{ product.cost_price || product.original_price || product.price || 0 }}
            </div>
            <div class="selector-card-info-item">
              售卖: ¥{{ product.sale_price || product.price || 0 }}
            </div>
            <div class="selector-card-info-item">
              库存: {{ product.stock || 0 }}
            </div>
          </div>
        </div>
        <div v-if="filteredProducts.length === 0" class="selector-empty">
          暂无匹配的产品
        </div>
      </div>
      <template #footer>
        <ElButton @click="productDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmProducts">确定</ElButton>
      </template>
    </ElDialog>

    <!-- 员工选择对话框 -->
    <ElDialog
      v-model="employeeDialogVisible"
      title="选择服务员工"
      width="800px"
      top="5vh"
      destroy-on-close
      class="employee-dialog"
    >
      <div class="mb-4 flex items-center gap-4">
        <ElRadioGroup v-model="departmentFilterType">
          <ElRadioButton value="all">全部</ElRadioButton>
          <ElRadioButton
            v-for="dept in allDepartments"
            :key="dept.id"
            :value="'dept_' + dept.id"
          >
            {{ dept.name }}
          </ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="employeeSearchKeyword"
          placeholder="请输入员工名称搜索"
          clearable
          class="flex-1"
        />
        <ElButton @click="employeeSearchKeyword = ''">清空</ElButton>
      </div>

      <div class="employee-list">
        <div
          v-for="(employees, positionName) in employeesGroupedByPosition"
          :key="positionName"
          class="position-group"
        >
          <div class="position-title">{{ positionName }}</div>
          <div class="position-employees">
            <div
              v-for="emp in employees"
              :key="emp.id"
              class="employee-card"
              :class="{ 'is-selected': tempSelectedEmployees.includes(emp.id) }"
              @click="toggleEmployeeSelection(emp.id)"
            >
              <div class="employee-avatar">
                <ElAvatar :size="28" :src="emp.avatar">
                  {{ (emp.real_name || emp.name || '')?.charAt(0) }}
                </ElAvatar>
              </div>
              <div class="employee-info">
                <div class="employee-name">{{ emp.real_name || emp.name }}</div>
              </div>
              <div v-if="tempSelectedEmployees.includes(emp.id)" class="employee-check">
                <Check style="width: 14px; height: 14px" />
              </div>
            </div>
          </div>
        </div>
        <div v-if="Object.keys(employeesGroupedByPosition).length === 0" class="selector-empty">
          暂无匹配的员工
        </div>
      </div>

      <template #footer>
        <ElButton @click="employeeDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmEmployeeSelection">确定</ElButton>
      </template>
    </ElDialog>

    <!-- 管理顾问选择对话框 -->
    <ElDialog
      v-model="consultantDialogVisible"
      title="选择管理顾问"
      width="700px"
      destroy-on-close
    >
      <div class="mb-4 flex items-center gap-4">
        <ElRadioGroup v-model="departmentFilterType">
          <ElRadioButton value="all">全部</ElRadioButton>
          <ElRadioButton
            v-for="dept in allDepartments"
            :key="dept.id"
            :value="'dept_' + dept.id"
          >
            {{ dept.name }}
          </ElRadioButton>
        </ElRadioGroup>
        <ElInput
          v-model="employeeSearchKeyword"
          placeholder="请输入员工名称搜索"
          clearable
          class="flex-1"
        />
        <ElButton @click="employeeSearchKeyword = ''">清空</ElButton>
      </div>

      <div class="employee-list max-h-96 overflow-y-auto">
        <div
          v-for="(employees, positionName) in employeesGroupedByPosition"
          :key="positionName"
          class="position-group"
        >
          <div class="position-title">{{ positionName }}</div>
          <div class="position-employees">
            <div
              v-for="emp in employees"
              :key="emp.id"
              class="employee-card"
              :class="{ 'is-selected': tempSelectedConsultant === emp.id }"
              @click="selectConsultant(emp.id)"
            >
              <div class="employee-avatar">
                <ElAvatar :size="40" :src="emp.avatar">
                  {{ (emp.real_name || emp.name || '')?.charAt(0) }}
                </ElAvatar>
              </div>
              <div class="employee-info">
                <div class="employee-name">{{ emp.real_name || emp.name }}</div>
                <div class="employee-dept">
                  {{ emp.dept?.name || emp.dept_name || emp.depts?.[0]?.name || '未分配部门' }}
                </div>
              </div>
              <div v-if="tempSelectedConsultant === emp.id" class="employee-check">
                <Check style="width: 14px; height: 14px" />
              </div>
            </div>
          </div>
        </div>
        <div v-if="Object.keys(employeesGroupedByPosition).length === 0" class="selector-empty">
          暂无匹配的员工
        </div>
      </div>

      <template #footer>
        <ElButton @click="consultantDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmConsultantSelection">确定</ElButton>
      </template>
    </ElDialog>

    <!-- 人次设置对话框 -->
    <ElDialog
      v-model="personCountDialogVisible"
      title="人次设置"
      width="600px"
      destroy-on-close
    >
      <ElTable :data="personCountData" size="small" border class="person-count-table">
        <ElTableColumn label="姓名" min-width="120">
          <template #default="{ row }">
            <div class="flex items-center">
              <User style="width: 16px; height: 16px; margin-right: 8px; color: #409eff" />
              <span>{{ row.name }}</span>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="类别" min-width="100">
          <template #default="{ row }">
            <div class="flex items-center">
              <component
                :is="row.type === 'servicePerson' ? UserRound : row.type === 'department' ? Building2 : CircleUser"
                style="width: 16px; height: 16px; margin-right: 8px"
                :color="row.type === 'servicePerson' ? '#409EFF' : row.type === 'department' ? '#E6A23C' : '#67C23A'"
              />
              <ElTag
                :type="row.type === 'servicePerson' ? 'primary' : row.type === 'department' ? 'warning' : 'success'"
                size="small"
              >
                {{ row.type === 'servicePerson' ? '服务人' : row.type === 'department' ? '部门' : '管理人' }}
              </ElTag>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="人次" min-width="140">
          <template #default="{ row }">
            <div class="flex items-center">
              <PencilLine style="width: 16px; height: 16px; margin-right: 8px; color: #E6A23C" />
              <ElInputNumber
                v-model="row.personCount"
                :min="0"
                :max="1"
                :precision="2"
                :step="0.1"
                :controls="false"
                size="default"
                style="width: 100%"
                @focus="selectAllOnFocus"
              />
            </div>
          </template>
        </ElTableColumn>
      </ElTable>

      <ElAlert
        v-if="!isPersonCountValid && personCountData.length > 0"
        :title="personCountValidationError"
        type="warning"
        :closable="false"
        show-icon
        class="mt-4"
      />

      <template #footer>
        <ElButton @click="personCountDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :disabled="!isPersonCountValid" @click="savePersonCountSettings">
          确定
        </ElButton>
      </template>
    </ElDialog>

    <!-- 业绩分配对话框 -->
    <ElDialog
      v-model="allocationDialogVisible"
      title="业绩分配详情"
      width="1300px"
      destroy-on-close
    >
      <template #header>
        <div class="dialog-header">
          <span>业绩分配详情</span>
          <ElButton type="primary" size="small" @click="showCalculator = true">
            <LayoutGrid style="width: 14px; height: 14px; margin-right: 4px" />
            计算器
          </ElButton>
        </div>
      </template>
      <ElTable
        :data="allocationData"
        size="small"
        border
        max-height="600"
        :span-method="allocationSpanMethod"
      >
        <ElTableColumn label="项目名称" min-width="120">
          <template #default="{ row }">
            <span>{{ row.projectName }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="姓名" min-width="70">
          <template #default="{ row }">
            <span>{{ row.employeeName || row.departmentName }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="类别" min-width="80">
          <template #default="{ row }">
            <ElTag
              :type="row.type === 'servicePerson' ? 'primary' : row.type === 'manager' ? 'success' : 'warning'"
              size="small"
            >
              {{ row.type === 'servicePerson' ? '服务人' : row.type === 'manager' ? '管理人' : '部门' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩比例" min-width="100">
          <template #default="{ row }">
            <div class="ratio-input">
              <ElTooltip
                :content="getAllocationErrorTip(row, 'ratio')"
                :disabled="!getAllocationError(row, 'ratio')"
                placement="top"
              >
                <ElInputNumber
                  v-model="row.ratio"
                  :min="0"
                  :max="100"
                  :controls="false"
                  size="small"
                  :class="{ 'error-input': getAllocationError(row, 'ratio') }"
                  style="width: 60px"
                  @focus="selectAllOnFocus"
                  @change="onRatioChange(row)"
                />
              </ElTooltip>
              <span>%</span>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="销售业绩" min-width="90">
          <template #default="{ row }">
            <ElTooltip
              :content="getAllocationErrorTip(row, 'salesPerformance')"
              :disabled="!getAllocationError(row, 'salesPerformance')"
              placement="top"
            >
              <ElInputNumber
                v-model="row.salesPerformance"
                :min="0"
                :controls="false"
                size="small"
                :class="{ 'error-input': getAllocationError(row, 'salesPerformance') }"
                style="width: 70px"
                @focus="selectAllOnFocus"
                @change="onSalesPerformanceChange(row)"
              />
            </ElTooltip>
          </template>
        </ElTableColumn>
        <ElTableColumn label="入账业绩" min-width="90">
          <template #default="{ row }">
            <ElTooltip
              :content="getAllocationErrorTip(row, 'commissionablePerformance')"
              :disabled="!getAllocationError(row, 'commissionablePerformance')"
              placement="top"
            >
              <ElInputNumber
                v-model="row.commissionablePerformance"
                :min="0"
                :controls="false"
                size="small"
                :class="{ 'error-input': getAllocationError(row, 'commissionablePerformance') }"
                style="width: 70px"
                @focus="selectAllOnFocus"
              />
            </ElTooltip>
          </template>
        </ElTableColumn>
        <ElTableColumn label="消耗" min-width="90">
          <template #default="{ row }">
            <ElTooltip
              :content="getAllocationErrorTip(row, 'consumption')"
              :disabled="!getAllocationError(row, 'consumption')"
              placement="top"
            >
              <ElInputNumber
                v-model="row.consumption"
                :min="0"
                :controls="false"
                size="small"
                :class="{ 'error-input': getAllocationError(row, 'consumption') }"
                style="width: 70px"
                @focus="selectAllOnFocus"
              />
            </ElTooltip>
          </template>
        </ElTableColumn>
        <ElTableColumn label="项目次" min-width="80">
          <template #default="{ row }">
            <ElInputNumber
              v-model="row.projectCount"
              :min="0"
              :controls="false"
              size="small"
              style="width: 50px"
              @focus="selectAllOnFocus"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn label="业绩工资" min-width="90">
          <template #default="{ row }">
            <ElInputNumber
              v-if="row.type !== 'department'"
              v-model="row.performanceWage"
              :min="0"
              :controls="false"
              size="small"
              style="width: 70px"
              @focus="selectAllOnFocus"
            />
            <span v-else class="text-gray">-</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="手工工资" min-width="90">
          <template #default="{ row }">
            <ElInputNumber
              v-if="row.type !== 'department'"
              v-model="row.manualWage"
              :min="0"
              :controls="false"
              size="small"
              style="width: 70px"
              @focus="selectAllOnFocus"
            />
            <span v-else class="text-gray">-</span>
          </template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="allocationDialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="saveAllocation">确定</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<style scoped>
.cash-payment-panel {
  padding: 0;
}

.selection-card,
.payment-card,
.performance-card {
  height: auto;
}

:deep(.selection-card .el-card__body) {
  padding: 8px !important;
}

:deep(.el-row) {
  margin-bottom: 8px !important;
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

.selected-list {
  min-height: 50px;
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

:deep(.el-table .el-input-number) {
  width: 100% !important;
}

:deep(.el-table .el-input-number__decrease),
:deep(.el-table .el-input-number__increase) {
  display: none;
}

:deep(.el-table .el-input-number__inner) {
  width: 100% !important;
}

:deep(.el-table .el-input__wrapper) {
  width: 100% !important;
  padding: 0 4px !important;
}

:deep(.el-table .el-input__inner) {
  width: 100% !important;
  padding-right: 0 !important;
  text-align: left !important;
  height: 25px !important;
  line-height: 25px !important;
}

.person-count-table :deep(.el-input__inner) {
  text-align: center !important;
}

.item-name,
.performance-name {
  font-size: 13px;
  color: var(--el-text-color-primary);
}

.main-row {
  display: flex;
  align-items: stretch;
  height: 100%;
}

.main-row > .el-col {
  display: flex;
  flex-direction: column;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 12px;
  overflow: visible;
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
  overflow: visible;
}

.left-column .selection-card :deep(.el-card__body),
.left-column .performance-card :deep(.el-card__body) {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 12px;
  overflow: visible;
}

.left-column .selected-list {
  flex: 1;
  overflow: auto;
}

.left-column .performance-content {
  flex: 1;
  overflow: visible;
  min-height: 0;
}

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

.text-gray {
  color: var(--el-text-color-secondary);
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

.input-suffix {
  font-size: 12px;
  color: var(--el-text-color-secondary);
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

.action-buttons-compact .btn-cancel {
  --el-button-hover-text-color: var(--el-color-danger);
  --el-button-hover-border-color: var(--el-color-danger-light-7);
  --el-button-hover-bg-color: var(--el-color-danger-light-9);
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

/* 计算器 */
.calculator {
  padding: 16px;
}

.calc-display {
  background: #f5f7fa;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  padding: 12px;
  font-size: 24px;
  font-weight: 600;
  text-align: right;
  margin-bottom: 16px;
  min-height: 48px;
  word-break: break-all;
}

.calc-buttons {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  grid-template-rows: repeat(5, 48px);
  gap: 8px;
}

.calc-btn {
  width: 100%;
  height: 100%;
  font-size: 18px;
  font-weight: 600;
  padding: 0;
  margin: 0;
}

.calc-clear {
  grid-column: span 2;
  background: #f56c6c;
  color: white;
}

.calc-clear:hover {
  background: #f78989;
}

.calc-op {
  background: #e6a23c;
  color: white;
}

.calc-op:hover {
  background: #ebb563;
}

.calc-eq {
  background: #67c23a;
  color: white;
  grid-row: span 2;
  height: 100%;
  min-height: 104px;
}

.calc-eq:hover {
  background: #85ce61;
}

.calc-zero {
  grid-column: span 2;
}

/* 选择器卡片 */
.selector-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.selector-card {
  padding: 12px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  background: var(--el-bg-color);
  cursor: pointer;
  transition: all 0.2s ease;
}

.selector-card:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.selector-card.is-selected {
  border-color: var(--el-color-primary);
  background-color: var(--el-color-primary-light-9);
}

.selector-card-header {
  display: flex;
  align-items: center;
  margin-bottom: 8px;
}

.selector-checkbox {
  width: 16px;
  height: 16px;
  margin-right: 8px;
  cursor: pointer;
}

.selector-card-title {
  font-size: 14px;
  font-weight: 500;
  color: var(--el-text-color-primary);
}

.selector-card-info {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin-left: 24px;
}

.selector-card-info-item {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.selector-empty {
  text-align: center;
  color: var(--el-text-color-secondary);
  font-size: 14px;
  padding: 32px 0;
}

/* 员工列表 */
.employee-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.position-group {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.employee-dialog :deep(.el-dialog__body) {
  max-height: calc(90vh - 200px);
  overflow: hidden;
  padding: 20px;
}

.employee-dialog .employee-list {
  max-height: calc(90vh - 280px);
  overflow-y: auto;
  padding-right: 8px;
}

.position-title {
  padding: 10px 12px;
  background: var(--el-fill-color-light);
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  border-bottom: 1px solid var(--el-border-color-lighter);
  position: sticky;
  top: 0;
  z-index: 1;
}

.position-employees {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 8px;
  padding: 10px;
}

.employee-card {
  display: flex;
  align-items: center;
  padding: 6px 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  background: var(--el-bg-color);
  cursor: pointer;
  transition: all 0.2s;
  min-height: 44px;
}

.employee-card:hover {
  border-color: var(--el-color-primary);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.employee-card.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.employee-avatar {
  margin-right: 8px;
  flex-shrink: 0;
}

.employee-info {
  flex: 1;
  min-width: 0;
}

.employee-name {
  font-size: 14px;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.employee-dept {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
}

.employee-check {
  color: var(--el-color-primary);
  font-size: 16px;
  margin-left: 4px;
  flex-shrink: 0;
}

/* ===== 错误态输入框 ===== */
.error-input :deep(.el-input__wrapper) {
  box-shadow: 0 0 0 1px var(--el-color-danger) inset !important;
}

/* ===== 弹窗头部 ===== */
.dialog-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
}

/* ===== 业绩分配比例输入 ===== */
.ratio-input {
  display: flex;
  align-items: center;
  gap: 4px;
}

.ratio-input :deep(.el-input-number) {
  width: 80px;
}

/* ===== 文本颜色 ===== */
.text-gray {
  color: var(--el-text-color-secondary);
}

/* ===== 金额值颜色 ===== */
.amount-value.primary {
  color: var(--el-color-primary);
}

.amount-value.warning {
  color: var(--el-color-warning);
}

.amount-value.danger {
  color: var(--el-color-danger);
}

/* ===== 已选项目/产品卡片列表 ===== */
.selected-item-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.selected-item-card {
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  padding: 10px 12px;
  background: var(--el-bg-color);
  transition: all 0.2s ease;
}

.selected-item-card:hover {
  border-color: var(--el-color-primary-light-5);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.selected-item-card.is-project {
  border-left: 3px solid var(--el-color-primary);
}

.selected-item-card:not(.is-project) {
  border-left: 3px solid var(--el-color-success);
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
  gap: 8px;
  flex-wrap: wrap;
  min-width: 0;
}

.item-type-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 6px;
  flex-shrink: 0;
}

.item-name-text {
  font-weight: 600;
  font-size: 14px;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 260px;
}

.selected-item-fields {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 16px;
  padding: 8px 0;
  border-top: 1px dashed var(--el-border-color-lighter);
  border-bottom: 1px dashed var(--el-border-color-lighter);
  margin-bottom: 8px;
}

.selected-item-fields .field-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

.selected-item-fields .field-label {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  white-space: nowrap;
}

.selected-item-fields .field-input {
  width: 90px !important;
}

.selected-item-fields .field-input.quantity-input {
  width: 100px !important;
}

.selected-item-fields .field-item.field-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}

.selected-item-fields .field-item.field-actions .el-button {
  padding: 0;
}

.selected-item-card :deep(.el-input-number .el-input__inner) {
  font-size: 14px;
}

/* ===== 响应式 ===== */
@media (max-width: 1400px) {
  .amount-section {
    grid-template-columns: 1fr;
  }
}
</style>

