<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class() extends Migration
{
    public function up(): void
    {
        DB::table('oauth_access_tokens')
            ->where('name', 'token')
            ->where('revoked', false)
            ->update(['revoked' => true]);
    }
};
