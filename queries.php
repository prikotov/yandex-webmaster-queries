<?php

require_once __DIR__ . '/../yandex-webmaster-core/WebmasterClient.php';

WebmasterClient::checkGitignore();
$config = WebmasterClient::loadConfig();

function parseArgs(array $argv): array
{
    $result = [
        'dateFrom' => date('Y-m-d', strtotime('-30 days')),
        'dateTo' => date('Y-m-d'),
        'sort' => 'impressions',
        'order' => 'desc',
        'limit' => null,
        'site' => null
    ];
    
    $i = 1;
    while ($i < count($argv)) {
        $arg = $argv[$i];
        
        if (in_array($arg, ['--sort', '-s']) && isset($argv[$i + 1])) {
            $result['sort'] = $argv[++$i];
        } elseif (in_array($arg, ['--order', '-o']) && isset($argv[$i + 1])) {
            $result['order'] = $argv[++$i];
        } elseif (in_array($arg, ['--limit', '-l']) && isset($argv[$i + 1])) {
            $result['limit'] = (int)$argv[++$i];
        } elseif (in_array($arg, ['--site']) && isset($argv[$i + 1])) {
            $result['site'] = $argv[++$i];
        } elseif (!str_starts_with($arg, '-') && strlen($arg) === 10 && strpos($arg, '-') !== false) {
            if (!$result['dateFrom'] || $result['dateFrom'] === date('Y-m-d', strtotime('-30 days'))) {
                $result['dateFrom'] = $arg;
            } else {
                $result['dateTo'] = $arg;
            }
        }
        $i++;
    }
    
    return $result;
}

function getOrderBy(string $sort): string
{
    $map = [
        'impressions' => 'TOTAL_SHOWS',
        'clicks' => 'TOTAL_CLICKS',
        'ctr' => 'TOTAL_SHOWS',
        'position' => 'TOTAL_SHOWS'
    ];
    
    return $map[$sort] ?? 'TOTAL_SHOWS';
}

$args = parseArgs($argv);
$hostId = WebmasterClient::getHostIdFromConfig($config, $args['site']);

$client = new WebmasterClient(
    $config['client_id'],
    $config['client_secret'],
    $hostId,
    $args['site']
);

$orderBy = getOrderBy($args['sort']);
$data = $client->getPopularQueries($args['dateFrom'], $args['dateTo'], 500, $orderBy);

// API Вебмастера отдаёт только последние две недели по дням (правый край отстаёт на ~4 дня).
// Отчёт подписываем фактическим окном, а запрошенное показываем рядом — чтобы не выдавать
// две недели за месяц и чтобы пустой ответ не выглядел как «запросов нет».
$actualFrom = (string)($data['date_from'] ?? '');
$actualTo = (string)($data['date_to'] ?? '');
$windowNote = '';
if ($actualFrom !== '' && $actualTo !== '') {
    if ($actualFrom !== $args['dateFrom'] || $actualTo !== $args['dateTo']) {
        $windowNote = "Запрошен период {$args['dateFrom']} — {$args['dateTo']}, но API Вебмастера отдаёт данные "
            . "только за последние две недели; отчёт построен по фактическому окну {$actualFrom} — {$actualTo}.";
    }
} else {
    $windowNote = "API не вернул данных за запрошенный период {$args['dateFrom']} — {$args['dateTo']} "
        . "(данные доступны только за последние две недели).";
}
$reportFrom = $actualFrom !== '' ? $actualFrom : $args['dateFrom'];
$reportTo = $actualTo !== '' ? $actualTo : $args['dateTo'];

$queries = [];
foreach ($data['queries'] ?? [] as $item) {
    $indicators = $item['indicators'] ?? [];
    $shows = (int)($indicators['TOTAL_SHOWS'] ?? 0);
    $clicks = (int)($indicators['TOTAL_CLICKS'] ?? 0);
    $ctr = $shows > 0 ? round(($clicks / $shows) * 100, 2) : 0;
    
    $queries[] = [
        'query' => $item['query_text'] ?? '',
        'impressions' => $shows,
        'clicks' => $clicks,
        'ctr' => $ctr,
        'position' => round($indicators['AVG_SHOW_POSITION'] ?? 0, 1)
    ];
}

$sortField = $args['sort'];
$order = $args['order'];

usort($queries, function($a, $b) use ($sortField, $order) {
    $cmp = $a[$sortField] <=> $b[$sortField];
    return $order === 'desc' ? -$cmp : $cmp;
});

if ($args['limit'] !== null && $args['limit'] > 0) {
    $queries = array_slice($queries, 0, $args['limit']);
}

$reportPath = WebmasterClient::createReportDir();
$timestamp = WebmasterClient::getFileTimestamp();
$actualHostId = $client->getHostId();
$displayName = $args['site'] ?? ($config['default_host'] ?? $actualHostId);

echo "\n  Папка отчета: yandex_webmaster_reports/" . basename($reportPath) . "\n";
echo "  Сайт: $displayName\n";
echo "  Период: {$args['dateFrom']} — {$args['dateTo']}\n";
if ($windowNote !== '') {
    echo "  Внимание: $windowNote\n";
}
echo "  Сортировка: {$args['sort']} ({$args['order']})\n";
if ($args['limit'] !== null) {
    echo "  Лимит: топ {$args['limit']}\n";
}
echo "\n";

WebmasterClient::saveCsv($queries, "$reportPath/yandex_webmaster_queries_$timestamp.csv");
$mdPath = "$reportPath/yandex_webmaster_queries_$timestamp.md";
WebmasterClient::saveMarkdown($queries, $mdPath, "Поисковые запросы", $reportFrom, $reportTo);
if ($windowNote !== '') {
    file_put_contents($mdPath, "\n_{$windowNote}_\n", FILE_APPEND);
}

echo "  Создано файлов:\n";
echo "    - yandex_webmaster_queries_$timestamp.csv\n";
echo "    - yandex_webmaster_queries_$timestamp.md\n";
echo "\n  Найдено запросов: " . count($queries) . "\n";
