import type { StoreOptions, StoreRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/system/store';

export const StoreService = {
  ...BaseService<StoreRow>({ baseUrl, forbiddenMethods: ['create', 'remove'] }),

  getOptions(args?: Record<string, any>): Promise<StoreOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },

  getAccessible(): Promise<StoreOptions[]> {
    return requestClient.get(`${baseUrl}/accessible`);
  },

  getDepts(storeId: string): Promise<any[]> {
    return requestClient.get(`${baseUrl}/${storeId}/depts`);
  },

  assignDepts(storeId: string, deptIds: string[]): Promise<void> {
    return requestClient.put(`${baseUrl}/${storeId}/depts`, {
      dept_ids: deptIds,
    });
  },
};
