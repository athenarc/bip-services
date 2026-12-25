<?php

namespace app\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * A period in which a logo version was (or is scheduled to be) displayed.
 * The end is exclusive; an empty end means "until further notice".
 *
 * @property int $id
 * @property int $logo_version_id
 * @property string $starts_at
 * @property string|null $ends_at
 * @property int $is_approximate Whether the exact dates are not known
 * @property int|null $created_by_user_id
 * @property LogoVersion $logoVersion
 */
class LogoVersionPeriod extends ActiveRecord {
    /** @var string[] Names of the versions whose period was cut short by saving this one. */
    public $shortened = [];

    public static function tableName() {
        return '{{%logo_version_periods}}';
    }

    public function transactions() {
        return [self::SCENARIO_DEFAULT => self::OP_ALL];
    }

    public function rules() {
        return [
            [['starts_at', 'ends_at'], 'filter', 'filter' => [self::class, 'normalizeDate']],
            [['starts_at'], 'required'],
            [['is_approximate'], 'default', 'value' => 0],
            [['is_approximate'], 'boolean'],
            [['starts_at', 'ends_at'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [['ends_at'], 'validateRange'],
            [['starts_at'], 'validateOverlap'],
        ];
    }

    public function attributeLabels() {
        return ['starts_at' => 'Displayed from', 'ends_at' => 'Displayed until', 'is_approximate' => 'Approximate dates'];
    }

    public function getLogoVersion(): ActiveQuery {
        return $this->hasOne(LogoVersion::class, ['id' => 'logo_version_id']);
    }

    /** Accepts dates, and the values of datetime-local inputs. */
    public static function normalizeDate($value): ?string {
        $value = trim(str_replace('T', ' ', (string) $value));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value . ' 00:00:00';
        }

        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value) ? $value . ':00' : $value;
    }

    public function validateRange($attribute): void {
        if ($this->ends_at !== null && $this->ends_at <= $this->starts_at) {
            $this->addError($attribute, 'The end must be after the start.');
        }
    }

    /**
     * Two versions of the same type are never displayed together. The one that is displayed when
     * this period starts is cut short on save, but only from now on: history is never rewritten.
     */
    public function validateOverlap($attribute): void {
        if ($this->hasErrors()) {
            return;
        }

        foreach ($this->findOverlapping() as $other) {
            if ($this->canCutShort($other) || $this->canStopBefore($other)) {
                continue;
            }
            $this->addError($attribute, sprintf(
                'Overlaps with "%s" (%s to %s). Change that period first.',
                $other->logoVersion->name,
                $other->starts_at,
                $other->ends_at ?? 'now'
            ));
        }
    }

    public function beforeSave($insert) {
        if (! parent::beforeSave($insert)) {
            return false;
        }

        foreach ($this->findOverlapping() as $other) {
            if ($this->canCutShort($other)) {
                $other->updateAttributes(['ends_at' => $this->starts_at]);
                $this->shortened[] = $other->logoVersion->name;
            } elseif ($this->canStopBefore($other)) {
                $this->ends_at = $other->starts_at;
            }
        }

        return true;
    }

    public function isCurrent(): bool {
        $now = LogoVersion::now();

        return $this->starts_at <= $now && ($this->ends_at === null || $this->ends_at > $now);
    }

    public function isScheduled(): bool {
        return $this->starts_at > LogoVersion::now();
    }

    /** Public label, e.g. "Dec 2019 – Jan 2020 (approx.)" or "2022 – today" when only years matter. */
    public function getLabel(string $format = 'M Y'): string {
        $start = date($format, strtotime($this->starts_at));
        $suffix = $this->is_approximate ? ' (approx.)' : '';

        if ($this->ends_at === null) {
            return $start . ' – today' . $suffix;
        }
        // The end is exclusive: a period ending at midnight ended the day before.
        $end = $this->isCurrent() ? 'today' : date($format, strtotime($this->ends_at) - 1);

        return ($start === $end ? $start : $start . ' – ' . $end) . $suffix;
    }

    /** @return self[] ordered by start */
    private function findOverlapping(): array {
        $query = self::find()
            ->alias('p')
            ->innerJoin(['v' => LogoVersion::tableName()], 'v.id = p.logo_version_id')
            ->where(['v.type' => $this->logoVersion->type])
            ->andWhere(['or', ['p.ends_at' => null], ['>', 'p.ends_at', $this->starts_at]])
            ->orderBy(['p.starts_at' => SORT_ASC]);

        if ($this->ends_at !== null) {
            $query->andWhere(['<', 'p.starts_at', $this->ends_at]);
        }

        if (! $this->isNewRecord) {
            $query->andWhere(['<>', 'p.id', $this->id]);
        }

        return $query->all();
    }

    private function canCutShort(self $other): bool {
        // A minute of tolerance, because "now" is taken before the form is validated.
        $now = LogoVersion::now('-1 minute');

        return $other->starts_at < $this->starts_at && $this->starts_at >= $now;
    }

    /** An open-ended period simply stops when the next one starts. */
    private function canStopBefore(self $other): bool {
        return $this->ends_at === null && $other->starts_at > $this->starts_at;
    }
}
