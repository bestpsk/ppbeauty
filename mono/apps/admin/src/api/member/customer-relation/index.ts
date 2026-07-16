import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/member/customer-relation';

export const CustomerRelationService = {
  ...BaseService({ baseUrl }),

  list(args?: Record<string, any>): Promise<any> {
    return requestClient.get(baseUrl, { params: args });
  },
};
