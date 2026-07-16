<?php
declare(strict_types=1);

namespace app\adminapi\validate\catalog\supplier;

use core\foundation\base\BaseValidate;

class SupplierValidate extends BaseValidate
{
    protected array $rules = [
        'code'               => 'required|alphaDash|max:50',
        'name'               => 'required|max:100',
        'supplier_type'      => 'required|in:1,2,3',
        'contact_person'     => 'nullable|string|max:50',
        'contact_phone'      => 'nullable|string|max:20',
        'bank_name'          => 'nullable|string|max:100',
        'bank_account'       => 'nullable|string|max:50',
        'settlement_cycle'   => 'nullable|in:1,2,3,4',
        'supply_categories'  => 'nullable|string|max:255',
        'cooperation_status' => 'required|in:1,2,3',
        'remark'              => 'nullable|string|max:500',
        'sort'               => 'nullable|integer',
        'enabled'            => 'required|in:0,1',
    ];

    protected array $messages = [
        'code.required'           => '供应商编码必须填写',
        'code.alphaDash'          => '供应商编码只能由英文字母、数字、破折号、下划线组成',
        'code.max'                => '供应商编码最多不能超过50个字符',
        'name.required'           => '供应商名称必须填写',
        'name.max'                => '供应商名称最多不能超过100个字符',
        'supplier_type.required'  => '供应商类型必须填写',
        'supplier_type.in'        => '供应商类型只能是:1耗材 2仪器 3美妆',
        'cooperation_status.required' => '合作状态必须填写',
        'cooperation_status.in'   => '合作状态只能是:1合作中 2已停用 3黑名单',
        'enabled.required'        => '启用状态必须填写',
        'enabled.in'              => '启用状态只能是:0禁用 1启用',
    ];

    protected array $scenes = [
        'store'  => [
            'code',
            'name',
            'supplier_type',
            'contact_person',
            'contact_phone',
            'bank_name',
            'bank_account',
            'settlement_cycle',
            'supply_categories',
            'cooperation_status',
            'remark',
            'sort',
            'enabled',
        ],
        'update' => [
            'code',
            'name',
            'supplier_type',
            'contact_person',
            'contact_phone',
            'bank_name',
            'bank_account',
            'settlement_cycle',
            'supply_categories',
            'cooperation_status',
            'remark',
            'sort',
            'enabled',
        ],
    ];
}
