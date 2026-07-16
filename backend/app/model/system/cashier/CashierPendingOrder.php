<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 收银挂单模型
 */
class CashierPendingOrder extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_pending_order';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'customer_id',
        'customer_name',
        'cashier_data',
        'creator_id',
        'creator_name',
        'service_id',
        'order_type',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'store_id'      => 'string',
        'customer_id'   => 'string',
        'creator_id'    => 'string',
        'service_id'    => 'string',
        'cashier_data'  => 'array',
        'created_at'    => 'integer',
        'updated_at'    => 'integer',
        'deleted_at'    => 'integer',
    ];

    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('store_id', $value);
        }
    }

    public function scopeCustomerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('customer_id', $value);
        }
    }

    public function scopeOrderType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('order_type', $value);
        }
    }
}
