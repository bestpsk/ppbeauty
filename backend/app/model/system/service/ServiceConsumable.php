<?php
declare(strict_types=1);

namespace app\model\system\service;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 项目耗料配置模型
 *
 * 定义做某个项目需要消耗哪些产品。
 * 动态成本的来源：成本 = dosage × product.cost_price
 */
class ServiceConsumable extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $dateFormat = 'Y-m-d H:i:s';

    protected $table = 'biz_service_consumable';

    /**
     * 自动加载关联产品，避免列表 N+1 查询
     */
    protected $with = ['product'];

    protected $appends = [
        'created_date', 'updated_date',
        'product_name', 'product_unit', 'product_stock',
        'product_cost_price', 'product_sale_price',
    ];

    protected $fillable = [
        'id', 'tenant_id', 'service_id', 'product_id',
        'dosage', 'is_required', 'sort', 'enabled',
        'created_by', 'updated_by',
        'created_at', 'updated_at', 'deleted_at', 'remark',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'service_id'  => 'string',
        'product_id'  => 'string',
        'is_required' => 'integer',
        'sort'        => 'integer',
        'enabled'     => 'integer',
        'dosage'      => 'decimal:3',
        'created_by'  => 'string',
        'updated_by'  => 'string',
    ];

    /**
     * 关联产品
     */
    public function product()
    {
        return $this->belongsTo(
            \app\model\system\product\Product::class,
            'product_id',
            'id'
        );
    }

    /**
     * 关联项目
     */
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id', 'id');
    }

    public function getProductNameAttribute()
    {
        return $this->product?->name;
    }

    public function getProductUnitAttribute()
    {
        return $this->product?->unit;
    }

    public function getProductStockAttribute()
    {
        return $this->product?->stock;
    }

    public function getProductCostPriceAttribute()
    {
        return $this->product?->cost_price;
    }

    public function getProductSalePriceAttribute()
    {
        return $this->product?->sale_price;
    }

    public function scopeServiceId($query, $value)
    {
        if (!empty($value)) {
            $query->where('service_id', $value);
        }
    }

    public function scopeProductId($query, $value)
    {
        if (!empty($value)) {
            $query->where('product_id', $value);
        }
    }

    public function scopeIsRequired($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('is_required', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
