<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\card;

use core\foundation\base\BaseValidate;

class CustomerCardValidate extends BaseValidate
{
    protected array $rules = [
        'def_id'       => 'required|string',
        'cust_id'      => 'nullable|string',
        'card_no'      => 'nullable|string|max:50',
        'sales_emp_id' => 'nullable|string',
        'store_id'     => 'nullable|string',
        'amount'       => 'nullable|numeric|min:0',
        'reason'       => 'nullable|string|max:255',
        'remark'       => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'def_id.required'  => '卡种定义ID必须填写',
        'card_no.max'      => '卡号最多不能超过50个字符',
        'amount.numeric'   => '金额必须是数字',
        'amount.min'       => '金额不能为负数',
        'reason.max'       => '原因最多不能超过255个字符',
        'remark.max'       => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'    => ['def_id', 'cust_id', 'card_no', 'sales_emp_id', 'store_id', 'remark'],
        'recharge' => ['amount'],
        'freeze'   => ['reason'],
        'refund'   => ['reason'],
    ];
}
