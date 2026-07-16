<?php

/**
 * 移除 biz_card_definition 中的 project_discount, product_discount, consume_rate 字段
 *
 * 业务调整：充值卡不再单独配置项目折扣/产品折扣/耗卡率
 * - project_discount, product_discount: 由 2026_07_13_000010 添加
 * - consume_rate: 由 2026_07_13_000012 添加
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        $toDrop = ['project_discount', 'product_discount', 'consume_rate'];
        $pending = [];
        foreach ($toDrop as $col) {
            if ($schema->hasColumn('biz_card_definition', $col)) {
                $pending[] = $col;
            }
        }

        if (!empty($pending)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($pending) {
                foreach ($pending as $col) {
                    $table->dropColumn($col);
                }
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        // 回滚时恢复字段（按原定义）
        $toRestore = [];
        if (!$schema->hasColumn('biz_card_definition', 'project_discount')) {
            $toRestore['project_discount'] = fn(Blueprint $t) => $t->decimal('project_discount', 3, 2)->default(1.00)->after('discount_rate')->comment('项目折扣(充值卡,0-1)');
        }
        if (!$schema->hasColumn('biz_card_definition', 'product_discount')) {
            $toRestore['product_discount'] = fn(Blueprint $t) => $t->decimal('product_discount', 3, 2)->default(1.00)->after('project_discount')->comment('产品折扣(充值卡,0-1)');
        }
        if (!$schema->hasColumn('biz_card_definition', 'consume_rate')) {
            $toRestore['consume_rate'] = fn(Blueprint $t) => $t->integer('consume_rate')->default(100)->after('product_discount')->comment('耗卡率(0-100百分比)');
        }

        if (!empty($toRestore)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($toRestore) {
                foreach ($toRestore as $callback) {
                    $callback($table);
                }
            });
        }
    }
};
