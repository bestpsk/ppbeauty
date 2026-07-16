<?php

/**
 * 创建顾客开单方案表
 *
 * 顾客档案重构 - 开单方案模块：
 * - biz_customer_sales_plan: 开单方案主表
 * - biz_customer_sales_plan_item: 品项明细子表
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 1. 开单方案主表
        if (!$schema->hasTable('biz_customer_sales_plan')) {
            $schema->create('biz_customer_sales_plan', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('方案ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->string('plan_name', 100)->comment('方案名称');
                $table->string('plan_type', 30)->nullable()->comment('方案类型:套餐方案/单品推荐/组合方案');
                $table->text('plan_goal')->nullable()->comment('方案说明');
                $table->decimal('total_amount', 10, 2)->default(0)->comment('方案总额');
                $table->decimal('discount_amount', 10, 2)->default(0)->comment('优惠金额');
                $table->decimal('actual_amount', 10, 2)->default(0)->comment('实收金额');
                $table->text('customer_feedback')->nullable()->comment('顾客反馈');
                $table->tinyInteger('is_deal')->default(0)->comment('是否成交:0否 1是');
                $table->tinyInteger('status')->default(0)->comment('状态:0待跟进 1已成交 2未成交 3已取消');
                $table->unsignedBigInteger('sales_id')->nullable()->comment('销售人ID');
                $table->string('sales_name', 50)->nullable()->comment('销售人姓名');
                $table->text('remark')->nullable()->comment('备注');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'status'], 'idx_tenant_status');
            });
        }

        // 2. 品项明细子表
        if (!$schema->hasTable('biz_customer_sales_plan_item')) {
            $schema->create('biz_customer_sales_plan_item', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('明细ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('sales_plan_id')->comment('方案ID');
                $table->string('item_type', 20)->comment('品项类型:project/product/card');
                $table->string('item_name', 100)->comment('品项名称');
                $table->decimal('unit_price', 10, 2)->default(0)->comment('单价');
                $table->integer('quantity')->default(1)->comment('数量');
                $table->decimal('subtotal', 10, 2)->default(0)->comment('小计');
                $table->string('remark', 255)->nullable()->comment('备注');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index(['tenant_id', 'sales_plan_id'], 'idx_tenant_plan');
            });
        }
    }

    public function down(Builder $schema): void
    {
        // 先删除子表，再删除主表
        $schema->dropIfExists('biz_customer_sales_plan_item');
        $schema->dropIfExists('biz_customer_sales_plan');
    }
};
