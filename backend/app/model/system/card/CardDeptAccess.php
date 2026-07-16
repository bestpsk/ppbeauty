<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 时效卡部门权限模型
 *
 * 记录时效卡可使用的部门及次数限制
 *
 * @author Mr.April
 * @since  1.0
 */
class CardDeptAccess extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_card_dept_access';

    protected $fillable = [
        'id',
        'tenant_id',
        'card_id',
        'dept_id',
        'limit_times',
        'used_times',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'           => 'string',
        'tenant_id'    => 'string',
        'card_id'      => 'string',
        'dept_id'      => 'string',
        'limit_times'  => 'integer',
        'used_times'   => 'integer',
    ];

    /**
     * 关联顾客持卡
     */
    public function card()
    {
        return $this->belongsTo(CustomerCard::class, 'card_id', 'id');
    }
}
