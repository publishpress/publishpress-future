<?php

namespace PublishPress\Future\Modules\Workflows\Models;

use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
use PublishPress\Future\Framework\WordPress\Facade\HooksFacade;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AppendDebugLog;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\BulkChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\BulkDeletePosts;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ChangeUserRole;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddUserRole;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemoveUserRole;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdateUserMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeleteUserMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdateUserProfile;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeactivatePostWorkflow;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeletePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeletePostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DoAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UserInteraction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\QueryPosts;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemovePostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendInSiteNotification;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendConfirmationEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendRay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SetPostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\StickPost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UnstickPost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdatePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdatePostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DuplicatePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartAddOrderNote;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCreateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartExpireCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartGenerateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartChangeOrderStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCancelSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartDuplicateProduct;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartRefundOrder;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartPauseResumeSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooExpireCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooSetProductSalePrice;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooSetProductStock;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooChangeOrderStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooAddOrderNote;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCreateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooGenerateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCreateProduct;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCreateOrder;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCancelSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooChangeSubscriptionStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooAddMembership;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooRemoveMembership;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SetPostAuthors;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostAuthor;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemovePostAuthor;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnAdminInit;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCustomAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnTermsAdded;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnInit;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnLegacyActionTrigger;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostAuthorChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostMetaChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostRowAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostSave;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostSchedule;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostStatusChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostUpdate;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostCreate;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostWorkflowEnable;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnSchedule;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserRoleChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserCreate;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserDelete;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderCreated;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderRefunded;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionCreated;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCheckoutComplete;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCouponApplied;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooProductPriceChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooProductStockChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooOrderStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooCouponApplied;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooSubscriptionStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooMembershipStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostAuthorsChanged;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

\defined('ABSPATH') || exit;

class StepTypesModel implements StepTypesModelInterface
{
    public const STEP_TYPE_ACTION = "action";

    public const STEP_TYPE_TRIGGER = "trigger";

    public const STEP_TYPE_ADVANCED = "advanced";

    public const STEP_VERSION = "1";

    public const DEFAULT_ICON_BACKGROUND = "#ffffff";

    public const DEFAULT_ICON_FOREGROUND = "#1e1e1e";

    private $hooks;

    private $categories = [];

    private $triggerSteps = [];

    private $actionSteps = [];

    private $advancedSteps = [];

    /**
     * @var SettingsFacade
     */
    private $settingsFacade;

    public function __construct(HooksFacade $hooks, SettingsFacade $settingsFacade)
    {
        $this->hooks = $hooks;
        $this->settingsFacade = $settingsFacade;
    }

