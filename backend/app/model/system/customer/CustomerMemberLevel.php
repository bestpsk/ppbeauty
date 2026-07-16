<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;

/**
 * 顾客会员等级关联模型
 *
 * 记录顾客获得等级、有效期等信息
 */
class CustomerMemberLevel extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_customer_member_level';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'level_id',
        'obtain_time',
        'expire_time',
        'operator_id',
        'remark',
        'created_at',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'customer_id' => 'string',
        'level_id'    => 'string',
        'obtain_time' => 'integer',
        'expire_time' => 'integer',
        'operator_id' => 'string',
        'created_at'  => 'integer',
    ];

    /**
     * 关联顾客
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    /**
     * 关联会员等级
     */
    public function level()
    {
        return $this->belongsTo(MemberLevel::class, 'level_id', 'id');
    }
}
