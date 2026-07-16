import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';
import { $t } from '#/locales';

import { SupplierService } from '#/api/catalog/supplier';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: SupplierService.list,
      add: SupplierService.create,
      edit: SupplierService.update,
      remove: SupplierService.delete,
      view: SupplierService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'catalog:supplier:create',
      edit: 'catalog:supplier:update',
      view: 'catalog:supplier:read',
      remove: 'catalog:supplier:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'code',
        title: $t('system.supplier.table.columns.code'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'name',
        title: $t('system.supplier.table.columns.name'),
        minWidth: 180,
        align: 'left',
      },
      {
        field: 'supplier_type',
        title: $t('system.supplier.table.columns.supplier_type'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SUPPLIER_TYPE },
        },
      },
      {
        field: 'contact_person',
        title: $t('system.supplier.table.columns.contact_person'),
        minWidth: 100,
      },
      {
        field: 'contact_phone',
        title: $t('system.supplier.table.columns.contact_phone'),
        minWidth: 130,
      },
      {
        field: 'settlement_cycle',
        title: $t('system.supplier.table.columns.settlement_cycle'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SUPPLIER_SETTLEMENT_CYCLE },
        },
      },
      {
        field: 'cooperation_status',
        title: $t('system.supplier.table.columns.cooperation_status'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SUPPLIER_COOPERATION_STATUS },
        },
      },
      {
        field: 'enabled',
        title: $t('system.supplier.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'sort',
        title: $t('system.supplier.table.columns.sort'),
        minWidth: 80,
      },
      {
        field: 'created_date',
        title: $t('system.supplier.table.columns.create_time'),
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
          fieldName: 'code',
          label: $t('system.supplier.table.search.code'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.supplier.table.search.placeholder.code'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_name',
          label: $t('system.supplier.table.search.name'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.supplier.table.search.placeholder.name'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_supplier_type',
          label: $t('system.supplier.table.search.supplier_type'),
          componentProps: {
            code: DictEnum.BIZ_SUPPLIER_TYPE,
            clearable: true,
            placeholder: $t('system.supplier.table.search.placeholder.supplier_type'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_cooperation_status',
          label: $t('system.supplier.table.search.cooperation_status'),
          componentProps: {
            code: DictEnum.BIZ_SUPPLIER_COOPERATION_STATUS,
            clearable: true,
            placeholder: $t('system.supplier.table.search.placeholder.cooperation_status'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.supplier.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: $t('system.supplier.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.supplier.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.supplier.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('system.supplier.form.code'),
          fieldName: 'code',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.code'),
          },
        },
        {
          label: $t('system.supplier.form.name'),
          fieldName: 'name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.name'),
          },
        },
        {
          label: $t('system.supplier.form.supplier_type'),
          fieldName: 'supplier_type',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_SUPPLIER_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.supplier.form.contact_person'),
          fieldName: 'contact_person',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.contact_person'),
          },
        },
        {
          label: $t('system.supplier.form.contact_phone'),
          fieldName: 'contact_phone',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.contact_phone'),
          },
        },
        {
          label: $t('system.supplier.form.bank_name'),
          fieldName: 'bank_name',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.bank_name'),
          },
        },
        {
          label: $t('system.supplier.form.bank_account'),
          fieldName: 'bank_account',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.bank_account'),
          },
        },
        {
          label: $t('system.supplier.form.settlement_cycle'),
          fieldName: 'settlement_cycle',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.BIZ_SUPPLIER_SETTLEMENT_CYCLE,
            clearable: true,
            placeholder: $t('system.supplier.form.settlement_cycle'),
          },
        },
        {
          label: $t('system.supplier.form.supply_categories'),
          fieldName: 'supply_categories',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.supplier.form.placeholder.supply_categories'),
          },
        },
        {
          label: $t('system.supplier.form.cooperation_status'),
          fieldName: 'cooperation_status',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_SUPPLIER_COOPERATION_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.supplier.form.enabled'),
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
          label: $t('system.supplier.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('system.supplier.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.supplier.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
