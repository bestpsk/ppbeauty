import { requestClient } from '#/api/request';

/**
 * 顾客面部档案接口
 */
export interface CustomerFaceArchiveRow {
  id?: string;
  tenant_id?: string;
  customer_id: string;
  skin_type?: string;
  moisture_level?: string;
  oil_level?: string;
  elasticity?: string;
  sensitivity?: string;
  /** 面部问题（逗号分隔：acne,spots,wrinkles,blackheads,pores,dullness,slackness,sensitive,redness） */
  face_problems?: string;
  face_problems_desc?: string;
  /** 眼部问题（逗号分隔：dark_circle,eye_bag,fine_lines,crow_feet,milia,ptosis） */
  eye_problems?: string;
  eye_problems_desc?: string;
  lip_condition?: string;
  care_suggestion?: string;
  taboo?: string;
  /** 照片记录（JSON 数组） */
  photos?: string[] | any[];
  evaluator_name?: string;
  evaluated_at?: number;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
}

const baseUrl = '/member/customer-face-archive';

export const CustomerFaceArchiveService = {
  /**
   * 通过顾客 ID 获取面部档案
   */
  getByCustomer(customerId: string): Promise<CustomerFaceArchiveRow | null> {
    return requestClient.get(`${baseUrl}/${customerId}`);
  },

  /**
   * 保存或更新面部档案（无则创建，有则更新）
   */
  save(data: Partial<CustomerFaceArchiveRow>): Promise<any> {
    return requestClient.post(baseUrl, data);
  },
};
