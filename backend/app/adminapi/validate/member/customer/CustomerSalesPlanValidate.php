<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerSalesPlanValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'      => 'required',
        'plan_name'        => 'required',
        'plan_type'        => 'nullable|string|max:30',
        'total_amount'     => 'nullable|numeric|min:0',
        'discount_amount'  => 'nullable|numeric|min:0',
        'actual_amount'    => 'nullable|numeric|min:0',
        'is_deal'          => 'nullable|in:0,1',
        'status'           => 'nullable|in:0,1,2,3',
        'sales_id'         => 'nullable',
        'sales_name'       => 'nullable|string|max:100',
        'remark'           => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'customer_id.required' => '顾客ID必须填写',
        'plan_name.required'   => '方案名称必须填写',
        'total_amount.numeric' => '方案总金额必须是数字',
        'total_amount.min'     => '方案总金额不能为负数',
        'status.in'            => '状态只能是:0草稿 1已提交 2已成交 3已失效',
        'is_deal.in'           => '是否成交只能是:0否 1是',
        'remark.max'           => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => ['customer_id', 'plan_name', 'plan_type', 'total_amount', 'discount_amount', 'actual_amount', 'is_deal', 'status', 'sales_id', 'sales_name', 'remark'],
        'update' => ['customer_id', 'plan_name', 'plan_type', 'total_amount', 'discount_amount', 'actual_amount', 'is_deal', 'status', 'sales_id', 'sales_name', 'remark'],
    ];
}
