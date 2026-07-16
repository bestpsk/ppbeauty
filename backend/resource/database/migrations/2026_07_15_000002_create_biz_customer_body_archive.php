<?php

/**
 * 创建顾客身体档案表 biz_customer_body_archive
 *
 * 用于记录顾客身体理疗相关的详细档案信息：
 * - 基础体征：身高、体重、体型、健康状态
 * - 病史信息：过敏史、病史、用药情况
 * - 身体问题：身体问题多选及描述
 * - 分部位状况：颈部、肩部、背部、腰部、腿部
 * - 理疗相关：理疗史、理疗禁忌、护理建议
 * - 评估信息：评估人、评估时间
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_customer_body_archive')) {
            $schema->create('biz_customer_body_archive', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('档案ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->decimal('height', 5, 2)->nullable()->comment('身高cm');
                $table->decimal('weight', 5, 2)->nullable()->comment('体重kg');
                $table->string('body_shape', 20)->nullable()->comment('体型:偏瘦/标准/偏胖/肥胖');
                $table->string('health_status', 20)->nullable()->comment('健康状态:良好/一般/较差');
                $table->text('allergy_history')->nullable()->comment('过敏史');
                $table->text('medical_history')->nullable()->comment('病史');
                $table->text('medication')->nullable()->comment('用药情况');
                $table->string('body_problems', 255)->nullable()->comment('身体问题(逗号分隔多选)');
                $table->text('body_problems_desc')->nullable()->comment('身体问题描述');
                $table->text('neck_condition')->nullable()->comment('颈部状况');
                $table->text('shoulder_condition')->nullable()->comment('肩部状况');
                $table->text('back_condition')->nullable()->comment('背部状况');
                $table->text('waist_condition')->nullable()->comment('腰部状况');
                $table->text('leg_condition')->nullable()->comment('腿部状况');
                $table->text('therapy_history')->nullable()->comment('理疗史');
                $table->text('therapy_taboo')->nullable()->comment('理疗禁忌');
                $table->text('care_suggestion')->nullable()->comment('护理建议');
                $table->string('evaluator_name', 50)->nullable()->comment('评估人姓名');
                $table->bigInteger('evaluated_at')->nullable()->comment('评估时间戳');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('biz_customer_body_archive');
    }
};
