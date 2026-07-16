import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';

import { CustomerCardService } from '#/api/member/card/customer-card';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: CustomerCardService.list,
      add: CustomerCardService.create,
      edit: CustomerCardService.update,
      view: CustomerCardService.get,
    },

    hasAdd: true,
    hasRemove: false,
    hasBatchRemove: false,
    hasEdit: false,
    hasView: true,
    permissions: {
      add: 'member:customer-card:create',
      view: 'member:customer-card:read',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'card_no',
        title: '卡号',
        minWidth: 160,
        align: 'left',
      },
      {
        field: 'def_name',
        title: '卡种名称',
        minWidth: 150,
      },
      {
        field: 'card_type',
        title: '卡类型',
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CARD_TYPE },
        },
      },
      {
        field: 'status',
        title: '状态',
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CARD_STATUS },
        },
      },
      {
        field: 'balance',
        title: '本金余额',
        minWidth: 100,
      },
      {
        field: 'bonus_balance',
        title: '赠金余额',
        minWidth: 100,
      },
      {
        field: 'expire_date',
        title: '到期时间',
        minWidth: 160,
      },
      {
        field: 'open_date',
        title: '开卡时间',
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
          fieldName: 'card_no',
          label: '卡号',
          componentProps: { clearable: true, placeholder: '请输入卡号' },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_card_type',
          label: '卡类型',
          componentProps: {
            code: DictEnum.BIZ_CARD_TYPE,
            clearable: true,
            placeholder: '请选择卡类型',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_status',
          label: '状态',
          componentProps: {
            code: DictEnum.BIZ_CARD_STATUS,
            clearable: true,
            placeholder: '请选择状态',
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: '开卡',
      width: 'w-[50%]',
      wrapperClass: 'grid-cols-1',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: '顾客',
          fieldName: 'cust_id',
          component: 'Input',
          rules: 'required',
          componentProps: {
            clearable: true,
            placeholder: '请输入顾客ID',
          },
        },
        {
          label: '卡种',
          fieldName: 'def_id',
          component: 'ApiSelect',
          rules: 'required',
          componentProps: {
            api: '/member/card-definition',
            requestMethod: 'get',
            params: { format: 'select', enabled: 1 },
            clearable: true,
            placeholder: '请选择卡种',
          },
        },
        {
          label: '卡号',
          fieldName: 'card_no',
          component: 'Input',
          componentProps: { placeholder: '留空则自动生成' },
        },
        {
          label: '开卡门店',
          fieldName: 'store_id',
          component: 'ApiSelect',
          componentProps: {
            api: '/system/store',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: '请选择门店',
          },
        },
        {
          label: '备注',
          fieldName: 'remark',
          component: 'Input',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: '请输入备注',
          },
        },
      ],
    },
  };
};
