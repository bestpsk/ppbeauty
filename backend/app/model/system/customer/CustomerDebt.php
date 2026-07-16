<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客欠款台账模型
 */
class CustomerDebt extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_debt';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'debt_type',
        'related_id',
        'total_amount',
        'paid_amount',
        'due_date',
        'status',
        'operator_id',
        'remark',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'           => 'string',
        'tenant_id'    => 'string',
        'customer_id'  => 'string',
        'related_id'   => 'string',
        'operator_id'  => 'string',
        'created_by'   => 'string',
        'updated_by'   => 'string',
        'total_amount' => 'decimal:2',
        'paid_amount'  => 'decimal:2',
        'debt_type'    => 'integer',
        'status'       => 'integer',
        'created_at'   => 'integer',
        'updated_at'   => 'integer',
        'deleted_at'   => 'integer',
    ];

    /**
     * 关联顾客
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }
}
