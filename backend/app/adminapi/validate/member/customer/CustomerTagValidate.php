<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerTagValidate extends BaseValidate
{
    protected array $rules = [
        'tag_name'  => 'required|max:50',
        'tag_type'  => 'required|in:1,2',
        'color'     => 'nullable|string|max:20',
        'sort'      => 'nullable|integer',
        'enabled'   => 'required|in:0,1',
    ];

    protected array $messages = [
        'tag_name.required'  => '标签名称必须填写',
        'tag_name.max'       => '标签名称最多不能超过50个字符',
        'tag_type.required'  => '标签类型必须填写',
        'tag_type.in'        => '标签类型只能是:1手动标签 2自动标签',
        'color.max'          => '标签颜色最多不能超过20个字符',
        'enabled.required'   => '启用状态必须填写',
        'enabled.in'         => '启用状态只能是:0禁用 1启用',
    ];

    protected array $scenes = [
        'store'  => ['tag_name', 'tag_type', 'color', 'sort', 'enabled'],
        'update' => ['tag_name', 'tag_type', 'color', 'sort', 'enabled'],
    ];
}
