<?php

namespace app\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "spaces_annotations".
 *
 * @property int $id
 * @property int $spaces_id
 * @property string|null $name
 * @property string|null $display_name_plural
 * @property string|null $description
 * @property string|null $color
 * @property string|null $query
 * @property string|null $query_structure
 * @property string|null $graph_entity
 * @property string|null $graph_entity_identifier
 * @property string|null $graph_entity_label
 * @property string|null $metadata_fields
 * @property int $enabled
 * @property int $enable_facet
 *
 * @property Spaces $spaces
 */
class SpacesAnnotations extends \yii\db\ActiveRecord {
    private const LABEL_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    /**
     * UI / validation flag: when enabled, graph entity + identifier + label are required.
     * Not stored in the database.
     * @var bool|int|string|null
     */
    public $graph_mapping_enabled;

    /**
     * Form field: builder|raw. Persisted inside query_structure JSON.
     * @var string|null
     */
    public $query_mode;

    /**
     * Form field: path hops [{direction,rel,label}, ...]. Persisted inside query_structure JSON.
     * @var array|string|null
     */
    public $query_hops;

    public static function tableName() {
        return 'spaces_annotations';
    }

    public function rules() {
        return [
            // [['spaces_id'], 'required'],
            // [['spaces_id'], 'integer'],
            // [['spaces_id'], 'exist', 'skipOnError' => true, 'targetClass' => Spaces::class, 'targetAttribute' => ['spaces_id' => 'id']],
            [['query'], 'required'],
            [['query', 'description', 'query_structure'], 'string'],
            [['name', 'display_name_plural', 'graph_entity', 'graph_entity_identifier', 'graph_entity_label'], 'string', 'max' => 255],
            [['graph_mapping_enabled'], 'boolean'],
            [['graph_mapping_enabled'], 'default', 'value' => 0],
            [['query_mode'], 'in', 'range' => ['builder', 'raw']],
            [['query_mode'], 'default', 'value' => 'raw'],
            [['query_hops'], 'safe'],
            [['graph_entity', 'graph_entity_identifier', 'graph_entity_label'], 'required', 'when' => static function ($model) {
                return (int) $model->graph_mapping_enabled === 1;
            }],
            // Multiselect posts an array; normalize in beforeValidate() before string checks.
            [['metadata_fields'], 'string', 'max' => 500],
            [['color'], 'string', 'max' => 7], // Hex color codes are 7 characters long including the '#'
            [['color'], 'match', 'pattern' => '/^#[0-9a-fA-F]{6}$/'], // Validate as a hexadecimal color code
            [['enabled'], 'boolean'],
            [['enabled'], 'default', 'value' => 1],
            [['enable_facet'], 'boolean'],
            [['enable_facet'], 'default', 'value' => 0],
            ['query_hops', 'validateQueryHops'],
        ];
    }

    public function afterFind() {
        parent::afterFind();
        $this->graph_mapping_enabled = $this->hasAnyGraphMappingValue() ? 1 : 0;
        $structure = $this->getQueryStructureData();
        $this->query_mode = $structure['mode'] ?? 'raw';
        $this->query_hops = $structure['hops'] ?? [];
    }

    public function beforeValidate() {
        $this->normalizeMetadataFields();
        $this->normalizeQueryHops();

        if ((int) $this->graph_mapping_enabled !== 1) {
            $this->graph_entity = null;
            $this->graph_entity_identifier = null;
            $this->graph_entity_label = null;
            $this->metadata_fields = null;
            $this->graph_mapping_enabled = 0;
            $this->query_mode = 'raw';
            $this->persistQueryStructure();
        } elseif ($this->query_mode === 'builder') {
            try {
                $this->query = $this->buildQueryFromStructure();
            } catch (\InvalidArgumentException $e) {
                $this->addError('query_hops', $e->getMessage());
            }
            $this->persistQueryStructure();
        } else {
            $this->query_mode = 'raw';
            $this->persistQueryStructure();
        }

        return parent::beforeValidate();
    }

