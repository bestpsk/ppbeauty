import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

/**
 * 开单方案品项明细
 */
export interface CustomerSalesPlanItemRow {
  id?: string;
  tenant_id?: string;
  sales_plan_id?: string;
  /** 品项类型：project(项目) / product(产品) / card(卡) */
  item_type: string;
  item_name: string;
  unit_price: number | string;
  quantity: number;
  subtotal: number | string;
  remark?: string;
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
}

/**
 * 开单方案
 */
export interface CustomerSalesPlanRow {
  id?: string;
  tenant_id?: string;
  customer_id: string;
  plan_name: string;
  /** 方案类型：package(套餐) / single(单品) / combo(组合) */
  plan_type?: string;
  plan_goal?: string;
  total_amount?: number | string;
  discount_amount?: number | string;
  actual_amount?: number | string;
  customer_feedback?: string;
  /** 是否成交：0否 1是 */
  is_deal?: 0 | 1;
  /** 状态：0待跟进 1已成交 2未成交 3已取消 */
  status?: 0 | 1 | 2 | 3;
  sales_id?: string;
  sales_name?: string;
  remark?: string;
  /** 品项明细列表（详情接口返回） */
  items?: CustomerSalesPlanItemRow[];
  created_at?: string | number;
  updated_at?: string | number;
  created_date?: string;
  updated_date?: string;
}

const baseUrl = '/member/customer-sales-plan';

export const CustomerSalesPlanService = {
  ...BaseService<CustomerSalesPlanRow>({ baseUrl }),

  /**
   * 通过 ID 获取详情（含品项明细 items）
   * 与基础 get(id) 不同，本方法确保后端返回 items 关联
   */
  getDetailWithItems(id: string): Promise<CustomerSalesPlanRow> {
    return requestClient.get(`${baseUrl}/${id}`);
  },
};
