<?php
namespace App\Exports;

use App\Models\UserToken;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GiveawayTokensExport implements FromCollection, WithHeadings
{
    protected $giveawayId;

    public function __construct($giveawayId)
    {
        $this->giveawayId = $giveawayId;
    }

    public function collection()
    {
        return UserToken::with('user')
            ->where('giveaway_id', $this->giveawayId)
            ->get()
            ->map(function ($token) {
                return [
                    'token_id' => $token->id,
                    'token_code' => $token->code,
                    'user_id' => $token->user_id,
                    'user_email' => $token->user->email ?? null,
                    'created_at' => $token->created_at,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'Token ID',
            'Token Code',
            'User ID',
            'User Email',
            'Created At'
        ];
    }
}