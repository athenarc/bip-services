<?php

namespace app\models;

use Yii;
use yii\base\InvalidArgumentException;

/**
 * Lists graph entity labels and property keys for Admin Spaces annotation mapping.
 */
class GraphSchema {
    private const LABEL_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    /**
     * @return string[] Sorted unique entity labels
     */
    public static function listEntities(string $annotationDbKey, string $graphDbSystem, string $q = ''): array {
        [, $rows] = self::run($annotationDbKey, $graphDbSystem, 'CALL db.labels() YIELD label RETURN label ORDER BY label');

        return self::filterByQuery(self::columnValues($rows), $q);
    }

    /**
     * Property keys observed on nodes of the given entity label.
     *
     * @return string[] Sorted unique property keys
     */
    public static function listEntityProperties(string $annotationDbKey, string $graphDbSystem, string $entity, string $q = ''): array {
        if (! preg_match(self::LABEL_PATTERN, $entity)) {
            throw new InvalidArgumentException('Invalid graph entity label.');
        }

        $query = "MATCH (n:{$entity}) "
            . 'WITH n LIMIT 500 '
            . 'UNWIND keys(n) AS propertyKey '
            . 'RETURN DISTINCT propertyKey '
            . 'ORDER BY propertyKey';

        [, $rows] = self::run($annotationDbKey, $graphDbSystem, $query);

        return self::filterByQuery(self::columnValues($rows), $q);
    }

    /**
     * Distinct relationship type + neighbor label pairs from/to the given entity.
     *
     * @param string $direction "out" or "in"
     * @return array<int, array{rel: string, target: string}>
     */
    public static function listEntityNeighbors(
        string $annotationDbKey,
        string $graphDbSystem,
        string $entity,
        string $direction = 'out',
        string $q = ''
    ): array {
        if (! preg_match(self::LABEL_PATTERN, $entity)) {
            throw new InvalidArgumentException('Invalid graph entity label.');
        }

        $direction = $direction === 'in' ? 'in' : 'out';
        $pattern = $direction === 'out'
            ? "MATCH (a:{$entity})-[r]->(b)"
            : "MATCH (a:{$entity})<-[r]-(b)";

        $query = $pattern . ' '
            . 'WITH type(r) AS rel, labels(b) AS labs '
            . 'LIMIT 2000 '
            . 'UNWIND labs AS target '
            . 'RETURN DISTINCT rel, target '
            . 'ORDER BY rel, target';

        [, $rows] = self::run($annotationDbKey, $graphDbSystem, $query);
        $neighbors = [];
        $needle = mb_strtolower(trim($q));

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row[0], $row[1])) {
                continue;
            }
            $rel = $row[0];
            $target = $row[1];

            if (! is_string($rel) || $rel === '' || ! is_string($target) || $target === '') {
                continue;
            }

            if (! preg_match(self::LABEL_PATTERN, $rel) || ! preg_match(self::LABEL_PATTERN, $target)) {
                continue;
            }

            if ($needle !== ''
                && mb_strpos(mb_strtolower($rel), $needle) === false
                && mb_strpos(mb_strtolower($target), $needle) === false
            ) {
                continue;
            }

            $neighbors[] = ['rel' => $rel, 'target' => $target];
        }

        return $neighbors;
    }

    /**
     * @return array{0: mixed, 1: array}
     */
    private static function run(string $annotationDbKey, string $graphDbSystem, string $query): array {
        $dbs = Yii::$app->params['annotation_dbs'] ?? [];
        $systems = Yii::$app->params['graph_db_systems'] ?? [];

        if ($annotationDbKey === '' || ! isset($dbs[$annotationDbKey])) {
            throw new InvalidArgumentException('Unknown annotation database.');
        }

        if ($graphDbSystem === '' || ! isset($systems[$graphDbSystem])) {
            throw new InvalidArgumentException('Unknown graph database system.');
        }

        $conn = GraphConnectionFactory::createConnection($graphDbSystem, $dbs[$annotationDbKey]);

        return $conn->run($query, []);
    }

    /**
     * @param array $rows Bolt result rows (stats trailer already stripped by GraphConnection)
     * @return string[]
     */
    private static function columnValues(array $rows): array {
        $values = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! array_key_exists(0, $row)) {
                continue;
            }
            $value = $row[0];

            if (! is_string($value) || $value === '') {
                continue;
            }
            $values[$value] = $value;
        }

        $list = array_values($values);
        natcasesort($list);

        return array_values($list);
    }

    /**
     * @param string[] $values
     * @return string[]
     */
    private static function filterByQuery(array $values, string $q): array {
        $q = trim($q);

        if ($q === '') {
            return $values;
        }

        $needle = mb_strtolower($q);

        return array_values(array_filter($values, static function ($value) use ($needle) {
            return mb_strpos(mb_strtolower($value), $needle) !== false;
        }));
    }
}
