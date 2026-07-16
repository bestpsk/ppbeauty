<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;

/**
 * 顾客动态档案模型
 *
 * 存储顾客肤质、过敏史、病史等动态档案信息
 */
class CustomerProfile extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_customer_profile';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'skin_type',
        'hair_type',
        'allergy_history',
        'medical_history',
        'cosmetology_history',
        'operator_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'customer_id' => 'string',
        'operator_id' => 'string',
    ];

    /**
     * 关联顾客
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }
}
