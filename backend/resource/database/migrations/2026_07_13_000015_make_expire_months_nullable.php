<?php

/**
 * 让 biz_card_definition.expire_months 允许 NULL
 *
 * 当 expire_type=3（不限制）时，前端传 expire_months=null，
 * 但原迁移只有 default(12) 没有 nullable()，导致 MySQL 报 1048 错误。
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }
        if ($schema->hasColumn('biz_card_definition', 'expire_months')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->integer('expire_months')->nullable()->default(12)->change();
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }
        if ($schema->hasColumn('biz_card_definition', 'expire_months')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->integer('expire_months')->default(12)->nullable(false)->change();
            });
        }
    }
};
