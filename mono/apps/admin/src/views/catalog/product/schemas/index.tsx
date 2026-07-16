import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';
import { $t } from '#/locales';

import { ProductService } from '#/api/catalog/product';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: ProductService.list,
      add: ProductService.create,
      edit: ProductService.update,
      remove: ProductService.delete,
      view: ProductService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'catalog:product:create',
      edit: 'catalog:product:update',
      view: 'catalog:product:read',
      remove: 'catalog:product:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'code',
        title: $t('system.product.table.columns.code'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'name',
        title: $t('system.product.table.columns.name'),
        minWidth: 180,
        align: 'left',
      },
      {
        field: 'category_id',
        title: $t('system.product.table.columns.category_id'),
        minWidth: 120,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_PRODUCT_CATEGORY },
        },
      },
      {
        field: 'spec',
        title: $t('system.product.table.columns.spec'),
        minWidth: 120,
      },
      {
        field: 'unit',
        title: $t('system.product.table.columns.unit'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_PRODUCT_UNIT },
        },
      },
      {
        field: 'sale_price',
        title: $t('system.product.table.columns.sale_price'),
        minWidth: 100,
      },
      {
        field: 'stock',
        title: $t('system.product.table.columns.stock'),
        minWidth: 90,
      },
      {
        field: 'is_retailable',
        title: $t('system.product.table.columns.is_retailable'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_PRODUCT_RETAILABLE },
        },
      },
      {
        field: 'enabled',
        title: $t('system.product.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'sort',
        title: $t('system.product.table.columns.sort'),
        minWidth: 80,
      },
      {
        field: 'created_date',
        title: $t('system.product.table.columns.create_time'),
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
          label: $t('system.product.table.search.code'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.product.table.search.placeholder.code'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_name',
          label: $t('system.product.table.search.name'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.product.table.search.placeholder.name'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_category_id',
          label: $t('system.product.table.search.category_id'),
          componentProps: {
            code: DictEnum.BIZ_PRODUCT_CATEGORY,
            clearable: true,
            placeholder: $t('system.product.table.search.placeholder.category_id'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_is_retailable',
          label: $t('system.product.table.search.is_retailable'),
          componentProps: {
            code: DictEnum.BIZ_PRODUCT_RETAILABLE,
            clearable: true,
            placeholder: $t('system.product.table.search.placeholder.is_retailable'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.product.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: $t('system.product.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.product.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.product.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('system.product.form.code'),
          fieldName: 'code',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.product.form.placeholder.code'),
          },
        },
        {
          label: $t('system.product.form.name'),
          fieldName: 'name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.product.form.placeholder.name'),
          },
        },
        {
          label: $t('system.product.form.category_id'),
          fieldName: 'category_id',
          component: 'ApiDict',
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_PRODUCT_CATEGORY,
            clearable: true,
            placeholder: $t('system.product.form.placeholder.category_id'),
          },
        },
        {
          label: $t('system.product.form.spec'),
          fieldName: 'spec',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.product.form.placeholder.spec'),
          },
        },
        {
          label: $t('system.product.form.unit'),
          fieldName: 'unit',
          component: 'ApiDict',
          componentProps: {
            code: DictEnum.BIZ_PRODUCT_UNIT,
            clearable: true,
            placeholder: $t('system.product.form.placeholder.unit'),
          },
        },
        {
          label: $t('system.product.form.barcode'),
          fieldName: 'barcode',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.product.form.placeholder.barcode'),
          },
        },
        {
          label: $t('system.product.form.cost_price'),
          fieldName: 'cost_price',
          component: 'InputNumber',
          componentProps: {
            min: 0,
            placeholder: $t('system.product.form.placeholder.cost_price'),
          },
        },
        {
          label: $t('system.product.form.sale_price'),
          fieldName: 'sale_price',
          component: 'InputNumber',
          rules: 'required',
          componentProps: {
            min: 0,
            placeholder: $t('system.product.form.placeholder.sale_price'),
          },
        },
        {
          label: $t('system.product.form.stock'),
          fieldName: 'stock',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0 },
        },
        {
          label: $t('system.product.form.stock_warning_threshold'),
          fieldName: 'stock_warning_threshold',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0 },
        },
        {
          label: $t('system.product.form.is_retailable'),
          fieldName: 'is_retailable',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_PRODUCT_RETAILABLE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.product.form.commission_rate'),
          fieldName: 'commission_rate',
          component: 'InputNumber',
          componentProps: { step: 0.01, min: 0, max: 1 },
        },
        {
          label: $t('system.product.form.supplier_id'),
          fieldName: 'supplier_id',
          component: 'ApiSelect',
          componentProps: {
            api: '/catalog/supplier',
            requestMethod: 'get',
            params: { format: 'select' },
            clearable: true,
            placeholder: $t('system.product.form.placeholder.supplier_id'),
          },
        },
        {
          label: $t('system.product.form.image'),
          fieldName: 'image',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.product.form.placeholder.image'),
          },
        },
        {
          label: $t('system.product.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('system.product.form.enabled'),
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
          label: $t('system.product.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.product.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