    private function getDefaultCategories()
    {
        $categories = [
            [
                "name" => "post",
                "label" => __("Post", "post-expirator"),
                "icon" => [
                    "src" => "media-document",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "future",
                "label" => __("PublishPress Future", "post-expirator"),
                "icon" => [
                    "src" => "media-document",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "user",
                "label" => __("User", "post-expirator"),
                "icon" => [
                    "src" => "media-document",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "site",
                "label" => __("Site", "post-expirator"),
                "icon" => [
                    "src" => "media-document",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "flow",
                "label" => __("Flow Control", "post-expirator"),
                "icon" => [
                    "src" => "route",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "async",
                "label" => __("Asynchronous", "post-expirator"),
                "icon" => [
                    "src" => "media-document",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "debug",
                "label" => __("Debug", "post-expirator"),
                "icon" => [
                    "src" => "debug",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "db-query",
                "label" => __("Data Query", "post-expirator"),
                "icon" => [
                    "src" => "db-query",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ],
            [
                "name" => "messages",
                "label" => __("Messages", "post-expirator"),
                "icon" => [
                    "src" => "messages",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],

            ],
        ];

        if (class_exists('PPCart_Order')) {
            $categories[] = [
                "name" => "publishpress-cart",
                "label" => __("PublishPress Cart", "post-expirator"),
                "icon" => [
                    "src" => "cart",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ];
        }

        if (class_exists('WooCommerce')) {
            $categories[] = [
                "name" => "woocommerce",
                "label" => __("WooCommerce", "post-expirator"),
                "icon" => [
                    "src" => "cart",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ];
        }

        if (class_exists('MultipleAuthors\\Classes\\Utils')) {
            $categories[] = [
                "name" => "authors",
                "label" => __("Authors", "post-expirator"),
                "icon" => [
                    "src" => "groups",
                    "background" => self::DEFAULT_ICON_BACKGROUND,
                    "foreground" => self::DEFAULT_ICON_FOREGROUND,
                ],
            ];
        }

        return $categories;
    }

    public function convertInstancesToArray($instances, $type): array
    {
        $instancesCopy = $instances;

        /**
         * @var StepTypeInterface $instance
         */
        foreach ($instancesCopy as &$instance) {
            $instanceClass = get_class($instance);

            $instance = $this->applyDefaultParams(
                [
                    "type" => $instance->getReactFlowNodeType(),
                    "elementaryType" => $instance->getElementaryType(),
                    "name" => $instanceClass::getNodeTypeName(),
                    "label" => $instance->getLabel(),
                    "description" => $instance->getDescription(),
                    "category" => $instance->getCategory(),
                    "frecency" => $instance->getFrecency(),
                    "icon" => [
                        "src" => $instance->getIcon(),
                        "background" => self::DEFAULT_ICON_BACKGROUND,
                        "foreground" => self::DEFAULT_ICON_FOREGROUND,
                    ],
                    "settingsSchema" => $instance->getSettingsSchema(),
                    "validationSchema" => $instance->getValidationSchema(),
                    "className" => $instance->getCSSClass(),
                    "version" => $instance->getVersion(),
                    "outputSchema" => $instance->getOutputSchema(),
                    "handleSchema" => $instance->getHandleSchema(),
                    "baseSlug" => $instance->getBaseSlug(),
                    "isProFeature" => $instance->isProFeature(),
                    "stepScopedVariablesSchema" => $instance->getStepScopedVariablesSchema(),
                ],
                $type
            );
        }

        return $instancesCopy;
    }

    private function getDefaultTriggerSteps()
    {
        $nodesInstances = [
            OnPostSave::getNodeTypeName() => new OnPostSave(),
            OnPostUpdate::getNodeTypeName() => new OnPostUpdate(),
            OnPostCreate::getNodeTypeName() => new OnPostCreate(),
            OnPostPublish::getNodeTypeName() => new OnPostPublish(),
            OnPostSchedule::getNodeTypeName() => new OnPostSchedule(),
            OnPostStatusChange::getNodeTypeName() => new OnPostStatusChange(),
            OnPostWorkflowEnable::getNodeTypeName() => new OnPostWorkflowEnable(),
            OnLegacyActionTrigger::getNodeTypeName() => new OnLegacyActionTrigger($this->hooks),
            OnSchedule::getNodeTypeName() => new OnSchedule(),
            OnPostMetaChange::getNodeTypeName() => new OnPostMetaChange(),
            OnPostAuthorChange::getNodeTypeName() => new OnPostAuthorChange(),
            OnPostRowAction::getNodeTypeName() => new OnPostRowAction(),
            OnUserRoleChange::getNodeTypeName() => new OnUserRoleChange(),
            OnUserCreate::getNodeTypeName() => new OnUserCreate(),
            OnUserDelete::getNodeTypeName() => new OnUserDelete(),
            OnTermsAdded::getNodeTypeName() => new OnTermsAdded(),
            OnCustomAction::getNodeTypeName() => new OnCustomAction(),
        ];

        if (class_exists('PPCart_Order')) {
            $nodesInstances[OnCartOrderCreated::getNodeTypeName()] = new OnCartOrderCreated();
            $nodesInstances[OnCartOrderRefunded::getNodeTypeName()] = new OnCartOrderRefunded();
            $nodesInstances[OnCartSubscriptionStatusChanged::getNodeTypeName()] =
                new OnCartSubscriptionStatusChanged();
            $nodesInstances[OnCartSubscriptionCreated::getNodeTypeName()] = new OnCartSubscriptionCreated();
            $nodesInstances[OnCartCheckoutComplete::getNodeTypeName()] = new OnCartCheckoutComplete();
            $nodesInstances[OnCartCouponApplied::getNodeTypeName()] = new OnCartCouponApplied();
        }

        if (class_exists('WooCommerce')) {
            $nodesInstances[OnWooProductPriceChanged::getNodeTypeName()] = new OnWooProductPriceChanged();
            $nodesInstances[OnWooProductStockChanged::getNodeTypeName()] = new OnWooProductStockChanged();
            $nodesInstances[OnWooOrderStatusChanged::getNodeTypeName()] = new OnWooOrderStatusChanged();
            $nodesInstances[OnWooCouponApplied::getNodeTypeName()] = new OnWooCouponApplied();

            // Subscription trigger (Pro) — only when WooCommerce Subscriptions is active.
            if (class_exists('WC_Subscriptions')) {
                $nodesInstances[OnWooSubscriptionStatusChanged::getNodeTypeName()] =
                    new OnWooSubscriptionStatusChanged();
            }

            // Membership trigger (Pro) — only when WooCommerce Memberships is active.
            if (function_exists('wc_memberships')) {
                $nodesInstances[OnWooMembershipStatusChanged::getNodeTypeName()] =
                    new OnWooMembershipStatusChanged();
            }
        }

        if (class_exists('MultipleAuthors\\Classes\\Utils')) {
            $nodesInstances[OnPostAuthorsChanged::getNodeTypeName()] = new OnPostAuthorsChanged();
        }

        if ($this->settingsFacade->getExperimentalFeaturesStatus()) {
            $nodesInstances[OnInit::getNodeTypeName()] = new OnInit();
            $nodesInstances[OnAdminInit::getNodeTypeName()] = new OnAdminInit();
        }

        return $nodesInstances;
    }

    private function getDefaultActionSteps()
    {
        $nodesInstances = [
            DeletePost::getNodeTypeName() => new DeletePost(),
            StickPost::getNodeTypeName() => new StickPost(),
            UnstickPost::getNodeTypeName() => new UnstickPost(),
            AddPostTerm::getNodeTypeName() => new AddPostTerm(),
            SetPostTerm::getNodeTypeName() => new SetPostTerm(),
            RemovePostTerm::getNodeTypeName() => new RemovePostTerm(),
            ChangePostStatus::getNodeTypeName() => new ChangePostStatus(),
            BulkChangePostStatus::getNodeTypeName() => new BulkChangePostStatus(),
            BulkDeletePosts::getNodeTypeName() => new BulkDeletePosts(),
            ChangeUserRole::getNodeTypeName() => new ChangeUserRole(),
            AddUserRole::getNodeTypeName() => new AddUserRole(),
            RemoveUserRole::getNodeTypeName() => new RemoveUserRole(),
            UpdateUserMeta::getNodeTypeName() => new UpdateUserMeta(),
            DeleteUserMeta::getNodeTypeName() => new DeleteUserMeta(),
            UpdateUserProfile::getNodeTypeName() => new UpdateUserProfile(),
            SendEmail::getNodeTypeName() => new SendEmail(),
            DeactivatePostWorkflow::getNodeTypeName() => new DeactivatePostWorkflow(),
            AddPostMeta::getNodeTypeName() => new AddPostMeta(),
            DeletePostMeta::getNodeTypeName() => new DeletePostMeta(),
            UpdatePostMeta::getNodeTypeName() => new UpdatePostMeta(),
            UpdatePost::getNodeTypeName() => new UpdatePost(),
            SendInSiteNotification::getNodeTypeName() => new SendInSiteNotification(),
            DuplicatePost::getNodeTypeName() => new DuplicatePost(),
        ];

        if (class_exists('PPCart_Order')) {
            $nodesInstances[PpCartAddOrderNote::getNodeTypeName()] = new PpCartAddOrderNote();
            $nodesInstances[PpCartChangeOrderStatus::getNodeTypeName()] = new PpCartChangeOrderStatus();
            $nodesInstances[PpCartCancelSubscription::getNodeTypeName()] = new PpCartCancelSubscription();
            $nodesInstances[PpCartDuplicateProduct::getNodeTypeName()] = new PpCartDuplicateProduct();
            $nodesInstances[PpCartRefundOrder::getNodeTypeName()] = new PpCartRefundOrder();
            $nodesInstances[PpCartPauseResumeSubscription::getNodeTypeName()] = new PpCartPauseResumeSubscription();
        }

        if (class_exists('PPCart_Pro_Global_Coupons')) {
            $nodesInstances[PpCartCreateCoupon::getNodeTypeName()] = new PpCartCreateCoupon();
            $nodesInstances[PpCartGenerateCoupon::getNodeTypeName()] = new PpCartGenerateCoupon();
            $nodesInstances[PpCartExpireCoupon::getNodeTypeName()] = new PpCartExpireCoupon();
        }

        if (class_exists('WooCommerce')) {
            $nodesInstances[WooExpireCoupon::getNodeTypeName()] = new WooExpireCoupon();
            $nodesInstances[WooSetProductSalePrice::getNodeTypeName()] = new WooSetProductSalePrice();
            $nodesInstances[WooSetProductStock::getNodeTypeName()] = new WooSetProductStock();
            $nodesInstances[WooChangeOrderStatus::getNodeTypeName()] = new WooChangeOrderStatus();
            $nodesInstances[WooAddOrderNote::getNodeTypeName()] = new WooAddOrderNote();
            $nodesInstances[WooCreateCoupon::getNodeTypeName()] = new WooCreateCoupon();
            $nodesInstances[WooGenerateCoupon::getNodeTypeName()] = new WooGenerateCoupon();
            $nodesInstances[WooCreateProduct::getNodeTypeName()] = new WooCreateProduct();
            $nodesInstances[WooCreateOrder::getNodeTypeName()] = new WooCreateOrder();

            // Subscriptions actions (Pro) — only when WooCommerce Subscriptions is active.
            if (class_exists('WC_Subscriptions')) {
                $nodesInstances[WooCancelSubscription::getNodeTypeName()] = new WooCancelSubscription();
                $nodesInstances[WooChangeSubscriptionStatus::getNodeTypeName()] = new WooChangeSubscriptionStatus();
            }

            // Memberships actions (Pro) — only when WooCommerce Memberships is active.
            if (function_exists('wc_memberships')) {
                $nodesInstances[WooAddMembership::getNodeTypeName()] = new WooAddMembership();
                $nodesInstances[WooRemoveMembership::getNodeTypeName()] = new WooRemoveMembership();
            }
        }

        if (class_exists('MultipleAuthors\\Classes\\Utils')) {
            $nodesInstances[SetPostAuthors::getNodeTypeName()] = new SetPostAuthors();
            $nodesInstances[AddPostAuthor::getNodeTypeName()] = new AddPostAuthor();
            $nodesInstances[RemovePostAuthor::getNodeTypeName()] = new RemovePostAuthor();
        }

        return $nodesInstances;
    }

    private function getDefaultAdvancedSteps()
    {
        $nodesInstances = [
            ScheduleDelay::getNodeTypeName() => new ScheduleDelay(),
            QueryPosts::getNodeTypeName() => new QueryPosts(),
            Conditional::getNodeTypeName() => new Conditional(),
            AppendDebugLog::getNodeTypeName() => new AppendDebugLog(),
            DoAction::getNodeTypeName() => new DoAction(),
            SendConfirmationEmail::getNodeTypeName() => new SendConfirmationEmail(),
            UserInteraction::getNodeTypeName() => new UserInteraction(),
        ];

        if (function_exists('ray')) {
            $nodesInstances[SendRay::getNodeTypeName()] = new SendRay();
        }

        return $nodesInstances;
    }

    private function applyDefaultParams(array $step, string $type): array
    {
        $normalized = [];

        $defaultStepAttributes = [
            "id" => "",
            "type" => $type,
            "elementaryType" => "",
            "name" => "",
            "label" => "",
            "description" => "",
            "baseSlug" => "step",
            "initiatlAttributes" => [],
            "category" => "",
            "disabled" => false,
            "isDisabled" => false,
            "frecency" => 1,
            "icon" => [
                "src" => "media-document",
                "background" => "#ffffff",
                "foreground" => "#1e1e1e",
            ],
            "version" => self::STEP_VERSION,
            "settingsSchema" => [],
            "outputSchema" => [],
            "className" => "react-flow__node-genericNode",
            "handleSchema" => [],
            "isProFeature" => false,
        ];

        return array_merge($defaultStepAttributes, $step);
    }

    public function getTriggerSteps(): array
    {
        if (!empty($this->triggerSteps)) {
            return $this->triggerSteps;
        }

        $this->triggerSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_TRIGGER_STEPS,
            $this->getDefaultTriggerSteps()
        );

        /** @deprecated 4.3.1 */
        $this->triggerSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_TRIGGER_NODES,
            $this->triggerSteps
        );


        return $this->triggerSteps;
    }

    public function getActionSteps(): array
    {
        if (!empty($this->actionSteps)) {
            return $this->actionSteps;
        }

        $this->actionSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_ACTION_STEPS,
            $this->getDefaultActionSteps()
        );

        /** @deprecated 4.3.1 */
        $this->actionSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_ACTION_NODES,
            $this->actionSteps
        );

        return $this->actionSteps;
    }

    public function getAdvancedSteps(): array
    {
        if (!empty($this->advancedSteps)) {
            return $this->advancedSteps;
        }


        $this->advancedSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_ADVANCED_STEPS,
            $this->getDefaultAdvancedSteps()
        );

        /** @deprecated 4.3.1 */
        $this->advancedSteps = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_ADVANCED_NODES,
            $this->advancedSteps
        );

        return $this->advancedSteps;
    }

    public function getCategories(): array
    {
        if (!empty($this->categories)) {
            return $this->categories;
        }

        $this->categories = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_STEP_CATEGORIES,
            $this->getDefaultCategories()
        );

        /** @deprecated 4.3.1 */
        $this->categories = $this->hooks->applyFilters(
            HooksAbstract::FILTER_WORKFLOW_NODE_CATEGORIES,
            $this->categories
        );

        return $this->categories;
    }

    public function getAllStepTypesIndexedByName(): array
    {
        $nodeTypes = $this->getAllStepTypes();

        $indexed = [];

        foreach ($nodeTypes as $nodeType) {
            $nodeTypeClass = get_class($nodeType);
            $indexed[$nodeTypeClass::getNodeTypeName()] = $nodeType;
        }

        return $indexed;
    }

    public function getStepType(string $name): ?StepTypeInterface
    {
        $nodes = $this->getAllStepTypesIndexedByName();

        return $nodes[$name] ?? null;
    }

    public function getStrings(): array
    {
        $nodeTypes = $this->getAllStepTypesIndexedByName();

        $strings = [];
        foreach ($nodeTypes as $nodeType) {
            $nodeTypeClass = get_class($nodeType);

            $strings[$nodeTypeClass::getNodeTypeName()] = [
                'label' => $nodeType->getLabel(),
                'description' => $nodeType->getDescription(),
            ];
        }

        return $strings;
    }

    public function getAllStepTypes(): array
    {
        return array_merge(
            $this->getTriggerSteps(),
            $this->getActionSteps(),
            $this->getAdvancedSteps()
        );
    }

    public function getAllStepTypesByType(): array
    {
        return [
            self::STEP_TYPE_ACTION => $this->getActionSteps(),
            self::STEP_TYPE_TRIGGER => $this->getTriggerSteps(),
            self::STEP_TYPE_ADVANCED => $this->getAdvancedSteps(),
        ];
    }
}
