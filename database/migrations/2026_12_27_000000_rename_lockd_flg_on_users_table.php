<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 以前のマイグレーションはカラム名が lockd_flg（typo）だったため、
     * 既にマイグレーション済みの環境だけ locked_flg にリネームする。
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'lockd_flg') && ! Schema::hasColumn('users', 'locked_flg')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('lockd_flg', 'locked_flg');
            });
        }
    }

    /**
     * 元のカラム名は誤りなので戻さない。
     */
    public function down(): void
    {
        //
    }
};
