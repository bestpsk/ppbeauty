<?php

/**
 * 给 biz_store 表添加 start_time 和 expire_time 字段
 *
 * 每个门店有独立的开通时间和到期时间
 * 因为不一定会同时开始，也有可能中途关闭门店
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasColumn('biz_store', 'start_time')) {
            $schema->table('biz_store', function (Blueprint $table) {
                $table->bigInteger('start_time')->nullable()->comment('门店开通时间(Unix时间戳)')->after('tenant_id');
                $table->bigInteger('expire_time')->nullable()->comment('门店到期时间(Unix时间戳)')->after('start_time');
                $table->index('expire_time', 'idx_expire_time');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasColumn('biz_store', 'start_time')) {
            $schema->table('biz_store', function (Blueprint $table) {
                $table->dropIndex('idx_expire_time');
                $table->dropColumn(['start_time', 'expire_time']);
            });
        }
    }
};
