import type {
  ServiceConsumableOptions,
  ServiceConsumableRow,
} from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/catalog/service-consumable';

export const ServiceConsumableService = {
  ...BaseService<ServiceConsumableRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<ServiceConsumableOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
