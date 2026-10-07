<?php

namespace app\components;

/**
 * Helper for works registered in WorkflowHub (https://workflowhub.eu),
 * whose DOIs are minted via DataCite.
 */
class WorkflowHubHelper {
    /** DOI prefix used by WorkflowHub for workflows */
    const DOI_PREFIX = '10.48546/workflowhub.workflow';

    /** Software work type id (see 'work_types' in config/params.php) */
    const SOFTWARE_WORK_TYPE = '2';

    /**
     * Checks whether the given DOI has been minted by WorkflowHub.
     *
     * @param string|null $doi
     * @return bool
     */
    public static function isWorkflowHubDoi($doi) {
        if (empty($doi) || ! is_string($doi)) {
            return false;
        }

        $doi = preg_replace('#^(https?://(dx\.)?doi\.org/|doi:)#i', '', trim($doi));

        return stripos($doi, self::DOI_PREFIX) === 0;
    }

    /**
     * Returns the workflow class (e.g. "Common Workflow Language") of a software
     * work whose DOI is minted by WorkflowHub, taken from the `main-tech` column
     * of the software_metadata table. Returns null for any other work.
     *
     * @param string|null $doi
     * @param int|string|null $work_type
     * @param array|null $software_metadata Software metadata as attached by Article::getCodeRepoUrls()
     * @return string|null
     */
    public static function getWorkflowClassForWork($doi, $work_type, $software_metadata) {
        if ((string) $work_type !== self::SOFTWARE_WORK_TYPE || ! self::isWorkflowHubDoi($doi)) {
            return null;
        }

        $main_tech = $software_metadata['main_tech'] ?? null;

        return (is_string($main_tech) && trim($main_tech) !== '') ? trim($main_tech) : null;
    }
}
