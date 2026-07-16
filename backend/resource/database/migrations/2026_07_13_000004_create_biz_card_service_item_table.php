<?php

/**
 * 创建顾客卡服务次数表 biz_card_service_item
 *
 * 记录顾客持有的疗程卡/套餐卡中每个服务项目的次数信息
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：关联持卡ID、关联项目ID
 * - 次数信息：总次数、剩余次数
 * - 结算信息：单次结算价
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_service_item')) {
            $schema->create('biz_card_service_item', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('卡服务项ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('card_id')->comment('关联持卡ID');
                $table->index('card_id', 'idx_card_id');
                $table->bigInteger('service_id')->comment('关联项目ID');

                // 次数信息
                $table->integer('total_times')->comment('总次数');
                $table->integer('remain_times')->comment('剩余次数');

                // 结算信息
                $table->decimal('settle_price', 10, 2)->default(0)->comment('单次结算价');

                // 时间字段
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');

                // 索引
                $table->unique(['card_id', 'service_id'], 'uk_card_service');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_service_item')) {
            $schema->dropIfExists('biz_card_service_item');
        }
    }
};
