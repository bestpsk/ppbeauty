import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';
import { $t } from '#/locales';

import { EmployeeService } from '#/api/hr/employee';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: EmployeeService.list,
      add: EmployeeService.create,
      edit: EmployeeService.update,
      remove: EmployeeService.delete,
      view: EmployeeService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'hr:employee:create',
      edit: 'hr:employee:update',
      view: 'hr:employee:read',
      remove: 'hr:employee:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'employee_no',
        title: $t('system.employee.table.columns.employee_no'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'real_name',
        title: $t('system.employee.table.columns.real_name'),
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'sex',
        title: $t('system.employee.table.columns.sex'),
        minWidth: 80,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_SEX },
        },
      },
      {
        field: 'mobile_phone',
        title: $t('system.employee.table.columns.mobile_phone'),
        minWidth: 130,
      },
      {
        field: 'store.name',
        title: $t('system.employee.table.columns.store_id'),
        minWidth: 120,
      },
      {
        field: 'employment_status',
        title: $t('system.employee.table.columns.employment_status'),
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_EMPLOYEE_STATUS },
        },
      },
      {
        field: 'is_bookable',
        title: $t('system.employee.table.columns.is_bookable'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_EMPLOYEE_BOOKABLE },
        },
      },
      {
        field: 'user_name',
        title: $t('system.employee.table.columns.has_login'),
        minWidth: 120,
        cellRender: { name: 'CellTag' },
      },
      {
        field: 'enabled',
        title: $t('system.employee.table.columns.enabled'),
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.SYS_ENABLED_STATUS },
        },
      },
      {
        field: 'created_date',
        title: $t('system.employee.table.columns.create_time'),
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
          fieldName: 'employee_no',
          label: $t('system.employee.table.search.employee_no'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.employee_no'),
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_real_name',
          label: $t('system.employee.table.search.real_name'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.real_name'),
          },
        },
        {
          component: 'Input',
          fieldName: 'mobile_phone',
          label: $t('system.employee.table.search.mobile_phone'),
          componentProps: {
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.mobile_phone'),
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_store_id',
          label: $t('system.employee.table.search.store_id'),
          componentProps: {
            api: '/system/store',
            labelField: 'name',
            valueField: 'id',
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.store_id'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_employment_status',
          label: $t('system.employee.table.search.employment_status'),
          componentProps: {
            code: DictEnum.BIZ_EMPLOYEE_STATUS,
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.employment_status'),
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_enabled',
          label: $t('system.employee.table.search.enabled'),
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            clearable: true,
            placeholder: $t('system.employee.table.search.placeholder.enabled'),
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
      title: $t('system.employee.title'),
      width: 'w-[70%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 110,
        labelAlign: 'right',
      },
      schema: [
        {
          label: $t('system.employee.form.id'),
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },
        // === 基本信息 ===
        {
          label: $t('system.employee.form.employee_no'),
          fieldName: 'employee_no',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.employee_no'),
          },
        },
        {
          label: $t('system.employee.form.real_name'),
          fieldName: 'real_name',
          component: 'Input',
          rules: 'required',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.real_name'),
          },
        },
        {
          label: $t('system.employee.form.nick_name'),
          fieldName: 'nick_name',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.nick_name'),
          },
        },
        {
          label: $t('system.employee.form.sex'),
          fieldName: 'sex',
          component: 'ApiDict',
          defaultValue: 0,
          componentProps: {
            code: DictEnum.SYS_SEX,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.employee.form.birthday'),
          fieldName: 'birthday',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.mobile_phone'),
          fieldName: 'mobile_phone',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.mobile_phone'),
          },
        },
        {
          label: $t('system.employee.form.email'),
          fieldName: 'email',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.email'),
          },
        },
        // === 职务信息 ===
        {
          label: $t('system.employee.form.store_id'),
          fieldName: 'store_id',
          component: 'ApiSelect',
          componentProps: {
            api: '/system/store',
            labelField: 'name',
            valueField: 'id',
            clearable: true,
            placeholder: $t('system.employee.form.placeholder.store_id'),
          },
        },
        {
          label: $t('system.employee.form.employment_status'),
          fieldName: 'employment_status',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          componentProps: {
            code: DictEnum.BIZ_EMPLOYEE_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.employee.form.hire_date'),
          fieldName: 'hire_date',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.leave_date'),
          fieldName: 'leave_date',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.is_bookable'),
          fieldName: 'is_bookable',
          component: 'ApiDict',
          defaultValue: 1,
          componentProps: {
            code: DictEnum.BIZ_EMPLOYEE_BOOKABLE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: $t('system.employee.form.enabled'),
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
        // === 登录账号（可选）===
        {
          label: $t('system.employee.form.user_name'),
          fieldName: 'user_name',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.user_name'),
          },
        },
        {
          label: $t('system.employee.form.password'),
          fieldName: 'password',
          component: 'Input',
          componentProps: {
            type: 'password',
            placeholder: $t('system.employee.form.placeholder.password'),
          },
        },
        // === 入职信息 ===
        {
          label: $t('system.employee.form.id_card'),
          fieldName: 'profile.id_card',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.id_card'),
          },
        },
        {
          label: $t('system.employee.form.emergency_contact_name'),
          fieldName: 'profile.emergency_contact_name',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.emergency_contact_name'),
          },
        },
        {
          label: $t('system.employee.form.emergency_contact_phone'),
          fieldName: 'profile.emergency_contact_phone',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.emergency_contact_phone'),
          },
        },
        {
          label: $t('system.employee.form.home_address'),
          fieldName: 'profile.home_address',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.home_address'),
          },
        },
        {
          label: $t('system.employee.form.education_level'),
          fieldName: 'profile.education_level',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.education_level'),
          },
        },
        {
          label: $t('system.employee.form.bank_name'),
          fieldName: 'profile.bank_name',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.bank_name'),
          },
        },
        {
          label: $t('system.employee.form.bank_account'),
          fieldName: 'profile.bank_account',
          component: 'Input',
          componentProps: {
            placeholder: $t('system.employee.form.placeholder.bank_account'),
          },
        },
        {
          label: $t('system.employee.form.contract_type'),
          fieldName: 'profile.contract_type',
          component: 'ApiDict',
          componentProps: {
            code: DictEnum.BIZ_EMPLOYEE_CONTRACT_TYPE,
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.contract_start_date'),
          fieldName: 'profile.contract_start_date',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.contract_end_date'),
          fieldName: 'profile.contract_end_date',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.social_security_no'),
          fieldName: 'profile.social_security_no',
          component: 'Input',
        },
        {
          label: $t('system.employee.form.health_certificate_no'),
          fieldName: 'profile.health_certificate_no',
          component: 'Input',
        },
        {
          label: $t('system.employee.form.health_certificate_expiry'),
          fieldName: 'profile.health_certificate_expiry',
          component: 'DatePicker',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
          },
        },
        {
          label: $t('system.employee.form.previous_employer'),
          fieldName: 'profile.previous_employer',
          component: 'Input',
        },
        {
          label: $t('system.employee.form.previous_position'),
          fieldName: 'profile.previous_position',
          component: 'Input',
        },
        {
          label: $t('system.employee.form.entry_notes'),
          fieldName: 'profile.entry_notes',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.employee.form.placeholder.entry_notes'),
          },
        },
        {
          label: $t('system.employee.form.remark'),
          fieldName: 'remark',
          component: 'Input',
          formItemClass: 'col-span-2',
          componentProps: {
            type: 'textarea',
            rows: 3,
            placeholder: $t('system.employee.form.placeholder.remark'),
          },
        },
      ],
    },
  };
};
