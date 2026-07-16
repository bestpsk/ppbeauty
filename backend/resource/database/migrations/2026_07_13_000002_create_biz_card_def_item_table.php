<?php

/**
 * 创建卡种内容项表 biz_card_def_item
 *
 * 卡种定义的子表，存储每个卡种包含的服务次数、产品额度、储值余额、适用部门等内容项
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：关联卡种定义ID
 * - 项类型：服务次数、产品额度、储值余额、适用部门
 * - 服务/产品关联：关联项目ID、关联产品ID
 * - 数量/金额：包含次数、包含数量、内部结算价、储值金额
 * - 适用部门：适用部门ID、限次
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_def_item')) {
            $schema->create('biz_card_def_item', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('卡种内容项ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('def_id')->comment('关联卡种定义ID');
                $table->index('def_id', 'idx_def_id');

                // 项类型
                $table->tinyInteger('item_type')->comment('项类型:1服务次数 2产品额度 3储值余额 4适用部门');

                // 服务/产品关联
                $table->bigInteger('service_id')->nullable()->comment('关联项目ID');
                $table->bigInteger('product_id')->nullable()->comment('关联产品ID');

                // 数量/金额
                $table->integer('times')->default(0)->comment('包含次数');
                $table->integer('qty')->default(0)->comment('包含数量');
                $table->decimal('settle_price', 10, 2)->default(0)->comment('内部结算价');
                $table->decimal('balance_amount', 10, 2)->default(0)->comment('储值金额');

                // 适用部门
                $table->bigInteger('dept_id')->nullable()->comment('适用部门ID');
                $table->integer('limit_times')->default(0)->comment('限次(0=不限)');

                // 排序
                $table->integer('sort')->default(0)->comment('排序');

                // 通用字段
                $table->bigInteger('created_by')->nullable()->comment('创建者');
                $table->bigInteger('updated_by')->nullable()->comment('更新者');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_def_item')) {
            $schema->dropIfExists('biz_card_def_item');
        }
    }
};
