<?php

/**
 * 创建顾客卡产品额度表 biz_card_product_item
 *
 * 记录顾客持有的卡中每个产品项目的额度信息
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：关联持卡ID、关联产品ID
 * - 数量信息：总数量、剩余数量
 * - 结算信息：单件结算价
 * - 领取状态：领取状态(未领取/已领取)
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_product_item')) {
            $schema->create('biz_card_product_item', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('卡产品项ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('card_id')->comment('关联持卡ID');
                $table->index('card_id', 'idx_card_id');
                $table->bigInteger('product_id')->comment('关联产品ID');

                // 数量信息
                $table->integer('total_qty')->comment('总数量');
                $table->integer('remain_qty')->comment('剩余数量');

                // 结算信息
                $table->decimal('settle_price', 10, 2)->default(0)->comment('单件结算价');

                // 领取状态
                $table->tinyInteger('claimed')->default(0)->comment('领取状态:0未领取 1已领取');

                // 时间字段
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');

                // 索引
                $table->unique(['card_id', 'product_id'], 'uk_card_product');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_product_item')) {
            $schema->dropIfExists('biz_card_product_item');
        }
    }
};
