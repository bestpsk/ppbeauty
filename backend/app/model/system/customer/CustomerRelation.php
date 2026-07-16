<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客家属关系模型
 */
class CustomerRelation extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_relation';

    protected $fillable = [
        'id',
        'tenant_id',
        'main_customer_id',
        'sub_customer_id',
        'relation_type',
        'share_card',
        'share_bill',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'                => 'string',
        'tenant_id'         => 'string',
        'main_customer_id'  => 'string',
        'sub_customer_id'   => 'string',
        'share_card'        => 'integer',
        'share_bill'        => 'integer',
    ];

    /**
     * 关联主顾客
     */
    public function mainCustomer()
    {
        return $this->belongsTo(Customer::class, 'main_customer_id', 'id');
    }

    /**
     * 关联家属顾客
     */
    public function subCustomer()
    {
        return $this->belongsTo(Customer::class, 'sub_customer_id', 'id');
    }

    public function scopeMainCustomerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('main_customer_id', $value);
        }
    }

    public function scopeRelationType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('relation_type', $value);
        }
    }
}
