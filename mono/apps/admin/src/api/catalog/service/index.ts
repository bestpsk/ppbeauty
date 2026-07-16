import type { ServiceOptions, ServiceRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/catalog/service';

export const ServiceService = {
  ...BaseService<ServiceRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<ServiceOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
