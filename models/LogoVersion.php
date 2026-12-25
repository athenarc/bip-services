<?php

namespace app\models;

use app\components\LogoSvg;
use Yii;
use yii\base\InvalidArgumentException;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Inflector;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * A version of the BIP! logo: either the main logo or a special edition (anniversary, Christmas...).
 * The displayed logo is the current special edition or, when there is none, the current main logo.
 *
 * @property int $id
 * @property string $type
 * @property string $name
 * @property string|null $description
 * @property string|null $creator Credits, displayed as they are
 * @property string|null $tooltip
 * @property string|null $link_url
 * @property string $svg
 * @property int $is_public
 * @property int|null $created_by_user_id
 * @property string $created_at
 * @property string $updated_at
 * @property LogoVersionPeriod[] $periods
 */
class LogoVersion extends ActiveRecord {
    public const TYPE_MAIN = 'main';
    public const TYPE_SPECIAL = 'special';

    /** Periods mean the same on every installation sharing the database. */
    private const TIME_ZONE = 'Europe/Athens';

    /** @var UploadedFile|null */
    public $file;

    /** @var self|null */
    private static $displayed;

    public static function tableName() {
        return '{{%logo_versions}}';
    }

    public function rules() {
        return [
            [['name', 'description', 'creator', 'tooltip', 'link_url'], 'trim'],
            [['name', 'type'], 'required'],
            [['type'], 'in', 'range' => array_keys(self::typeLabels())],
            [['name', 'tooltip', 'link_url'], 'string', 'max' => 255],
            [['creator'], 'string', 'max' => 500],
            [['description'], 'string', 'max' => 2000],
            [['is_public'], 'boolean'],
            [['is_public'], 'default', 'value' => 1],
            [
                ['link_url'],
                'match',
                'pattern' => '~^(https?://|/(?!/))\S+$~i',
                'message' => 'Use a full address (https://...) or a path of this website (/blog/1).',
            ],
            [
                ['file'],
                'file',
                'extensions' => 'svg, png, jpg, jpeg, webp',
                'checkExtensionByMimeType' => false,
                'maxSize' => LogoSvg::MAX_BYTES,
                'skipOnEmpty' => ! $this->isNewRecord,
                'uploadRequired' => 'Choose a logo file.',
            ],
            [['file'], 'validatePackage'],
        ];
    }

    public function attributeLabels() {
        return [
            'file' => $this->isNewRecord ? 'Logo file' : 'Replace logo file',
            'creator' => 'Creator',
            'tooltip' => 'Tooltip',
            'link_url' => 'Link',
            'is_public' => 'Show on the Visual identity page',
        ];
    }

    public function attributeHints() {
        return [
            'file' => 'A self-contained SVG without JavaScript, or a PNG, JPG or WebP image. Up to 1 MB.',
            'creator' => 'Displayed as it is, e.g. "Designed by ...". Mention who made the design and the animation.',
            'tooltip' => 'Shown when hovering over the logo. The name is used if empty.',
            'link_url' => 'Optional, where the logo leads on the landing pages, e.g. a blog post about it: /blog/1',
        ];
    }

    public static function typeLabels(): array {
        return [self::TYPE_SPECIAL => 'Special edition', self::TYPE_MAIN => 'Main logo'];
    }

    public function getPeriods(): ActiveQuery {
        return $this->hasMany(LogoVersionPeriod::class, ['logo_version_id' => 'id'])->orderBy(['starts_at' => SORT_ASC]);
    }

    public static function now(string $modifier = 'now'): string {
        return (new \DateTime($modifier, new \DateTimeZone(self::TIME_ZONE)))->format('Y-m-d H:i:s');
    }

    /** Converts the uploaded file to a package, reporting what is wrong with it to the admin. */
    public function validatePackage($attribute): void {
        if (! $this->file instanceof UploadedFile) {
            return;
        }

        try {
            $this->svg = LogoSvg::fromFile($this->file->tempName);
        } catch (InvalidArgumentException $e) {
            $this->addError($attribute, $e->getMessage());
        }
    }

