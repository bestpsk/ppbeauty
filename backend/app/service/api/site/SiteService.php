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
namespace app\service\api\site;

use app\service\api\system\ConfigService;

/**
 * 站点数据服务
 */
class SiteService
{
    public function __construct(
        AdvertisementService $advertisementService,
        LinkService $linkService,
        MenuService $menuService,
        ConfigService $configService
    ) {
        $this->advertisementService = $advertisementService;
        $this->linkService = $linkService;
        $this->menuService = $menuService;
        $this->configService = $configService;
    }

    /**
     * 获取站点首页数据
     */
    public function getSiteData(): array
    {
        return [
            'advertisements' => $this->advertisementService->getAds(),
            'links'          => $this->linkService->getAllLinks(),
            'menus'          => $this->menuService->getNavigationList(),
            'config'         => $this->configService->getByGroup('web'),
        ];
    }
}
