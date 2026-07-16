<?php
declare(strict_types=1);

namespace app\adminapi\validate\cashier\cashier;

use core\foundation\base\BaseValidate;

class CashierPendingOrderValidate extends BaseValidate
{
    protected array $rules = [
        'cashier_data' => 'required',
        'order_type'   => 'required|in:cash,open-card,recharge-card,card-consumption',
        'customer_id'  => 'nullable',
        'store_id'     => 'required',
    ];

    protected array $messages = [
        'cashier_data.required' => '挂单数据不能为空',
        'order_type.required'   => '订单类型必须填写',
        'order_type.in'         => '订单类型只能是:cash,open-card,recharge-card,card-consumption',
        'store_id.required'     => '门店ID必须填写',
    ];

    protected array $scenes = [
        'store'  => ['cashier_data', 'order_type', 'customer_id', 'store_id'],
        'update' => ['cashier_data', 'order_type', 'customer_id', 'store_id'],
    ];
}
