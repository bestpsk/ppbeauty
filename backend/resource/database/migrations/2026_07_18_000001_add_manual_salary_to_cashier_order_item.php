<?php

/**
 * 给 biz_cashier_order_item 表添加 manual_salary 字段
 *
 * 卡项消耗场景中,某些项目消耗会附带手工费（如美容师手工费）。
 * 原有 card_consumption 字段记录"耗卡金额",新增 manual_salary 字段独立记录"手工费"，
 * 二者均参与业绩分成算法（calculateServicePersonPerformance 等按 manual_salary × quantity / personCount 分摊）。
 *
 * 字段类型: decimal(12,2) default 0
 * 字段位置: 紧跟 card_consumption 之后
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasTable('biz_cashier_order_item')) {
            $schema->table('biz_cashier_order_item', function (Blueprint $table) use ($schema) {
                if (!$schema->hasColumn('biz_cashier_order_item', 'manual_salary')) {
                    $table->decimal('manual_salary', 12, 2)->default(0)->comment('手工费')->after('card_consumption');
                }
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_cashier_order_item')) {
            $schema->table('biz_cashier_order_item', function (Blueprint $table) use ($schema) {
                if ($schema->hasColumn('biz_cashier_order_item', 'manual_salary')) {
                    $table->dropColumn('manual_salary');
                }
            });
        }
    }
};
