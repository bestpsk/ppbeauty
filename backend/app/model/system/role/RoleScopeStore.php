<?php
declare(strict_types=1);

namespace app\model\system\role;

use core\foundation\base\BasePivot;

/**
 * 角色-门店数据权限关联模型
 */
class RoleScopeStore extends BasePivot
{
    protected $table = 'sys_role_scope_store';

    protected $fillable = [
        'role_id',
        'store_id',
    ];

    protected $casts = [
        'role_id'   => 'string',
        'store_id'  => 'string',
        'tenant_id' => 'string',
    ];
}
