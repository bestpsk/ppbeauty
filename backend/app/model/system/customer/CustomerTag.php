<?php
declare(strict_types=1);

namespace app\model\system\customer;

use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客标签模型
 */
class CustomerTag extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer_tag';

    protected $appends = ['created_date', 'updated_date', 'name'];

    protected $fillable = [
        'id',
        'tenant_id',
        'tag_name',
        'tag_type',
        'color',
        'sort',
        'enabled',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'         => 'string',
        'tenant_id'  => 'string',
        'tag_type'   => 'integer',
        'sort'       => 'integer',
        'enabled'    => 'integer',
    ];

    /**
     * 名称访问器（供 formatSelect 使用）
     */
    public function getNameAttribute(): string
    {
        return $this->attributes['tag_name'] ?? '';
    }

    /**
     * 关联顾客标签关联
     */
    public function customerRels()
    {
        return $this->hasMany(CustomerTagRel::class, 'tag_id', 'id');
    }

    public function scopeTagName($query, $value)
    {
        if (!empty($value)) {
            $query->where('tag_name', 'like', '%' . $value . '%');
        }
    }

    public function scopeTagType($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('tag_type', $value);
        }
    }

    public function scopeEnabled($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('enabled', $value);
        }
    }
}