    /**
     * Multiselect posts metadata_fields as an array; persist as comma-separated string.
     */
    public function normalizeMetadataFields(): void {
        if (! is_array($this->metadata_fields)) {
            return;
        }

        $value = implode(',', array_filter(array_map('trim', $this->metadata_fields), static function ($item) {
            return $item !== '';
        }));
        $this->metadata_fields = $value === '' ? null : $value;
    }

    /**
     * Normalize posted hops (JSON string or array) into a clean list.
     */
    public function normalizeQueryHops(): void {
        if (is_string($this->query_hops) && $this->query_hops !== '') {
            $decoded = json_decode($this->query_hops, true);
            $this->query_hops = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($this->query_hops)) {
            $this->query_hops = [];
        }

        $clean = [];

        foreach ($this->query_hops as $hop) {
            if (! is_array($hop)) {
                continue;
            }
            $direction = (($hop['direction'] ?? 'out') === 'in') ? 'in' : 'out';
            $rel = trim((string) ($hop['rel'] ?? ''));
            $label = trim((string) ($hop['label'] ?? ''));

            if ($rel === '' && $label === '') {
                continue;
            }
            $clean[] = [
                'direction' => $direction,
                'rel' => $rel,
                'label' => $label,
            ];
        }
        $this->query_hops = $clean;
    }

    public function validateQueryHops($attribute): void {
        if ((int) $this->graph_mapping_enabled !== 1 || $this->query_mode !== 'builder') {
            return;
        }

        try {
            $this->assertValidBuilderPath();
        } catch (\InvalidArgumentException $e) {
            $this->addError($attribute, $e->getMessage());
        }
    }

    /**
     * @return array{mode: string, hops: array<int, array{direction: string, rel: string, label: string}>}
     */
    public function getQueryStructureData(): array {
        $raw = $this->query_structure;

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            if (is_array($decoded)) {
                return [
                    'mode' => (($decoded['mode'] ?? 'raw') === 'builder') ? 'builder' : 'raw',
                    'hops' => is_array($decoded['hops'] ?? null) ? $decoded['hops'] : [],
                ];
            }
        }

