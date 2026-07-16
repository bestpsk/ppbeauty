export interface CustomerTagRow {
  id: string;
  tenant_id?: string;
  tag_name: string;
  tag_type: number;
  color?: string;
  sort: number;
  enabled: number;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  name?: string;
}

export interface CustomerTagOptions {
  label: string;
  value: string | number;
}
