<?php

/**
 * 角色-门店数据权限关联表
 *
 * 用于 CUSTOM 数据权限模式下，角色可指定可访问的门店列表。
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('sys_role_scope_store')) {
            $schema->create('sys_role_scope_store', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->bigInteger('role_id')->comment('角色ID');
                $table->bigInteger('store_id')->comment('门店ID');

                $table->primary(['role_id', 'store_id'], 'pk_role_store');
                $table->index(['tenant_id', 'role_id'], 'idx_tenant_role');
                $table->index(['store_id'], 'idx_store');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('sys_role_scope_store');
    }
};
