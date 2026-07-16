<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客体档案模型
 */
class CustomerBodyArchive extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_body_archive';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'height',
        'weight',
        'body_shape',
        'health_status',
        'allergy_history',
        'medical_history',
        'medication',
        'body_problems',
        'body_problems_desc',
        'neck_condition',
        'shoulder_condition',
        'back_condition',
        'waist_condition',
        'leg_condition',
        'therapy_history',
        'therapy_taboo',
        'care_suggestion',
        'evaluator_name',
        'evaluated_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'customer_id'   => 'string',
        'height'        => 'decimal:2',
        'weight'        => 'decimal:2',
        'evaluated_at'  => 'integer',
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
}
