<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ユーザー情報をAPIレスポンスに変換するResource
 */
class UserResource extends JsonResource
{
    /**
     * ユーザー情報を配列に変換する
     *
     * @param Request $request リクエスト情報
     * @return array<string, mixed> 変換したユーザー情報
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->eamil,
        ];
    }
}
