<?php

namespace App\Providers;

use App\Models\AttendanceRecord;
use App\Policies\AttendanceRecordPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

/**
 * 認証・認可に関する設定を管理するProvider
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * モデルとPolicyの対応関係
     * 
     * @var array<class-string, class-string> 
     */
    protected $policies = [
        AttendanceRecord::class => AttendanceRecordPolicy::class,
    ];

    /**
     * 認可サービスを登録する
     * 
     * @return void
     */
    public function boot(): void
    {
        //
    }
}
