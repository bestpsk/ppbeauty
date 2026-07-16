<?php

/**
 * 为系统登录日志表(sys_login_log)补充 app 字段
 *
 * 字段:
 * - app (应用名称: admin/platform 等)
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasTable('sys_login_log') && !$schema->hasColumn('sys_login_log', 'app')) {
            $schema->table('sys_login_log', function (Blueprint $table) {
                $table->string('app', 50)->nullable()->after('user_id')->comment('应用名称: admin/platform 等');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('sys_login_log') && $schema->hasColumn('sys_login_log', 'app')) {
            $schema->table('sys_login_log', function (Blueprint $table) {
                $table->dropColumn('app');
            });
        }
    }
};
