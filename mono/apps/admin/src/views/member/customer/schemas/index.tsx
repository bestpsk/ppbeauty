import type { CrudSchema } from '#/components/crud/components/types';

import { CustomerService } from '#/api/member/customer';
import { DictEnum } from '#/enums';

interface CustomerSchemaOptions {
  onViewDetail?: (row: any) => void;
}

export const useCrudSchema = (options: CustomerSchemaOptions = {}): CrudSchema => {
  return {
    crudApi: {
      list: CustomerService.list,
      add: CustomerService.create,
      edit: CustomerService.update,
      remove: CustomerService.delete,
      view: CustomerService.get,
    },

    permissions: {
      add: 'member:customer:create',
      edit: 'member:customer:update',
      view: 'member:customer:read',
      remove: 'member:customer:delete',
    },

    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'customer_no',
        title: '顾客编号',
        minWidth: 140,
        align: 'left',
      },
      {
        field: 'phone',
        title: '手机号',
        minWidth: 130,
        align: 'left',
      },
      {
        field: 'real_name',
        title: '姓名',
        minWidth: 100,
      },
      {
        field: 'gender',
        title: '性别',
        minWidth: 80,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CUSTOMER_GENDER },
        },
      },
      {
        field: 'birthday',
        title: '生日',
        minWidth: 110,
      },
      {
        field: 'channel',
        title: '获客渠道',
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CUSTOMER_CHANNEL },
        },
      },
      {
        field: 'status',
        title: '状态',
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CUSTOMER_STATUS },
        },
      },
      {
        field: 'total_paid_amount',
        title: '累计实付',
        minWidth: 110,
        align: 'right',
        vxeColumn: {
          formatter: ({ row }: any) => {
            return row.total_paid_amount != null
              ? `¥${Number(row.total_paid_amount).toFixed(2)}`
              : '¥0.00';
          },
        },
      },
      {
        field: 'total_consume_times',
        title: '消费次数',
        minWidth: 90,
        align: 'right',
      },
      {
        field: 'last_visit_time',
        title: '最近到店',
        minWidth: 160,
        vxeColumn: {
          formatter: ({ row }: any) => {
            if (!row.last_visit_time) return '-';
            const d = new Date(row.last_visit_time * 1000);
            return d.toLocaleString('zh-CN', { hour12: false });
          },
        },
      },
      {
        field: 'created_at',
        title: '创建时间',
        minWidth: 160,
        vxeColumn: {
          formatter: ({ row }: any) => {
            if (!row.created_at) return '-';
            const d = new Date(row.created_at * 1000);
            return d.toLocaleString('zh-CN', { hour12: false });
          },
        },
      },
    ],

    searchForm: {
      enabled: true,
      collapsed: true,
      collapsedRows: 2,
      schema: [
        {
          component: 'Input',
          fieldName: 'LIKE_phone',
          label: '手机号',
          componentProps: {
            clearable: true,
            placeholder: '请输入手机号',
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_real_name',
          label: '姓名',
          componentProps: {
            clearable: true,
            placeholder: '请输入姓名',
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_customer_no',
          label: '顾客编号',
          componentProps: {
            clearable: true,
            placeholder: '请输入顾客编号',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_gender',
          label: '性别',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_GENDER,
            clearable: true,
            placeholder: '请选择性别',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_status',
          label: '状态',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_STATUS,
            clearable: true,
            placeholder: '请选择状态',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_channel',
          label: '获客渠道',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_CHANNEL,
            clearable: true,
            placeholder: '请选择渠道',
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_belong_store_id',
          label: '归属门店',
          componentProps: {
            api: '/system/store',
            requestMethod: 'get',
            params: { format: 'select', enabled: 1 },
            clearable: true,
            placeholder: '请选择门店',
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_belong_manager_id',
          label: '归属管理者',
          componentProps: {
            api: '/system/admin',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: '请选择管理者',
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_belong_server_id',
          label: '归属服务人',
          componentProps: {
            api: '/system/admin',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: '请选择服务人',
          },
        },
        {
          component: 'DatePicker',
          fieldName: 'BETWEEN_created_at',
          label: '创建时间',
          componentProps: {
            type: 'daterange',
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
            startPlaceholder: '开始日期',
            endPlaceholder: '结束日期',
          },
        },
      ],
    },

    tableActions: [
      {
        label: '详情',
        type: 'primary',
        link: true,
        onClick: (_e: any, record: any) => {
          options.onViewDetail?.(record);
        },
      },
    ],

    formDialog: {
      enabled: true,
      title: '会员管理',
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
          label: '顾客编号',
          fieldName: 'customer_no',
          component: 'Input',
          componentProps: {
            placeholder: '留空则自动生成',
          },
        },
        {
          label: '会员卡号',
          fieldName: 'member_card_no',
          component: 'Input',
          componentProps: {
            placeholder: '请输入会员卡号',
          },
        },
        {
          label: '手机号',
          fieldName: 'phone',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: '请输入手机号',
          },
        },
        {
          label: '姓名',
          fieldName: 'real_name',
          component: 'Input',
          componentProps: {
            placeholder: '请输入姓名',
          },
        },
        {
          label: '性别',
          fieldName: 'gender',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_GENDER,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '生日',
          fieldName: 'birthday',
          component: 'DatePicker',
          componentProps: {
            placeholder: '请选择生日',
            valueFormat: 'YYYY-MM-DD',
          },
        },
        {
          label: '生日类型',
          fieldName: 'birthday_type',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_BIRTHDAY_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '头像',
          fieldName: 'avatar',
          component: 'Input',
          componentProps: {
            placeholder: '请输入头像URL',
          },
        },
        {
          label: '归属门店',
          fieldName: 'belong_store_id',
          component: 'ApiSelect',
          rules: 'required',
          componentProps: {
            api: '/system/store',
            requestMethod: 'get',
            params: { format: 'select', enabled: 1 },
            placeholder: '请选择归属门店',
          },
        },
        {
          label: '归属管理者',
          fieldName: 'belong_manager_ids',
          component: 'ApiSelect',
          componentProps: {
            api: '/system/admin',
            requestMethod: 'get',
            params: { format: 'select' },
            multiple: true,
            collapseTags: true,
            collapseTagsTooltip: true,
            placeholder: '请选择归属管理者',
          },
        },
        {
          label: '归属服务人',
          fieldName: 'belong_server_ids',
          component: 'ApiSelect',
          componentProps: {
            api: '/system/admin',
            requestMethod: 'get',
            params: { format: 'select' },
            multiple: true,
            collapseTags: true,
            collapseTagsTooltip: true,
            placeholder: '请选择归属服务人',
          },
        },
        {
          label: '推荐人类型',
          fieldName: 'referrer_type',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_REFERRER_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '推荐人',
          fieldName: 'referrer_id',
          component: 'ApiSelect',
          dependencies: {
            triggerFields: ['referrer_type'],
            show: (values: any) => values.referrer_type !== 0,
            componentProps: (values: any) => {
              if (values.referrer_type === 1) {
                return {
                  api: '/member/customer',
                  requestMethod: 'get',
                  params: { format: 'select' },
                  placeholder: '请选择推荐顾客',
                };
              }
              if (values.referrer_type === 2) {
                return {
                  api: '/system/admin',
                  requestMethod: 'get',
                  params: { format: 'select' },
                  placeholder: '请选择推荐员工',
                };
              }
              return {};
            },
          },
        },
        {
          label: '获客渠道',
          fieldName: 'channel',
          component: 'ApiDict',
          defaultValue: 'natural',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_CHANNEL,
            placeholder: '请选择获客渠道',
          },
        },
        {
          label: '状态',
          fieldName: 'status',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '流失原因',
          fieldName: 'loss_reason',
          component: 'Input',
          dependencies: {
            triggerFields: ['status'],
            show: (values: any) => values.status === 2,
          },
          componentProps: {
            placeholder: '请输入流失原因',
          },
        },
        {
          label: '黑名单原因',
          fieldName: 'black_reason',
          component: 'Input',
          dependencies: {
            triggerFields: ['status'],
            show: (values: any) => values.status === 3,
          },
          componentProps: {
            placeholder: '请输入黑名单原因',
          },
        },
        {
          label: '累计实付',
          fieldName: 'total_paid_amount',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, step: 0.01, precision: 2 },
        },
        {
          label: '消费次数',
          fieldName: 'total_consume_times',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0 },
        },
        {
          label: '积分',
          fieldName: 'points',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0 },
        },
        {
          label: '肤质',
          fieldName: 'profile.skin_type',
          component: 'Input',
          componentProps: { placeholder: '如：干性/油性/混合性' },
        },
        {
          label: '发质',
          fieldName: 'profile.hair_type',
          component: 'Input',
          componentProps: { placeholder: '如：干性/油性' },
        },
        {
          label: '过敏史',
          fieldName: 'profile.allergy_history',
          component: 'Input',
          componentProps: { type: 'textarea', rows: 2, placeholder: '请输入过敏史' },
        },
        {
          label: '病史',
          fieldName: 'profile.medical_history',
          component: 'Input',
          componentProps: { type: 'textarea', rows: 2, placeholder: '请输入病史' },
        },
        {
          label: '美容史',
          fieldName: 'profile.cosmetology_history',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: { type: 'textarea', rows: 3, placeholder: '请输入美容史' },
        },
        {
          label: '护理偏好',
          fieldName: 'care_preference',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: { type: 'textarea', rows: 2, placeholder: '请输入护理偏好' },
        },
        {
          label: '六期管理',
          fieldName: 'six_period_management',
          component: 'ApiDict',
          componentProps: {
            code: DictEnum.BIZ_CUSTOMER_SIX_PERIOD,
            clearable: true,
            placeholder: '请选择六期',
          },
        },
        {
          label: '服务禁忌',
          fieldName: 'service_taboo',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: { type: 'textarea', rows: 2, placeholder: '请输入服务禁忌' },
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
