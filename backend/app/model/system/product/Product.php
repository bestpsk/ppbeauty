<?php
declare(strict_types=1);

namespace app\model\system\product;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 产品模型
 *
 * 产品管理（实物耗材/零售商品），租户级共享，无会员价字段
 *
 * @author Mr.April
 * @since  1.0
 */
class Product extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_product';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'code',
        'name',
        'category_id',
        'spec',
        'unit',
        'barcode',
        'cost_price',
        'sale_price',
        'stock',
        'stock_warning_threshold',
        'is_retailable',
        'commission_rate',
        'supplier_id',
        'image',
        'sort',
        'enabled',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'                     => 'string',
        'tenant_id'              => 'string',
        'supplier_id'            => 'string',
        'category_id'            => 'integer',
        'stock'                  => 'integer',
        'stock_warning_threshold'=> 'integer',
        'is_retailable'          => 'integer',
        'enabled'                => 'integer',
        'sort'                   => 'integer',
        'cost_price'             => 'decimal:2',
        'sale_price'             => 'decimal:2',
        'commission_rate'        => 'decimal:4',
        'created_by'             => 'string',
        'updated_by'             => 'string',
    ];

    public function scopeCode($query, $value)
    {
        if (!empty($value)) {
            $query->where('code', $value);
        }
    }

    public function scopeName($query, $value)
    {
        if (!empty($value)) {
            $query->where('name', 'like', '%' . $value . '%');
        }
    }

    public function scopeCategoryId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('category_id', $value);
        }
    }

    public function scopeIsRetailable($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('is_retailable', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
