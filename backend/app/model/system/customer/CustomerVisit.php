<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客回访记录模型
 */
class CustomerVisit extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_visit';

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'visit_type',
        'satisfaction',
        'visit_time',
        'content',
        'next_visit_time',
        'operator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'               => 'string',
        'tenant_id'        => 'string',
        'customer_id'      => 'string',
        'visit_type'       => 'integer',
        'satisfaction'     => 'integer',
        'visit_time'       => 'integer',
        'next_visit_time'  => 'integer',
        'operator_id'      => 'string',
    ];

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

    public function scopeVisitType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('visit_type', $value);
        }
    }
}
