<?php

/**
 * 为 biz_card_definition 添加业务控制字段
 *
 * 补齐参考系统中的合理字段：
 * - 充值卡: consume_rate, is_project_expire, is_prohibit_discount_modify
 * - 套餐/疗程卡: is_add_new_item_forbidden
 * - 过期配置: expire_date (修复 expire_type=1 无对应日期字段的设计缺陷)
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        $columnsToAdd = [
            'consume_rate'                => fn(Blueprint $t) => $t->integer('consume_rate')->default(100)->after('product_discount')->comment('耗卡率(0-100百分比)'),
            'is_project_expire'           => fn(Blueprint $t) => $t->tinyInteger('is_project_expire')->default(1)->after('is_expire_invalid')->comment('项目是否随卡过期(充值卡):0否 1是'),
            'is_prohibit_discount_modify' => fn(Blueprint $t) => $t->tinyInteger('is_prohibit_discount_modify')->default(0)->after('is_project_expire')->comment('禁止修改折扣(充值卡):0否 1是'),
            'is_add_new_item_forbidden'   => fn(Blueprint $t) => $t->tinyInteger('is_add_new_item_forbidden')->default(0)->after('is_prohibit_discount_modify')->comment('禁止添加新项(套餐/疗程卡):0否 1是'),
            'expire_date'                 => fn(Blueprint $t) => $t->date('expire_date')->nullable()->after('expire_months')->comment('固定过期日期(expire_type=1时使用)'),
        ];

        $pending = [];
        foreach ($columnsToAdd as $col => $callback) {
            if (!$schema->hasColumn('biz_card_definition', $col)) {
                $pending[$col] = $callback;
            }
        }

        if (!empty($pending)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($pending) {
                foreach ($pending as $callback) {
                    $callback($table);
                }
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        $newColumns = [
            'consume_rate',
            'is_project_expire',
            'is_prohibit_discount_modify',
            'is_add_new_item_forbidden',
            'expire_date',
        ];

        $toDrop = [];
        foreach ($newColumns as $col) {
            if ($schema->hasColumn('biz_card_definition', $col)) {
                $toDrop[] = $col;
            }
        }

        if (!empty($toDrop)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($toDrop) {
                foreach ($toDrop as $col) {
                    $table->dropColumn($col);
                }
            });
        }
    }
};
