export interface ProductRow {
  id: string;
  code: string;
  name: string;
  category_id: number;
  spec?: string;
  unit?: string;
  barcode?: string;
  cost_price: number;
  sale_price: number;
  stock: number;
  stock_warning_threshold: number;
  is_retailable: number;
  commission_rate?: number;
  supplier_id?: string;
  image?: string;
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

export interface ProductOptions {
  label: string;
  value: string | number;
}
