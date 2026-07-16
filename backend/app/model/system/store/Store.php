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

namespace app\model\system\store;

use core\foundation\base\BaseModel;

/**
 * 门店模型
 *
 * 美业门店管理基础表，作为未来员工、顾客、收银模块的底层依赖
 *
 * @author Mr.April
 * @since  1.0
 */
class Store extends BaseModel
{
    /**
     * 数据表主键
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $table = 'biz_store';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'start_time',
        'expire_time',
        'code',
        'name',
        'store_type',
        'contact_person',
        'contact_phone',
        'province',
        'city',
        'district',
        'address',
        'longitude',
        'latitude',
        'business_hours_start',
        'business_hours_end',
        'business_status',
        'multi_dept_cashier',
        'cross_store_member',
        'payment_config',
        'print_template_id',
        'image',
        'sort',
        'enabled',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'                 => 'string',
        'tenant_id'          => 'string',
        'print_template_id'  => 'string',
        'created_by'         => 'string',
        'updated_by'         => 'string',
        'payment_config'     => 'array',
        'longitude'          => 'float',
        'latitude'           => 'float',
    ];

    /**
     * 门店名称-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeName($query, $value)
    {
        if (!empty($value)) {
            $query->where('name', 'like', $value . '%');
        }
    }

    /**
     * 门店编码-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeCode($query, $value)
    {
        if (!empty($value)) {
            $query->where('code', $value);
        }
    }

    /**
     * 门店类型-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeStoreType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('store_type', $value);
        }
    }

    /**
     * 营业状态-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeBusinessStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('business_status', $value);
        }
    }

    /**
     * 启用状态-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }

    /**
     * 关联部门（多对多，通过 biz_store_dept 中间表）
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function depts(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            \app\model\system\org\Dept::class,
            'biz_store_dept',
            'store_id',
            'dept_id'
        )->withPivot('is_primary');
    }
}
