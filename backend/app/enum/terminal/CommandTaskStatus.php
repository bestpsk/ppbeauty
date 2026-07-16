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

/**
 * 鍛戒护浠诲姟浠诲姟鏋氫妇绫?
 *
 * @author Mr.April
 * @since  1.0
 */
enum CommandTaskStatus: int implements IEnum
{
    case Waiting = 0;
    case Connecting = 1;
    case Executing = 2;
    case Success = 3;
    case Failed = 4;
    case Unknown = 5;

    /**
     * 鑾峰彇鐘舵€佸搴旂殑 CSS 棰滆壊绫诲瀷
     * 鐢ㄤ簬鍓嶇鏄剧ず鏍峰紡
     */
    public function color(): string
    {
        return match ($this) {
            self::Waiting=>'purple',
            self::Connecting => 'orange',
            self::Executing => 'orange',
            self::Success => 'green',
            self::Failed => 'red',
            self::Unknown => 'blue',
        };
    }

    /**
     * 鑾峰彇鐘舵€佹樉绀烘枃鏈?
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => '浠诲姟宸插垱寤猴紝绛夊緟鎵ц',
            self::Connecting => '浠诲姟姝ｅ湪寤虹珛杩炴帴',
            self::Executing => '浠诲姟姝ｅ湪鎵ц涓?,
            self::Success => '浠诲姟鎵ц鎴愬姛',
            self::Failed => '浠诲姟鎵ц澶辫触',
            self::Unknown => '浠诲姟鐘舵€佹湭鐭?,
        };
    }
}

