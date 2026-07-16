<?php

/**
 * 创建房间表
 *
 * 美业门店房间管理基础表，用于预约管理中的房间关联
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_bedroom')) {
            $schema->create('biz_bedroom', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('房间ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->string('room_name', 50)->nullable()->comment('房间名称');
                $table->integer('bed_count')->default(1)->comment('床位数量');
                $table->tinyInteger('enabled')->default(1)->comment('是否启用:0=禁用,1=启用');
                $table->integer('sort')->default(0)->comment('排序');
                $table->string('remark', 500)->nullable()->comment('备注');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'store_id'], 'idx_tenant_store');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('biz_bedroom');
    }
};
