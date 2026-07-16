export const DictEnum = {
  SYS_LOCKED_STATUS: 'system.LockedStatus',
  SYS_ENABLED_STATUS: 'common.EnabledStatus',
  SYS_YES_NO: 'common.YesNoStatus',
  SYS_SEX: 'system.Sex',

  SYS_DICT_DATA_TYPE: 'system.DictDataType',
  SYS_DICT_GROUP_CODE: 'sys_dict_group_code',

  SYS_MENU_TYPE: 'system.MenuType',
  SYS_MENU_OPEN_TYPE: 'system.MenuOpenType',
  SYS_REQUEST_MODE: 'system.RequestMethod',

  SYS_USER_ADMIN_TYPE: 'system.UserAdminType',
  SYS_ROLE_TYPE: 'system.RoleType',
  SYS_DATA_PERMISSION: 'system.DataPermission',

  SYS_MONITOR_CRONTAB_MODE: 'system.TaskScheduleMode',
  SYS_MONITOR_CRONTAB_TYPE: 'system.TaskScheduleType',
  SYS_MONITOR_CRONTAB_CYCLE: 'system.TaskScheduleCycle',
  SYS_MONITOR_CRONTAB_WEEK: 'system.Week',

  SYS_MONITOR_SERVER_CPU: 'monitor_server_cpu',
  SYS_MONITOR_SERVER_MEMORY: 'monitor_server_memory',

  SYS_NOTICE_TYPE: 'system.NoticeType',
  SYS_MESSAGE_TYPE: 'system.MessageType',
  SYS_MESSAGE_STATUS: 'system.MessageStatus',
  SYS_MESSAGE_PRIORITY: 'system.MessagePriority',

  SYS_CLOUD_STORAGE: 'system.CloudStorage',

  SYS_OPERATION_RESULT: 'system.OperationResult',

  SYS_DB_TYPE: 'system.DbType',
  SYS_ISOLATION_MODE: 'platform.IsolationMode',
  SYS_TENANT_ADMIN_TYPE: 'system.TenantAdminType',
  MEMBER_POINT_TYPE: 'member.PointType',
  MEMBER_POINT_SOURCE: 'member.PointSource',
  WEB_MENU_CATEGORY: 'web.MenuCategory',
  WEB_MENU_TYPE: 'web.MenuType',
  WEB_MENU_TARGET: 'web.MenuTarget',

  REVIEW_TYPE: 'review.ReviewType',
  REVIEW_STATUS: 'review.ReviewStatus',

  MSG_TEMPLATE_TYPE: 'content.MessageTemplateType',
  MSG_TEMPLATE_PUSH_RULE: 'content.MessageTemplatePushRule',

  BIZ_STORE_TYPE: 'biz.StoreType',
  BIZ_STORE_BUSINESS_STATUS: 'biz.StoreBusinessStatus',
  BIZ_DEPT_TYPE: 'biz.DeptType',
  BIZ_SUPPLIER_TYPE: 'biz.SupplierType',
  BIZ_SUPPLIER_SETTLEMENT_CYCLE: 'biz.SupplierSettlementCycle',
  BIZ_SUPPLIER_COOPERATION_STATUS: 'biz.SupplierCooperationStatus',
  BIZ_PRODUCT_CATEGORY: 'biz.ProductCategory',
  BIZ_PRODUCT_UNIT: 'biz.ProductUnit',
  BIZ_PRODUCT_RETAILABLE: 'biz.ProductRetailable',
  BIZ_SERVICE_CATEGORY: 'biz.ServiceCategory',
  BIZ_SERVICE_COMMISSION_TYPE: 'biz.ServiceCommissionType',
  BIZ_SERVICE_BOOKABLE: 'biz.ServiceBookable',
  BIZ_SERVICE_DISCOUNTABLE: 'biz.ServiceDiscountable',
  BIZ_CARD_TYPE: 'biz.CardType',
  BIZ_CARD_STATUS: 'biz.CardStatus',
  BIZ_CARD_CHANGE_TYPE: 'biz.CardChangeType',
  BIZ_CARD_EXPIRE_TYPE: 'biz.CardExpireType',
  BIZ_CARD_USE_RULE_TYPE: 'biz.CardUseRuleType',
  BIZ_CARD_PROJECT_BIND_TYPE: 'biz.CardProjectBindType',

  // 顾客管理模块
  BIZ_CUSTOMER_STATUS: 'biz.CustomerStatus',
  BIZ_CUSTOMER_GENDER: 'biz.CustomerGender',
  BIZ_CUSTOMER_CHANNEL: 'biz.CustomerChannel',
  BIZ_CUSTOMER_REFERRER_TYPE: 'biz.CustomerReferrerType',
  BIZ_MEMBER_LEVEL_UPGRADE_TYPE: 'biz.MemberLevelUpgradeType',
  BIZ_MEMBER_LEVEL_BENEFIT_TYPE: 'biz.MemberLevelBenefitType',
  BIZ_CUSTOMER_DEBT_TYPE: 'biz.CustomerDebtType',
  BIZ_CUSTOMER_DEBT_STATUS: 'biz.CustomerDebtStatus',
  BIZ_CUSTOMER_VISIT_TYPE: 'biz.CustomerVisitType',
  BIZ_CUSTOMER_RELATION_TYPE: 'biz.CustomerRelationType',
  BIZ_CUSTOMER_TAG_TYPE: 'biz.CustomerTagType',
  BIZ_CUSTOMER_BIRTHDAY_TYPE: 'biz.CustomerBirthdayType',
  BIZ_CUSTOMER_SIX_PERIOD: 'biz.CustomerSixPeriod',

  // 收银管理模块
  BIZ_PAYMENT_METHOD: 'biz.PaymentMethod',
  BIZ_ORDER_STATUS: 'biz.OrderStatus',
  BIZ_CONSUME_TYPE: 'biz.ConsumeType',
  BIZ_PERSON_TYPE: 'biz.PersonType',
  BIZ_SERVICE_PROGRESS: 'biz.ServiceProgress',

  // 员工管理模块
  BIZ_EMPLOYEE_STATUS: 'biz.EmployeeStatus',
  BIZ_EMPLOYEE_BOOKABLE: 'biz.EmployeeBookable',
  BIZ_EMPLOYEE_CONTRACT_TYPE: 'biz.EmployeeContractType',
} as const;

export type DictEnumKey = keyof typeof DictEnum;
