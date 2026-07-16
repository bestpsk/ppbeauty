import type { CrudSchema } from '#/components/crud/components/types';

import { pinyin } from 'pinyin-pro';

import { DictEnum } from '#/enums';
import { $t } from '#/locales';

import { ServiceService } from '#/api/catalog/service';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: ServiceService.list,
      add: ServiceService.create,
      edit: ServiceService.update,
      remove: ServiceService.delete,
      view: ServiceService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'catalog:service:create',
      edit: 'catalog:service:update',
      view: 'catalog:service:read',
      remove: 'catalog:service:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'code',
        title: $t('system.service.table.columns.code'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'name',
        title: $t('system.service.table.columns.name'),
        minWidth: 180,
        align: 'left',
      },
      {
        field: 'category_id',
        title: $t('system.service.table.columns.category_id'),
        minWidth: 120,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SERVICE_CATEGORY },
        },
      },
      {
        field: 'standard_price',
        title: $t('system.service.table.columns.standard_price'),
        minWidth: 100,
      },
      {
        field: 'duration',
        title: $t('system.service.table.columns.duration'),
        minWidth: 100,
      },
      {
        field: 'is_bookable',
        title: $t('system.service.table.columns.is_bookable'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SERVICE_BOOKABLE },
        },
      },
      {
        field: 'is_discountable',
        title: $t('system.service.table.columns.is_discountable'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_SERVICE_DISCOUNTABLE },
        },
      },
      {
        field: 'enabled',
        title: $t('system.service.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'sort',
        title: $t('system.service.table.columns.sort'),
        minWidth: 80,
      },
      {
        field: 'created_date',
        title: $t('system.service.table.columns.create_time'),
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
          label: $t('system.service.table.search.code'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.code'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_name',
          label: $t('system.service.table.search.name'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.name'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_category_id',
          label: $t('system.service.table.search.category_id'),
          componentProps: {
            code: DictEnum.BIZ_SERVICE_CATEGORY,
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.category_id'),
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_dept_id',
          label: $t('system.service.table.search.dept_id'),
          componentProps: {
            api: '/hr/dept',
            requestMethod: 'get',
            params: { format: 'select', dept_type: 1 },
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.dept_id'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_is_bookable',
          label: $t('system.service.table.search.is_bookable'),
          componentProps: {
            code: DictEnum.BIZ_SERVICE_BOOKABLE,
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.is_bookable'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_is_discountable',
          label: $t('system.service.table.search.is_discountable'),
          componentProps: {
            code: DictEnum.BIZ_SERVICE_DISCOUNTABLE,
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.is_discountable'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.service.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: $t('system.service.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.service.title'),
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.service.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        {
          label: $t('system.service.form.name'),
          fieldName: 'name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.service.form.placeholder.name'),
          },
        },
        {
          label: $t('system.service.form.code'),
          fieldName: 'code',
          component: 'Input',
          rules: 'required',
          dependencies: {
            triggerFields: ['name'],
            componentProps: (value, _actions, controller) => {
              // 仅新增模式（无 id）且 code 为空时，根据 name 自动生成拼音
              if (value.name && !value.id && !value.code) {
                const py = pinyin(value.name, { toneType: 'none', type: 'array' }) as string[];
                const code = py.join('').toLowerCase().replace(/[^a-z0-9]/g, '');
                if (code) {
                  controller.setFieldValue('code', code);
                }
              }
              return {
                placeholder: $t('system.service.form.placeholder.code'),
              };
            },
          },
        },
        {
          label: $t('system.service.form.category_id'),
          fieldName: 'category_id',
          component: 'ApiDict',
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_SERVICE_CATEGORY,
            clearable: true,
            placeholder: $t('system.service.form.placeholder.category_id'),
          },
        },
        {
          label: $t('system.service.form.dept_id'),
          fieldName: 'dept_id',
          component: 'ApiSelect',
          rules: 'required',
          componentProps: {
            api: '/hr/dept',
            requestMethod: 'get',
            params: { format: 'select', dept_type: 1 },
            clearable: true,
            placeholder: $t('system.service.form.placeholder.dept_id'),
          },
        },
        {
          label: $t('system.service.form.standard_price'),
          fieldName: 'standard_price',
          component: 'InputNumber',
          rules: 'required',
          componentProps: {
            min: 0,
            placeholder: $t('system.service.form.placeholder.standard_price'),
          },
        },
        {
          label: $t('system.service.form.duration'),
          fieldName: 'duration',
          component: 'InputNumber',
          defaultValue: 60,
          componentProps: { min: 0 },
        },
        {
          label: $t('system.service.form.commission_type'),
          fieldName: 'commission_type',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_SERVICE_COMMISSION_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.service.form.commission_value'),
          fieldName: 'commission_value',
          component: 'InputNumber',
          componentProps: {
            min: 0,
            step: 0.01,
            placeholder: $t('system.service.form.placeholder.commission_value'),
          },
        },
        {
          label: $t('system.service.form.is_bookable'),
          fieldName: 'is_bookable',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.BIZ_SERVICE_BOOKABLE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.service.form.is_discountable'),
          fieldName: 'is_discountable',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.BIZ_SERVICE_DISCOUNTABLE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.service.form.image'),
          fieldName: 'image',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.service.form.placeholder.image'),
          },
        },
        {
          label: $t('system.service.form.description'),
          fieldName: 'description',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.service.form.placeholder.description'),
          },
        },
        {
          label: $t('system.service.form.sort'),
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: $t('system.service.form.enabled'),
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
          label: $t('system.service.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.service.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
