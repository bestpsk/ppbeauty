import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';
import { $t } from '#/locales';

import { ServiceConsumableService } from '#/api/catalog/service-consumable';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: ServiceConsumableService.list,
      add: ServiceConsumableService.create,
      edit: ServiceConsumableService.update,
      remove: ServiceConsumableService.delete,
      view: ServiceConsumableService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'catalog:service-consumable:create',
      edit: 'catalog:service-consumable:update',
      view: 'catalog:service-consumable:read',
      remove: 'catalog:service-consumable:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'service_id',
        title: $t('system.service-consumable.table.columns.service_id'),
        minWidth: 160,
        align: 'left',
      },
      {
        field: 'product_name',
        title: $t('system.service-consumable.table.columns.product_name'),
        minWidth: 160,
        align: 'left',
      },
      {
        field: 'dosage',
        title: $t('system.service-consumable.table.columns.dosage'),
        minWidth: 100,
      },
      {
        field: 'product_unit',
        title: $t('system.service-consumable.table.columns.product_unit'),
        minWidth: 80,
      },
      {
        field: 'product_stock',
        title: $t('system.service-consumable.table.columns.product_stock'),
        minWidth: 100,
      },
      {
        field: 'product_cost_price',
        title: $t('system.service-consumable.table.columns.product_cost_price'),
        minWidth: 100,
      },
      {
        field: 'is_required',
        title: $t('system.service-consumable.table.columns.is_required'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_YES_NO },
        },
      },
      {
        field: 'enabled',
        title: $t('system.service-consumable.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'sort',
        title: $t('system.service-consumable.table.columns.sort'),
        minWidth: 80,
      },
      {
        field: 'created_date',
        title: $t('system.service-consumable.table.columns.create_time'),
        minWidth: 160,
      },
    ],

    searchForm: {
      enabled: true,
      collapsed: true,
      collapsedRows: 2,
      schema: [
        {
          component: 'ApiSelect',
          fieldName: 'EQ_service_id',
          label: $t('system.service-consumable.table.search.service_id'),
          componentProps: {
            api: '/catalog/service',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: $t('system.service-consumable.table.search.placeholder.service_id'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_is_required',
          label: $t('system.service-consumable.table.search.is_required'),
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            clearable: true,
            placeholder: $t('system.service-consumable.table.search.placeholder.is_required'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.service-consumable.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: $t('system.service-consumable.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.service-consumable.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.service-consumable.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('system.service-consumable.form.service_id'),
          fieldName: 'service_id',
          component: 'ApiSelect',
          rules: 'required',
          componentProps: {
            api: '/catalog/service',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: $t('system.service-consumable.form.placeholder.service_id'),
          },
        },
        {
          label: $t('system.service-consumable.form.product_id'),
          fieldName: 'product_id',
          component: 'ApiSelect',
          rules: 'required',
          componentProps: {
            api: '/catalog/product',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: $t('system.service-consumable.form.placeholder.product_id'),
          },
        },
        {
          label: $t('system.service-consumable.form.dosage'),
          fieldName: 'dosage',
          component: 'InputNumber',
          rules: 'required',
          componentProps: {
            min: 0.001,
            step: 0.001,
            placeholder: $t('system.service-consumable.form.placeholder.dosage'),
          },
        },
        {
          label: $t('system.service-consumable.form.is_required'),
          fieldName: 'is_required',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.service-consumable.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('system.service-consumable.form.enabled'),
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
          label: $t('system.service-consumable.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 2,
            placeholder: $t('system.service-consumable.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
