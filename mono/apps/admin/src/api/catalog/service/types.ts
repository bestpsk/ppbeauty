export interface ServiceRow {
  id: string;
  tenant_id?: string;
  code: string;
  name: string;
  category_id: number;
  dept_id: string;
  standard_price: number;
  duration: number;
  commission_type: number;
  commission_value: number;
  is_bookable: number;
  is_discountable: number;
  image?: string;
  description?: string;
  sort: number;
  enabled: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  remark?: string;
}

export interface ServiceOptions {
  label: string;
  value: string | number;
}
