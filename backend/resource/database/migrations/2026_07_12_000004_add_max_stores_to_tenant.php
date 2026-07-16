<?php

/**
 * 给 saas_tenant 表添加 max_stores 字段（门店数量配额）
 *
 * 门店配额由租户级别单独配置，而非套餐统一限制
 * 旧数据从 saas_subscription.max_stores 迁移到 saas_tenant.max_stores
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 1. 添加 max_stores 字段
        if (!$schema->hasColumn('saas_tenant', 'max_stores')) {
            $schema->table('saas_tenant', function (Blueprint $table) {
                $table->integer('max_stores')->default(1)->comment('门店数量上限 (0=无限制)')->after('subscription_id');
            });
        }

        // 2. 从套餐表迁移现有配额到租户表
        $connection = $schema->getConnection();
        $tenants = $connection->table('saas_tenant')->whereNotNull('subscription_id')->get();
        foreach ($tenants as $tenant) {
            $subscription = $connection->table('saas_subscription')->where('id', $tenant->subscription_id)->first();
            if ($subscription && isset($subscription->max_stores)) {
                $connection->table('saas_tenant')
                    ->where('id', $tenant->id)
                    ->update(['max_stores' => (int)$subscription->max_stores]);
            }
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasColumn('saas_tenant', 'max_stores')) {
            $schema->table('saas_tenant', function (Blueprint $table) {
                $table->dropColumn('max_stores');
            });
        }
    }
};
