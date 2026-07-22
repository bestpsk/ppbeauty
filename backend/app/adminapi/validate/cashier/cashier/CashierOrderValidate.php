<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\cashier;

use core\foundation\base\BaseValidate;

class CashierOrderValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'    => 'required',
        'department_id'  => 'required',
        'consume_type'   => 'required|in:cash,open_card,recharge,card_consume,repay,refund,deposit',
        'total_amount'   => 'required|numeric|min:0',
        'paid_amount'    => 'required|numeric|min:0',
        'payment_method' => 'required|in:cash,wechat,alipay,bank,combined,group_buy,card',
        'items'          => 'required|array',
        'discount'       => 'nullable|numeric|min:0|max:100',
        'remark'         => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'customer_id.required'    => '顾客ID必须填写',
        'department_id.required'  => '部门ID必须填写',
        'consume_type.required'   => '消费类型必须填写',
        'consume_type.in'         => '消费类型只能是:cash,open_card,recharge,card_consume,repay,refund,deposit',
        'total_amount.required'   => '订单总金额必须填写',
        'total_amount.numeric'    => '订单总金额必须是数字',
        'total_amount.min'        => '订单总金额不能为负数',
        'paid_amount.required'    => '实付金额必须填写',
        'paid_amount.numeric'     => '实付金额必须是数字',
        'paid_amount.min'         => '实付金额不能为负数',
        'payment_method.required' => '支付方式必须填写',
        'payment_method.in'       => '支付方式只能是:cash,wechat,alipay,bank,combined,group_buy,card',
        'items.required'          => '订单明细不能为空',
        'items.array'             => '订单明细格式不正确',
        'discount.numeric'        => '折扣必须是数字',
        'discount.min'            => '折扣不能小于0',
        'discount.max'            => '折扣不能大于100',
        'remark.string'           => '备注必须是字符串',
        'remark.max'              => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => ['customer_id', 'department_id', 'consume_type', 'total_amount', 'paid_amount', 'payment_method', 'items', 'discount', 'remark'],
        'update' => ['customer_id', 'department_id', 'consume_type', 'total_amount', 'paid_amount', 'payment_method', 'items', 'discount', 'remark'],
        'audit'  => [],
        'cancel' => [],
    ];
}
