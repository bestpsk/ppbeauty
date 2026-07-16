<?php
declare(strict_types=1);

namespace app\model\system\customer;

use app\model\system\admin\Admin;
use app\model\system\store\Store;
use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 顾客基础信息模型
 *
 * 存储顾客的基础资料、归属、来源、状态等信息
 */
class Customer extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_customer';

    protected $appends = ['created_date', 'updated_date', 'name', 'belong_manager_ids', 'belong_server_ids'];

    protected $fillable = [
        'id',
        'tenant_id',
        'customer_no',
        'phone',
        'real_name',
        'gender',
        'birthday',
        'birthday_type',
        'points',
        'member_card_no',
        'care_preference',
        'six_period_management',
        'service_taboo',
        'avatar',
        'belong_store_id',
        'referrer_type',
        'referrer_id',
        'channel',
        'status',
        'loss_reason',
        'black_reason',
        'last_visit_time',
        'total_paid_amount',
        'total_consume_times',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'remark',
    ];

    protected $casts = [
        'id'                   => 'string',
        'tenant_id'            => 'string',
        'gender'               => 'integer',
        'birthday_type'        => 'integer',
        'points'               => 'integer',
        'belong_store_id'      => 'string',
        'referrer_type'        => 'integer',
        'referrer_id'          => 'string',
        'status'               => 'integer',
        'last_visit_time'      => 'integer',
        'total_paid_amount'    => 'decimal:2',
        'total_consume_times'  => 'integer',
        'created_by'           => 'string',
        'updated_by'           => 'string',
    ];

    /**
     * 名称访问器（供 formatSelect 使用）
     */
    public function getNameAttribute(): string
    {
        return $this->attributes['real_name'] ?? $this->attributes['phone'] ?? '';
    }

    /**
     * 关联顾客动态档案
     */
    public function profile()
    {
        return $this->hasOne(CustomerProfile::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客体档案
     */
    public function bodyArchive()
    {
        return $this->hasOne(CustomerBodyArchive::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客面部档案
     */
    public function faceArchive()
    {
        return $this->hasOne(CustomerFaceArchive::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客开单方案
     */
    public function salesPlans()
    {
        return $this->hasMany(CustomerSalesPlan::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客回访记录
     */
    public function visits()
    {
        return $this->hasMany(CustomerVisit::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客欠款
     */
    public function debts()
    {
        return $this->hasMany(CustomerDebt::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客标签关联
     */
    public function tagRels()
    {
        return $this->hasMany(CustomerTagRel::class, 'customer_id', 'id');
    }

    /**
     * 关联顾客会员等级
     */
    public function memberLevels()
    {
        return $this->hasMany(CustomerMemberLevel::class, 'customer_id', 'id');
    }

    /**
     * 关联家属关系（作为主账号）
     */
    public function relations()
    {
        return $this->hasMany(CustomerRelation::class, 'main_customer_id', 'id');
    }

    /**
     * 归属门店
     */
    public function belongStore()
    {
        return $this->belongsTo(Store::class, 'belong_store_id', 'id');
    }

    /**
     * 归属管理者（员工，多选）
     */
    public function belongManagers()
    {
        return $this->belongsToMany(Admin::class, 'biz_customer_manager', 'customer_id', 'admin_id')
            ->using(CustomerManager::class);
    }

    /**
     * 归属服务人（员工，多选）
     */
    public function belongServers()
    {
        return $this->belongsToMany(Admin::class, 'biz_customer_server', 'customer_id', 'admin_id')
            ->using(CustomerServer::class);
    }

    /**
     * 归属管理者ID列表（供表单回显，仅在关联已加载时返回）
     */
    public function getBelongManagerIdsAttribute(): array
    {
        if (!array_key_exists('belongManagers', $this->relations)) {
            return [];
        }
        return $this->belongManagers->pluck('id')->map(fn($v) => (string)$v)->toArray();
    }

    /**
     * 归属服务人ID列表（供表单回显，仅在关联已加载时返回）
     */
    public function getBelongServerIdsAttribute(): array
    {
        if (!array_key_exists('belongServers', $this->relations)) {
            return [];
        }
        return $this->belongServers->pluck('id')->map(fn($v) => (string)$v)->toArray();
    }

    /**
     * 推荐人-顾客（referrer_type=1）
     */
    public function referrerCustomer()
    {
        return $this->belongsTo(__CLASS__, 'referrer_id', 'id');
    }

    /**
     * 推荐人-员工（referrer_type=2）
     */
    public function referrerAdmin()
    {
        return $this->belongsTo(Admin::class, 'referrer_id', 'id');
    }

    public function scopeCustomerNo($query, $value)
    {
        if (!empty($value)) {
            $query->where('customer_no', 'like', '%' . $value . '%');
        }
    }

    public function scopePhone($query, $value)
    {
        if (!empty($value)) {
            $query->where('phone', 'like', '%' . $value . '%');
        }
    }

    public function scopeRealName($query, $value)
    {
        if (!empty($value)) {
            $query->where('real_name', 'like', '%' . $value . '%');
        }
    }

    public function scopeGender($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('gender', $value);
        }
    }

    public function scopeStatus($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('status', $value);
        }
    }

    public function scopeBelongStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('belong_store_id', $value);
        }
    }

    /**
     * 门店ID-搜索器（统一入口，映射到 belong_store_id）
     */
    public function scopeStoreId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('belong_store_id', $value);
        }
    }

    public function scopeBelongManagerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->whereHas('belongManagers', fn($q) => $q->where('admin_id', $value));
        }
    }

    public function scopeBelongServerId($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->whereHas('belongServers', fn($q) => $q->where('admin_id', $value));
        }
    }

    public function scopeChannel($query, $value)
    {
        if ($value !== '' && $value !== null) {
            $query->where('channel', $value);
        }
    }
}
