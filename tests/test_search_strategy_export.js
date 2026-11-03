/**
 * Deprecated: search strategy export logic now lives in PHP
 * (app/components/SearchStrategy). Run:
 *
 *   php tests/test_search_strategy_export.php
 *   docker compose -f docker-compose.php85.yml exec -w /data/www/sbip php85 php tests/test_search_strategy_export.php
 */
console.error('Search strategy export tests moved to tests/test_search_strategy_export.php');
process.exit(1);
