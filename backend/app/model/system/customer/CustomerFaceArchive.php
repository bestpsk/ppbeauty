<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客面部档案模型
 */
class CustomerFaceArchive extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_face_archive';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'skin_type',
        'moisture_level',
        'oil_level',
        'elasticity',
        'sensitivity',
        'face_problems',
        'face_problems_desc',
        'eye_problems',
        'eye_problems_desc',
        'lip_condition',
        'care_suggestion',
        'taboo',
        'photos',
        'evaluator_name',
        'evaluated_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'           => 'string',
        'tenant_id'    => 'string',
        'customer_id'  => 'string',
        'photos'       => 'json',
        'evaluated_at' => 'integer',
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
