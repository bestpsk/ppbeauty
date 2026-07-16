<?php

/**
 * 创建时效卡部门权限表 biz_card_dept_access
 *
 * 记录时效卡可使用的部门及限次信息
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：关联持卡ID、部门ID
 * - 限次信息：限次(0=不限)、已使用次数
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_dept_access')) {
            $schema->create('biz_card_dept_access', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('部门权限ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('card_id')->comment('关联持卡ID');
                $table->index('card_id', 'idx_card_id');
                $table->bigInteger('dept_id')->comment('部门ID');

                // 限次信息
                $table->integer('limit_times')->default(0)->comment('限次(0=不限)');
                $table->integer('used_times')->default(0)->comment('已使用次数');

                // 时间字段
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');

                // 索引
                $table->unique(['card_id', 'dept_id'], 'uk_card_dept');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_dept_access')) {
            $schema->dropIfExists('biz_card_dept_access');
        }
    }
};
