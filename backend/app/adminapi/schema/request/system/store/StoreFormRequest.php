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

namespace app\adminapi\schema\request\system\store;

use app\schema\request\BaseFormRequest;
use OpenApi\Attributes as OA;
use WebmanTech\DTO\Attributes\ValidationRules;

#[OA\Schema(
    title: '门店表单',
    description: '门店创建和编辑接口共用的表单请求参数'
)]
class StoreFormRequest extends BaseFormRequest
{
    #[OA\Property(
        description: '门店ID',
        type: 'string',
        example: '246964377436553216',
        nullable: false
    )]
    #[ValidationRules(rules: 'required|string')]
    public string|int|null $id;

    #[OA\Property(
        description: '门店编码(同租户内唯一)',
        type: 'string',
        example: 'STORE001',
        nullable: false
    )]
    #[ValidationRules(rules: 'required|string|max:50|alpha_dash')]
    public string $code;

    #[OA\Property(
        description: '门店名称',
        type: 'string',
        example: '美丽佳人美容院(总店)',
        nullable: false
    )]
    #[ValidationRules(rules: 'required|string|max:100')]
    public string $name;

    #[OA\Property(
        description: '门店类型:1直营 2加盟 3联营',
        type: 'integer',
        enum: [1, 2, 3],
        example: 1,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|in:1,2,3')]
    public int $store_type;

    #[OA\Property(
        description: '联系人',
        type: 'string',
        example: '张三',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:50')]
    public ?string $contact_person = null;

    #[OA\Property(
        description: '联系电话',
        type: 'string',
        example: '13800138000',
        nullable: true
    )]
    #[ValidationRules(rules: 'phone|nullable')]
    public ?string $contact_phone = null;

    #[OA\Property(
        description: '省份',
        type: 'string',
        example: '广东省',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:50')]
    public ?string $province = null;

    #[OA\Property(
        description: '城市',
        type: 'string',
        example: '深圳市',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:50')]
    public ?string $city = null;

    #[OA\Property(
        description: '区县',
        type: 'string',
        example: '南山区',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:50')]
    public ?string $district = null;

    #[OA\Property(
        description: '详细地址',
        type: 'string',
        example: '科技园南区T3栋301',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:255')]
    public ?string $address = null;

    #[OA\Property(
        description: '经度',
        type: 'number',
        format: 'float',
        example: 113.946123,
        nullable: true
    )]
    #[ValidationRules(rules: 'numeric|nullable')]
    public ?float $longitude = null;

    #[OA\Property(
        description: '纬度',
        type: 'number',
        format: 'float',
        example: 22.537812,
        nullable: true
    )]
    #[ValidationRules(rules: 'numeric|nullable')]
    public ?float $latitude = null;

    #[OA\Property(
        description: '营业开始时间(HH:mm)',
        type: 'string',
        example: '09:00',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:10')]
    public ?string $business_hours_start = null;

    #[OA\Property(
        description: '营业结束时间(HH:mm)',
        type: 'string',
        example: '22:00',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:10')]
    public ?string $business_hours_end = null;

    #[OA\Property(
        description: '营业状态:1开业 2停业 3装修中',
        type: 'integer',
        enum: [1, 2, 3],
        example: 1,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|in:1,2,3')]
    public int $business_status;

    #[OA\Property(
        description: '多部门收银开关:0关 1开',
        type: 'integer',
        enum: [0, 1],
        example: 0,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|in:0,1')]
    public int $multi_dept_cashier;

    #[OA\Property(
        description: '会员跨店通用:0关 1开',
        type: 'integer',
        enum: [0, 1],
        example: 0,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|in:0,1')]
    public int $cross_store_member;

    #[OA\Property(
        description: '支付渠道配置{cash:1,wechat:1,alipay:1,bank:0}',
        type: 'object',
        properties: [
            new OA\Property(property: 'cash', type: 'integer', example: 1),
            new OA\Property(property: 'wechat', type: 'integer', example: 1),
            new OA\Property(property: 'alipay', type: 'integer', example: 1),
            new OA\Property(property: 'bank', type: 'integer', example: 0),
        ],
        nullable: true
    )]
    #[ValidationRules(rules: 'array|nullable')]
    public ?array $payment_config = null;

    #[OA\Property(
        description: '收银打印模板ID(预留)',
        type: 'string',
        example: null,
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable')]
    public ?string $print_template_id = null;

    #[OA\Property(
        description: '门店图片',
        type: 'string',
        example: 'https://example.com/store.jpg',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable|max:255')]
    public ?string $image = null;

    #[OA\Property(
        description: '排序号',
        type: 'integer',
        example: 100,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|integer|min:0|max:9999')]
    public int $sort;

    #[OA\Property(
        description: '启用状态(0:禁用,1:启用)',
        type: 'integer',
        enum: [0, 1],
        example: 1,
        nullable: false
    )]
    #[ValidationRules(rules: 'required|in:0,1')]
    public int $enabled;

    #[OA\Property(
        description: '备注',
        type: 'string',
        example: '总店',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|nullable')]
    public ?string $remark = null;
}
