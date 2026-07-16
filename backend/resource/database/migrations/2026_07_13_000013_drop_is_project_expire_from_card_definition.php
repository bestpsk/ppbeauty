<?php

/**
 * 从 biz_card_definition 表删除 is_project_expire 字段
 * 该字段在前端表单中已移除，DB 中也不再保留
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        if ($schema->hasColumn('biz_card_definition', 'is_project_expire')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->dropColumn('is_project_expire');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        if (!$schema->hasColumn('biz_card_definition', 'is_project_expire')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->tinyInteger('is_project_expire')->default(1)->after('is_expire_invalid')->comment('项目是否随卡过期(充值卡):0否 1是');
            });
        }
    }
};
