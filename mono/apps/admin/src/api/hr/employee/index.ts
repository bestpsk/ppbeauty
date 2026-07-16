import type { EmployeeOptions, EmployeeRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/hr/employee';

export const EmployeeService = {
  ...BaseService<EmployeeRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<EmployeeOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },

  enableLogin(id: string, data: { user_name?: string; password?: string }): Promise<void> {
    return requestClient.post(`${baseUrl}/${id}/enable-login`, data);
  },
};
