<?php

namespace app\components;

/**
 * Helper for works registered in WorkflowHub (https://workflowhub.eu).
 */
class WorkflowHubHelper {
    /** Value of software_metadata.source for WorkflowHub rows */
    const SOURCE = 'workflowhub';

    /**
     * Returns the workflow class (e.g. "Common Workflow Language") when the
     * software metadata row comes from WorkflowHub (`source = workflowhub`)
     * and `main_tech` is set. Returns null otherwise.
     *
     * @param array|null $software_metadata Software metadata as attached by Article::getCodeRepoUrls()
     * @return string|null
     */
    public static function getWorkflowClass($software_metadata) {
        if (! is_array($software_metadata)) {
            return null;
        }

        if (($software_metadata['source'] ?? null) !== self::SOURCE) {
            return null;
        }

        $main_tech = $software_metadata['main_tech'] ?? null;

        return (is_string($main_tech) && trim($main_tech) !== '') ? trim($main_tech) : null;
    }
}
