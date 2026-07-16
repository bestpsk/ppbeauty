<?php
declare(strict_types=1);

namespace app\adminapi\validate\catalog\service;

use core\foundation\base\BaseValidate;

class ServiceValidate extends BaseValidate
{
    protected array $rules = [
        'code'             => 'required|alphaDash|max:64',
        'name'             => 'required|max:128',
        'category_id'      => 'required|integer',
        'dept_id'          => 'required|string|max:32',
        'standard_price'   => 'required|numeric|min:0',
        'duration'         => 'nullable|integer|min:0',
        'commission_type'  => 'required|in:1,2',
        'commission_value' => 'nullable|numeric|min:0',
        'is_bookable'      => 'nullable|in:0,1',
        'is_discountable'  => 'nullable|in:0,1',
        'image'            => 'nullable|string|max:255',
        'description'      => 'nullable|string|max:2000',
        'sort'             => 'nullable|integer',
        'enabled'          => 'required|in:0,1',
        'remark'           => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'code.required'            => '项目编码必须填写',
        'code.alphaDash'           => '项目编码只能由英文字母、数字、破折号、下划线组成',
        'code.max'                 => '项目编码最多不能超过64个字符',
        'name.required'            => '项目名称必须填写',
        'name.max'                 => '项目名称最多不能超过128个字符',
        'category_id.required'     => '项目分类必须填写',
        'category_id.integer'      => '项目分类必须是整数',
        'dept_id.required'         => '归属部门必须填写',
        'standard_price.required'  => '标准价必须填写',
        'standard_price.numeric'   => '标准价必须是数字',
        'standard_price.min'       => '标准价不能小于0',
        'commission_type.required' => '提成方式必须填写',
        'commission_type.in'       => '提成方式只能是:1比例 2固定',
        'is_bookable.in'           => '是否可预约只能是:0否 1是',
        'is_discountable.in'       => '是否参与折扣只能是:0否 1是',
        'enabled.required'         => '启用状态必须填写',
        'enabled.in'               => '启用状态只能是:0禁用 1启用',
        'remark.max'               => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'code', 'name', 'category_id', 'dept_id', 'standard_price',
            'duration', 'commission_type', 'commission_value',
            'is_bookable', 'is_discountable', 'image', 'description',
            'sort', 'enabled', 'remark',
        ],
        'update' => [
            'code', 'name', 'category_id', 'dept_id', 'standard_price',
            'duration', 'commission_type', 'commission_value',
            'is_bookable', 'is_discountable', 'image', 'description',
            'sort', 'enabled', 'remark',
        ],
    ];
}
