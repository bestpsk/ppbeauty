/** 卡种定义行 */
export interface CardDefinitionRow {
  id: string;
  tenant_id?: string;
  card_type: number;
  card_name: string;
  card_code?: string;
  card_icon?: string;
  sale_price: number;
  original_price?: number;
  valid_days: number;
  expire_type?: number;
  expire_months?: number;
  expire_date?: string;
  // 充值卡
  discount_rate: number;
  min_recharge_limit?: number;
  bonus_rule?: Record<string, any>;
  // 套餐卡
  auto_activate: number;
  allow_transfer: number;
  is_modifiable?: number;
  is_limit_once?: number;
  is_expire_invalid?: number;
  is_prohibit_discount_modify?: number;
  is_add_new_item_forbidden?: number;
  is_gift_forbidden?: number;
  // 时效卡
  use_rule_type?: number;
  max_use_count?: number;
  use_interval?: number;
  project_bind_type?: number;
  // 跨部门/跨门店权限
  sale_department_ids?: string[];
  consume_department_ids?: string[];
  sale_store_ids?: string[];
  consume_store_ids?: string[];
  description?: string;
  sort: number;
  enabled: number;
  online_time?: number;
  offline_time?: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  remark?: string;
  items?: CardDefinitionItem[];
  binds?: CardDefBind[];
}

/** 卡种内容项 */
export interface CardDefinitionItem {
  id?: string;
  def_id?: string;
  item_type: number;
  service_id?: string;
  product_id?: string;
  times: number;
  qty: number;
  settle_price: number;
  unit_price?: number;
  balance_amount: number;
  consume?: number;
  manual_salary?: number;
  dept_id?: string;
  limit_times: number;
  sort: number;
  service_name?: string;
  product_name?: string;
}

/** 时效卡项目绑定 */
export interface CardDefBind {
  id?: string;
  def_id?: string;
  bind_type: number;
  service_id?: string;
  product_id?: string;
  sort: number;
  service_name?: string;
  product_name?: string;
}

/** 顾客持卡行 */
export interface CustomerCardRow {
  id: string;
  tenant_id?: string;
  cust_id?: string;
  def_id: string;
  card_no: string;
  parent_card_id?: string;
  card_type: number;
  balance: number;
  bonus_balance: number;
  freeze_amount: number;
  status: number;
  open_time?: number;
  expire_time?: number;
  last_used_time?: number;
  sales_emp_id?: string;
  store_id?: string;
  source_type: number;
  closed_reason?: string;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  remark?: string;
  def_name?: string;
  status_text?: string;
  definition?: CardDefinitionRow;
  serviceItems?: CardServiceItemRow[];
  productItems?: CardProductItemRow[];
  deptAccessList?: CardDeptAccessRow[];
  childCards?: CustomerCardRow[];
}

/** 顾客卡服务次数 */
export interface CardServiceItemRow {
  id: string;
  card_id: string;
  service_id: string;
  total_times: number;
  remain_times: number;
  settle_price: number;
  service_name?: string;
  service_standard_price?: number;
}

/** 顾客卡产品额度 */
export interface CardProductItemRow {
  id: string;
  card_id: string;
  product_id: string;
  total_qty: number;
  remain_qty: number;
  settle_price: number;
  claimed: number;
  product_name?: string;
  product_sale_price?: number;
}

/** 时效卡部门权限 */
export interface CardDeptAccessRow {
  id: string;
  card_id: string;
  dept_id: string;
  limit_times: number;
  used_times: number;
}

/** 卡项交易流水 */
export interface CardTransLogRow {
  id: string;
  card_id: string;
  change_type: string;
  amount: number;
  bonus_amount: number;
  times_change: number;
  service_id?: string;
  product_id?: string;
  dept_id?: string;
  related_id?: string;
  related_type?: string;
  operator_id?: string;
  before_balance: number;
  after_balance: number;
  before_bonus: number;
  after_bonus: number;
  created_at?: string | number;
  created_date?: string;
  remark?: string;
}

/** 退卡核算结果 */
export interface RefundCalcResult {
  card_id: string;
  card_type: number;
  card_name: string;
  refund_amount: number;
  details: Record<string, any>;
}
