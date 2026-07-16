<?php

/**
 * 创建顾客面部档案表
 *
 * 顾客档案重构 - 面部档案模块：
 * - biz_customer_face_archive: 顾客面部档案表
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 顾客面部档案表
        if (!$schema->hasTable('biz_customer_face_archive')) {
            $schema->create('biz_customer_face_archive', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('档案ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('customer_id')->comment('顾客ID');
                $table->string('skin_type', 20)->nullable()->comment('皮肤类型:干性/油性/混合性/中性/敏感性');
                $table->string('moisture_level', 20)->nullable()->comment('水分程度:缺乏/一般/充足');
                $table->string('oil_level', 20)->nullable()->comment('油脂程度:缺乏/一般/过多');
                $table->string('elasticity', 20)->nullable()->comment('弹性程度:差/一般/好');
                $table->string('sensitivity', 20)->nullable()->comment('敏感程度:无/轻度/中度/重度');
                $table->string('face_problems', 255)->nullable()->comment('面部问题(逗号分隔多选)');
                $table->text('face_problems_desc')->nullable()->comment('面部问题描述');
                $table->string('eye_problems', 255)->nullable()->comment('眼部问题(逗号分隔多选)');
                $table->text('eye_problems_desc')->nullable()->comment('眼部问题描述');
                $table->string('lip_condition', 20)->nullable()->comment('唇部状况:正常/干燥/暗沉/唇纹深');
                $table->text('care_suggestion')->nullable()->comment('护理建议');
                $table->text('taboo')->nullable()->comment('禁忌事项');
                $table->json('photos')->nullable()->comment('照片记录JSON数组');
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
        $schema->dropIfExists('biz_customer_face_archive');
    }
};
