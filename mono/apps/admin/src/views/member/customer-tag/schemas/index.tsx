import type { CrudSchema } from '#/components/crud/components/types';

import { CustomerTagService } from '#/api/member/customer-tag';
import { DictEnum } from '#/enums';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: CustomerTagService.list,
      add: CustomerTagService.create,
      edit: CustomerTagService.update,
      remove: CustomerTagService.delete,
      view: CustomerTagService.get,
    },

    permissions: {
      add: 'member:customer-tag:create',
      edit: 'member:customer-tag:update',
      view: 'member:customer-tag:read',
      remove: 'member:customer-tag:delete',
    },

    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'tag_name',
        title: '标签名称',
        minWidth: 140,
        align: 'left',
      },
      {
        field: 'tag_type',
        title: '标签类型',
        minWidth: 120,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CUSTOMER_TAG_TYPE },
        },
      },
      {
        field: 'color',
        title: '颜色',
        minWidth: 80,
        align: 'center',
        vxeColumn: {
          formatter: ({ row }: any) => {
            return row.color
              ? `<span style="display:inline-block;width:16px;height:16px;background:${row.color};border-radius:2px;vertical-align:middle;"></span>`
              : '-';
          },
        },
      },
      {
        field: 'sort',
        title: '排序',
        minWidth: 80,
        align: 'right',
      },
      {
        field: 'enabled',
        title: '状态',
        minWidth: 80,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'created_date',
        title: '创建时间',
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
          fieldName: 'LIKE_tag_name',
          label: '标签名称',
          componentProps: {
            clearable: true,
            placeholder: '请输入标签名称',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_tag_type',
          label: '标签类型',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_TAG_TYPE,
            clearable: true,
            placeholder: '请选择标签类型',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: '状态',
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: '请选择状态',
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: '顾客标签',
      width: 'w-[50%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: 'ID',
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: '标签名称',
          fieldName: 'tag_name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: '请输入标签名称',
          },
        },
        {
          label: '标签类型',
          fieldName: 'tag_type',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_TAG_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '颜色',
          fieldName: 'color',
          component: 'Input',
          componentProps: {
            placeholder: '请输入颜色值(如 #FF0000)',
          },
        },
        {
          label: '排序',
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0 },
        },
        {
          label: '状态',
          fieldName: 'enabled',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
      ],
    },
  };
};
