export interface SupplierRow {
  id: string;
  code: string;
  name: string;
  supplier_type: number;
  contact_person?: string;
  contact_phone?: string;
  bank_name?: string;
  bank_account?: string;
  settlement_cycle?: number;
  supply_categories?: string;
  cooperation_status: number;
  remark?: string;
  sort: number;
  enabled: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
}

export interface SupplierOptions {
  label: string;
  value: string | number;
}
