export interface CashierOrderRow {
  id: string;
  tenant_id?: string;
  order_no: string;
  store_id?: string;
  customer_id?: string;
  customer_name?: string;
  customer_phone?: string;
  is_new_customer?: number;
  voucher_no?: string;
  consume_type?: string;
  total_amount: string | number;
  discount?: string | number;
  receivable_amount: string | number;
  paid_amount: string | number;
  debt_amount: string | number;
  payment_method?: string;
  payment_info?: any;
  department_id?: string;
  department_name?: string;
  status: number;
  audit_user_id?: string;
  audit_user_name?: string;
  audit_time?: number;
  order_date?: string;
  order_time?: number;
  creator_id?: string;
  creator_name?: string;
  remark?: string;
  original_order_id?: string;
  refund_record_id?: string;
  created_at?: number;
  updated_at?: number;
  created_date?: string;
  updated_date?: string;
}

export interface CashierOrderItemRow {
  id: string;
  order_id: string;
  item_type: string;
  card_type?: string;
  item_id?: string;
  item_name: string;
  item_code?: string;
  quantity: string | number;
  unit_price: string | number;
  total_price: string | number;
  account_price?: string | number;
  card_consumption?: string | number;
  debt_amount?: string | number;
  extra_data?: any;
  employee_ids?: string[];
  manager_ids?: string[];
  refund_status?: number;
  refund_amount?: string | number;
  refund_quantity?: string | number;
}

export interface CashierOrderPerformanceRow {
  id: string;
  order_id: string;
  order_item_id?: string;
  person_type: string;
  employee_id?: string;
  employee_name?: string;
  department_id?: string;
  department_name?: string;
  item_type?: string;
  item_id?: string;
  item_name?: string;
  ratio?: string | number;
  sales_performance?: string | number;
  commissionable_performance?: string | number;
  performance_wage?: string | number;
  consumption?: string | number;
  manual_wage?: string | number;
  project_count?: string | number;
}

export interface CashierPendingOrderRow {
  id: string;
  store_id?: string;
  customer_id?: string;
  customer_name?: string;
  cashier_data: any;
  creator_id?: string;
  creator_name?: string;
  service_id?: string;
  order_type?: string;
  created_at?: number;
  updated_at?: number;
}

export interface CashierPersonCountRow {
  id: string;
  store_id?: string;
  customer_id?: string;
  person_type: string;
  employee_id?: string;
  employee_name?: string;
  department_id?: string;
  department_name?: string;
  date: string;
  person_count: string | number;
  order_id?: string;
}

export type ServiceProgress =
  | '已预约'
  | '已签到'
  | '服务中'
  | '已完成'
  | '已取消'
  | '退单'
  | '挂单';

export interface CashierServiceRecordRow {
  id: string;
  tenant_id?: string;
  store_id?: string;
  department_id?: string;
  customer_id?: string;
  customer_name?: string;
  customer_phone?: string;
  appointment_time?: number;
  checkin_time?: number;
  service_start_time?: number;
  service_end_time?: number;
  room_id?: string;
  room_name?: string;
  beautician_ids?: string[];
  beautician_names?: string[];
  service_progress: ServiceProgress;
  order_id?: string;
  pending_id?: string;
  remark?: string;
  creator_id?: string;
  creator_name?: string;
  created_at?: number;
  updated_at?: number;
}
