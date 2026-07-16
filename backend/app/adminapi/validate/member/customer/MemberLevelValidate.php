<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class MemberLevelValidate extends BaseValidate
{
    protected array $rules = [
        'level_name'         => 'required|max:50',
        'upgrade_type'       => 'required|in:1,2,3',
        'upgrade_value'      => 'required|numeric|min:0',
        'discount_rate'      => 'nullable|numeric|min:0|max:1',
        'is_auto_upgrade'    => 'nullable|in:0,1',
        'is_auto_downgrade'  => 'nullable|in:0,1',
        'sort'               => 'nullable|integer',
        'enabled'            => 'required|in:0,1',
        'remark'             => 'nullable|string|max:500',
        'benefits'           => 'nullable|array',
    ];

    protected array $messages = [
        'level_name.required'         => '等级名称必须填写',
        'level_name.max'              => '等级名称最多不能超过50个字符',
        'upgrade_type.required'       => '升级规则必须填写',
        'upgrade_type.in'             => '升级规则只能是:1累计实付 2消费次数 3充值总额',
        'upgrade_value.required'      => '升级阈值必须填写',
        'upgrade_value.numeric'       => '升级阈值必须是数字',
        'upgrade_value.min'           => '升级阈值不能为负数',
        'discount_rate.numeric'       => '折扣率必须是数字',
        'discount_rate.min'           => '折扣率不能为负数',
        'discount_rate.max'           => '折扣率不能超过1',
        'is_auto_upgrade.in'          => '是否自动升级只能是:0否 1是',
        'is_auto_downgrade.in'        => '是否自动降级只能是:0否 1是',
        'enabled.required'            => '启用状态必须填写',
        'enabled.in'                  => '启用状态只能是:0禁用 1启用',
        'remark.max'                  => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'level_name', 'upgrade_type', 'upgrade_value', 'discount_rate',
            'is_auto_upgrade', 'is_auto_downgrade',
            'sort', 'enabled', 'remark', 'benefits',
        ],
        'update' => [
            'level_name', 'upgrade_type', 'upgrade_value', 'discount_rate',
            'is_auto_upgrade', 'is_auto_downgrade',
            'sort', 'enabled', 'remark', 'benefits',
        ],
    ];
}
