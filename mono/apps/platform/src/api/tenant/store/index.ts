import type { StoreOptions, StoreQuota, StoreRow } from './types';

import BaseService from '../../core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/tenant/store';

export const StoreService = {
  ...BaseService<StoreRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<StoreOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },

  getQuota(tenantId: string | number): Promise<StoreQuota> {
    return requestClient.get(`${baseUrl}/quota/${tenantId}`);
  },
};
