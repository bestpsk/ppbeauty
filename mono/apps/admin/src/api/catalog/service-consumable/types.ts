export interface ServiceConsumableRow {
  id: string;
  tenant_id?: string;
  service_id: string;
  product_id: string;
  dosage: number;
  is_required: number;
  sort: number;
  enabled: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  remark?: string;
  // 后端 $appends 访问器字段
  product_name?: string;
  product_unit?: string;
  product_stock?: number;
  product_cost_price?: number;
  product_sale_price?: number;
}

export interface ServiceConsumableOptions {
  label: string;
  value: string | number;
}