        return ['mode' => 'raw', 'hops' => []];
    }

    public function persistQueryStructure(): void {
        $this->query_structure = json_encode([
            'mode' => $this->query_mode === 'builder' ? 'builder' : 'raw',
            'hops' => is_array($this->query_hops) ? array_values($this->query_hops) : [],
        ], JSON_UNESCAPED_SLASHES);
    }

    /**
     * Whether any graph-mapping value is currently set (used to initialize the UI toggle).
     */
    public function hasAnyGraphMappingValue(): bool {
        return ! empty($this->graph_entity)
            || ! empty($this->graph_entity_identifier)
            || ! empty($this->graph_entity_label)
            || ! empty($this->metadata_fields);
    }

    public function isQueryBuilderMode(): bool {
        return (int) $this->graph_mapping_enabled === 1 && $this->query_mode === 'builder';
    }

    public function attributeLabels() {
        return [
            'id' => 'ID',
            'spaces_id' => 'Spaces ID',
            'name' => 'Name',
            'display_name_plural' => 'Display name (plural)',
            'description' => 'Description',
            'color' => 'Color',
            'query' => 'Query',
            'query_structure' => 'Query structure',
            'query_mode' => 'Query mode',
            'query_hops' => 'Query path',
            'graph_entity' => 'Graph entity',
            'graph_entity_identifier' => 'Graph entity identifier',
            'graph_entity_label' => 'Graph entity label',
            'metadata_fields' => 'Metadata fields',
            'graph_mapping_enabled' => 'Map to graph entity',
            'enabled' => 'Enabled',
            'enable_facet' => 'Enable facet',
        ];
    }

    /**
     * Build MATCH…RETURN Cypher from mapping fields + path hops.
     *
     * @throws \InvalidArgumentException
     */
    public function buildQueryFromStructure(): string {
        $this->assertValidBuilderPath();

        $entity = (string) $this->graph_entity;
        $idProp = (string) $this->graph_entity_identifier;
        $labelProp = (string) $this->graph_entity_label;
        $hops = is_array($this->query_hops) ? $this->query_hops : [];

        $path = "(d:{$entity})";
        $aliasIndex = 1;
        $productAlias = 'p';

        if ($entity === 'Product' && $hops === []) {
            $productAlias = 'd';
        } else {
            foreach ($hops as $i => $hop) {
                $isLast = ($i === count($hops) - 1);
                $label = $hop['label'];
                $rel = $hop['rel'];
                $alias = $isLast ? 'p' : ('n' . $aliasIndex++);

                if ($hop['direction'] === 'in') {
                    $path .= "<-[:{$rel}]-({$alias}:{$label})";
                } else {
                    $path .= "-[:{$rel}]->({$alias}:{$label})";
                }

                if ($isLast) {
                    $productAlias = $alias;
                }
            }
        }

        $path .= "-[:HAS_PID]->(pid:Pid)";

        $dataItems = [];
        $fields = [];

        if (! empty($this->metadata_fields)) {
            $fields = array_values(array_filter(array_map('trim', explode(',', (string) $this->metadata_fields))));
        }

        if ($fields === []) {
            $dataArray = "[key IN keys(d) | {label: key, value: coalesce(d[key], '')}]";
        } else {
            foreach ($fields as $field) {
                if (! preg_match(self::LABEL_PATTERN, $field)) {
                    continue;
                }
                $escapedField = str_replace("'", "\\'", $field);
                $dataItems[] = "{label: '{$escapedField}', value: coalesce(d.{$field}, '')}";
            }
            $dataArray = '[' . implode(', ', $dataItems) . ']';
        }

        $query = "MATCH {$path}\n";
        $query .= "WHERE pid.scheme = \"doi\" AND pid.value IN \$dois\n";
        $query .= "RETURN pid.value AS doi,\n";
        $query .= "  COLLECT({\n";
        $query .= "    id: d.{$idProp},\n";
        $query .= "    label: d.{$labelProp},\n";
        $query .= "    data: {$dataArray}\n";
        $query .= '  }) AS data';

        return $query;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function assertValidBuilderPath(): void {
        $entity = trim((string) $this->graph_entity);
        $idProp = trim((string) $this->graph_entity_identifier);
        $labelProp = trim((string) $this->graph_entity_label);

        if ($entity === '' || ! preg_match(self::LABEL_PATTERN, $entity)) {
            throw new \InvalidArgumentException('Graph entity is required for the query builder.');
        }

        if ($idProp === '' || ! preg_match(self::LABEL_PATTERN, $idProp)) {
            throw new \InvalidArgumentException('Graph entity identifier is required for the query builder.');
        }

        if ($labelProp === '' || ! preg_match(self::LABEL_PATTERN, $labelProp)) {
            throw new \InvalidArgumentException('Graph entity label is required for the query builder.');
        }

        $hops = is_array($this->query_hops) ? $this->query_hops : [];

        if ($entity === 'Product' && $hops === []) {
            return;
        }

        if ($hops === []) {
            throw new \InvalidArgumentException('Add at least one path hop that ends at Product.');
        }

        foreach ($hops as $i => $hop) {
            $rel = (string) ($hop['rel'] ?? '');
            $label = (string) ($hop['label'] ?? '');

            if ($rel === '' || ! preg_match(self::LABEL_PATTERN, $rel)) {
                throw new \InvalidArgumentException('Hop #' . ($i + 1) . ' needs a valid relationship type.');
            }

            if ($label === '' || ! preg_match(self::LABEL_PATTERN, $label)) {
                throw new \InvalidArgumentException('Hop #' . ($i + 1) . ' needs a valid entity label.');
            }
        }

        $lastLabel = (string) ($hops[count($hops) - 1]['label'] ?? '');

        if ($lastLabel !== 'Product') {
            throw new \InvalidArgumentException('The last hop must land on Product.');
        }
    }

    /**
     * Validates query syntax for annotation queries.
     * Checks if query has doi/DOI in RETURN and if COLLECT has id and label properties.
     *
     * @param string $query The query string to validate
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validateQuerySyntax($query) {
        if (empty($query)) {
            return ['valid' => false, 'errors' => ['Query is empty']];
        }

        $errors = [];

        // Check if query contains RETURN clause
        if (! preg_match('/RETURN/i', $query)) {
            $errors[] = 'Query must contain a RETURN clause';

            return ['valid' => false, 'errors' => $errors];
        }

        // Extract everything after RETURN (until ORDER BY/LIMIT/SKIP or end)
        if (preg_match(
            // Capture everything after RETURN up to ORDER BY / LIMIT / SKIP or end of string
            '/RETURN\s+(.+?)(?=\s+(?:ORDER\s+BY|LIMIT|SKIP)|$)/is',
            $query,
            $matches
        )) {
            $returnClause = trim($matches[1]);

            // Check 1: Must contain doi or DOI
            if (! preg_match('/\bdoi\b/i', $returnClause)) {
                $errors[] = 'RETURN clause must contain doi or DOI property';
            }

            // Check 2: Must have COLLECT or list comprehension with id and label
            $hasCollect = preg_match('/COLLECT/i', $returnClause);
            // Improved regex to detect list comprehension: [var IN ...] or [var WHERE ...]
            // Also check for patterns like [x IN [...] WHERE ...] with nested brackets
            $hasListComprehension = preg_match('/\[\s*\w+\s+(?:IN|WHERE)\s+/i', $returnClause);
            
            if (! $hasCollect && ! $hasListComprehension) {
                $errors[] = 'Query must contain COLLECT or list comprehension with id and label properties';
            } else {
                $contentToCheck = '';
                $isCollect = false;
                
                if ($hasCollect) {
                    // Find COLLECT and extract its content (handle nested brackets)
                    $collectStart = stripos($returnClause, 'COLLECT');
                    $afterCollect = substr($returnClause, $collectStart);

                    // Find opening bracket
                    $openPos = strpos($afterCollect, '(');

                    if ($openPos === false) {
                        $openPos = strpos($afterCollect, '{');
                        $closeChar = '}';
                    } else {
                        $closeChar = ')';
                    }

                    if ($openPos !== false) {
                        // Extract content inside COLLECT brackets (handle nested)
                        $contentToCheck = '';
                        $depth = 0;

                        for ($i = $openPos + 1; $i < strlen($afterCollect); $i++) {
                            $char = $afterCollect[$i];

                            if ($char === $closeChar && $depth === 0) {
                                break;
                            }

                            if ($char === '(' || $char === '{') {
                                $depth++;
                            } elseif ($char === ')' || $char === '}') {
                                $depth--;
                            }
                            $contentToCheck .= $char;
                        }
                        $isCollect = true;
                    } else {
                        $errors[] = 'COLLECT syntax is invalid';
                    }
                } else {
                    // For list comprehension, check the entire RETURN clause for id and label
                    // The list comprehension should contain objects with id and label
                    $contentToCheck = $returnClause;
                    $isCollect = false;
                }

                if ($contentToCheck !== '') {
                    // Check for id property
                    // For COLLECT: must be at top level (not nested in arrays [])
                    // For list comprehension: can be inside objects within the list (more flexible)
                    $hasId = false;

                    if (preg_match_all('/\bid\s*[:=]/i', $contentToCheck, $idMatches, PREG_OFFSET_CAPTURE)) {
                        foreach ($idMatches[0] as $match) {
                            $pos = $match[1];
                            // Check if before this position there are unmatched [ brackets
                            $before = substr($contentToCheck, 0, $pos);
                            $openBrackets = substr_count($before, '[') - substr_count($before, ']');
                            
                            // For COLLECT: must be at top level (openBrackets == 0)
                            // For list comprehension: allow id inside objects (can be nested deeper due to CASE statements)
                            // Check if we're inside a { } object (not just counting brackets)
                            $beforePos = substr($contentToCheck, 0, $pos);
                            $openBraces = substr_count($beforePos, '{') - substr_count($beforePos, '}');
                            
                            if ($isCollect) {
                                // COLLECT: must be top level
                                if ($openBrackets == 0) {
                                    $fromId = substr($contentToCheck, $pos);
                                    if (preg_match('/\bid\s*[:=]\s*([^,\]\}]+)/i', $fromId, $valueMatch)) {
                                        $idValue = trim($valueMatch[1]);
                                        $idValue = trim($idValue, '\'"');
                                        if ($idValue !== '' && $idValue !== 'null') {
                                            $hasId = true;
                                            break;
                                        }
                                    }
                                }
                            } else {
                                // List comprehension: allow id inside objects (openBraces > 0 means inside an object)
                                // The id should be inside a { } object structure
                                if ($openBraces > 0) {
                                    $fromId = substr($contentToCheck, $pos);
                                    if (preg_match('/\bid\s*[:=]\s*([^,\]\}]+)/i', $fromId, $valueMatch)) {
                                        $idValue = trim($valueMatch[1]);
                                        $idValue = trim($idValue, '\'"');
                                        if ($idValue !== '' && $idValue !== 'null') {
                                            $hasId = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (! $hasId) {
                        $errorMsg = $isCollect 
                            ? 'COLLECT must contain id property with non-empty value'
                            : 'List comprehension must contain objects with id property with non-empty value';
                        $errors[] = $errorMsg;
                    }

                    // Check for label property
                    // For COLLECT: must be at top level (not nested in arrays [])
                    // For list comprehension: can be inside objects within the list (more flexible)
                    $hasLabel = false;

                    if (preg_match_all('/\blabel\s*[:=]/i', $contentToCheck, $labelMatches, PREG_OFFSET_CAPTURE)) {
                        foreach ($labelMatches[0] as $match) {
                            $pos = $match[1];
                            // Check if before this position there are unmatched [ brackets
                            $before = substr($contentToCheck, 0, $pos);
                            $openBrackets = substr_count($before, '[') - substr_count($before, ']');
                            
                            // For COLLECT: must be at top level (openBrackets == 0)
                            // For list comprehension: allow label inside objects (can be nested deeper due to CASE statements)
                            // Check if we're inside a { } object (not just counting brackets)
                            $beforePos = substr($contentToCheck, 0, $pos);
                            $openBraces = substr_count($beforePos, '{') - substr_count($beforePos, '}');
                            
                            if ($isCollect) {
                                // COLLECT: must be top level
                                if ($openBrackets == 0) {
                                    $fromLabel = substr($contentToCheck, $pos);
                                    if (preg_match('/\blabel\s*[:=]\s*([^,\]\}]+)/i', $fromLabel, $valueMatch)) {
                                        $labelValue = trim($valueMatch[1]);
                                        $labelValue = trim($labelValue, '\'"');
                                        if ($labelValue !== '' && $labelValue !== 'null') {
                                            $hasLabel = true;
                                            break;
                                        }
                                    }
                                }
                            } else {
                                // List comprehension: allow label inside objects (openBraces > 0 means inside an object)
                                // The label should be inside a { } object structure
                                if ($openBraces > 0) {
                                    $fromLabel = substr($contentToCheck, $pos);
                                    if (preg_match('/\blabel\s*[:=]\s*([^,\]\}]+)/i', $fromLabel, $valueMatch)) {
                                        $labelValue = trim($valueMatch[1]);
                                        $labelValue = trim($labelValue, '\'"');
                                        if ($labelValue !== '' && $labelValue !== 'null') {
                                            $hasLabel = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (! $hasLabel) {
                        $errorMsg = $isCollect 
                            ? 'COLLECT must contain label property with non-empty value'
                            : 'List comprehension must contain objects with label property with non-empty value';
                        $errors[] = $errorMsg;
                    }
                }
            }
        } else {
            $errors[] = 'Query must contain a RETURN clause';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Builds metadata query from graph entity fields.
     * If metadata_fields is empty, returns all fields of the entity.
     *
     * @return string The generated metadata query
     */
    public function buildMetadataQuery() {
        $entityType = $this->graph_entity;
        $identifierField = $this->graph_entity_identifier;
        $labelField = $this->graph_entity_label;

        // Parse metadata fields (comma-separated)
        $fields = [];

        if (! empty($this->metadata_fields)) {
            $fields = array_map('trim', explode(',', $this->metadata_fields));
            $fields = array_filter($fields); // Remove empty values
        }

        // If metadata_fields is empty, get all fields dynamically using keys()
        if (empty($fields)) {
            // Use Cypher list comprehension to get all properties dynamically
            // Format: [key IN keys(n) | {label: key, value: n[key]}]
            $dataArray = "[key IN keys(n) | {label: key, value: coalesce(n[key], '')}]";
        } else {
            // Build data array with specified metadata fields
            $dataItems = [];

            foreach ($fields as $field) {
                $field = trim($field);

                if (! empty($field)) {
                    // Escape single quotes in field names
                    $escapedField = str_replace("'", "\\'", $field);
                    // Return value as-is (can be string, number, array, etc.)
                    // Arrays will be preserved and handled in PHP display code
                    $dataItems[] = "{label: '{$escapedField}', value: coalesce(n.{$field}, '')}";
                }
            }
            $dataArray = '[' . implode(', ', $dataItems) . ']';
        }

        // Build the full Cypher query
        // Format: MATCH (n:EntityType {identifierField: $annotation_id}) RETURN {label: n.labelField, data: [...]}
        $query = "MATCH (n:{$entityType} {{$identifierField}: \$annotation_id}) ";
        $query .= "RETURN {label: n.{$labelField}, data: {$dataArray}}";

        return $query;
    }

    /**
     * Check if all required graph entity fields are set.
     * @return bool
     */
    public function hasGraphEntityFields() {
        return ! empty($this->graph_entity) &&
               ! empty($this->graph_entity_identifier) &&
               ! empty($this->graph_entity_label);
    }

    /**
     * Gets query for [[Spaces]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSpaces() {
        return $this->hasOne(Spaces::class, ['id' => 'spaces_id']);
    }

    /**
     * Creates and populates a set of models.
     * https://github.com/kidzen/yii2-dynamicform?tab=readme-ov-file#model-class.
     *
     * @param string $modelClass
     * @param array $multipleModels
     * @return array
     */
    public static function createMultipleModels($modelClass, $multipleModels = []) {
        $model = new $modelClass();
        $formName = $model->formName();
        $post = Yii::$app->request->post($formName);
        $models = [];

        // Index only persisted rows by id. New models have null id; ArrayHelper::map
        // drops those keys on PHP 8+, so array_combine() would throw ValueError.
        if (! empty($multipleModels)) {
            $byId = [];
            foreach ($multipleModels as $existingModel) {
                if ($existingModel->id !== null && $existingModel->id !== '') {
                    $byId[$existingModel->id] = $existingModel;
                }
            }
            $multipleModels = $byId;
        }

        if ($post && is_array($post)) {
            foreach ($post as $i => $item) {
                if (isset($item['id']) && ! empty($item['id']) && isset($multipleModels[$item['id']])) {
                    $models[] = $multipleModels[$item['id']];
                } else {
                    $models[] = new $modelClass();
                }
            }
        }

        unset($model, $formName, $post);

        return $models;
    }
}
