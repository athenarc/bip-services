<?php

namespace app\components;

use app\models\AdminStats;
use app\models\LogoVersion;
use Yii;
use yii\base\Widget;
use yii\helpers\Html;

/**
 * Displays a BIP! logo: the current one or, when given, a specific version.
 *
 * The logo is isolated in a shadow DOM, so many logos can be on the same page. Size it with the
 * CSS width of `.bip-logo` (css/bip-logo.css). Hover animations are started by js/bipLogo.js.
 * Admins can add ?logo_preview=<id> to any page to try a version before activating it.
 */
class LogoWidget extends Widget {
    /** @var LogoVersion|null */
    public $logo;

    /** @var bool Whether to link to the page set for this logo, e.g. a blog post about it. */
    public $link = false;

    private const SHADOW_CSS = ':host>svg{display:block;width:100%;height:auto;overflow:visible}'
        . '@media (prefers-reduced-motion:reduce){*{animation:none!important}}';

    public function run() {
        $logo = $this->logo ?? $this->findPreview() ?? LogoVersion::getDisplayed();

        // Not encoded: LogoSvg accepted the package before it was stored.
        $shadow = '<template shadowrootmode="open"><style>' . self::SHADOW_CSS . '</style>' . $logo->svg . '</template>';
        $html = Html::tag('div', $shadow, [
            'class' => 'bip-logo',
            'role' => 'img',
            'aria-label' => $logo->getTitle(),
            'title' => $logo->getTitle(),
        ]);

        return $this->link && $logo->getHref() !== null ? Html::a($html, $logo->getHref()) : $html;
    }

    private function findPreview(): ?LogoVersion {
        $id = Yii::$app->request->get('logo_preview');

        if (! is_string($id) || ! ctype_digit($id) || ! AdminStats::hasAdminAccess()) {
            return null;
        }

        return LogoVersion::findOne((int) $id);
    }
}
