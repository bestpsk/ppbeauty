export interface StorePaymentConfig {
  cash: number;
  wechat: number;
  alipay: number;
  bank: number;
  [key: string]: number;
}

export interface StoreRow {
  id: string;
  tenant_id: string;
  start_time?: number;
  expire_time?: number;
  code: string;
  name: string;
  store_type: number;
  contact_person?: string;
  contact_phone?: string;
  province?: string;
  city?: string;
  district?: string;
  address?: string;
  longitude?: number | null;
  latitude?: number | null;
  business_hours_start?: string;
  business_hours_end?: string;
  business_status: number;
  multi_dept_cashier: number;
  cross_store_member: number;
  payment_config?: StorePaymentConfig | null;
  print_template_id?: string | null;
  image?: string;
  sort: number;
  enabled: number;
  remark?: string;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  tenant?: { id: string; name: string; code: string };
}

export interface StoreOptions {
  label: string;
  value: string | number;
}

export interface StoreQuota {
  max_stores: number;
  used_stores: number;
  remaining: number;
}
