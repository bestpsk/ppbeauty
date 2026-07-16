<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;

/**
 * 顾客标签关联模型
 */
class CustomerTagRel extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_customer_tag_rel';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'tag_id',
        'expire_time',
        'created_at',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'customer_id' => 'string',
        'tag_id'      => 'string',
        'expire_time' => 'integer',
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
     * 关联标签
     */
    public function tag()
    {
        return $this->belongsTo(CustomerTag::class, 'tag_id', 'id');
    }
}
