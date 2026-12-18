<?php
$url = 'https://lh3.googleusercontent.com/a/ACg8ocLQ-GRLrQ6hCoiogRkWx9mMAxlr3Y2BdhVXmhUrdfagLGoHa4dQ=s96-c';
var_dump(filter_var($url, FILTER_VALIDATE_URL));

$url2 = 'https://lh3.googleusercontent.com/a/ACg8ocIvatERDlLz-Xu-w22BkIuVKnMST3E-V9SZZW4Vo7ykfJHHmtg=s96-c';
var_dump(filter_var($url2, FILTER_VALIDATE_URL));