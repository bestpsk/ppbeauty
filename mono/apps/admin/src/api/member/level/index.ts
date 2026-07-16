import type { MemberLevelRow } from './types';

import BaseService from '#/api/core/base';
import { requestClient } from '#/api/request';

const baseUrl = '/member/level';

export const MemberLevelService = {
  ...BaseService<MemberLevelRow>({ baseUrl }),

  getOptions(args?: Record<string, any>): Promise<any> {
    const params = { ...args, format: 'select' };
    return requestClient.get(baseUrl, { params });
  },
};
