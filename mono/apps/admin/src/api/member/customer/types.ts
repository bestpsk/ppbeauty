export interface CustomerRow {
  id: string;
  tenant_id?: string;
  customer_no: string;
  phone: string;
  real_name?: string;
  gender: number;
  birthday?: string;
  avatar?: string;
  belong_store_id?: string;
  belong_manager_ids?: string[];
  belong_server_ids?: string[];
  referrer_type: number;
  referrer_id?: string;
  channel: string;
  status: number;
  loss_reason?: string;
  black_reason?: string;
  last_visit_time?: number;
  total_paid_amount: number;
  total_consume_times: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  name?: string;
  remark?: string;
}

export interface CustomerOptions {
  label: string;
  value: string | number;
}
