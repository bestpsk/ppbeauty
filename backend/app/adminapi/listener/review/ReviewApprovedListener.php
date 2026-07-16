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
namespace app\adminapi\listener\review;

use app\adminapi\event\review\ReviewApprovedEvent;
use app\enum\review\ReviewStatus;
use app\model\content\review\Review;
use core\foundation\base\BaseListener;
use core\infrastructure\logger\Logger;

/**
 * 审核通过事件监听器
 */
class ReviewApprovedListener extends BaseListener
{
    protected function process($event): void
    {
        $review = $event->review;

        // 记录日志
        Logger::info('审核通过', [
            'review_id'        => $review->id,
            'reviewable_type'  => $review->reviewable_type,
            'reviewable_id'    => $review->reviewable_id,
            'reviewer_id'      => $review->reviewer_id,
        ]);

        // 根据不同的审核类型处理业务逻辑
        $this->handleReviewable($review, ReviewStatus::APPROVED->value);
    }

    /**
     * 更新审核记录状态
     */
    protected function handleReviewable(Review $review, int $status): void
    {
        $review->status = $status;
        $review->reviewed_at = time();
        $review->save();
    }
}
