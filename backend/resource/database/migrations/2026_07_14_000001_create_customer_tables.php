<?php

/**
 * 创建顾客管理相关表（10张表）
 *
 * 顾客管理模块核心表结构：
 * - biz_customer: 顾客基础信息
 * - biz_customer_profile: 顾客动态档案
 * - biz_member_level: 会员等级配置
 * - biz_member_level_benefit: 会员等级权益
 * - biz_customer_member_level: 顾客等级关联
 * - biz_customer_debt: 顾客欠款台账
 * - biz_customer_relation: 顾客家属关联
 * - biz_customer_visit: 回访记录
 * - biz_customer_tag: 顾客标签
 * - biz_customer_tag_rel: 顾客标签关联
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 1. 顾客基础表
        if (!$schema->hasTable('biz_customer')) {
            $schema->create('biz_customer', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('顾客ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('customer_no', 32)->comment('顾客编号');
                $table->string('phone', 20)->comment('手机号');
                $table->string('real_name', 50)->nullable()->comment('真实姓名');
                $table->tinyInteger('gender')->default(0)->comment('性别:0未知 1男 2女');
                $table->date('birthday')->nullable()->comment('生日');
                $table->string('avatar', 255)->nullable()->comment('头像URL');
                $table->unsignedBigInteger('belong_store_id')->nullable()->comment('所属门店ID');
                $table->unsignedBigInteger('belong_manager_id')->nullable()->comment('归属管理者ID(员工ID)');
                $table->unsignedBigInteger('belong_server_id')->nullable()->comment('归属服务人ID(员工ID)');
                $table->tinyInteger('referrer_type')->default(0)->comment('推荐人类型:0无 1顾客 2员工');
                $table->unsignedBigInteger('referrer_id')->nullable()->comment('推荐人ID');
                $table->string('channel', 20)->default('natural')->comment('获客渠道');
                $table->tinyInteger('status')->default(1)->comment('状态:1正常 2流失 3黑名单');
                $table->string('loss_reason', 255)->nullable()->comment('流失原因');
                $table->string('black_reason', 255)->nullable()->comment('黑名单原因');
                $table->bigInteger('last_visit_time')->nullable()->comment('最近到店时间');
                $table->decimal('total_paid_amount', 10, 2)->default(0)->comment('累计实付金额');
                $table->integer('total_consume_times')->default(0)->comment('累计消费次数');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                $table->unique(['tenant_id', 'phone'], 'uk_tenant_phone');
                $table->unique(['tenant_id', 'customer_no'], 'uk_tenant_customer_no');
                $table->index('tenant_id', 'idx_tenant_id');
                $table->index(['tenant_id', 'belong_store_id'], 'idx_tenant_store');
                $table->index(['tenant_id', 'status'], 'idx_tenant_status');
                $table->index(['tenant_id', 'last_visit_time'], 'idx_tenant_last_visit');
            });
        }

        // 2. 顾客动态档案表
        if (!$schema->hasTable('biz_customer_profile')) {
            $schema->create('biz_customer_profile', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('档案ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->string('skin_type', 50)->nullable()->comment('肤质');
                $table->string('hair_type', 50)->nullable()->comment('发质');
                $table->text('allergy_history')->nullable()->comment('过敏史');
                $table->text('medical_history')->nullable()->comment('既往病史');
                $table->text('cosmetology_history')->nullable()->comment('过往美容史');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
            });
        }

        // 3. 会员等级配置表
        if (!$schema->hasTable('biz_member_level')) {
            $schema->create('biz_member_level', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('等级ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('level_name', 50)->comment('等级名称');
                $table->tinyInteger('upgrade_type')->default(1)->comment('升级规则:1累计实付 2消费次数 3充值总额');
                $table->decimal('upgrade_value', 10, 2)->default(0)->comment('升级阈值');
                $table->decimal('discount_rate', 3, 2)->default(1.00)->comment('等级折扣率');
                $table->tinyInteger('is_auto_upgrade')->default(1)->comment('是否自动升级:1是 0否');
                $table->tinyInteger('is_auto_downgrade')->default(0)->comment('是否自动降级:1是 0否');
                $table->smallInteger('sort')->default(0)->comment('排序');
                $table->tinyInteger('enabled')->default(1)->comment('启用:1是 0否');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                $table->index('tenant_id', 'idx_tenant_id');
                $table->index(['tenant_id', 'enabled'], 'idx_tenant_enabled');
            });
        }

        // 4. 会员等级权益表
        if (!$schema->hasTable('biz_member_level_benefit')) {
            $schema->create('biz_member_level_benefit', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('权益ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('level_id')->comment('关联等级ID');
                $table->string('benefit_type', 20)->comment('权益类型:discount/coupon/project/priority');
                $table->string('benefit_value', 255)->nullable()->comment('权益值');
                $table->string('exclude_service_ids', 255)->nullable()->comment('不适用项目ID(逗号分隔)');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index(['tenant_id', 'level_id'], 'idx_tenant_level');
            });
        }

        // 5. 顾客等级关联表
        if (!$schema->hasTable('biz_customer_member_level')) {
            $schema->create('biz_customer_member_level', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('关联ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->unsignedBigInteger('level_id')->comment('等级ID');
                $table->bigInteger('obtain_time')->nullable()->comment('获得等级时间');
                $table->bigInteger('expire_time')->nullable()->comment('等级有效期(NULL=永久)');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
                $table->string('remark', 255)->nullable()->comment('备注');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'level_id'], 'idx_tenant_level');
            });
        }

        // 6. 顾客欠款台账表
        if (!$schema->hasTable('biz_customer_debt')) {
            $schema->create('biz_customer_debt', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('欠款ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->tinyInteger('debt_type')->comment('欠款类型:1消费挂账 2购卡分期 3退卡待付');
                $table->unsignedBigInteger('related_id')->nullable()->comment('关联原单ID');
                $table->decimal('total_amount', 10, 2)->comment('总欠款金额');
                $table->decimal('paid_amount', 10, 2)->default(0)->comment('已还金额');
                $table->date('due_date')->nullable()->comment('到期还款日');
                $table->tinyInteger('status')->default(1)->comment('状态:1待还 2已结清 3逾期');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'status'], 'idx_tenant_status');
            });
        }

        // 7. 顾客家属关联表
        if (!$schema->hasTable('biz_customer_relation')) {
            $schema->create('biz_customer_relation', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('关联ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('main_customer_id')->comment('主账号顾客ID');
                $table->unsignedBigInteger('sub_customer_id')->comment('家属顾客ID');
                $table->string('relation_type', 20)->comment('关系:parent/spouse/child/sibling/friend');
                $table->tinyInteger('share_card')->default(0)->comment('是否共享卡项:1是 0否');
                $table->tinyInteger('share_bill')->default(0)->comment('是否合并账单:1是 0否');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'main_customer_id'], 'idx_tenant_main');
            });
        }

        // 8. 回访记录表
        if (!$schema->hasTable('biz_customer_visit')) {
            $schema->create('biz_customer_visit', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('回访ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->tinyInteger('visit_type')->comment('回访类型:1售前跟进 2售后关怀 3流失召回 4投诉处理');
                $table->text('content')->comment('回访内容');
                $table->bigInteger('next_visit_time')->nullable()->comment('下次回访时间');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('回访人ID');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
            });
        }

        // 9. 顾客标签表
        if (!$schema->hasTable('biz_customer_tag')) {
            $schema->create('biz_customer_tag', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('标签ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('tag_name', 50)->comment('标签名称');
                $table->tinyInteger('tag_type')->default(1)->comment('标签类型:1手动标签 2自动标签');
                $table->string('color', 20)->nullable()->comment('标签颜色');
                $table->smallInteger('sort')->default(0)->comment('排序');
                $table->tinyInteger('enabled')->default(1)->comment('启用:1是 0否');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index('tenant_id', 'idx_tenant_id');
            });
        }

        // 10. 顾客标签关联表
        if (!$schema->hasTable('biz_customer_tag_rel')) {
            $schema->create('biz_customer_tag_rel', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('关联ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->unsignedBigInteger('tag_id')->comment('标签ID');
                $table->bigInteger('expire_time')->nullable()->comment('标签有效期(NULL=永久)');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'tag_id'], 'idx_tenant_tag');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('biz_customer_tag_rel');
        $schema->dropIfExists('biz_customer_tag');
        $schema->dropIfExists('biz_customer_visit');
        $schema->dropIfExists('biz_customer_relation');
        $schema->dropIfExists('biz_customer_debt');
        $schema->dropIfExists('biz_customer_member_level');
        $schema->dropIfExists('biz_member_level_benefit');
        $schema->dropIfExists('biz_member_level');
        $schema->dropIfExists('biz_customer_profile');
        $schema->dropIfExists('biz_customer');
    }
};
