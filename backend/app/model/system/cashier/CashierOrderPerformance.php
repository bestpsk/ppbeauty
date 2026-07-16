<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;

/**
 * 收银订单业绩分成模型
 */
class CashierOrderPerformance extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_order_performance';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'order_id',
        'order_item_id',
        'store_id',
        'person_type',
        'employee_id',
        'employee_name',
        'department_id',
        'department_name',
        'item_type',
        'item_id',
        'item_name',
        'ratio',
        'sales_performance',
        'commissionable_performance',
        'performance_wage',
        'consumption',
        'manual_wage',
        'project_count',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'                       => 'string',
        'tenant_id'                => 'string',
        'order_id'                 => 'string',
        'order_item_id'            => 'string',
        'store_id'                 => 'string',
        'employee_id'              => 'string',
        'department_id'            => 'string',
        'item_id'                  => 'string',
        'sales_performance'        => 'decimal:2',
        'commissionable_performance'=> 'decimal:2',
        'performance_wage'         => 'decimal:2',
        'consumption'              => 'decimal:2',
        'manual_wage'              => 'decimal:2',
        'ratio'                    => 'decimal:2',
        'project_count'            => 'decimal:2',
        'created_at'               => 'integer',
        'updated_at'               => 'integer',
    ];

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(CashierOrder::class, 'order_id', 'id');
    }
}
