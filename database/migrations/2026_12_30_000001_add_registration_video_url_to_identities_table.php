<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_VIDEO_URL = 'https://player.cloudinary.com/embed/?cloud_name=dms8jr7kh&public_id=WhatsApp_Video_2026-12-29_at_9.10.16_AM_bkztlv';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('identities')) {
            return;
        }

        if (!Schema::hasColumn('identities', 'registration_video_url')) {
            Schema::table('identities', function (Blueprint $table) {
                $table->string('registration_video_url', 500)->nullable()->after('yt');
            });
        }

        DB::table('identities')
            ->whereNull('registration_video_url')
            ->orWhere('registration_video_url', '')
            ->update([
                'registration_video_url' => self::DEFAULT_VIDEO_URL,
            ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('identities') && Schema::hasColumn('identities', 'registration_video_url')) {
            Schema::table('identities', function (Blueprint $table) {
                $table->dropColumn('registration_video_url');
            });
        }
    }
};
