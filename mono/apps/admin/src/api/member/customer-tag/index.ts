import type { CustomerTagRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/member/customer-tag';

export const CustomerTagService = {
  ...BaseService<CustomerTagRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<any> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
