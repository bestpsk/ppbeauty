import type { CrudSchema } from '#/components/crud/components/types';

import { StoreService } from '#/api/system/store';
import { DictEnum } from '#/enums';
import { $t } from '#/locales';

interface StoreSchemaOptions {
  onAssign?: (row: any) => void;
}

export const useCrudSchema = (options: StoreSchemaOptions = {}): CrudSchema => {
  return {
    crudApi: {
      list: StoreService.list,
      edit: StoreService.update,
      remove: StoreService.delete,
      view: StoreService.get,
    },

    hasAdd: false,
    hasRemove: false,
    hasBatchRemove: false,
    hasEdit: true,
    hasView: true,
    permissions: {
      edit: 'system:store:update',
      view: 'system:store:read',
      assignDepts: 'system:store:assignDepts',
    },
    tableActions: [
      {
        label: $t('system.store.assign.title'),
        icon: 'ant-design:apartment-outlined',
        auth: 'system:store:assignDepts',
        type: 'primary',
        link: true,
        onClick: (_e: any, record: any) => {
          options.onAssign?.(record);
        },
      },
    ],
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'code',
        title: $t('system.store.table.columns.code'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'name',
        title: $t('system.store.table.columns.name'),
        minWidth: 180,
        align: 'left',
      },
      {
        field: 'store_type',
        title: $t('system.store.table.columns.store_type'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_STORE_TYPE },
        },
      },
      {
        field: 'contact_person',
        title: $t('system.store.table.columns.contact_person'),
        minWidth: 100,
      },
      {
        field: 'contact_phone',
        title: $t('system.store.table.columns.contact_phone'),
        minWidth: 130,
      },
      {
        field: 'address',
        title: $t('system.store.table.columns.address'),
        minWidth: 200,
        align: 'left',
        vxeColumn: {
          formatter: ({ row }: any) => {
            const parts = [row.province, row.city, row.district, row.address]
              .filter((v: any) => v !== null && v !== undefined && v !== '');
            return parts.length > 0 ? parts.join('') : '-';
          },
        },
      },
      {
        field: 'business_hours_start',
        title: $t('system.store.table.columns.business_hours'),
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
        title: $t('system.store.table.columns.business_status'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_STORE_BUSINESS_STATUS },
        },
      },
      {
        field: 'multi_dept_cashier',
        title: $t('system.store.table.columns.multi_dept_cashier'),
        minWidth: 110,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_YES_NO },
        },
      },
      {
        field: 'cross_store_member',
        title: $t('system.store.table.columns.cross_store_member'),
        minWidth: 110,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_YES_NO },
        },
      },
      {
        field: 'enabled',
        title: $t('system.store.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'start_time',
        title: $t('system.store.table.columns.start_time'),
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
        title: $t('system.store.table.columns.expire_time'),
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
        field: 'sort',
        title: $t('system.store.table.columns.sort'),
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
          label: $t('system.store.table.search.code'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.store.table.search.placeholder.code'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_name',
          label: $t('system.store.table.search.name'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.store.table.search.placeholder.name'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_store_type',
          label: $t('system.store.table.search.store_type'),
          componentProps: {
            code: DictEnum.BIZ_STORE_TYPE,
            clearable: true,
            placeholder: $t('system.store.table.search.placeholder.store_type'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_business_status',
          label: $t('system.store.table.search.business_status'),
          componentProps: {
            code: DictEnum.BIZ_STORE_BUSINESS_STATUS,
            clearable: true,
            placeholder:
              $t('system.store.table.search.placeholder.business_status'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.store.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            clearable: true,
            placeholder: $t('system.store.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.store.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.store.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('system.store.form.code'),
          fieldName: 'code',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.code'),
          },
        },
        {
          label: $t('system.store.form.name'),
          fieldName: 'name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.name'),
          },
        },
        {
          label: $t('system.store.form.store_type'),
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
          label: $t('system.store.form.contact_person'),
          fieldName: 'contact_person',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.contact_person'),
          },
        },
        {
          label: $t('system.store.form.contact_phone'),
          fieldName: 'contact_phone',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.contact_phone'),
          },
        },
        {
          label: $t('system.store.form.province'),
          fieldName: 'province',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.province'),
          },
        },
        {
          label: $t('system.store.form.city'),
          fieldName: 'city',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.city'),
          },
        },
        {
          label: $t('system.store.form.district'),
          fieldName: 'district',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.district'),
          },
        },
        {
          label: $t('system.store.form.address'),
          fieldName: 'address',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.address'),
          },
        },
        {
          label: $t('system.store.form.business_hours_start'),
          fieldName: 'business_hours_start',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.business_hours_start'),
          },
        },
        {
          label: $t('system.store.form.business_hours_end'),
          fieldName: 'business_hours_end',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.store.form.placeholder.business_hours_end'),
          },
        },
        {
          label: $t('system.store.form.business_status'),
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
          label: $t('system.store.form.enabled'),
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
          label: $t('system.store.form.multi_dept_cashier'),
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
          label: $t('system.store.form.cross_store_member'),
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
          label: $t('system.store.form.payment_config_cash'),
          fieldName: 'payment_config.cash',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('system.store.form.payment_config_wechat'),
          fieldName: 'payment_config.wechat',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('system.store.form.payment_config_alipay'),
          fieldName: 'payment_config.alipay',
          component: 'Switch',
          defaultValue: 1,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('system.store.form.payment_config_bank'),
          fieldName: 'payment_config.bank',
          component: 'Switch',
          defaultValue: 0,
          formItemClass: 'col-span-1',
        },
        {
          label: $t('system.store.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('system.store.form.image'),
          fieldName: 'image',
          component: 'Input',
          componentProps: {
            placeholder: '请输入图片地址',
          },
        },
        {
          label: $t('system.store.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.store.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
