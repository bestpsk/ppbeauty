import type { CrudSchema } from '#/components/crud/components/types';

import { TenantService } from '#/api/tenant/account';
import { StoreService } from '#/api/tenant/store';
import { DictEnum } from '#/enums';
import { $t } from '#/locales';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: StoreService.list,
      add: StoreService.create,
      edit: StoreService.update,
      remove: StoreService.delete,
      batchRemove: StoreService.remove,
      view: StoreService.get,
    },

    hasAdd: true,
    hasEdit: true,
    hasView: true,
    hasRemove: true,
    permissions: {
      add: 'platform:tenant:store:create',
      edit: 'platform:tenant:store:update',
      remove: 'platform:tenant:store:delete',
      view: 'platform:tenant:store:view',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'code',
        title: $t('tenant.store.table.columns.code'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'name',
        title: $t('tenant.store.table.columns.name'),
        minWidth: 180,
        align: 'left',
      },
      {
        field: 'tenant_id',
        title: $t('tenant.store.table.columns.tenant_id'),
        minWidth: 140,
        align: 'left',
        cellRender: {
          name: 'CellLink',
          attrs: {
            onClick: ({ row }: any) => {
              if (row.tenant?.name) {
                // 可扩展：点击跳转租户详情
              }
            },
          },
        },
        vxeColumn: {
          formatter: ({ row }: any) => row.tenant?.name || row.tenant_id || '-',
        },
      },
      {
        field: 'store_type',
        title: $t('tenant.store.table.columns.store_type'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_STORE_TYPE },
        },
      },
      {
        field: 'contact_person',
        title: $t('tenant.store.table.columns.contact_person'),
        minWidth: 100,
      },
      {
        field: 'contact_phone',
        title: $t('tenant.store.table.columns.contact_phone'),
        minWidth: 130,
      },
      {
        field: 'address',
        title: $t('tenant.store.table.columns.address'),
        minWidth: 200,
        align: 'left',
        vxeColumn: {
          formatter: ({ row }: any) => {
            const parts = [
              row.province,
              row.city,
              row.district,
              row.address,
            ].filter((v: any) => v !== null && v !== undefined && v !== '');
            return parts.length > 0 ? parts.join('') : '-';
          },
        },
      },
      {
        field: 'business_hours_start',
        title: $t('tenant.store.table.columns.business_hours'),
        minWidth: 140,
        vxeColumn: {
          formatter: ({ row }: any) => {
            const start = row.business_hours_start || '';
            const end = row.business_hours_end || '';
            if (!start && !end) return '-';
            return `${start} ~ ${end}`;
          },
        },
      },
      {
        field: 'business_status',
        title: $t('tenant.store.table.columns.business_status'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_STORE_BUSINESS_STATUS },
        },
      },
      {
        field: 'start_time',
        title: $t('tenant.store.table.columns.start_time'),
        minWidth: 160,
        vxeColumn: {
          formatter: ({ row }: any) => {
            if (!row.start_time) return '-';
            const d = new Date(row.start_time * 1000);
            return d.toLocaleString('zh-CN', { hour12: false });
          },
        },
      },
      {
        field: 'expire_time',
        title: $t('tenant.store.table.columns.expire_time'),
        minWidth: 160,
        vxeColumn: {
          formatter: ({ row }: any) => {
            if (!row.expire_time) return '-';
            const d = new Date(row.expire_time * 1000);
            return d.toLocaleString('zh-CN', { hour12: false });
          },
        },
      },
      {
        field: 'enabled',
        title: $t('tenant.store.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'sort',
        title: $t('tenant.store.table.columns.sort'),
        minWidth: 80,
      },
    ],

    searchForm: {
      enabled: true,
      collapsed: true,
      collapsedRows: 2,
      schema: [
        {
          component: 'Input',
          fieldName: 'code',
          label: $t('tenant.store.table.search.code'),
          componentProps: {
            clearable: true,
            placeholder: $t('tenant.store.table.search.placeholder.code'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_name',
          label: $t('tenant.store.table.search.name'),
          componentProps: {
            clearable: true,
            placeholder: $t('tenant.store.table.search.placeholder.name'),
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_tenant_id',
          label: $t('tenant.store.table.search.tenant_id'),
          componentProps: {
            api: async () => {
              const res = await TenantService.list({ format: 'select' });
              return res || [];
            },
            clearable: true,
            filterable: true,
            placeholder: $t('tenant.store.table.search.placeholder.tenant_id'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_store_type',
          label: $t('tenant.store.table.search.store_type'),
          componentProps: {
            code: DictEnum.BIZ_STORE_TYPE,
            clearable: true,
            placeholder: $t('tenant.store.table.search.placeholder.store_type'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_business_status',
          label: $t('tenant.store.table.search.business_status'),
          componentProps: {
            code: DictEnum.BIZ_STORE_BUSINESS_STATUS,
            clearable: true,
            placeholder:
              $t('tenant.store.table.search.placeholder.business_status'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('tenant.store.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            clearable: true,
            placeholder: $t('tenant.store.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('tenant.store.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('tenant.store.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('tenant.store.form.tenant_id'),
          fieldName: 'tenant_id',
          component: 'ApiSelect',
          rules: 'selectRequired',
          componentProps: {
            api: async () => {
              const res = await TenantService.list({ format: 'select' });
              return res || [];
            },
            filterable: true,
            clearable: true,
            placeholder: $t('tenant.store.form.placeholder.tenant_id'),
          },
          dependencies: {
            triggerFields: ['id'],
            disabled: (values: any) => !!values.id,
          },
        },
        {
          label: $t('tenant.store.form.code'),
          fieldName: 'code',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.code'),
          },
        },
        {
          label: $t('tenant.store.form.name'),
          fieldName: 'name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.name'),
          },
        },
        {
          label: $t('tenant.store.form.store_type'),
          fieldName: 'store_type',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_STORE_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('tenant.store.form.contact_person'),
          fieldName: 'contact_person',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.contact_person'),
          },
        },
        {
          label: $t('tenant.store.form.contact_phone'),
          fieldName: 'contact_phone',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.contact_phone'),
          },
        },
        {
          label: $t('tenant.store.form.province'),
          fieldName: 'province',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.province'),
          },
        },
        {
          label: $t('tenant.store.form.city'),
          fieldName: 'city',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.city'),
          },
        },
        {
          label: $t('tenant.store.form.district'),
          fieldName: 'district',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.district'),
          },
        },
        {
          label: $t('tenant.store.form.address'),
          fieldName: 'address',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.address'),
          },
        },
        {
          label: $t('tenant.store.form.business_hours_start'),
          fieldName: 'business_hours_start',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.business_hours_start'),
          },
        },
        {
          label: $t('tenant.store.form.business_hours_end'),
          fieldName: 'business_hours_end',
          component: 'Input',
          componentProps: {
            placeholder: $t('tenant.store.form.placeholder.business_hours_end'),
          },
        },
        {
          label: $t('tenant.store.form.business_status'),
          fieldName: 'business_status',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_STORE_BUSINESS_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('tenant.store.form.start_time'),
          fieldName: 'start_time',
          component: 'DatePicker',
          componentProps: {
            type: 'datetime',
            valueFormat: 'X',
            placeholder: $t('tenant.store.form.placeholder.start_time'),
          },
        },
        {
          label: $t('tenant.store.form.expire_time'),
          fieldName: 'expire_time',
          component: 'DatePicker',
          componentProps: {
            type: 'datetime',
            valueFormat: 'X',
            placeholder: $t('tenant.store.form.placeholder.expire_time'),
          },
        },
        {
          label: $t('tenant.store.form.enabled'),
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
          label: $t('tenant.store.form.multi_dept_cashier'),
          fieldName: 'multi_dept_cashier',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('tenant.store.form.cross_store_member'),
          fieldName: 'cross_store_member',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('tenant.store.form.payment_config_cash'),
          fieldName: 'payment_config.cash',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('tenant.store.form.payment_config_wechat'),
          fieldName: 'payment_config.wechat',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('tenant.store.form.payment_config_alipay'),
          fieldName: 'payment_config.alipay',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('tenant.store.form.payment_config_bank'),
          fieldName: 'payment_config.bank',
          component: 'Switch',
          defaultValue: 0,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('tenant.store.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('tenant.store.form.image'),
          fieldName: 'image',
          component: 'Input',
          componentProps: {
            placeholder: '请输入图片地址',
          },
        },
        {
          label: $t('tenant.store.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('tenant.store.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
