<?php

/**
 * 增强 biz_card_def_item 表
 *
 * 添加卡种内容项的缺失字段：
 * - unit_price: 单价
 * - consume: 消耗金额
 * - manual_salary: 手工费
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_def_item')) {
            return;
        }

        $toAdd = [];
        if (!$schema->hasColumn('biz_card_def_item', 'unit_price')) {
            $toAdd[] = 'unit_price';
        }
        if (!$schema->hasColumn('biz_card_def_item', 'consume')) {
            $toAdd[] = 'consume';
        }
        if (!$schema->hasColumn('biz_card_def_item', 'manual_salary')) {
            $toAdd[] = 'manual_salary';
        }

        if (empty($toAdd)) {
            return;
        }

        $schema->table('biz_card_def_item', function (Blueprint $table) use ($toAdd) {
            if (in_array('unit_price', $toAdd)) {
                $table->decimal('unit_price', 10, 2)->default(0.00)->after('settle_price')->comment('单价');
            }
            if (in_array('consume', $toAdd)) {
                $table->decimal('consume', 10, 2)->default(0.00)->after('balance_amount')->comment('消耗金额');
            }
            if (in_array('manual_salary', $toAdd)) {
                $table->decimal('manual_salary', 10, 2)->default(0.00)->after('consume')->comment('手工费');
            }
        });
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_def_item')) {
            return;
        }

        $toDrop = [];
        foreach (['unit_price', 'consume', 'manual_salary'] as $col) {
            if ($schema->hasColumn('biz_card_def_item', $col)) {
                $toDrop[] = $col;
            }
        }

        if (empty($toDrop)) {
            return;
        }

        $schema->table('biz_card_def_item', function (Blueprint $table) use ($toDrop) {
            foreach ($toDrop as $col) {
                $table->dropColumn($col);
            }
        });
    }
};
