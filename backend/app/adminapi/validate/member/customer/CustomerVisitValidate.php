<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerVisitValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'      => 'required',
        'visit_type'       => 'required|in:1,2,3,4',
        'satisfaction'     => 'nullable|in:0,1,2,3,4,5',
        'visit_time'       => 'required',
        'content'          => 'nullable|string|max:1000',
        'next_visit_time'  => 'nullable',
    ];

    protected array $messages = [
        'customer_id.required'  => '顾客ID必须填写',
        'visit_type.required'   => '回访类型必须填写',
        'visit_type.in'         => '回访类型只能是:1售前跟进 2售后关怀 3流失召回 4投诉处理',
        'satisfaction.in'       => '满意度只能是0-5',
        'visit_time.required'   => '回访时间必须填写',
        'content.max'           => '回访内容最多不能超过1000个字符',
    ];

    protected array $scenes = [
        'store'  => ['customer_id', 'visit_type', 'satisfaction', 'visit_time', 'content', 'next_visit_time'],
        'update' => ['customer_id', 'visit_type', 'satisfaction', 'visit_time', 'content', 'next_visit_time'],
    ];
}
