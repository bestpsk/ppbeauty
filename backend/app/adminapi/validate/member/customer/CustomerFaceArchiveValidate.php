<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerFaceArchiveValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id' => 'required',
    ];

    protected array $messages = [
        'customer_id.required' => '顾客ID必须填写',
    ];

    protected array $scenes = [
        'store'  => ['customer_id'],
        'update' => ['customer_id'],
    ];
}
