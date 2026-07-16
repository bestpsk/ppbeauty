<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客开单方案模型
 */
class CustomerSalesPlan extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_sales_plan';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'plan_name',
        'plan_type',
        'plan_goal',
        'total_amount',
        'discount_amount',
        'actual_amount',
        'customer_feedback',
        'is_deal',
        'status',
        'sales_id',
        'sales_name',
        'remark',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'              => 'string',
        'tenant_id'       => 'string',
        'customer_id'     => 'string',
        'total_amount'    => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'actual_amount'   => 'decimal:2',
        'is_deal'         => 'integer',
        'status'          => 'integer',
        'sales_id'        => 'string',
    ];

    /**
     * 关联方案明细子表
     */
    public function items()
    {
        return $this->hasMany(CustomerSalesPlanItem::class, 'sales_plan_id', 'id');
    }

    /**
     * 关联顾客
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function scopeCustomerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('customer_id', $value);
        }
    }

    public function scopeStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('status', $value);
        }
    }

    public function scopeIsDeal($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('is_deal', $value);
        }
    }

    public function scopeSalesId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('sales_id', $value);
        }
    }
}
