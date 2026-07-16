<?php

/**
 * 给 saas_subscription 表添加 max_stores 字段（门店数量配额）
 *
 * 基于套餐的门店数量配额机制：付对应的钱开对应数量的门店
 * 套餐配额值：免费版=1, 基础版=5, 专业版=20, 企业版=0(无限)
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 1. 添加 max_stores 字段
        if (!$schema->hasColumn('saas_subscription', 'max_stores')) {
            $schema->table('saas_subscription', function (Blueprint $table) {
                $table->integer('max_stores')->default(1)->comment('最大门店数 (0=无限制)')->after('max_agents');
            });
        }

        // 2. 更新现有套餐的 max_stores 值
        // 套餐 code: free / basic / professional / enterprise
        $connection = $schema->getConnection();
        $connection->table('saas_subscription')->where('code', 'free')->update(['max_stores' => 1]);
        $connection->table('saas_subscription')->where('code', 'basic')->update(['max_stores' => 5]);
        $connection->table('saas_subscription')->where('code', 'professional')->update(['max_stores' => 20]);
        $connection->table('saas_subscription')->where('code', 'enterprise')->update(['max_stores' => 0]);
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasColumn('saas_subscription', 'max_stores')) {
            $schema->table('saas_subscription', function (Blueprint $table) {
                $table->dropColumn('max_stores');
            });
        }
    }
};
