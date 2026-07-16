<?php
declare(strict_types=1);

namespace app\adminapi\validate\catalog\service;

use core\foundation\base\BaseValidate;

class ServiceConsumableValidate extends BaseValidate
{
    protected array $rules = [
        'service_id'  => 'required|string|max:32',
        'product_id'  => 'required|string|max:32',
        'dosage'      => 'required|numeric|min:0.001',
        'is_required'  => 'nullable|in:0,1',
        'sort'        => 'nullable|integer',
        'enabled'     => 'required|in:0,1',
        'remark'      => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'service_id.required' => '关联项目必须填写',
        'service_id.string'   => '关联项目必须是字符串',
        'service_id.max'      => '关联项目ID最多不能超过32个字符',
        'product_id.required' => '关联产品必须填写',
        'product_id.string'   => '关联产品必须是字符串',
        'product_id.max'      => '关联产品ID最多不能超过32个字符',
        'dosage.required'     => '消耗数量必须填写',
        'dosage.numeric'      => '消耗数量必须是数字',
        'dosage.min'          => '消耗数量必须大于0',
        'is_required.in'      => '是否必需只能是:0否 1是',
        'enabled.required'    => '启用状态必须填写',
        'enabled.in'          => '启用状态只能是:0禁用 1启用',
        'remark.max'          => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'service_id', 'product_id', 'dosage',
            'is_required', 'sort', 'enabled', 'remark',
        ],
        'update' => [
            'service_id', 'product_id', 'dosage',
            'is_required', 'sort', 'enabled', 'remark',
        ],
    ];
}
