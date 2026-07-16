<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerValidate extends BaseValidate
{
    protected array $rules = [
        'customer_no'       => 'nullable|string|max:32',
        'phone'             => 'required|string|max:20',
        'real_name'         => 'nullable|string|max:50',
        'gender'            => 'nullable|in:0,1,2',
        'birthday'          => 'nullable|date',
        'avatar'            => 'nullable|string|max:255',
        'belong_store_id'    => 'required|string',
        'belong_manager_ids' => 'nullable|array',
        'belong_server_ids'  => 'nullable|array',
        'referrer_type'      => 'nullable|in:0,1,2',
        'referrer_id'       => 'nullable|string',
        'channel'           => 'nullable|in:natural,meituan,douyin,referral,offline',
        'status'            => 'nullable|in:1,2,3',
        'loss_reason'       => 'nullable|string|max:255',
        'black_reason'      => 'nullable|string|max:255',
        'last_visit_time'   => 'nullable|integer',
        'total_paid_amount'  => 'nullable|numeric|min:0',
        'total_consume_times' => 'nullable|integer|min:0',
        'remark'            => 'nullable|string|max:500',
        // 动态档案 profile 子表（点号语法）
        'profile'                       => 'nullable|array',
        'profile.skin_type'             => 'nullable|string|max:50',
        'profile.hair_type'             => 'nullable|string|max:50',
        'profile.allergy_history'       => 'nullable|string|max:500',
        'profile.medical_history'       => 'nullable|string|max:500',
        'profile.cosmetology_history'   => 'nullable|string|max:1000',
    ];

    protected array $messages = [
        'phone.required'    => '手机号必须填写',
        'belong_store_id.required' => '归属门店必须选择',
        'phone.max'         => '手机号最多20个字符',
        'real_name.max'      => '真实姓名最多50个字符',
        'gender.in'          => '性别只能是:0未知 1男 2女',
        'birthday.date'     => '生日格式不正确',
        'referrer_type.in'  => '推荐人类型只能是:0无 1顾客 2员工',
        'channel.in'        => '获客渠道只能是:natural/meituan/douyin/referral/offline',
        'status.in'          => '状态只能是:1正常 2流失 3黑名单',
        'remark.max'         => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'customer_no', 'phone', 'real_name', 'gender', 'birthday', 'avatar',
            'belong_store_id', 'belong_manager_ids', 'belong_server_ids',
            'referrer_type', 'referrer_id', 'channel', 'status',
            'loss_reason', 'black_reason', 'last_visit_time',
            'total_paid_amount', 'total_consume_times', 'remark',
            'profile', 'profile.skin_type', 'profile.hair_type',
            'profile.allergy_history', 'profile.medical_history', 'profile.cosmetology_history',
        ],
        'update' => [
            'customer_no', 'phone', 'real_name', 'gender', 'birthday', 'avatar',
            'belong_store_id', 'belong_manager_ids', 'belong_server_ids',
            'referrer_type', 'referrer_id', 'channel', 'status',
            'loss_reason', 'black_reason', 'last_visit_time',
            'total_paid_amount', 'total_consume_times', 'remark',
            'profile', 'profile.skin_type', 'profile.hair_type',
            'profile.allergy_history', 'profile.medical_history', 'profile.cosmetology_history',
        ],
    ];
}
