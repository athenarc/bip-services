<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

class SummaryUsage extends ActiveRecord {
    public static function tableName() {
        return 'summary_usage';
    }

    public function rules() {
        return [
            [['user_id'], 'required'],
            [['user_id'], 'integer'],
            [['created_at'], 'safe'],
        ];
    }

    public static function logAndCheckQuota($userId) {
        $isSuperAdmin = User::isSuperAdminUserId((int) $userId);

        if (! $isSuperAdmin) {
            $threshold = (int) (AdminOptions::getValue('summarize_button_threshold') ?? 40);

            $count = self::find()
                ->where(['user_id' => $userId])
                ->andWhere(['DATE(created_at)' => date('Y-m-d')])
                ->count();

            error_log("CHECK_QUOTA: user ${userId} has ${count} / ${threshold}");

            if ($count >= $threshold) {
                error_log("QUOTA REACHED for user ${userId}");

                return false;
            }
        }

        $log = new self();
        $log->user_id = $userId;
        $log->created_at = date('Y-m-d H:i:s');

        if (! $log->save()) {
            error_log("FAILED TO SAVE LOG for user ${userId}");
            error_log(print_r($log->getErrors(), true));
        } else {
            error_log("LOG SAVED for user ${userId}");
        }

        return true;
    }

    public static function isQuotaReached($userId) {
        // Superadmins are not quota-limited; still return a structured payload
        // so the UI can show the AI model label without a usage counter.
        if (User::isSuperAdminUserId((int) $userId)) {
            return [
                'used' => 0,
                'limit' => null,
                'quotaReached' => false,
                'showQuota' => false,
            ];
        }

        // Get threshold from admin_options or fallback to 40
        $threshold = (int) (AdminOptions::getValue('summarize_button_threshold') ?? 40);

        // Count user summaries today
        $count = self::find()
            ->where(['user_id' => $userId])
            ->andWhere(['DATE(created_at)' => date('Y-m-d')])
            ->count();

        // Log the values for debugging
        error_log("SUMMARY QUOTA CHECK for user_id=${userId}: count=${count} / threshold=${threshold}");

        return [
            'used' => $count,
            'limit' => $threshold,
            'quotaReached' => $count >= $threshold,
            'showQuota' => true,
        ];
    }

    public static function isAiAssistantEnabledForCurrentUser(): bool {
        $user = Yii::$app->user;

        if ($user->isGuest) {
            return false;
        }

        return ! empty($user->identity->ai_features);
    }

    /**
     * Label of the current user's resolved AI model, or empty string for guests.
     */
    public static function currentAiModelLabel(): string {
        $user = Yii::$app->user;

        if ($user->isGuest || ! $user->identity) {
            return '';
        }

        return $user->identity->getAiModelLabel();
    }
}
