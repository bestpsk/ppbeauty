<?php
declare(strict_types=1);

/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */
namespace app\platform\controller;

use app\adminapi\controller\Crud;
use core\foundation\tool\Json;
use support\Request;

/**
 * 平台端控制器基类
 *
 * 继承自 adminapi 的 Crud 基类，复用所有 CRUD 通用逻辑
 * 仅提供 success/fail 响应辅助方法，无业务逻辑
 * 平台端与 adminapi 共享 AdminDao/AdminModel，但查询时绕过 TenantScope
 */
class Base extends Crud
{
    /**
     * 返回成功响应
     *
     * @param string $msg
     * @param mixed $data
     * @param int $code
     * @return \support\Response
     */
    protected function success(string $msg = 'ok', mixed $data = [], int $code = 0): \support\Response
    {
        return Json::success($msg, $data, $code);
    }

    /**
     * 返回失败响应
     *
     * @param string $msg
     * @param mixed $data
     * @param int $code
     * @return \support\Response
     */
    protected function fail(string $msg = 'error', mixed $data = [], int $code = 400): \support\Response
    {
        return Json::fail($msg, $data, $code);
    }
}
