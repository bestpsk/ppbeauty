<?php
declare(strict_types=1);

namespace app\adminapi\validate\hr\employee;

use core\foundation\base\BaseValidate;

class EmployeeValidate extends BaseValidate
{
    protected array $rules = [
        'employee_no'       => 'nullable|alphaDash|max:50',
        'real_name'         => 'nullable|max:50',
        'nick_name'         => 'nullable|string|max:50',
        'sex'               => 'nullable|in:0,1,2',
        'birthday'          => 'nullable|string|max:20',
        'mobile_phone'      => 'nullable|string|max:20',
        'email'             => 'nullable|string|max:100',
        'store_id'          => 'nullable|string',
        'employment_status' => 'nullable|in:1,2,3',
        'hire_date'         => 'nullable|string|max:20',
        'leave_date'         => 'nullable|string|max:20',
        'is_bookable'       => 'nullable|in:0,1',
        'user_name'         => 'nullable|string|max:50',
        'password'          => 'nullable|string|min:6',
        'enabled'           => 'nullable|in:0,1',
        'remark'            => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'real_name.required'         => '员工姓名必须填写',
        'real_name.max'              => '员工姓名最多不能超过50个字符',
        'employment_status.required' => '在职状态必须填写',
        'employment_status.in'       => '在职状态只能是:1在职 2试用期 3离职',
        'enabled.required'           => '启用状态必须填写',
        'enabled.in'                 => '启用状态只能是:0禁用 1启用',
        'employee_no.alphaDash'      => '工号只能由英文字母、数字、破折号、下划线组成',
        'password.min'               => '密码至少6个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'employee_no',
            'real_name',
            'nick_name',
            'sex',
            'birthday',
            'mobile_phone',
            'email',
            'store_id',
            'employment_status',
            'hire_date',
            'leave_date',
            'is_bookable',
            'user_name',
            'password',
            'enabled',
            'remark',
        ],
        'update' => [
            'employee_no',
            'real_name',
            'nick_name',
            'sex',
            'birthday',
            'mobile_phone',
            'email',
            'store_id',
            'employment_status',
            'hire_date',
            'leave_date',
            'is_bookable',
            'user_name',
            'password',
            'enabled',
            'remark',
        ],
    ];
}
