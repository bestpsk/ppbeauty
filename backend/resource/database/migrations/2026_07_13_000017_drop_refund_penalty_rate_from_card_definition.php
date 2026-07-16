<?php

/**
 * 从 biz_card_definition 表删除 refund_penalty_rate 字段
 *
 * 退卡手续费率字段已移除，不再使用
 * 注意：数据库使用 lm_ 前缀，实际表名为 lm_biz_card_definition
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('lm_biz_card_definition')) {
            return;
        }
        if ($schema->hasColumn('lm_biz_card_definition', 'refund_penalty_rate')) {
            $schema->table('lm_biz_card_definition', function (Blueprint $table) {
                $table->dropColumn('refund_penalty_rate');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('lm_biz_card_definition')) {
            return;
        }
        if (!$schema->hasColumn('lm_biz_card_definition', 'refund_penalty_rate')) {
            $schema->table('lm_biz_card_definition', function (Blueprint $table) {
                $table->decimal('refund_penalty_rate', 5, 2)->default(0)->after('project_bind_type')->comment('退卡手续费率');
            });
        }
    }
};
