<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace app\adminapi\validate\system\store;

use core\foundation\base\BaseValidate;

class StoreValidate extends BaseValidate
{
    /**
     * 定义验证规则
     */
    protected array $rules = [
        'code'                => 'required|alphaDash|max:50',
        'name'                => 'required|max:100',
        'store_type'          => 'required|in:1,2,3',
        'business_status'    => 'required|in:1,2,3',
        'enabled'             => 'required|in:0,1',
        'contact_phone'      => 'nullable|string|max:20',
        'business_hours_start' => 'nullable|string|max:10',
        'business_hours_end'   => 'nullable|string|max:10',
        'multi_dept_cashier'  => 'nullable|in:0,1',
        'cross_store_member'  => 'nullable|in:0,1',
        'tenant_id'           => 'required',
        'start_time'          => 'nullable',
        'expire_time'         => 'nullable',
    ];

    /**
     * 定义错误信息
     */
    protected array $messages = [
        'code.required'          => '门店编码必须填写',
        'code.alphaDash'         => '门店编码只能由英文字母、数字、破折号、下划线组成',
        'code.max'               => '门店编码最多不能超过50个字符',
        'name.required'          => '门店名称必须填写',
        'name.max'               => '门店名称最多不能超过100个字符',
        'store_type.required'    => '门店类型必须填写',
        'store_type.in'          => '门店类型只能是:1直营 2加盟 3联营',
        'business_status.required' => '营业状态必须填写',
        'business_status.in'     => '营业状态只能是:1开业 2停业 3装修中',
        'enabled.required'       => '启用状态必须填写',
        'enabled.in'             => '启用状态只能是:0禁用 1启用',
        'contact_phone.phone'    => '联系电话格式不正确',
        'multi_dept_cashier.in'  => '多部门收银开关只能是:0关 1开',
        'cross_store_member.in'  => '会员跨店通用只能是:0关 1开',
    ];

    /**
     * 定义场景
     * store 场景包含 tenant_id/start_time/expire_time（平台端创建门店时必填）
     * update 场景不含这些字段，防止租户篡改归属和时效
     */
    protected array $scenes = [
        'store'  => [
            'code',
            'name',
            'store_type',
            'business_status',
            'enabled',
            'contact_phone',
            'business_hours_start',
            'business_hours_end',
            'multi_dept_cashier',
            'cross_store_member',
            'tenant_id',
            'start_time',
            'expire_time',
        ],
        'update' => [
            'code',
            'name',
            'store_type',
            'business_status',
            'enabled',
            'contact_phone',
            'business_hours_start',
            'business_hours_end',
            'multi_dept_cashier',
            'cross_store_member',
        ],
    ];
}
