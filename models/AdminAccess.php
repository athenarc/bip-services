<?php

namespace app\models;

use Yii;

/**
 * Centralizes admin panel authorization by role and action.
 */
class AdminAccess {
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
        'reorder-elements',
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

    /**
     * Route of the template list a template belongs to: its category on the landing page
     * (admins) or "My templates" (template editors).
     * @return array
     */
    public static function getTemplateBackUrl(Templates $template): array {
        if (self::isTemplateEditorOnly()) {
            return ['profiles'];
        }

        return ['profiles', 'category' => $template->profile_template_category_id];
    }

    private static function isTemplateAccessibleToCurrentUser(Templates $template): bool {
        if (! self::mustFilterTemplatesByOwner()) {
            return true;
        }

        return $template->isOwnedBy((int) Yii::$app->user->id);
    }
}
