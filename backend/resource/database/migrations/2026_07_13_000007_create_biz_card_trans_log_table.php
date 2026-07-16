<?php

/**
 * 创建卡项交易流水表 biz_card_trans_log
 *
 * 记录卡项的所有变动流水，包括金额变动、次数变动，支持余额变动前后快照
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：关联持卡ID
 * - 变动信息：变动类型、金额变动、赠金变动、次数变动
 * - 业务关联：关联项目ID、关联产品ID、关联部门ID、关联单据ID、关联单据类型
 * - 操作信息：操作人ID
 * - 余额快照：变动前/后本金余额、变动前/后赠金余额
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_trans_log')) {
            $schema->create('biz_card_trans_log', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('交易流水ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('card_id')->comment('关联持卡ID');
                $table->index('card_id', 'idx_card_id');

                // 变动信息
                $table->string('change_type', 20)->comment('变动类型');
                $table->index('change_type', 'idx_change_type');
                $table->decimal('amount', 10, 2)->default(0)->comment('金额变动');
                $table->decimal('bonus_amount', 10, 2)->default(0)->comment('赠金变动');
                $table->integer('times_change')->default(0)->comment('次数变动');

                // 业务关联
                $table->bigInteger('service_id')->nullable()->comment('关联项目ID');
                $table->bigInteger('product_id')->nullable()->comment('关联产品ID');
                $table->bigInteger('dept_id')->nullable()->comment('关联部门ID');
                $table->bigInteger('related_id')->nullable()->comment('关联单据ID');
                $table->string('related_type', 30)->nullable()->comment('关联单据类型');

                // 操作信息
                $table->bigInteger('operator_id')->nullable()->comment('操作人ID');

                // 余额快照
                $table->decimal('before_balance', 10, 2)->default(0)->comment('变动前本金余额');
                $table->decimal('after_balance', 10, 2)->default(0)->comment('变动后本金余额');
                $table->decimal('before_bonus', 10, 2)->default(0)->comment('变动前赠金余额');
                $table->decimal('after_bonus', 10, 2)->default(0)->comment('变动后赠金余额');

                // 时间字段
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->index('created_at', 'idx_created_at');

                // 备注
                $table->string('remark', 255)->nullable()->comment('备注');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_card_trans_log')) {
            $schema->dropIfExists('biz_card_trans_log');
        }
    }
};
