import type { SupplierOptions, SupplierRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/catalog/supplier';

export const SupplierService = {
  ...BaseService<SupplierRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<SupplierOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
