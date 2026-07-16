import type { CardDefinitionRow } from '../types';

import BaseService from '#/api/core/base';

const baseUrl = '/member/card-definition';

export const CardDefinitionService = {
  ...BaseService<CardDefinitionRow>({ baseUrl }),
};
