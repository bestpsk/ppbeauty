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
 * 门店-部门关联模型（多对多中间表）
 *
 * 记录门店与部门的关联关系，支持一个部门被多个门店共享、
 * 一个门店关联多个业务部门。
 *
 * @author Mr.April
 * @since  1.0
 */
class StoreDept extends BaseModel
{
    /**
     * 数据表主键
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $table = 'biz_store_dept';

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'dept_id',
        'is_primary',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'         => 'string',
        'tenant_id'  => 'string',
        'store_id'   => 'string',
        'dept_id'    => 'string',
        'is_primary' => 'integer',
    ];

    /**
     * 关联门店
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function store(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id', 'id');
    }

    /**
     * 关联部门
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function dept(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\app\model\system\org\Dept::class, 'dept_id', 'id');
    }
}
