<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable()->after('id');
        });

        DB::table('events')
            ->select('id')
            ->whereNull('uuid')
            ->chunkById(500, function (iterable $rows): void {
                foreach ($rows as $row) {
                    DB::table('events')
                        ->where('id', $row->id)
                        ->update(['uuid' => Str::uuid()->toString()]);
                }
            });

        Schema::table('events', function (Blueprint $table): void {
            $table->unique('uuid', 'events_uuid_unique');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropUnique('events_uuid_unique');
            $table->dropColumn('uuid');
        });
    }
};
