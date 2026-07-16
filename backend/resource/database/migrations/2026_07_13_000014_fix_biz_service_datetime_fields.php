<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/**
 * 修复 biz_service 表时间字段类型
 *
 * 原因：BaseModel 使用 $dateFormat = 'U'（Unix 时间戳），
 *       但该表创建时错误使用了 timestamp 类型，导致保存时报错：
 *       SQLSTATE[22007]: Invalid datetime format: 1292 Incorrect datetime value
 */
return new class {
    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_service')) {
            return;
        }
        $schema->table('biz_service', function (Blueprint $table) {
            $table->integer('created_at')->nullable()->change();
            $table->integer('updated_at')->nullable()->change();
            $table->integer('deleted_at')->nullable()->change();
        });
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_service')) {
            return;
        }
        $schema->table('biz_service', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->timestamp('deleted_at')->nullable()->change();
        });
    }
};
