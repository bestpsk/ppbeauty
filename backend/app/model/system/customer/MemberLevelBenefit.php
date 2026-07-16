<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;

/**
 * 会员等级权益模型
 *
 * 定义等级对应的折扣、优惠券、项目优先级等权益
 */
class MemberLevelBenefit extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_member_level_benefit';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'level_id',
        'benefit_type',
        'benefit_value',
        'exclude_service_ids',
        'created_at',
    ];

    protected $casts = [
        'id'         => 'string',
        'tenant_id'  => 'string',
        'level_id'   => 'string',
        'created_at'=> 'integer',
    ];

    /**
     * 关联会员等级
     */
    public function level()
    {
        return $this->belongsTo(MemberLevel::class, 'level_id', 'id');
    }
}
