<?php
declare(strict_types=1);

namespace app\model\system\card;

use core\foundation\base\BaseModel;

/**
 * 顾客卡服务次数模型
 *
 * 记录顾客卡中包含的服务项目及剩余次数
 *
 * @author Mr.April
 * @since  1.0
 */
class CardServiceItem extends BaseModel
{
    protected $primaryKey = 'id';

    protected $table = 'biz_card_service_item';

    protected $appends = ['service_name', 'service_standard_price'];

    protected $fillable = [
        'id',
        'tenant_id',
        'card_id',
        'service_id',
        'total_times',
        'remain_times',
        'settle_price',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'card_id'       => 'string',
        'service_id'    => 'string',
        'total_times'   => 'integer',
        'remain_times'  => 'integer',
        'settle_price'  => 'decimal:2',
    ];

    /**
     * 关联顾客持卡
     */
    public function card()
    {
        return $this->belongsTo(CustomerCard::class, 'card_id', 'id');
    }

    /**
     * 关联服务
     */
    public function service()
    {
        return $this->belongsTo(\app\model\system\service\Service::class, 'service_id', 'id');
    }

    public function getServiceNameAttribute()
    {
        return $this->service?->name;
    }

    public function getServiceStandardPriceAttribute()
    {
        return $this->service?->price;
    }
}
