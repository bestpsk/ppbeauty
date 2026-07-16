<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 收银订单模型
 */
class CashierOrder extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_order';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'order_no',
        'store_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'is_new_customer',
        'voucher_no',
        'consume_type',
        'total_amount',
        'discount',
        'receivable_amount',
        'paid_amount',
        'debt_amount',
        'payment_method',
        'payment_info',
        'department_id',
        'department_name',
        'status',
        'audit_user_id',
        'audit_user_name',
        'audit_time',
        'order_date',
        'order_time',
        'creator_id',
        'creator_name',
        'remark',
        'original_order_id',
        'refund_record_id',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'                => 'string',
        'tenant_id'         => 'string',
        'store_id'          => 'string',
        'customer_id'       => 'string',
        'department_id'     => 'string',
        'audit_user_id'     => 'string',
        'creator_id'        => 'string',
        'original_order_id' => 'string',
        'refund_record_id'  => 'string',
        'created_by'        => 'string',
        'updated_by'        => 'string',
        'total_amount'      => 'decimal:2',
        'discount'          => 'decimal:2',
        'receivable_amount' => 'decimal:2',
        'paid_amount'       => 'decimal:2',
        'debt_amount'       => 'decimal:2',
        'is_new_customer'   => 'integer',
        'status'            => 'integer',
        'audit_time'        => 'integer',
        'order_time'        => 'integer',
        'created_at'        => 'integer',
        'updated_at'        => 'integer',
        'deleted_at'        => 'integer',
        'payment_info'      => 'array',
    ];

    /**
     * 订单明细
     */
    public function orderItem()
    {
        return $this->hasMany(CashierOrderItem::class, 'order_id', 'id');
    }

    /**
     * 业绩分成
     */
    public function performance()
    {
        return $this->hasMany(CashierOrderPerformance::class, 'order_id', 'id');
    }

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

    public function scopeDepartmentId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('department_id', $value);
        }
    }

    public function scopeStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('status', $value);
        }
    }

    public function scopeConsumeType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('consume_type', $value);
        }
    }

    public function scopeOrderNo($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('order_no', 'like', '%' . $value . '%');
        }
    }

    public function scopeDateStart($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('order_date', '>=', $value);
        }
    }

    public function scopeDateEnd($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('order_date', '<=', $value);
        }
    }
}
