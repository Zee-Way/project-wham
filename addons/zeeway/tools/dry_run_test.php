<?php
// Simple CLI tool to run a dry-run apply against the local WHMCS addon AJAX endpoint.
// Usage: php dry_run_test.php [rule_id]

$ruleId = $argv[1] ?? null;
$endpoint = 'http://localhost/whmcs/addonmodules.php?module=zeeway&action=ajax';

$post = [
    'method' => 'apply_pricing',
    'dry_run' => 1
];
if ($ruleId) $post['rule_id'] = $ruleId;

$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

echo "Posting dry-run to $endpoint\n";
$response = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
    echo "Request failed: $err\n";
    exit(1);
}

echo "HTTP $code\n";
echo "Response:\n";
echo $response . "\n";

// Try to pretty-print JSON
$json = json_decode($response, true);
if ($json) {
    echo "\nParsed result:\n";
    print_r($json);
}
