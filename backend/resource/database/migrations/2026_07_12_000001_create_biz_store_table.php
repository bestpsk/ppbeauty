<?php

/**
 * 创建门店表 biz_store
 *
 * 美业门店管理基础表，作为未来员工、顾客、收银模块的底层依赖
 * 表前缀 biz_ 表示业务表（区别于 sys_ 系统表）
 *
 * 表结构：
 * - 基础信息：编码、名称、类型、联系人、电话
 * - 地址信息：省市区、详细地址、经纬度
 * - 营业配置：营业时段、营业状态、多部门收银开关、会员跨店通用开关
 * - 支付渠道：JSON 字段存储 {cash,wechat,alipay,bank} 开关
 * - 预留字段：print_template_id 对接未来打印模板模块
 * - 多租户：tenant_id 字段隔离，雪花ID主键，Unix时间戳
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_store')) {
            $schema->create('biz_store', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('门店ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID(雪花ID)');
                $table->index('tenant_id', 'idx_tenant_id');

                // 基础信息
                $table->string('code', 50)->comment('门店编码(同租户内唯一)');
                $table->string('name', 100)->comment('门店名称');
                $table->tinyInteger('store_type')->default(1)->comment('门店类型:1直营 2加盟 3联营');
                $table->string('contact_person', 50)->nullable()->comment('联系人');
                $table->string('contact_phone', 20)->nullable()->comment('联系电话');

                // 地址信息
                $table->string('province', 50)->nullable()->comment('省份');
                $table->string('city', 50)->nullable()->comment('城市');
                $table->string('district', 50)->nullable()->comment('区县');
                $table->string('address', 255)->nullable()->comment('详细地址');
                $table->decimal('longitude', 10, 7)->nullable()->comment('经度');
                $table->decimal('latitude', 10, 7)->nullable()->comment('纬度');

                // 营业配置
                $table->string('business_hours_start', 10)->nullable()->comment('营业开始时间(HH:mm)');
                $table->string('business_hours_end', 10)->nullable()->comment('营业结束时间(HH:mm)');
                $table->tinyInteger('business_status')->default(1)->comment('营业状态:1开业 2停业 3装修中');
                $table->tinyInteger('multi_dept_cashier')->default(0)->comment('多部门收银开关:0关 1开');
                $table->tinyInteger('cross_store_member')->default(0)->comment('会员跨店通用:0关 1开');

                // 支付渠道配置（JSON）
                $table->json('payment_config')->nullable()->comment('支付渠道配置{cash:1,wechat:1,alipay:1,bank:0}');

                // 预留字段
                $table->bigInteger('print_template_id')->nullable()->comment('收银打印模板ID(预留)');
                $table->string('image', 255)->nullable()->comment('门店图片');

                // 通用字段
                $table->integer('sort')->default(0)->comment('排序');
                $table->tinyInteger('enabled')->default(1)->comment('启用状态:1启用 0禁用');
                $table->bigInteger('created_by')->nullable()->comment('创建者');
                $table->bigInteger('updated_by')->nullable()->comment('更新者');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('修改时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');
                $table->longText('remark')->nullable()->comment('备注');

                // 索引
                $table->unique(['code', 'tenant_id'], 'uk_tenant_code');
                $table->index('enabled', 'idx_enabled');
                $table->index('business_status', 'idx_business_status');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_store')) {
            $schema->dropIfExists('biz_store');
        }
    }
};
