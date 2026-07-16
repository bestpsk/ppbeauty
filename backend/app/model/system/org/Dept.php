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
 * Official Website: http://www.madong.cn
 */

namespace app\model\system\org;

use app\model\system\admin\Admin;
use core\foundation\base\BaseModel;

/**
 * 部门模型
 *
 * @author Mr.April
 * @since  1.0
 */
class Dept extends BaseModel
{

    /**
     * 数据表主键
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $table = 'sys_dept';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'pid',
        'level',
        'dept_type',
        'code',
        'name',
        'main_leader_id',
        'phone',
        'enabled',
        'sort',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
        'tenant_id',
    ];


    protected $casts = [
        'created_by'     => 'string',
        'id'             => 'string',
        'main_leader_id' => 'string',
        'pid'            => 'string',
        'tenant_id'      => 'string',
        'updated_by'     => 'string',
        'dept_type'      => 'integer',
    ];

    /**
     * 部门名称-搜索器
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

    public function scopePid($query, $value)
    {
        if (!empty($value)) {
            if (is_string($value)) {
                $value = array_map('trim', explode(',', $value));
            }
            if (is_array($value)) {
                $query->whereIn('pid', $value);
            } else {
                $query->where('pid', $value);
            }
        }
    }

    /**
     * 状态-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeStatus($query, $value)
    {
        if ($value !== '') {
            $query->where('status', $value);
        }
    }

    public function leader(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Admin::class, DeptLeader::class, 'dept_id', 'admin_id');
    }

    /**
     * 部门类型-搜索器
     *
     * @param $query
     * @param $value
     */
    public function scopeDeptType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('dept_type', $value);
        }
    }

    /**
     * 门店ID-搜索器（通过中间表 biz_store_dept 过滤）
     */
    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->whereIn('id', function ($q) use ($value) {
                $q->select('dept_id')
                    ->from('biz_store_dept')
                    ->where('store_id', $value);
            });
        }
    }

    /**
     * 关联门店（多对多，通过 biz_store_dept 中间表）
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function stores(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            \app\model\system\store\Store::class,
            'biz_store_dept',
            'dept_id',
            'store_id'
        )->withPivot('is_primary');
    }

}
