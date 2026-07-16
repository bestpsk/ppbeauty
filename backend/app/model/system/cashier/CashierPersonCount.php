<?php
declare(strict_types=1);

namespace app\model\system\cashier;

use core\foundation\base\BaseModel;

/**
 * 收银人次统计模型
 */
class CashierPersonCount extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_cashier_person_count';

    protected $appends = ['created_date', 'updated_date'];

    public $timestamps = true;

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'customer_id',
        'person_type',
        'employee_id',
        'employee_name',
        'department_id',
        'department_name',
        'date',
        'person_count',
        'order_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'store_id'      => 'string',
        'customer_id'   => 'string',
        'employee_id'   => 'string',
        'department_id' => 'string',
        'order_id'      => 'string',
        'person_count'  => 'decimal:2',
        'created_at'    => 'integer',
        'updated_at'    => 'integer',
    ];
}
