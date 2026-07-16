<?php

/**
 * 创建租户迁移执行记录表（sys_* 前缀）
 *
 * 表:
 * - sys_tenant_migration (租户迁移执行记录表)
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        $tablePrefix = config('admin.database.table_prefix');
        $tableName = $tablePrefix . 'tenant_migration';

        if (!$schema->hasTable($tableName)) {
            $schema->create($tableName, function (Blueprint $table) use ($tableName) {
                // 主键 - 使用 bigInteger 支持雪花ID
                $table->bigInteger('id')->unsigned()->primary()->comment('主键ID');

                // 租户ID
                $table->unsignedBigInteger('tenant_id')->comment('租户ID');

                // 操作信息
                $table->string('type', 32)->comment('操作类型: migrate/install/uninstall/upgrade');
                $table->string('target', 128)->comment('操作目标: 迁移文件名或 pluginName:version');
                $table->unsignedInteger('batch')->comment('批次号');

                // 执行状态
                $table->string('status', 16)->comment('状态: pending/running/success/failed');

                // 版本信息 (upgrade 时使用)
                $table->string('version_before', 20)->nullable()->comment('操作前版本');
                $table->string('version_after', 20)->nullable()->comment('操作后版本');

                // 错误信息
                $table->text('error_message')->nullable()->comment('失败时的错误信息');

                // 执行时间
                $table->unsignedInteger('started_at')->nullable()->comment('开始时间');
                $table->unsignedInteger('finished_at')->nullable()->comment('完成时间');

                // 软删除
                $table->unsignedInteger('deleted_at')->nullable()->comment('删除时间');

                // 时间戳
                $table->unsignedInteger('created_at')->comment('创建时间');
                $table->unsignedInteger('updated_at')->comment('更新时间');

                // 索引
                $table->index(['tenant_id', 'type', 'target'], $tableName . '_tenant_type_target_index');
                $table->index(['tenant_id', 'status'], $tableName . '_tenant_status_index');
                $table->index(['type', 'status'], $tableName . '_type_status_index');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $tablePrefix = config('admin.database.table_prefix');
        $tableName = $tablePrefix . 'tenant_migration';

        $schema->dropIfExists($tableName);
    }
};
