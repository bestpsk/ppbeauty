export interface EmployeeProfile {
  id_card?: string;
  emergency_contact_name?: string;
  emergency_contact_phone?: string;
  home_address?: string;
  education_level?: string;
  bank_name?: string;
  bank_account?: string;
  contract_type?: number;
  contract_start_date?: string;
  contract_end_date?: string;
  social_security_no?: string;
  health_certificate_no?: string;
  health_certificate_expiry?: string;
  previous_employer?: string;
  previous_position?: string;
  entry_notes?: string;
  remark?: string;
}

export interface EmployeeRow {
  id: string;
  user_name?: string;
  real_name: string;
  nick_name?: string;
  mobile_phone?: string;
  email?: string;
  avatar?: string;
  sex: number;
  birthday?: string;
  employee_no?: string;
  store_id?: string;
  employment_status: number;
  hire_date?: string;
  leave_date?: string;
  is_bookable: number;
  enabled: number;
  is_locked: number;
  is_super: number;
  remark?: string;
  tel?: string;
  created_date?: string;
  updated_date?: string;
  // 关联数据
  store?: { id: string; name: string };
  depts?: Array<{ id: string; name: string }>;
  posts?: Array<{ id: string; name: string }>;
  profile?: EmployeeProfile;
  dept_id_list?: string[];
  post_id_list?: string[];
}

export interface EmployeeOptions {
  label: string;
  value: string;
}
