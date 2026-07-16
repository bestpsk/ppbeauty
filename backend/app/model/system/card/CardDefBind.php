<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 卡种项目绑定模型
 *
 * 时效卡的项目绑定关系（单选/多选）
 *
 * @author Mr.April
 * @since  1.0
 */
class CardDefBind extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_card_def_bind';

    protected $appends = ['service_name', 'product_name'];

    protected $fillable = [
        'id',
        'tenant_id',
        'def_id',
        'bind_type',
        'service_id',
        'product_id',
        'sort',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'def_id'      => 'string',
        'bind_type'   => 'integer',
        'service_id'  => 'string',
        'product_id'  => 'string',
        'sort'        => 'integer',
        'created_by'  => 'string',
        'updated_by'  => 'string',
    ];

    /**
     * 关联卡种定义
     */
    public function definition()
    {
        return $this->belongsTo(CardDefinition::class, 'def_id', 'id');
    }

    /**
     * 关联服务
     */
    public function service()
    {
        return $this->belongsTo(\app\model\system\service\Service::class, 'service_id', 'id');
    }

    /**
     * 关联产品
     */
    public function product()
    {
        return $this->belongsTo(\app\model\system\product\Product::class, 'product_id', 'id');
    }

    public function getServiceNameAttribute()
    {
        return $this->service?->name;
    }

    public function getProductNameAttribute()
    {
        return $this->product?->name;
    }

    public function scopeDefId($query, $value)
    {
        if (!empty($value)) {
            $query->where('def_id', $value);
        }
    }
}
