import type { CrudSchema } from '#/components/crud/components/types';

import { MemberLevelService } from '#/api/member/level';
import { DictEnum } from '#/enums';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: MemberLevelService.list,
      add: MemberLevelService.create,
      edit: MemberLevelService.update,
      remove: MemberLevelService.delete,
      view: MemberLevelService.get,
    },

    permissions: {
      add: 'member:level:create',
      edit: 'member:level:update',
      view: 'member:level:read',
      remove: 'member:level:delete',
    },

    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'level_name',
        title: '等级名称',
        minWidth: 140,
        align: 'left',
      },
      {
        field: 'upgrade_type',
        title: '升级规则',
        minWidth: 120,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_MEMBER_LEVEL_UPGRADE_TYPE },
        },
      },
      {
        field: 'upgrade_value',
        title: '升级阈值',
        minWidth: 110,
        align: 'right',
      },
      {
        field: 'discount_rate',
        title: '折扣率',
        minWidth: 100,
        align: 'right',
        vxeColumn: {
          formatter: ({ row }: any) => {
            return row.discount_rate != null
              ? Number(row.discount_rate).toFixed(2)
              : '-';
          },
        },
      },
      {
        field: 'is_auto_upgrade',
        title: '自动升级',
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_YES_NO },
        },
      },
      {
        field: 'is_auto_downgrade',
        title: '自动降级',
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_YES_NO },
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
          fieldName: 'LIKE_level_name',
          label: '等级名称',
          componentProps: {
            clearable: true,
            placeholder: '请输入等级名称',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_upgrade_type',
          label: '升级规则',
          componentProps: {
            code: DictEnum.BIZ_MEMBER_LEVEL_UPGRADE_TYPE,
            clearable: true,
            placeholder: '请选择升级规则',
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
      title: '会员等级',
      width: 'w-[60%]',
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
          label: '等级名称',
          fieldName: 'level_name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: '请输入等级名称',
          },
        },
        {
          label: '升级规则',
          fieldName: 'upgrade_type',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_MEMBER_LEVEL_UPGRADE_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '升级阈值',
          fieldName: 'upgrade_value',
          component: 'InputNumber',
          defaultValue: 0,
          rules: 'required',
          componentProps: { min: 0, step: 0.01, precision: 2 },
        },
        {
          label: '折扣率',
          fieldName: 'discount_rate',
          component: 'InputNumber',
          defaultValue: 1,
          componentProps: { min: 0, max: 1, step: 0.01, precision: 2 },
        },
        {
          label: '自动升级',
          fieldName: 'is_auto_upgrade',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '自动降级',
          fieldName: 'is_auto_downgrade',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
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
        {
          label: '备注',
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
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
