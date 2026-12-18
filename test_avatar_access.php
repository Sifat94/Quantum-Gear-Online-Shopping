<?php
$urls = [
    'https://lh3.googleusercontent.com/a/ACg8ocLQ-GRLrQ6hCoiogRkWx9mMAxlr3Y2BdhVXmhUrdfagLGoHa4dQ=s96-c',
    'https://lh3.googleusercontent.com/a/ACg8ocIvatERDlLz-Xu-w22BkIuVKnMST3E-V9SZZW4Vo7ykfJHHmtg=s96-c'
];

foreach ($urls as $url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_NOBODY => true, // HEAD request
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "URL: $url\n";
    echo "HTTP Code: $httpCode\n";
    echo "Accessible: " . ($httpCode === 200 ? 'YES' : 'NO') . "\n\n";
}