    public function beforeSave($insert) {
        if (! parent::beforeSave($insert)) {
            return false;
        }
        $this->updated_at = self::now();

        if ($insert) {
            $this->created_at = $this->updated_at;
        }

        return true;
    }

    /** The logo to display now. Never fails: without tables or an active logo it is the built-in one. */
    public static function getDisplayed(): self {
        if (self::$displayed === null) {
            try {
                self::$displayed = self::findCurrent(self::TYPE_SPECIAL) ?? self::findCurrent(self::TYPE_MAIN);
            } catch (\yii\base\Exception $e) {
                // E.g. the code was deployed before running the migrations.
                Yii::warning('Showing the built-in logo: ' . $e->getMessage(), __METHOD__);
            }
            self::$displayed = self::$displayed ?? self::createBuiltIn();
        }

        return self::$displayed;
    }

    public static function findCurrent(string $type): ?self {
        $now = self::now();

        return self::find()
            ->alias('v')
            ->innerJoin(['p' => LogoVersionPeriod::tableName()], 'p.logo_version_id = v.id')
            ->where(['v.type' => $type])
            ->andWhere(['<=', 'p.starts_at', $now])
            ->andWhere(['or', ['p.ends_at' => null], ['>', 'p.ends_at', $now]])
            ->orderBy(['p.starts_at' => SORT_DESC])
            ->limit(1)
            ->one();
    }

    /**
     * Versions for the Visual identity page, most recently displayed first. Versions that were never displayed are
     * left out, so an upcoming edition is not revealed before its time.
     * @return self[]
     */
    public static function findGallery(string $type): array {
        try {
            $versions = self::find()->where(['type' => $type, 'is_public' => 1])->with('periods')->all();
        } catch (\yii\base\Exception $e) {
            Yii::warning('Logo gallery is not available: ' . $e->getMessage(), __METHOD__);

            return [];
        }
        $versions = array_filter($versions, static function (self $version) {
            return $version->getPastPeriods() !== [];
        });

        return self::sortByLastDisplayed($versions);
    }

    /**
     * Most recently displayed first: by the end of the last period that has started, so the
     * current version leads. Versions that were never displayed go last.
     * @param self[] $versions
     * @return self[]
     */
    public static function sortByLastDisplayed(array $versions): array {
        $sortKey = static function (self $version): array {
            $periods = $version->getPastPeriods();
            $last = end($periods);

            return $last === false ? ['', ''] : [$last->ends_at ?? '9999', $last->starts_at];
        };
        usort($versions, static function (self $a, self $b) use ($sortKey) {
            return $sortKey($b) <=> $sortKey($a);
        });

        return $versions;
    }

    /** @return LogoVersionPeriod[] periods that have started, including the current one */
    public function getPastPeriods(): array {
        return array_values(array_filter($this->periods, static function (LogoVersionPeriod $period) {
            return ! $period->isScheduled();
        }));
    }

    public function getCurrentPeriod(): ?LogoVersionPeriod {
        foreach ($this->periods as $period) {
            if ($period->isCurrent()) {
                return $period;
            }
        }

        return null;
    }

    public function getTitle(): string {
        return (string) ($this->tooltip ?: $this->name);
    }

    public function getHref(): ?string {
        if (empty($this->link_url)) {
            return null;
        }

        return $this->link_url[0] === '/' ? Url::to('@web' . $this->link_url) : $this->link_url;
    }

    public function getFileName(): string {
        return (Inflector::slug($this->name) ?: 'bip-logo') . '.svg';
    }

    private static function createBuiltIn(): self {
        // Attributes come from the table, which may not exist: fill the record without its schema.
        $logo = new BuiltInLogo();
        $logo->type = self::TYPE_MAIN;
        $logo->name = 'BIP! Services';
        $logo->svg = (string) file_get_contents(Yii::getAlias('@app/resources/logos/regular.svg'));

        return $logo;
    }
}
