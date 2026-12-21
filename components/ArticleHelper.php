<?php

namespace app\components;

class ArticleHelper
{

/**
 * Resolves identifier or returns null.
 *
 * @param  string|null $value Identifier value.
 *
 * @return array|null
 */
	public static function resolvePid($value) {
		if ($value === null || $value === '') {
			return null;
		}

		// rule for Doi
		if (str_starts_with($value, '10.')) {
			return [
				'label' => 'DOI',
				'url'   => 'https://doi.org/' . $value,
				'value' => $value,
			];
		}

		// rule for PubMed
		if (ctype_digit($value) || str_starts_with($value, 'PMC')) {
			return [
				'label' => 'PubMed Id',
				'url'   => 'https://www.ncbi.nlm.nih.gov/pubmed/' . $value,
				'value' => $value,
			];
		}

		$arxiv_id = self::matchArxivId($value);
		if ($arxiv_id !== null) {
			return [
				'label' => 'arXiv',
				'url'   => 'https://arxiv.org/abs/' . $arxiv_id,
				'value' => $arxiv_id,
			];
		}

		// Anything else, ignore
		return null;
	}

	/**
	 * Details page id: DOI/pid when present, otherwise the OpenAIRE id.
	 */
	public static function detailsId($doi, $openaireId): string {
		$doi = trim((string) $doi);
		if ($doi !== '') {
			return $doi;
		}

		return trim((string) $openaireId);
	}

	/**
	 * New-style (1612.03144) and old-style (hep-th/9901001) arXiv ids.
	 */
	private static function matchArxivId($value): ?string {
		if (! is_string($value)) {
			return null;
		}

		$value = trim($value);

		if (preg_match('/^(?:arxiv:)?(\d{4}\.\d{4,5})(v\d+)?$/i', $value, $matches)) {
			return $matches[1] . ($matches[2] ?? '');
		}

		if (preg_match('/^(?:arxiv:)?([a-z][a-z0-9.-]*\/\d{7})(v\d+)?$/i', $value, $matches)) {
			return $matches[1] . ($matches[2] ?? '');
		}

		return null;
	}
}
