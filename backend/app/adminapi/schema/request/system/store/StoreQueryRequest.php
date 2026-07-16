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
 * Official Website: http://madong.tech
 */

namespace app\adminapi\schema\request\system\store;

use app\schema\request\BaseQueryRequest;
use OpenApi\Attributes as OA;
use WebmanTech\DTO\Attributes\ValidationRules;

#[OA\Schema(
    title: '门店列表查询请求',
    description: '门店列表接口的查询过滤参数'
)]
class StoreQueryRequest extends BaseQueryRequest
{
    #[OA\Property(
        description: '门店编码',
        type: 'string',
        example: 'STORE001',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|max:50|nullable')]
    public ?string $code = null;

    #[OA\Property(
        description: '门店名称',
        type: 'string',
        example: '美丽佳人',
        nullable: true
    )]
    #[ValidationRules(rules: 'string|max:100|nullable')]
    public ?string $name = null;

    #[OA\Property(
        description: '门店类型:1直营 2加盟 3联营',
        type: 'integer',
        enum: [1, 2, 3],
        example: 1,
        nullable: true
    )]
    #[ValidationRules(rules: 'in:1,2,3|nullable')]
    public ?int $store_type = null;

    #[OA\Property(
        description: '营业状态:1开业 2停业 3装修中',
        type: 'integer',
        enum: [1, 2, 3],
        example: 1,
        nullable: true
    )]
    #[ValidationRules(rules: 'in:1,2,3|nullable')]
    public ?int $business_status = null;

    #[OA\Property(
        description: '启用状态(0:禁用,1:启用)',
        type: 'integer',
        enum: [0, 1],
        example: 1,
        nullable: true
    )]
    #[ValidationRules(rules: 'in:0,1|nullable')]
    public ?int $enabled = null;

    #[OA\Property(
        description: '排序字段',
        type: 'string',
        default: 'sort asc',
        example: 'sort asc'
    )]
    #[ValidationRules(rules: 'string|nullable')]
    public ?string $order = null;

    #[OA\Property(
        description: '返回数据格式(normal|select)',
        type: 'string',
        default: 'normal',
        enum: ['normal', 'select'],
        example: 'normal'
    )]
    #[ValidationRules(rules: 'in:normal,select|nullable')]
    public ?string $format = null;
}
