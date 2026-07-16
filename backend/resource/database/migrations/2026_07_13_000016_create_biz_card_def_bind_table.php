<?php

/**
 * 创建 biz_card_def_bind 表
 *
 * 时效卡项目绑定关系表，存储卡种定义与服务的绑定关系
 * project_bind_type=1（单选）时存储一条记录
 * project_bind_type=2（多选）时存储多条记录
 * project_bind_type=3（全店通用）时不存储记录
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_def_bind')) {
            return;
        }

        $schema->create('biz_card_def_bind', function (Blueprint $table) {
            $table->string('id', 64)->primary()->comment('主键');
            $table->string('tenant_id', 64)->nullable()->comment('租户ID');
            $table->string('def_id', 64)->comment('卡种定义ID');
            $table->tinyInteger('bind_type')->default(1)->comment('绑定类型:1服务 2产品');
            $table->string('service_id', 64)->nullable()->comment('服务ID');
            $table->string('product_id', 64)->nullable()->comment('产品ID');
            $table->integer('sort')->default(0)->comment('排序');
            $table->string('created_by', 64)->nullable()->comment('创建人');
            $table->string('updated_by', 64)->nullable()->comment('更新人');
            $table->integer('created_at')->nullable()->comment('创建时间');
            $table->integer('updated_at')->nullable()->comment('更新时间');

            $table->index(['def_id', 'bind_type'], 'idx_def_bind_type');
            $table->index('tenant_id', 'idx_tenant_id');
        });
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_def_bind')) {
            return;
        }
        $schema->drop('biz_card_def_bind');
    }
};
