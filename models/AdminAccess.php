<?php

namespace app\models;

use Yii;

/**
 * Centralizes admin panel authorization by role and action.
 */
class AdminAccess {
    public const TEMPLATE_RETURN_PROFILES = 'profiles';
    private const SUPERADMIN_ONLY_ACTIONS = [
        'users',
        'update-user-role',
    ];

    private const TEMPLATE_EDITOR_ACTIONS = [
        'profiles',
        'view-template-category',
        'view-template',
        'create-template',
        'update-template',
        'delete-template',
        'view-element',
        'create-element',
        'update-element',
        'delete-element',
        'update-order',
        'request-template-approval',
    ];

    public static function canAccessAction(string $actionId): bool {
        if (Yii::$app->user->isGuest) {
            return false;
        }

        if (in_array($actionId, self::SUPERADMIN_ONLY_ACTIONS, true)) {
            return AdminStats::hasSuperAdminAccess();
        }

        if (AdminStats::hasTemplateEditorAccess()) {
            return in_array($actionId, self::TEMPLATE_EDITOR_ACTIONS, true);
        }

        return AdminStats::hasAdminAccess();
    }

    public static function mustFilterTemplatesByOwner(): bool {
        return AdminStats::hasTemplateEditorAccess() && ! AdminStats::hasAdminAccess();
    }

    public static function canViewTemplate(Templates $template): bool {
        return self::isTemplateAccessibleToCurrentUser($template);
    }

    public static function canEditTemplate(Templates $template): bool {
        if (! self::mustFilterTemplatesByOwner()) {
            return true;
        }

        return $template->isOwnedBy((int) Yii::$app->user->id) && ! $template->isListed();
    }

    public static function canPreviewTemplateOnScholar(Templates $template): bool {
        return ! Yii::$app->user->isGuest && $template->isOwnedBy((int) Yii::$app->user->id);
    }

    /**
     * @param \yii\db\ActiveQuery $query
     */
    public static function applyMyTemplatesFilter($query): void {
        if (! self::mustFilterTemplatesByOwner()) {
            return;
        }

        $query->andWhere(['owner_user_id' => (int) Yii::$app->user->id]);
    }

    public static function canManageTemplateFeedback(): bool {
        return AdminStats::hasAdminAccess();
    }

    public static function canManageTemplateCategories(): bool {
        return AdminStats::hasAdminAccess();
    }

    public static function isTemplateEditorOnly(): bool {
        return AdminStats::hasTemplateEditorAccess() && ! AdminStats::hasAdminAccess();
    }

    public static function canRequestTemplateApproval(Templates $template): bool {
        if (! self::isTemplateEditorOnly()) {
            return false;
        }

        return $template->isOwnedBy((int) Yii::$app->user->id) &&
            ! $template->isListed() &&
            ! $template->isPendingApprovalRequest();
    }

    public static function canReviewTemplateApproval(): bool {
        return AdminStats::hasAdminAccess();
    }

    public static function normalizeTemplateReturn(?string $return): ?string {
        return $return === self::TEMPLATE_RETURN_PROFILES ? self::TEMPLATE_RETURN_PROFILES : null;
    }

    /**
     * @return array route params for the template list the user came from
     */
    public static function getTemplateBackUrl(Templates $template, ?string $return = null): array {
        if (self::normalizeTemplateReturn($return) === self::TEMPLATE_RETURN_PROFILES) {
            return ['profiles'];
        }

        return ['view-template-category', 'id' => $template->profile_template_category_id];
    }

    /**
     * @return array<string, string>
     */
    public static function templateReturnParams(?string $return): array {
        $return = self::normalizeTemplateReturn($return);

        return $return !== null ? ['return' => $return] : [];
    }

    private static function isTemplateAccessibleToCurrentUser(Templates $template): bool {
        if (! self::mustFilterTemplatesByOwner()) {
            return true;
        }

        return $template->isOwnedBy((int) Yii::$app->user->id);
    }
}
