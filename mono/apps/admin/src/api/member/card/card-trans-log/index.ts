import type { CardTransLogRow } from '../types';

import BaseService from '#/api/core/base';

const baseUrl = '/member/card-trans-log';

export const CardTransLogService = {
  ...BaseService<CardTransLogRow>({
    baseUrl,
    forbiddenMethods: ['create', 'update', 'delete', 'remove', 'export', 'changStatus'],
  }),
};
