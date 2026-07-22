<?php
declare(strict_types=1);

namespace app\model\system\print;

use core\foundation\base\BaseModel;

/**
 * 小票打印设置模型
 */
class PrintSetting extends BaseModel
{
    protected $table = 'biz_print_setting';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'consume_type',
        'setting_key',
        'setting_value',
        'text_value',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'store_id'      => 'string',
        'setting_value' => 'boolean',
        'created_by'    => 'string',
        'updated_by'    => 'string',
    ];

    /**
     * 消费场景列表（与 biz.ConsumeType 字典对齐）
     */
    public const CONSUME_TYPES = [
        'cash'         => '现金消费',
        'open_card'    => '开卡',
        'recharge'     => '充值划卡',
        'card_consume' => '卡项消耗',
        'repay'        => '还款',
    ];

    /**
     * 打印字段定义
     * - key: 字段标识
     * - label: 显示名称
     * - group: 分组(basic/product/amount/card/store/other)
     * - types: 适用的消费场景(['all'] 表示所有场景)
     */
    public const SETTING_KEYS = [
        // 基本信息（所有场景）
        ['key' => 'store_name', 'label' => '店名', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'order_no', 'label' => '订单号', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'customer_name', 'label' => '客户姓名', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'customer_phone', 'label' => '客户电话', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'employee_name', 'label' => '服务人员', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'department', 'label' => '部门', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'payment_method', 'label' => '付款方式', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'print_time', 'label' => '打印时间', 'group' => 'basic', 'types' => ['all']],
        ['key' => 'remark', 'label' => '备注', 'group' => 'basic', 'types' => ['all']],

        // 项目信息
        ['key' => 'item_name', 'label' => '品项名称', 'group' => 'product', 'types' => ['all']],
        ['key' => 'quantity', 'label' => '数量', 'group' => 'product', 'types' => ['all']],
        ['key' => 'original_price', 'label' => '原价', 'group' => 'product', 'types' => ['cash', 'open_card']],
        ['key' => 'discount_price', 'label' => '折后价', 'group' => 'product', 'types' => ['cash', 'open_card']],

        // 金额信息
        ['key' => 'total_amount', 'label' => '合计', 'group' => 'amount', 'types' => ['cash', 'open_card', 'recharge']],
        ['key' => 'discount', 'label' => '折扣', 'group' => 'amount', 'types' => ['cash', 'open_card']],
        ['key' => 'receivable_amount', 'label' => '应收', 'group' => 'amount', 'types' => ['cash', 'open_card', 'recharge']],
        ['key' => 'actual_amount', 'label' => '实收', 'group' => 'amount', 'types' => ['cash', 'open_card', 'recharge']],
        ['key' => 'consumed_amount', 'label' => '消耗金额', 'group' => 'amount', 'types' => ['card_consume']],
        ['key' => 'consumed_times', 'label' => '消耗次数', 'group' => 'amount', 'types' => ['card_consume']],

        // 卡项信息
        ['key' => 'card_name', 'label' => '卡名称', 'group' => 'card', 'types' => ['card_consume', 'open_card', 'recharge']],
        ['key' => 'card_type', 'label' => '卡类型', 'group' => 'card', 'types' => ['card_consume', 'open_card', 'recharge']],
        ['key' => 'card_no', 'label' => '卡号', 'group' => 'card', 'types' => ['open_card', 'recharge']],
        ['key' => 'card_balance', 'label' => '卡余额', 'group' => 'card', 'types' => ['card_consume', 'open_card', 'recharge']],
        ['key' => 'remaining_times', 'label' => '剩余次数', 'group' => 'card', 'types' => ['card_consume', 'open_card', 'recharge']],
        ['key' => 'recharge_amount', 'label' => '充值金额', 'group' => 'card', 'types' => ['recharge']],
        ['key' => 'gift_amount', 'label' => '赠送金额', 'group' => 'card', 'types' => ['recharge']],

        // 门店信息
        ['key' => 'store_address', 'label' => '门店地址', 'group' => 'store', 'types' => ['all']],
        ['key' => 'store_phone', 'label' => '门店电话', 'group' => 'store', 'types' => ['all']],

        // 其他
        ['key' => 'welcome_msg', 'label' => '欢迎语', 'group' => 'other', 'types' => ['all']],
    ];
}
