import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';

import { CardTransLogService } from '#/api/member/card/card-trans-log';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: CardTransLogService.list,
      view: CardTransLogService.get,
    },

    hasAdd: false,
    hasRemove: false,
    hasBatchRemove: false,
    hasEdit: false,
    hasView: true,
    permissions: {
      view: 'member:card-trans-log:read',
    },
    columns: [
      {
        field: 'change_type',
        title: '交易类型',
        minWidth: 120,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CARD_CHANGE_TYPE },
        },
      },
      {
        field: 'amount',
        title: '金额变动',
        minWidth: 100,
      },
      {
        field: 'bonus_amount',
        title: '赠金变动',
        minWidth: 100,
      },
      {
        field: 'times_change',
        title: '次数变动',
        minWidth: 90,
      },
      {
        field: 'before_balance',
        title: '变动前余额',
        minWidth: 100,
      },
      {
        field: 'after_balance',
        title: '变动后余额',
        minWidth: 100,
      },
      {
        field: 'remark',
        title: '备注',
        minWidth: 180,
      },
      {
        field: 'created_date',
        title: '交易时间',
        minWidth: 160,
      },
    ],

    searchForm: {
      enabled: true,
      collapsed: true,
      collapsedRows: 2,
      schema: [
        {
          component: 'Input',
          fieldName: 'card_id',
          label: '卡ID',
          componentProps: { clearable: true, placeholder: '请输入持卡ID' },
        },
        {
          component: 'ApiDict',
          fieldName: 'change_type',
          label: '交易类型',
          componentProps: {
            code: DictEnum.BIZ_CARD_CHANGE_TYPE,
            clearable: true,
            placeholder: '请选择交易类型',
          },
        },
      ],
    },

    formDialog: {
      enabled: false,
    },
  };
};
