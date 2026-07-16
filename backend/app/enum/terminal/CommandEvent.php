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
namespace app\enum\terminal;

use core\foundation\interface\IEnum;

enum CommandEvent: string implements IEnum
{
    /**
     * 杩炴帴鎴愬姛浜嬩欢
     */
    case LINK_SUCCESS = 'command-link';

    /**
     * 鎵ц鎴愬姛浜嬩欢
     */
    case EXEC_SUCCESS = 'command-success';

    /**
     * 鎵ц瀹屾垚浜嬩欢
     */
    case EXEC_COMPLETED = 'command-completed';

    /**
     * 鎵ц鍑洪敊浜嬩欢
     */
    case EXEC_ERROR = 'command-error';

    /**
     * 榛樿/鏈煡浜嬩欢
     */
    case DEFAULT = 'message'; // 榛樿浜嬩欢绫诲瀷

    /**
     * 鑾峰彇鐘舵€佹樉绀烘枃鏈?
     */
    public function label(): string
    {
        return match ($this) {
            self::LINK_SUCCESS => '閾炬帴鎴愬姛',
            self::EXEC_SUCCESS => '鎵ц鎴愬姛',
            self::EXEC_COMPLETED => '鎵ц瀹屾垚',
            self::EXEC_ERROR => '鎵ц鍑洪敊',
            self::DEFAULT => '榛樿',
        };
    }

}

