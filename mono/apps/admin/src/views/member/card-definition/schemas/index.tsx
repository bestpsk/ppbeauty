import type { CrudSchema } from '#/components/crud/components/types';

import { DictEnum } from '#/enums';

import { CardDefinitionService } from '#/api/member/card/card-definition';
import dayjs from 'dayjs';
import { pinyin } from 'pinyin-pro';

export const useCrudSchema = (): CrudSchema => {
  return {
    crudApi: {
      list: CardDefinitionService.list,
      add: CardDefinitionService.create,
      edit: CardDefinitionService.update,
      remove: CardDefinitionService.delete,
      view: CardDefinitionService.get,
    },

    hasAdd: true,
    hasRemove: true,
    hasBatchRemove: true,
    hasEdit: true,
    hasView: true,
    permissions: {
      add: 'member:card-definition:create',
      edit: 'member:card-definition:update',
      view: 'member:card-definition:read',
      remove: 'member:card-definition:delete',
    },
    columns: [
      { type: 'checkbox', width: 60 },
      {
        field: 'card_name',
        title: '卡种名称',
        minWidth: 150,
        align: 'left',
      },
      {
        field: 'card_code',
        title: '卡编码',
        minWidth: 120,
        align: 'left',
      },
      {
        field: 'card_type',
        title: '卡类型',
        minWidth: 100,
        cellRender: {
          name: 'CellDictTag',
          attrs: { code: DictEnum.BIZ_CARD_TYPE },
        },
      },
      {
        field: 'sale_price',
        title: '售卖价格',
        minWidth: 100,
      },
      {
        field: 'original_price',
        title: '原价',
        minWidth: 90,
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
        field: 'sort',
        title: '排序',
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
          component: 'ApiDict',
          fieldName: 'EQ_card_type',
          label: '卡类型',
          componentProps: {
            code: DictEnum.BIZ_CARD_TYPE,
            clearable: true,
            placeholder: '请选择卡类型',
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_card_name',
          label: '卡种名称',
          componentProps: {
            clearable: true,
            placeholder: '请输入卡种名称',
          },
        },
        {
          component: 'Input',
          fieldName: 'LIKE_card_code',
          label: '卡编码',
          componentProps: {
            clearable: true,
            placeholder: '请输入卡编码',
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
      title: '卡种定义',
      width: 'w-[60%]',
      wrapperClass: 'grid-cols-2',
      commonConfig: {
        labelWidth: 108,
        labelAlign: 'right',
      },
      onOpen: (type: 'add' | 'edit' | 'view', data: Record<string, any>) => {
        if (type === 'edit' || type === 'view') {
          if (data.online_time && typeof data.online_time === 'number' && data.online_time > 0) {
            data.online_time = dayjs.unix(data.online_time).format('YYYY-MM-DD');
          } else {
            data.online_time = null;
          }
          if (data.offline_time && typeof data.offline_time === 'number' && data.offline_time > 0) {
            data.offline_time = dayjs.unix(data.offline_time).format('YYYY-MM-DD');
          } else {
            data.offline_time = null;
          }
          // 时效卡项目绑定回填：binds 数组转 bind_service_ids
          if (data.card_type === 4 && Array.isArray(data.binds)) {
            data.bind_service_ids = data.binds
              .filter((b: any) => b.service_id)
              .map((b: any) => b.service_id);
            // 单选时取第一个（或直接用数组，ApiSelect 单选模式会取数组首项）
            if (data.project_bind_type === 1 && data.bind_service_ids.length > 0) {
              data.bind_service_ids = data.bind_service_ids[0];
            }
          }
        }
      },
      transformFormValues: (values: Record<string, any>, _type: 'add' | 'edit') => {
        const result = { ...values };

        // 1. 合并 bonus_rule.threshold / bonus_rule.bonus_amount 为对象
        const bonusThreshold = result['bonus_rule.threshold'];
        const bonusAmount = result['bonus_rule.bonus_amount'];
        delete result['bonus_rule.threshold'];
        delete result['bonus_rule.bonus_amount'];

        if (bonusThreshold !== undefined || bonusAmount !== undefined) {
          result.bonus_rule = {
            ...(bonusThreshold !== undefined ? { threshold: bonusThreshold } : {}),
            ...(bonusAmount !== undefined ? { bonus_amount: bonusAmount } : {}),
          };
        }

        // 2. 清理 items：过滤空行，重置 sort
        if (Array.isArray(result.items)) {
          result.items = result.items
            .filter((item: any) => item !== null && item !== undefined)
            .map((item: any, index: number) => ({
              ...item,
              sort: index,
            }));
        }

        // 2.5 时效卡项目绑定：bind_service_ids 转 binds 数组
        if (result.card_type === 4 && result.project_bind_type !== 3) {
          const bindIds = result.bind_service_ids;
          if (bindIds === null || bindIds === undefined || bindIds === '') {
            result.binds = [];
          } else if (Array.isArray(bindIds)) {
            result.binds = bindIds.map((sid: string, index: number) => ({
              bind_type: 1,
              service_id: sid,
              sort: index,
            }));
          } else {
            result.binds = [{ bind_type: 1, service_id: String(bindIds), sort: 0 }];
          }
        } else {
          result.binds = [];
        }
        delete result.bind_service_ids;

        // 3. 跨部门 JSON 字段：空数组转 null（后端 normalizeJsonFields 也做，前端双保险）
        const jsonFields = ['sale_department_ids', 'consume_department_ids', 'sale_store_ids', 'consume_store_ids'];
        for (const field of jsonFields) {
          if (Array.isArray(result[field]) && result[field].length === 0) {
            result[field] = null;
          }
        }

        // 4. expire_date / expire_months 互斥清理
        // expire_type=1 用 expire_date，=2 用 expire_months，=3 都清空
        if (result.expire_type === 1) {
          result.expire_months = null;
        } else if (result.expire_type === 2) {
          result.expire_date = null;
        } else if (result.expire_type === 3) {
          result.expire_date = null;
          result.expire_months = null;
        }

        // 5. 清理 UI 专用临时字段
        delete result._show_scope;
        delete result._card_code_manual;

        // 6. 日期字符串转 Unix 时间戳
        if (result.online_time) {
          result.online_time = dayjs(result.online_time).unix();
        } else {
          result.online_time = null;
        }
        if (result.offline_time) {
          result.offline_time = dayjs(result.offline_time).unix();
        } else {
          result.offline_time = null;
        }

        return result;
      },
      schema: [
        // === 隐藏的 id 字段 ===
        {
          label: 'id',
          fieldName: 'id',
          component: 'Input',
          dependencies: { triggerFields: ['id'], show: false },
        },

        // ==================== 基础信息 ====================
        {
          component: 'Divider',
          fieldName: '_divider_basic',
          hideLabel: true,
          formItemClass: 'col-span-2 w-full',
          componentProps: { title: '基础信息' },
        },
        {
          label: '卡类型',
          fieldName: 'card_type',
          component: 'ApiDict',
          rules: 'required',
          formItemClass: 'col-span-2',
          componentProps: {
            code: DictEnum.BIZ_CARD_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '卡种名称',
          fieldName: 'card_name',
          component: 'Input',
          rules: 'required',
          formItemClass: 'col-span-1',
          componentProps: { placeholder: '请输入卡种名称' },
          dependencies: {
            triggerFields: ['card_name'],
            trigger: (value: any, _actions: any, controller: any) => {
              if (!value._card_code_manual && value.card_name) {
                const code = pinyin(value.card_name, { toneType: 'none', type: 'array' }).join('');
                controller.setFieldValue('card_code', code);
              }
            },
          },
        },
        {
          label: '卡编码',
          fieldName: 'card_code',
          component: 'Input',
          formItemClass: 'col-span-1',
          componentProps: {
            placeholder: '自动生成，可修改',
          },
          dependencies: {
            triggerFields: ['card_code'],
            trigger: (value: any, _actions: any, controller: any) => {
              if (value.card_code && !value._card_code_manual) {
                controller.setFieldValue('_card_code_manual', true);
              }
            },
          },
        },
        {
          label: '售卖价格',
          fieldName: 'sale_price',
          component: 'InputNumber',
          rules: 'required',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, step: 0.01, precision: 2, placeholder: '请输入售卖价格' },
        },
        {
          label: '原价',
          fieldName: 'original_price',
          component: 'InputNumber',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, step: 0.01, precision: 2, placeholder: '原价（展示用）' },
          dependencies: {
            triggerFields: ['card_type', 'items'],
            disabled: (value: any) => value.card_type === 2 || value.card_type === 3,
            trigger: (value: any, _actions: any, controller: any) => {
              // 疗程卡(2)和套餐卡(3)：原价 = 所有内容项结算价之和
              if (value.card_type === 2 || value.card_type === 3) {
                const items = value.items || [];
                const sum = items.reduce((total: number, item: any) => {
                  return total + (Number(item.settle_price) || 0);
                }, 0);
                controller.setFieldValue('original_price', Number(sum.toFixed(2)));
              }
            },
          },
        },

        // ==================== 充值卡专属字段 (card_type=1) ====================
        {
          label: '折扣率',
          fieldName: 'discount_rate',
          component: 'InputNumber',
          defaultValue: 1,
          formItemClass: 'col-span-1',
          componentProps: { min: 0, max: 1, step: 0.01, precision: 2, placeholder: '如0.95=9.5折' },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 1 },
        },
        {
          label: '最小充值限额',
          fieldName: 'min_recharge_limit',
          component: 'InputNumber',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: { min: 0, step: 0.01, precision: 2, placeholder: '单次最小充值金额' },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 1 },
        },
        {
          label: '赠送门槛',
          fieldName: 'bonus_rule.threshold',
          component: 'InputNumber',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, step: 0.01, precision: 2, placeholder: '充值满多少元可获赠' },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 1 },
        },
        {
          label: '赠送金额',
          fieldName: 'bonus_rule.bonus_amount',
          component: 'InputNumber',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, step: 0.01, precision: 2, placeholder: '满足门槛后的赠送金额' },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 1 },
        },
        {
          label: '禁止改折扣',
          fieldName: 'is_prohibit_discount_modify',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 1 },
        },

        // ==================== 时效卡专属字段 (card_type=4) ====================
        {
          label: '使用规则',
          fieldName: 'use_rule_type',
          component: 'ApiDict',
          defaultValue: 1,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.BIZ_CARD_USE_RULE_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 4 },
        },
        {
          label: '项目绑定类型',
          fieldName: 'project_bind_type',
          component: 'ApiDict',
          defaultValue: 1,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.BIZ_CARD_PROJECT_BIND_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 4 },
        },
        {
          label: '绑定项目',
          fieldName: 'bind_service_ids',
          component: 'ApiSelect',
          formItemClass: 'col-span-2',
          viewComponent: 'ReadCardBindReader',
          componentProps: {
            api: '/catalog/service',
            requestMethod: 'get',
            params: { format: 'select', enabled: 1 },
            placeholder: '选择绑定的服务项目',
            filterable: true,
          },
          dependencies: {
            triggerFields: ['card_type', 'project_bind_type'],
            show: (form: any) => form.card_type === 4 && form.project_bind_type === 1,
          },
        },
        {
          label: '绑定项目',
          fieldName: 'bind_service_ids',
          component: 'ApiSelect',
          formItemClass: 'col-span-2',
          viewComponent: 'ReadCardBindReader',
          componentProps: {
            api: '/catalog/service',
            requestMethod: 'get',
            params: { format: 'select', enabled: 1 },
            multiple: true,
            placeholder: '选择多个服务项目',
            filterable: true,
          },
          dependencies: {
            triggerFields: ['card_type', 'project_bind_type'],
            show: (form: any) => form.card_type === 4 && form.project_bind_type === 2,
          },
        },
        {
          label: '最大使用次数',
          fieldName: 'max_use_count',
          component: 'InputNumber',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, placeholder: 'use_rule_type=2 时填写' },
          dependencies: {
            triggerFields: ['card_type', 'use_rule_type'],
            show: (form: any) => form.card_type === 4 && form.use_rule_type === 2,
          },
        },
        {
          label: '使用间隔(小时)',
          fieldName: 'use_interval',
          component: 'InputNumber',
          formItemClass: 'col-span-1',
          componentProps: { min: 0, placeholder: '两次使用的最小间隔小时数' },
          dependencies: {
            triggerFields: ['card_type', 'use_rule_type'],
            show: (form: any) => form.card_type === 4 && form.use_rule_type === 3,
          },
        },

        // ==================== 卡种内容项字段 (card_type=2/3) ====================
        {
          label: '内容项',
          fieldName: 'items',
          component: 'CardItemsEditor',
          formItemClass: 'col-span-2',
          componentProps: (form: any) => ({
            cardType: form.card_type ?? 0,
          }),
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 2 || form.card_type === 3 },
        },
        {
          label: '禁止添加新项',
          fieldName: 'is_add_new_item_forbidden',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 2 || form.card_type === 3 },
        },

        // ==================== 其他配置 (合并: 适用范围 + 过期 + 功能开关 + 其他) ====================
        {
          component: 'Divider',
          fieldName: '_divider_other',
          hideLabel: true,
          formItemClass: 'col-span-2 w-full',
          componentProps: { title: '其他配置' },
        },
        {
          label: '限定销售部门',
          fieldName: 'sale_department_ids',
          component: 'DeptMultiSelect',
          formItemClass: 'col-span-1',
          componentProps: { placeholder: '空值=不限制，选择后仅选中的部门可销售此卡' },
        },
        {
          label: '限定消费部门',
          fieldName: 'consume_department_ids',
          component: 'DeptMultiSelect',
          formItemClass: 'col-span-1',
          componentProps: { placeholder: '空值=不限制，选择后仅选中的部门可消费此卡' },
        },
        {
          label: '限定销售门店',
          fieldName: 'sale_store_ids',
          component: 'StoreMultiSelect',
          formItemClass: 'col-span-1',
          componentProps: { placeholder: '空值=不限制' },
        },
        {
          label: '限定消费门店',
          fieldName: 'consume_store_ids',
          component: 'StoreMultiSelect',
          formItemClass: 'col-span-1',
          componentProps: { placeholder: '空值=不限制' },
        },

        {
          label: '过期类型',
          fieldName: 'expire_type',
          component: 'ApiDict',
          defaultValue: 3,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.BIZ_CARD_EXPIRE_TYPE,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '过期月数',
          fieldName: 'expire_months',
          component: 'InputNumber',
          defaultValue: 12,
          formItemClass: 'col-span-1',
          componentProps: { min: 0, placeholder: '开卡后计算时填写' },
          dependencies: {
            triggerFields: ['expire_type'],
            show: (form: any) => form.expire_type === 2,
          },
        },
        {
          label: '过期日期',
          fieldName: 'expire_date',
          component: 'DatePicker',
          formItemClass: 'col-span-1',
          componentProps: {
            type: 'date',
            valueFormat: 'YYYY-MM-DD',
            placeholder: '选择固定过期日期',
          },
          dependencies: {
            triggerFields: ['expire_type'],
            show: (form: any) => form.expire_type === 1,
          },
        },

        {
          label: '自动激活',
          fieldName: 'auto_activate',
          component: 'ApiDict',
          defaultValue: 1,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '允许转赠',
          fieldName: 'allow_transfer',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '限购1次',
          fieldName: 'is_limit_once',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '过期作废',
          fieldName: 'is_expire_invalid',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '禁止赠送',
          fieldName: 'is_gift_forbidden',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '可修改内容',
          fieldName: 'is_modifiable',
          component: 'ApiDict',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_YES_NO,
            isBtn: true,
            renderType: 'RadioGroup',
          },
          dependencies: { triggerFields: ['card_type'], show: (form: any) => form.card_type === 2 || form.card_type === 3 },
        },

        {
          label: '排序',
          fieldName: 'sort',
          component: 'InputNumber',
          defaultValue: 0,
          formItemClass: 'col-span-1',
          componentProps: { min: 0, max: 9999 },
        },
        {
          label: '上线时间',
          fieldName: 'online_time',
          component: 'DatePicker',
          formItemClass: 'col-span-1',
          componentProps: {
            type: 'date',
            valueFormat: 'YYYY-MM-DD',
            placeholder: '选择上线日期，留空=立即上线',
          },
        },
        {
          label: '下线时间',
          fieldName: 'offline_time',
          component: 'DatePicker',
          formItemClass: 'col-span-1',
          componentProps: {
            type: 'date',
            valueFormat: 'YYYY-MM-DD',
            placeholder: '选择下线日期，留空=不下线',
          },
        },
        {
          label: '启用',
          fieldName: 'enabled',
          component: 'ApiDict',
          defaultValue: 1,
          rules: 'required',
          formItemClass: 'col-span-1',
          componentProps: {
            code: DictEnum.SYS_ENABLED_STATUS,
            isBtn: true,
            renderType: 'RadioGroup',
          },
        },
        {
          label: '卡种说明',
          fieldName: 'description',
          component: 'Textarea',
          formItemClass: 'col-span-2',
          componentProps: { rows: 3, placeholder: '前端展示用' },
        },
        {
          label: '备注',
          fieldName: 'remark',
          component: 'Textarea',
          formItemClass: 'col-span-2',
          componentProps: { rows: 3, placeholder: '请输入备注' },
        },
      ],
    },
  };
};
