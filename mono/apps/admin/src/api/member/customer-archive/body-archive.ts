import { requestClient } from '#/api/request';

/**
 * 顾客体档案接口
 */
export interface CustomerBodyArchiveRow {
  id?: string;
  tenant_id?: string;
  customer_id: string;
  height?: number | string;
  weight?: number | string;
  body_shape?: string;
  health_status?: string;
  allergy_history?: string;
  medical_history?: string;
  medication?: string;
  /** 身体问题（逗号分隔：neck_pain,back_pain,joint,insomnia,fatigue,endocrine,digestion） */
  body_problems?: string;
  body_problems_desc?: string;
  neck_condition?: string;
  shoulder_condition?: string;
  back_condition?: string;
  waist_condition?: string;
  leg_condition?: string;
  therapy_history?: string;
  therapy_taboo?: string;
  care_suggestion?: string;
  evaluator_name?: string;
  evaluated_at?: number;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
}

const baseUrl = '/member/customer-body-archive';

export const CustomerBodyArchiveService = {
  /**
   * 通过顾客 ID 获取体档案
   */
  getByCustomer(customerId: string): Promise<CustomerBodyArchiveRow | null> {
    return requestClient.get(`${baseUrl}/${customerId}`);
  },

  /**
   * 保存或更新体档案（无则创建，有则更新）
   */
  save(data: Partial<CustomerBodyArchiveRow>): Promise<any> {
    return requestClient.post(baseUrl, data);
  },
};
