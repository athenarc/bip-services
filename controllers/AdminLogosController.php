<?php

namespace app\controllers;

use app\models\AdminStats;
use app\models\LogoVersion;
use app\models\LogoVersionPeriod;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Admin > Logos: upload, schedule and download the versions of the BIP! logo.
 * Kept apart from AdminController, which has CSRF validation disabled.
 */
class AdminLogosController extends BaseController {
    public function behaviors() {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => static function () {
                            return AdminStats::hasAdminAccess();
                        },
                    ],
                ],
                'denyCallback' => static function () {
                    throw new NotFoundHttpException('Page not found.');
                },
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'activate' => ['POST'],
                    'deactivate' => ['POST'],
                    'delete' => ['POST'],
                    'save-period' => ['POST'],
                    'delete-period' => ['POST'],
                ],
            ],
        ];
    }

    public function getViewPath() {
        return Yii::getAlias('@app/views/site');
    }

    public function actionIndex() {
        $logos = LogoVersion::find()->with('periods')->orderBy(['id' => SORT_DESC])->all();
        $byType = array_fill_keys(array_keys(LogoVersion::typeLabels()), []);

        foreach (LogoVersion::sortByLastDisplayed($logos) as $logo) {
            $byType[$logo->type][] = $logo;
        }

        return $this->renderSection(['mode' => 'list', 'logosByType' => $byType]);
    }

    public function actionCreate(string $type = LogoVersion::TYPE_SPECIAL) {
        $logo = new LogoVersion(['type' => $type, 'is_public' => 1]);
        $logo->created_by_user_id = Yii::$app->user->id;
        $period = $this->newPeriod($logo);

        if (! isset(LogoVersion::typeLabels()[$type])) {
            throw new NotFoundHttpException('Unknown logo type.');
        }

        if ($logo->load(Yii::$app->request->post())) {
            $logo->type = $type;
            $logo->file = UploadedFile::getInstance($logo, 'file');
            $period->load(Yii::$app->request->post());
            $hasPeriod = ! empty($period->starts_at) || ! empty($period->ends_at);
            $isValid = $logo->validate();

            if ($hasPeriod) {
                $isValid = $period->validate() && $isValid;
            }

            if ($isValid) {
                Yii::$app->db->transaction(static function () use ($logo, $period, $hasPeriod) {
                    $logo->save(false);

                    if ($hasPeriod) {
                        $period->logo_version_id = $logo->id;
                        $period->save(false);
                    }
                });
                $this->flash('success', 'Logo uploaded.' . $this->describeShortened($period));

                return $this->redirect(['edit', 'id' => $logo->id]);
            }
        }

        return $this->renderSection(['mode' => 'edit', 'logo' => $logo, 'period' => $period]);
    }

    public function actionEdit($id) {
        $logo = $this->findLogo($id);
        $type = $logo->type;

        if ($logo->load(Yii::$app->request->post())) {
            $logo->type = $type;
            $logo->file = UploadedFile::getInstance($logo, 'file');

            if ($logo->save()) {
                $this->flash('success', 'Logo saved.');

                return $this->redirect(['edit', 'id' => $logo->id]);
            }
        }

        return $this->renderSection(['mode' => 'edit', 'logo' => $logo, 'period' => $this->newPeriod($logo)]);
    }

    public function actionDownload($id) {
        $logo = $this->findLogo($id);

        return Yii::$app->response->sendContentAsFile($logo->svg, $logo->getFileName(), ['mimeType' => 'image/svg+xml']);
    }

    /** Displays a logo from now on, until another one is activated or it is stopped. */
    public function actionActivate($id): Response {
        $logo = $this->findLogo($id);

        if ($logo->getCurrentPeriod() === null) {
            $period = $this->newPeriod($logo);
            $period->starts_at = LogoVersion::now();
            $this->savePeriod($period, "\"{$logo->name}\" is now active.");
        }

        return $this->redirect(['index']);
    }

    public function actionDeactivate($id): Response {
        $logo = $this->findLogo($id);
        $period = $logo->getCurrentPeriod();

        if ($period !== null) {
            $period->updateAttributes(['ends_at' => LogoVersion::now()]);
            $this->flash('success', "\"{$logo->name}\" is no longer active.");
        }

        return $this->redirect(['index']);
    }

    /** Adds a period to a logo, or corrects an existing one. */
    public function actionSavePeriod($id, $period_id = null): Response {
        $logo = $this->findLogo($id);
        $period = $period_id === null ? $this->newPeriod($logo) : $this->findPeriod($logo, $period_id);
        $period->load(Yii::$app->request->post());
        $this->savePeriod($period, 'Period saved.');

        return $this->redirect(['edit', 'id' => $logo->id]);
    }

    public function actionDeletePeriod($id, $period_id): Response {
        $logo = $this->findLogo($id);
        $this->findPeriod($logo, $period_id)->delete();
        $this->flash('success', 'Period deleted.');

        return $this->redirect(['edit', 'id' => $logo->id]);
    }

    public function actionDelete($id): Response {
        $logo = $this->findLogo($id);

        if ($logo->getCurrentPeriod() !== null) {
            $this->flash('danger', 'This logo is active. Stop it or activate another one before deleting it.');
        } else {
            LogoVersionPeriod::deleteAll(['logo_version_id' => $logo->id]);
            $logo->delete();
            $this->flash('success', "\"{$logo->name}\" was deleted.");
        }

        return $this->redirect(['index']);
    }

    private function renderSection(array $data): string {
        return $this->render('admin/main', ['section' => 'logos', 'logos_data' => $data]);
    }

    private function newPeriod(LogoVersion $logo): LogoVersionPeriod {
        $period = new LogoVersionPeriod();
        $period->logo_version_id = $logo->id;
        $period->created_by_user_id = Yii::$app->user->id;
        // The overlap check needs the type of logos that are not saved yet.
        $period->populateRelation('logoVersion', $logo);

        return $period;
    }

    private function savePeriod(LogoVersionPeriod $period, string $message): void {
        if ($period->save()) {
            $this->flash('success', $message . $this->describeShortened($period));
        } else {
            $this->flash('danger', implode(' ', $period->getFirstErrors()));
        }
    }

    private function describeShortened(LogoVersionPeriod $period): string {
        if ($period->shortened === []) {
            return '';
        }

        return sprintf(' "%s" stops on %s.', implode('", "', $period->shortened), $period->starts_at);
    }

    private function flash(string $type, string $message): void {
        Yii::$app->session->setFlash($type, $message);
    }

    private function findLogo($id): LogoVersion {
        $logo = LogoVersion::findOne((int) $id);

        if ($logo === null) {
            throw new NotFoundHttpException('Logo not found.');
        }

        return $logo;
    }

    private function findPeriod(LogoVersion $logo, $id): LogoVersionPeriod {
        $period = LogoVersionPeriod::findOne(['id' => (int) $id, 'logo_version_id' => $logo->id]);

        if ($period === null) {
            throw new NotFoundHttpException('Period not found.');
        }

        return $period;
    }
}
