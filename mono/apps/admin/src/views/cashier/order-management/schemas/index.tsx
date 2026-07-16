import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';

import { CashierOrderService } from '#/api/cashier/order';

export interface OrderCrudHandlers {
  onView: (row: any) => void;
  onEdit: (row: any) => void;
  onAudit: (row: any) => Promise<void>;
  onCancel: (row: any) => Promise<void>;
}

export const useCrudSchema = (handlers: OrderCrudHandlers): CrudSchema => {
  return {
    crudApi: {
      list: CashierOrderService.list,
      view: CashierOrderService.get,
    },

    hasAdd: false,
    hasRemove: false,
    hasBatchRemove: false,
    hasEdit: false,
    hasView: false,

    rowKey: 'id',

    tableActions: [
      {
        key: 'view',
        label: '详情',
        type: 'primary',
        link: true,
        auth: 'system:cashier-order:read',
        onClick: (_e: any, record: any) => {
          handlers.onView(record);
        },
      },
      {
        key: 'edit',
        label: '改单',
        type: 'warning',
        link: true,
        auth: 'system:cashier-order:update',
        ifShow: (_action: any, record: any) => record.status === 0,
        onClick: (_e: any, record: any) => {
          handlers.onEdit(record);
        },
      },
      {
        key: 'audit',
        label: '审核',
        type: 'success',
        link: true,
        auth: 'system:cashier-order:audit',
        ifShow: (_action: any, record: any) => record.status === 0,
        popConfirm: {
          title: '审核确认',
          content: '审核后订单将不可修改和作废，确认审核此订单？',
          confirmText: '确认审核',
          okType: 'primary',
          confirm: async (_e?: any, record?: any) => {
            if (record) {
              await handlers.onAudit(record);
            }
          },
        },
      },
      {
        key: 'cancel',
        label: '作废',
        type: 'danger',
        link: true,
        auth: 'system:cashier-order:cancel',
        ifShow: (_action: any, record: any) => record.status === 0,
        popConfirm: {
          title: '作废确认',
          content: '作废后订单将无法恢复，确认作废此订单？',
          confirmText: '确认作废',
          okType: 'danger',
          confirm: async (_e?: any, record?: any) => {
            if (record) {
              await handlers.onCancel(record);
            }
          },
        },
      },
    ],

    tableActionColumn: {
      width: 200,
      fixed: 'right',
    },

    columns: [
      {
        field: 'order_no',
        title: '订单编号',
        minWidth: 170,
        fixed: 'left',
      },
      {
        field: 'order_date',
        title: '订单日期',
        minWidth: 110,
      },
      {
        field: 'customer_name',
        title: '客户',
        minWidth: 90,
      },
      {
        field: 'customer_phone',
        title: '电话',
        minWidth: 120,
      },
      {
        field: 'consume_type',
        title: '消费类型',
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CONSUME_TYPE },
        },
      },
      {
        field: 'total_amount',
        title: '消费金额',
        minWidth: 100,
        align: 'right',
      },
      {
        field: 'discount',
        title: '折扣',
        minWidth: 70,
        align: 'right',
      },
      {
        field: 'receivable_amount',
        title: '应收金额',
        minWidth: 100,
        align: 'right',
      },
      {
        field: 'paid_amount',
        title: '实收金额',
        minWidth: 100,
        align: 'right',
      },
      {
        field: 'debt_amount',
        title: '欠费',
        minWidth: 90,
        align: 'right',
      },
      {
        field: 'payment_method',
        title: '付款方式',
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_PAYMENT_METHOD },
        },
      },
      {
        field: 'department_name',
        title: '部门',
        minWidth: 100,
      },
      {
        field: 'status',
        title: '审核状态',
        minWidth: 90,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_ORDER_STATUS },
        },
      },
      {
        field: 'creator_name',
        title: '录入人',
        minWidth: 80,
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
          fieldName: 'order_no',
          label: '订单编号',
          componentProps: {
            clearable: true,
            placeholder: '请输入订单编号',
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_customer_name',
          label: '客户姓名',
          componentProps: {
            clearable: true,
            placeholder: '请输入客户姓名',
          },
        },
        {
          component: 'Input',
          fieldName: 'customer_phone',
          label: '客户电话',
          componentProps: {
            clearable: true,
            placeholder: '请输入客户电话',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_status',
          label: '订单状态',
          componentProps: {
            code: DictEnum.BIZ_ORDER_STATUS,
            clearable: true,
            placeholder: '请选择订单状态',
          },
        },
        {
          component: 'ApiDict',
          fieldName: 'EQ_consume_type',
          label: '消费类型',
          componentProps: {
            code: DictEnum.BIZ_CONSUME_TYPE,
            clearable: true,
            placeholder: '请选择消费类型',
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_store_id',
          label: '门店',
          componentProps: {
            api: '/system/store',
            labelField: 'name',
            valueField: 'id',
            clearable: true,
            placeholder: '请选择门店',
          },
        },
        {
          component: 'ApiSelect',
          fieldName: 'EQ_department_id',
          label: '部门',
          componentProps: {
            api: '/hr/dept',
            labelField: 'name',
            valueField: 'id',
            clearable: true,
            placeholder: '请选择部门',
          },
        },
        {
          component: 'DateRange',
          fieldName: 'date_range',
          label: '订单日期',
          componentProps: {
            valueFormat: 'YYYY-MM-DD',
            clearable: true,
            startPlaceholder: '开始日期',
            endPlaceholder: '结束日期',
          },
        },
      ],
    },

    formDialog: {
      enabled: true,
    },
  };
};
