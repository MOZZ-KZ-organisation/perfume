<?php
namespace App\Exports;

use App\Models\UserToken;
use Maatwebsite\Excel\Facades\Excel;

class GiveawayTokensExport
{
    protected $giveawayId;

    public function __construct($giveawayId)
    {
        $this->giveawayId = $giveawayId;
    }

    public function download($filename = 'giveaway_tokens.xlsx')
    {
        $tokens = UserToken::with('user')
            ->where('giveaway_id', $this->giveawayId)->get();
        $data = $tokens->map(function ($token) {
            return [
                'Token ID'    => $token->id,
                'Token Code'  => $token->code,
                'User ID'     => $token->user_id,
                'User Email'  => $token->user->email ?? null,
                'Created At'  => $token->created_at,
            ];
        })->toArray();
        return Excel::create($filename, function($excel) use ($data) {
            $excel->sheet('Tokens', function($sheet) use ($data) {
                $sheet->fromArray($data, null, 'A1', true, true);
            });
        })->download('xlsx');
    }
}