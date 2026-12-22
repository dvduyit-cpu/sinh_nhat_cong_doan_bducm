<?php
// Run from the project root: php data/import-staff-birthdays.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Member;
use Illuminate\Support\Facades\DB;

$rows = json_decode(file_get_contents(__DIR__.'/staff-birthdays.json'), true, 512, JSON_THROW_ON_ERROR);
if (count($rows) !== 75) throw new RuntimeException('Expected 75 staff records.');
$names = [];
foreach ($rows as $row) {
    if (!$row['name'] || !$row['unit'] || !checkdate($row['month'], $row['day'], 2000)
        || !in_array($row['gender'], ['male', 'female'], true)
        || isset($names[mb_strtolower($row['name'])])) throw new RuntimeException('Invalid or duplicate staff record.');
    $names[mb_strtolower($row['name'])] = true;
}

$result = DB::transaction(function () use ($rows) {
    DB::table('settings')->where('name', 'password')->lockForUpdate()->first();
    $backup = [];
    foreach (['members', 'events', 'messages'] as $table) $backup[$table] = DB::table($table)->get()->toArray();
    $path = __DIR__.'/before-staff-import-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
    if (file_put_contents($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
        throw new RuntimeException('Backup failed.');
    }
    $created = 0; $updated = 0;
    foreach ($rows as $row) {
        $id = 'staff-'.substr(hash('sha256', mb_strtolower($row['name'])), 0, 24);
        $matches = Member::where('id', $id)->orWhere('name', $row['name'])->get();
        if ($matches->count() > 1) throw new RuntimeException('Ambiguous staff match: '.$row['name']);
        $member = $matches->first();
        if ($member) {
            $member->fill($row);
            if ($member->isDirty()) { $member->save(); $updated++; }
        } else {
            Member::create($row + ['id' => $id, 'active' => true, 'card_color' => 'blue']);
            $created++;
        }
    }
    app(App\Services\Birthdays::class)->sync();
    foreach ($rows as $row) {
        if (!Member::where($row)->exists()) throw new RuntimeException('Verification failed: '.$row['name']);
    }
    return ['created' => $created, 'updated' => $updated, 'verified' => count($rows), 'backup' => $path,
        'today' => today()->toDateString(),
        'birthdays_today' => Member::where('active', true)->where('day', today()->day)->where('month', today()->month)->pluck('name')->all()];
});
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
