<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 收银订单明细模型
 */
class CashierOrderItem extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_order_item';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'order_id',
        'store_id',
        'item_type',
        'card_type',
        'item_id',
        'item_name',
        'item_code',
        'quantity',
        'unit_price',
        'total_price',
        'account_price',
        'card_consumption',
        'manual_salary',
        'debt_amount',
        'extra_data',
        'employee_ids',
        'manager_ids',
        'employee_names',
        'manager_names',
        'refund_status',
        'refund_amount',
        'refund_quantity',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'              => 'string',
        'tenant_id'       => 'string',
        'order_id'        => 'string',
        'store_id'        => 'string',
        'item_id'         => 'string',
        'created_by'      => 'string',
        'updated_by'      => 'string',
        'quantity'        => 'decimal:2',
        'unit_price'      => 'decimal:2',
        'total_price'     => 'decimal:2',
        'account_price'   => 'decimal:2',
        'card_consumption'=> 'decimal:2',
        'manual_salary'   => 'decimal:2',
        'debt_amount'     => 'decimal:2',
        'refund_amount'   => 'decimal:2',
        'refund_quantity' => 'decimal:2',
        'refund_status'   => 'integer',
        'extra_data'      => 'array',
        'employee_ids'    => 'array',
        'manager_ids'     => 'array',
        'employee_names'  => 'array',
        'manager_names'   => 'array',
        'created_at'      => 'integer',
        'updated_at'      => 'integer',
        'deleted_at'      => 'integer',
    ];

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(CashierOrder::class, 'order_id', 'id');
    }
}
