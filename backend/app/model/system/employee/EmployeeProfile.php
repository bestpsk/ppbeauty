<?php
declare(strict_types=1);

namespace app\model\system\employee;

use app\model\system\admin\Admin;
use core\foundation\base\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * 员工入职信息模型
 *
 * 1:1 关联 sys_admin，存储 HR 详细数据
 */
class EmployeeProfile extends BaseModel
{
    use SoftDeletes;

    protected $primaryKey = 'id';

    protected $table = 'biz_employee_profile';

    protected $appends = ['created_date', 'updated_date'];

    protected $fillable = [
        'id',
        'tenant_id',
        'admin_id',
        'id_card',
        'emergency_contact_name',
        'emergency_contact_phone',
        'home_address',
        'education_level',
        'bank_name',
        'bank_account',
        'contract_type',
        'contract_start_date',
        'contract_end_date',
        'social_security_no',
        'health_certificate_no',
        'health_certificate_expiry',
        'previous_employer',
        'previous_position',
        'entry_notes',
        'remark',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'id'            => 'string',
        'tenant_id'     => 'string',
        'admin_id'      => 'string',
        'contract_type' => 'integer',
        'created_by'    => 'string',
        'updated_by'    => 'string',
    ];

    /**
     * 关联-管理员
     */
    public function admin(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'id');
    }
}
