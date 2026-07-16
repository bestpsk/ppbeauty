<?php
declare(strict_types=1);

namespace app\model\system\org;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 房间模型
 *
 * 美业门店房间管理基础表，用于预约管理中的房间关联
 */
class Bedroom extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_bedroom';

    protected $fillable = [
        'id',
        'tenant_id',
        'store_id',
        'room_name',
        'bed_count',
        'enabled',
        'sort',
        'remark',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'         => 'string',
        'tenant_id'  => 'string',
        'store_id'   => 'string',
        'created_by' => 'string',
        'updated_by' => 'string',
    ];

    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('store_id', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
