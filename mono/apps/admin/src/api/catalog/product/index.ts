import type { ProductOptions, ProductRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/catalog/product';

export const ProductService = {
  ...BaseService<ProductRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<ProductOptions[]> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
