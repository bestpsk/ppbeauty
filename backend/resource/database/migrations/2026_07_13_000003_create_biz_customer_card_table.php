<?php

/**
 * 创建顾客持卡表 biz_customer_card
 *
 * 记录顾客持有的卡实例，关联卡种定义，存储余额、状态、有效期等运行时数据
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 关联信息：顾客ID、卡种定义ID、父卡ID(套餐子卡)
 * - 卡号与类型：卡号、卡类型
 * - 余额信息：本金余额、赠金余额、冻结金额
 * - 状态管理：状态(待激活/正常/冻结/作废/退卡/过期)
 * - 时间信息：开卡时间、到期时间、最近使用时间
 * - 开卡信息：开卡销售员、开卡门店
 * - 来源信息：来源类型、作废/退卡原因
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_customer_card')) {
            $schema->create('biz_customer_card', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('持卡ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 关联信息
                $table->bigInteger('cust_id')->nullable()->comment('顾客ID');
                $table->index('cust_id', 'idx_cust_id');
                $table->bigInteger('def_id')->comment('卡种定义ID');
                $table->index('def_id', 'idx_def_id');

                // 卡号与类型
                $table->string('card_no', 50)->unique('uk_card_no')->comment('卡号');
                $table->bigInteger('parent_card_id')->nullable()->comment('父卡ID(套餐子卡)');
                $table->index('parent_card_id', 'idx_parent');
                $table->tinyInteger('card_type')->comment('卡类型:1充值卡 2疗程卡 3套餐卡 4时效卡');

                // 余额信息
                $table->decimal('balance', 10, 2)->default(0)->comment('本金余额');
                $table->decimal('bonus_balance', 10, 2)->default(0)->comment('赠金余额');
                $table->decimal('freeze_amount', 10, 2)->default(0)->comment('冻结金额');

                // 状态管理
                $table->tinyInteger('status')->default(1)->comment('状态:1待激活 2正常 3冻结 4作废 5退卡 6过期');

                // 时间信息
                $table->bigInteger('open_time')->nullable()->comment('开卡时间');
                $table->bigInteger('expire_time')->nullable()->comment('到期时间');
                $table->bigInteger('last_used_time')->nullable()->comment('最近使用时间');

                // 开卡信息
                $table->bigInteger('sales_emp_id')->nullable()->comment('开卡销售员');
                $table->bigInteger('store_id')->nullable()->comment('开卡门店');

                // 来源信息
                $table->tinyInteger('source_type')->default(1)->comment('来源:1直接购买 2套餐拆分 3转卡升级');
                $table->string('closed_reason', 255)->nullable()->comment('作废/退卡原因');

                // 通用字段
                $table->bigInteger('created_by')->nullable()->comment('创建者');
                $table->bigInteger('updated_by')->nullable()->comment('更新者');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                // 索引
                $table->index('status', 'idx_status');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_customer_card')) {
            $schema->dropIfExists('biz_customer_card');
        }
    }
};
