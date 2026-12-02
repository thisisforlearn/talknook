<?php
$p = new PDO('sqlite:' . __DIR__ . '/tmp/talknook.sqlite');
foreach ($p->query('SELECT id, kind, image_path, body FROM posts') as $r) {
    echo $r['id'] . '|' . $r['kind'] . '|' . ($r['image_path'] ?? 'NULL') . '|' . substr((string)$r['body'], 0, 40) . PHP_EOL;
}
