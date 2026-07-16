import type { CustomerCardRow } from '../types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/member/customer-card';

export const CustomerCardService = {
  ...BaseService<CustomerCardRow>({ baseUrl }),

  recharge(id: string, data: Record<string, any>) {
    return requestClient.post(`${baseUrl}/${id}/recharge`, data);
  },

  freeze(id: string, data: Record<string, any>) {
    return requestClient.put(`${baseUrl}/${id}/freeze`, data);
  },

  unfreeze(id: string) {
    return requestClient.put(`${baseUrl}/${id}/unfreeze`);
  },

  refundCalc(id: string, data?: Record<string, any>) {
    return requestClient.post(`${baseUrl}/${id}/refund-calc`, data);
  },

  refund(id: string, data: Record<string, any>) {
    return requestClient.post(`${baseUrl}/${id}/refund`, data);
  },
};
