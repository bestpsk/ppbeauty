<?php

/**
 * 创建收银管理相关表（5张表）
 *
 * 收银管理模块核心表结构：
 * - biz_cashier_order: 收银订单主表
 * - biz_cashier_order_item: 订单明细
 * - biz_cashier_order_performance: 业绩分成
 * - biz_cashier_pending_order: 挂单
 * - biz_cashier_person_count: 人次统计
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 1. 收银订单主表
        if (!$schema->hasTable('biz_cashier_order')) {
            $schema->create('biz_cashier_order', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('订单ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('order_no', 32)->comment('订单编号');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->unsignedBigInteger('customer_id')->nullable()->comment('顾客ID');
                $table->string('customer_name', 50)->nullable()->comment('顾客姓名');
                $table->string('customer_phone', 20)->nullable()->comment('顾客电话');
                $table->tinyInteger('is_new_customer')->default(0)->comment('是否新会员:0否 1是');
                $table->string('voucher_no', 50)->nullable()->comment('凭证号');
                $table->string('consume_type', 50)->nullable()->comment('消费类型:cash/open_card/recharge/card_consume/repay/refund/deposit');
                $table->decimal('total_amount', 12, 2)->default(0)->comment('合计金额');
                $table->decimal('discount', 5, 2)->default(100.00)->comment('折扣比例');
                $table->decimal('receivable_amount', 12, 2)->default(0)->comment('应收金额');
                $table->decimal('paid_amount', 12, 2)->default(0)->comment('实收金额');
                $table->decimal('debt_amount', 12, 2)->default(0)->comment('欠款金额');
                $table->string('payment_method', 50)->nullable()->comment('付款方式:cash/wechat/alipay/bank/combined');
                $table->text('payment_info')->nullable()->comment('付款详细信息 JSON');
                $table->unsignedBigInteger('department_id')->nullable()->comment('部门ID');
                $table->string('department_name', 100)->nullable()->comment('部门名称');
                $table->tinyInteger('status')->default(0)->comment('订单状态:0待审核 1已审核 2已取消');
                $table->unsignedBigInteger('audit_user_id')->nullable()->comment('审核人ID');
                $table->string('audit_user_name', 50)->nullable()->comment('审核人姓名');
                $table->bigInteger('audit_time')->nullable()->comment('审核时间');
                $table->date('order_date')->nullable()->comment('订单日期');
                $table->bigInteger('order_time')->nullable()->comment('订单时间');
                $table->unsignedBigInteger('creator_id')->nullable()->comment('创建人ID');
                $table->string('creator_name', 50)->nullable()->comment('创建人姓名');
                $table->longText('remark')->nullable()->comment('备注');
                $table->unsignedBigInteger('original_order_id')->nullable()->comment('退款的原始订单ID');
                $table->unsignedBigInteger('refund_record_id')->nullable()->comment('退款记录ID');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->unique('order_no', 'uk_order_no');
                $table->index(['tenant_id', 'store_id'], 'idx_tenant_store');
                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['tenant_id', 'status'], 'idx_tenant_status');
                $table->index(['tenant_id', 'order_date'], 'idx_tenant_date');
                $table->index(['tenant_id', 'consume_type'], 'idx_tenant_consume');
                $table->index('department_id', 'idx_department');
            });
        }

        // 2. 订单明细表
        if (!$schema->hasTable('biz_cashier_order_item')) {
            $schema->create('biz_cashier_order_item', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('明细ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('order_id')->comment('订单ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->string('item_type', 20)->comment('项目类型:project服务项目/product产品/card卡项');
                $table->string('card_type', 20)->nullable()->comment('卡类型:recharge/package/time');
                $table->unsignedBigInteger('item_id')->nullable()->comment('项目/产品/卡项ID');
                $table->string('item_name', 100)->comment('项目名称');
                $table->string('item_code', 50)->nullable()->comment('项目编码');
                $table->decimal('quantity', 10, 2)->default(1.00)->comment('数量');
                $table->decimal('unit_price', 12, 2)->comment('单价');
                $table->decimal('total_price', 12, 2)->comment('总价');
                $table->decimal('account_price', 12, 2)->default(0)->comment('入账价');
                $table->decimal('card_consumption', 12, 2)->default(0)->comment('耗卡金额');
                $table->decimal('debt_amount', 12, 2)->default(0)->comment('欠款金额');
                $table->json('extra_data')->nullable()->comment('额外数据 JSON');
                $table->json('employee_ids')->nullable()->comment('服务人ID数组 JSON');
                $table->json('manager_ids')->nullable()->comment('管理人ID数组 JSON');
                $table->tinyInteger('refund_status')->default(0)->comment('退款状态:0未退 1部分退 2全退');
                $table->decimal('refund_amount', 10, 2)->default(0)->comment('退款金额');
                $table->decimal('refund_quantity', 10, 2)->default(0)->comment('退款数量');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'order_id'], 'idx_tenant_order');
                $table->index('order_id', 'idx_order');
                $table->index('item_id', 'idx_item');
            });
        }

        // 3. 业绩分成表
        if (!$schema->hasTable('biz_cashier_order_performance')) {
            $schema->create('biz_cashier_order_performance', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('业绩ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('order_id')->comment('订单ID');
                $table->unsignedBigInteger('order_item_id')->nullable()->comment('订单明细ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->string('person_type', 20)->comment('人员类型:servicePerson/manager/department');
                $table->unsignedBigInteger('employee_id')->nullable()->comment('员工ID');
                $table->string('employee_name', 50)->nullable()->comment('员工姓名');
                $table->unsignedBigInteger('department_id')->nullable()->comment('部门ID');
                $table->string('department_name', 100)->nullable()->comment('部门名称');
                $table->string('item_type', 20)->nullable()->comment('项目类型');
                $table->unsignedBigInteger('item_id')->nullable()->comment('项目ID');
                $table->string('item_name', 100)->nullable()->comment('项目名称');
                $table->decimal('ratio', 5, 2)->default(0)->comment('业绩比例');
                $table->decimal('sales_performance', 12, 2)->default(0)->comment('销售业绩');
                $table->decimal('commissionable_performance', 12, 2)->default(0)->comment('可提成业绩');
                $table->decimal('performance_wage', 12, 2)->default(0)->comment('业绩工资');
                $table->decimal('consumption', 12, 2)->default(0)->comment('消耗');
                $table->decimal('manual_wage', 12, 2)->default(0)->comment('手工工资');
                $table->decimal('project_count', 10, 2)->default(0)->comment('项目次');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index(['tenant_id', 'order_id'], 'idx_tenant_order');
                $table->index('order_id', 'idx_order');
                $table->index('order_item_id', 'idx_order_item');
                $table->index('employee_id', 'idx_employee');
                $table->index('department_id', 'idx_department');
            });
        }

        // 4. 挂单表
        if (!$schema->hasTable('biz_cashier_pending_order')) {
            $schema->create('biz_cashier_pending_order', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('挂单ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->unsignedBigInteger('customer_id')->nullable()->comment('顾客ID');
                $table->string('customer_name', 50)->nullable()->comment('顾客姓名');
                $table->json('cashier_data')->comment('收银数据 JSON');
                $table->unsignedBigInteger('creator_id')->nullable()->comment('创建人ID');
                $table->string('creator_name', 50)->nullable()->comment('创建人姓名');
                $table->unsignedBigInteger('service_id')->nullable()->comment('服务记录ID');
                $table->string('order_type', 50)->nullable()->comment('订单类型:cash/open-card/recharge-card/card-consumption');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'store_id'], 'idx_tenant_store');
                $table->index(['tenant_id', 'customer_id'], 'idx_tenant_customer');
                $table->index(['customer_id', 'order_type'], 'idx_customer_order_type');
            });
        }

        // 5. 人次统计表
        if (!$schema->hasTable('biz_cashier_person_count')) {
            $schema->create('biz_cashier_person_count', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('统计ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->unsignedBigInteger('customer_id')->nullable()->comment('顾客ID');
                $table->string('person_type', 20)->comment('人员类型:servicePerson/manager/department');
                $table->unsignedBigInteger('employee_id')->nullable()->comment('员工ID');
                $table->string('employee_name', 50)->nullable()->comment('员工姓名');
                $table->unsignedBigInteger('department_id')->nullable()->comment('部门ID');
                $table->string('department_name', 100)->nullable()->comment('部门名称');
                $table->date('date')->comment('日期');
                $table->decimal('person_count', 5, 2)->default(1.00)->comment('人次');
                $table->unsignedBigInteger('order_id')->nullable()->comment('关联订单ID');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index(['tenant_id', 'store_id', 'date'], 'idx_tenant_store_date');
                $table->index('customer_id', 'idx_customer');
                $table->index('order_id', 'idx_order');
                $table->index(['employee_id', 'person_type', 'date'], 'idx_employee_type_date');
            });
        }
    }

    public function down(Builder $schema): void
    {
        // 先删除子表，再删除主表
        $schema->dropIfExists('biz_cashier_person_count');
        $schema->dropIfExists('biz_cashier_pending_order');
        $schema->dropIfExists('biz_cashier_order_performance');
        $schema->dropIfExists('biz_cashier_order_item');
        $schema->dropIfExists('biz_cashier_order');
    }
};
