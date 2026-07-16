<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: https://madong.tech
 */

namespace app\model\plugin;

use core\foundation\base\BaseModel;

/**
 * 租户插件记录
 *
 * 记录租户安装/使用的插件及购买状态
 *
 * @property int    $id           主键
 * @property int    $tenant_id    租户ID
 * @property string $plugin_key   插件唯一标识
 * @property int    $status       状态: 1启用 0停用
 * @property int    $is_purchased 预留: 0=未购买 1=已购买
 * @property int    $purchased_at 预留: 购买/授权时间
 * @property int    $expires_at   预留: 过期时间(null=永不过期)
 * @property string $config       租户级配置(JSON)
 * @property int    $installed_at 安装时间
 *
 * @author Mr.April
 * @since  1.0
 */
class TenantPlugin extends BaseModel
{
    protected $table = 'sys_plugin_tenant';

    public $timestamps = true;

    protected $appends = ['created_date', 'updated_date'];

    protected $dateFormat = 'U';

    protected $fillable = [
        'id',
        'tenant_id',
        'tenant_name',
        'plugin_key',
        'version',
        'auth_status',
        'status',
        'is_purchased',
        'purchased_at',
        'expires_at',
        'config',
        'installed_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'id'           => 'string',
        'tenant_id'    => 'string',
        'is_purchased' => 'integer',
        'status'       => 'integer',
    ];
}
