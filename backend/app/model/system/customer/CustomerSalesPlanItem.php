<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;

/**
 * 顾客开单方案明细子表模型
 */
class CustomerSalesPlanItem extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_customer_sales_plan_item';

    protected $appends = ['created_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'sales_plan_id',
        'item_type',
        'item_name',
        'unit_price',
        'quantity',
        'subtotal',
        'remark',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'sales_plan_id' => 'string',
        'unit_price'    => 'decimal:2',
        'quantity'      => 'integer',
        'subtotal'      => 'decimal:2',
    ];

    /**
     * 关联开单方案主表
     */
    public function salesPlan()
    {
        return $this->belongsTo(CustomerSalesPlan::class, 'sales_plan_id', 'id');
    }
}
