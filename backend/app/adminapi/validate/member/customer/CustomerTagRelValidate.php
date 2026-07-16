<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerTagRelValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'  => 'required',
        'tag_id'       => 'required',
        'expire_time'  => 'nullable|integer',
    ];

    protected array $messages = [
        'customer_id.required' => '顾客ID必须填写',
        'tag_id.required'      => '标签ID必须填写',
    ];

    protected array $scenes = [
        'store'  => ['customer_id', 'tag_id', 'expire_time'],
        'update' => ['customer_id', 'tag_id', 'expire_time'],
    ];
}
