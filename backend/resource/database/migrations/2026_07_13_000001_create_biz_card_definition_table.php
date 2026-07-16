<?php

/**
 * 创建卡种定义表 biz_card_definition
 *
 * 美业卡项管理核心定义表，定义充值卡、疗程卡、套餐卡、时效卡等卡种的基础信息
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 基础信息：卡类型、卡种名称、卡面图标
 * - 价格信息：售卖价格、原价(划线价)
 * - 有效期：有效期天数
 * - 充值卡配置：折扣率、赠送规则
 * - 功能开关：自动激活、允许转赠
 * - 退卡配置：退卡手续费率
 * - 适用范围：适用部门ID列表、适用门店ID列表
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            $schema->create('biz_card_definition', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('卡种定义ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 基础信息
                $table->tinyInteger('card_type')->default(0)->comment('卡类型:1充值卡 2疗程卡 3套餐卡 4时效卡');
                $table->string('card_name', 50)->comment('卡种名称');
                $table->string('card_icon', 255)->nullable()->comment('卡面图标');

                // 价格信息
                $table->decimal('sale_price', 10, 2)->default(0)->comment('售卖价格');
                $table->decimal('original_price', 10, 2)->nullable()->comment('原价(划线价)');

                // 有效期
                $table->integer('valid_days')->default(365)->comment('有效期天数');

                // 充值卡配置
                $table->decimal('discount_rate', 3, 2)->default(1.00)->comment('折扣率(充值卡)');
                $table->json('bonus_rule')->nullable()->comment('赠送规则');

                // 功能开关
                $table->tinyInteger('auto_activate')->default(1)->comment('自动激活:1是 0否');
                $table->tinyInteger('allow_transfer')->default(0)->comment('允许转赠:1是 0否');

                // 退卡配置
                $table->decimal('refund_penalty_rate', 3, 2)->default(0.00)->comment('退卡手续费率');

                // 适用范围
                $table->json('dept_limit')->nullable()->comment('适用部门ID列表');
                $table->json('store_limit')->nullable()->comment('适用门店ID列表');

                // 说明
                $table->text('description')->nullable()->comment('卡种说明');

                // 排序与状态
                $table->integer('sort')->default(0)->comment('排序');
                $table->tinyInteger('enabled')->default(1)->comment('启用:1是 0否');

                // 通用字段
                $table->bigInteger('created_by')->nullable()->comment('创建者');
                $table->bigInteger('updated_by')->nullable()->comment('更新者');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                // 索引
                $table->unique(['tenant_id', 'card_name'], 'uk_tenant_name');
                $table->index('enabled', 'idx_enabled');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_definition')) {
            $schema->dropIfExists('biz_card_definition');
        }
    }
};
