<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// A SQLite file of its own: the suite runs in memory, where a database has one connection only.
beforeEach(function (): void {
    $this->file = (string) tempnam(sys_get_temp_dir(), 'kami-locks-');
    $sqlite = [...config('database.connections.sqlite'), 'url' => null, 'database' => $this->file];
    // The other one is another request, which does not wait for its turn.
    config(['database.connections.sqlite' => $sqlite, 'database.connections.other' => [...$sqlite, 'busy_timeout' => 0]]);
    DB::purge('sqlite');
    DB::connection('sqlite')->statement('create table notes (body text)');
});
afterEach(function (): void {
    DB::purge('sqlite');
    DB::purge('other');
    array_map(unlink(...), glob("{$this->file}*"));
});

it('takes the write lock as a transaction begins, before it has read or written anything', function (): void {
    $write = fn (): bool => DB::connection('other')->table('notes')->insert(['body' => 'Hello']);

    DB::connection('sqlite')->transaction(fn () => expect($write)->toThrow(QueryException::class, 'database is locked'));

    expect($write())->toBeTrue();
});

it('waits 5 seconds at most for another write', function (): void {
    expect(DB::connection('sqlite')->scalar('pragma busy_timeout'))->toBe(5000);
});
