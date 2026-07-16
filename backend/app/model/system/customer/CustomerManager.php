<?php
declare(strict_types=1);

namespace app\model\system\customer;

use app\model\system\admin\Admin;
use core\io\uuid\Snowflake;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * 顾客-管理者关联模型（Pivot）
 *
 * 继承 Pivot 以支持 belongsToMany()->using()，
 * 同时自动生成雪花 ID 作为主键。
 */
class CustomerManager extends Pivot
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_manager';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_id',
        'admin_id',
        'created_at',
    ];

    protected $casts = [
        'id'          => 'string',
        'tenant_id'   => 'string',
        'customer_id' => 'string',
        'admin_id'    => 'string',
        'created_at'  => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            if (!isset($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Snowflake::generate();
            }
        });
    }

    /**
     * 关联顾客
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    /**
     * 关联员工(管理者)
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'id');
    }
}
