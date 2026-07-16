<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 卡种内容项模型
 *
 * 定义卡种包含的服务/产品项目
 *
 * @author Mr.April
 * @since  1.0
 */
class CardDefItem extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_card_def_item';

    protected $appends = ['service_name', 'product_name'];

    protected $fillable = [
        'id',
        'tenant_id',
        'def_id',
        'item_type',
        'service_id',
        'product_id',
        'times',
        'qty',
        'settle_price',
        'unit_price',
        'balance_amount',
        'consume',
        'manual_salary',
        'dept_id',
        'limit_times',
        'sort',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'             => 'string',
        'tenant_id'      => 'string',
        'def_id'         => 'string',
        'item_type'      => 'integer',
        'service_id'     => 'string',
        'product_id'     => 'string',
        'times'          => 'integer',
        'qty'            => 'integer',
        'settle_price'   => 'decimal:2',
        'unit_price'     => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'consume'        => 'decimal:2',
        'manual_salary'  => 'decimal:2',
        'dept_id'        => 'string',
        'limit_times'    => 'integer',
        'sort'           => 'integer',
        'created_by'     => 'string',
        'updated_by'     => 'string',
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

    public function scopeItemType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('item_type', $value);
        }
    }
}
