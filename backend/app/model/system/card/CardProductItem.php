<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 顾客卡产品额度模型
 *
 * 记录顾客卡中包含的产品及剩余数量
 *
 * @author Mr.April
 * @since  1.0
 */
class CardProductItem extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_card_product_item';

    protected $appends = ['product_name', 'product_sale_price'];

    protected $fillable = [
        'id',
        'tenant_id',
        'card_id',
        'product_id',
        'total_qty',
        'remain_qty',
        'settle_price',
        'claimed',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'           => 'string',
        'tenant_id'    => 'string',
        'card_id'      => 'string',
        'product_id'   => 'string',
        'total_qty'    => 'integer',
        'remain_qty'   => 'integer',
        'settle_price' => 'decimal:2',
        'claimed'      => 'integer',
    ];

    /**
     * 关联顾客持卡
     */
    public function card()
    {
        return $this->belongsTo(CustomerCard::class, 'card_id', 'id');
    }

    /**
     * 关联产品
     */
    public function product()
    {
        return $this->belongsTo(\app\model\system\product\Product::class, 'product_id', 'id');
    }

    public function getProductNameAttribute()
    {
        return $this->product?->name;
    }

    public function getProductSalePriceAttribute()
    {
        return $this->product?->sale_price;
    }
}
