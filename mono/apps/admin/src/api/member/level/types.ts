export interface MemberLevelBenefitRow {
  id?: string;
  level_id?: string;
  tenant_id?: string;
  benefit_type: string;
  benefit_value?: string;
  exclude_service_ids?: string;
  created_at?: number;
}

export interface MemberLevelRow {
  id: string;
  tenant_id?: string;
  level_name: string;
  upgrade_type: number;
  upgrade_value: number;
  discount_rate: number;
  is_auto_upgrade: number;
  is_auto_downgrade: number;
  sort: number;
  enabled: number;
  created_by?: string;
  updated_by?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
  name?: string;
  remark?: string;
  benefits?: MemberLevelBenefitRow[];
}

export interface MemberLevelOptions {
  label: string;
  value: string | number;
}
