<?php

/**
 * 顾客归属管理者/服务人多选关联表
 *
 * 将 biz_customer.belong_manager_id 和 belong_server_id 单值字段
 * 迁移为 biz_customer_manager 和 biz_customer_server 两张中间表，支持多选。
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        $snowflake = \core\io\uuid\Snowflake::class;
        // 1. 创建顾客-管理者关联表
        if (!$schema->hasTable('biz_customer_manager')) {
            $schema->create('biz_customer_manager', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('关联ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->unsignedBigInteger('admin_id')->comment('员工ID(管理者)');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'admin_id'], 'idx_tenant_admin');
            });
        }

        // 2. 创建顾客-服务人关联表
        if (!$schema->hasTable('biz_customer_server')) {
            $schema->create('biz_customer_server', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('关联ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->unsignedBigInteger('admin_id')->comment('员工ID(服务人)');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'admin_id'], 'idx_tenant_admin');
            });
        }

        // 3. 迁移已有数据：将旧字段值插入中间表
        if ($schema->hasColumn('biz_customer', 'belong_manager_id')) {
            $now = time();
            \support\Db::table('biz_customer')
                ->whereNotNull('belong_manager_id')
                ->where('belong_manager_id', '>', 0)
                ->orderBy('id')
                ->chunkById(500, function ($customers) use ($now) {
                    $rows = [];
                    foreach ($customers as $c) {
                        $rows[] = [
                            'id'          => (string)$snowflake::generate(),
                            'tenant_id'   => $c->tenant_id,
                            'customer_id' => $c->id,
                            'admin_id'    => $c->belong_manager_id,
                            'created_at'  => $now,
                        ];
                    }
                    if ($rows) {
                        \support\Db::table('biz_customer_manager')->insert($rows);
                    }
                });
        }

        if ($schema->hasColumn('biz_customer', 'belong_server_id')) {
            $now = time();
            \support\Db::table('biz_customer')
                ->whereNotNull('belong_server_id')
                ->where('belong_server_id', '>', 0)
                ->orderBy('id')
                ->chunkById(500, function ($customers) use ($now) {
                    $rows = [];
                    foreach ($customers as $c) {
                        $rows[] = [
                            'id'          => (string)$snowflake::generate(),
                            'tenant_id'   => $c->tenant_id,
                            'customer_id' => $c->id,
                            'admin_id'    => $c->belong_server_id,
                            'created_at'  => $now,
                        ];
                    }
                    if ($rows) {
                        \support\Db::table('biz_customer_server')->insert($rows);
                    }
                });
        }

        // 4. 删除旧字段（使用 $schema 直接检查，避免 Blueprint::getConnection 不兼容问题）
        if ($schema->hasColumn('biz_customer', 'belong_manager_id')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->dropColumn('belong_manager_id');
            });
        }
        if ($schema->hasColumn('biz_customer', 'belong_server_id')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->dropColumn('belong_server_id');
            });
        }
    }

    public function down(Builder $schema): void
    {
        // 恢复旧字段
        if (!$schema->hasColumn('biz_customer', 'belong_manager_id')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->unsignedBigInteger('belong_manager_id')->nullable()->comment('归属管理者ID(员工ID)');
            });
        }
        if (!$schema->hasColumn('biz_customer', 'belong_server_id')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->unsignedBigInteger('belong_server_id')->nullable()->comment('归属服务人ID(员工ID)');
            });
        }

        $schema->dropIfExists('biz_customer_server');
        $schema->dropIfExists('biz_customer_manager');
    }
};
