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
namespace app\adminapi\event\member;

use core\foundation\base\BaseEvent;

/**
 * 会员等级更新事件
 */
class MemberLevelUpdatedEvent extends BaseEvent
{
    public int|string $memberId;
    public int|string|null $oldLevelId;
    public int|string|null $newLevelId;
    public ?string $oldLevelName;
    public ?string $newLevelName;
    public string $reason;
    public string $remark;

    public function __construct(
        int|string $memberId,
        int|string|null $oldLevelId,
        int|string|null $newLevelId,
        ?string $oldLevelName = null,
        ?string $newLevelName = null,
        string $reason = '',
        string $remark = ''
    ) {
        $this->memberId = $memberId;
        $this->oldLevelId = $oldLevelId;
        $this->newLevelId = $newLevelId;
        $this->oldLevelName = $oldLevelName;
        $this->newLevelName = $newLevelName;
        $this->reason = $reason;
        $this->remark = $remark;
    }

    public function getEventName(): string
    {
        return 'adminapi.member.level.updated';
    }
}
