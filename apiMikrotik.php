<?php
require('vendor/autoload.php');

use RouterOS\Client;
use RouterOS\Query;

$client = new Client([
    'host' => '5.16.0.1',
    'user' => 'Abo',
    'pass' => '19910120',
    'port' => 8728
]);

$query = (new Query('/system/resource/print'));
$response = $client->query($query)->read();

print_r($response);
?>
