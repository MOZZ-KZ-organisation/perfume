<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\DeviceTokenRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\BonusResource;
use App\Http\Resources\UserResource;
use App\Models\BonusSetting;
use App\Models\BonusTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        // Загружаем аватар, если есть
        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }
        // Создаем пользователя
        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'],
            'password'   => Hash::make($data['password']),
            'birth_date' => $data['birth_date'] ?? null,
            'gender'     => $data['gender'] ?? null,
            'avatar'     => $avatarPath,
        ]);
        // 🎁 Бонус за регистрацию
        $bonusAmount = BonusSetting::getValue('registration_bonus');
        $days = BonusSetting::getDays('registration_bonus');
        $expireAt = Carbon::now()->addDays($days);
        // увеличиваем баланс
        $user->promo_bonus += $bonusAmount;
        $user->promo_bonus_expire_at = $expireAt;
        $user->save();
        // создаем транзакцию
        BonusTransaction::create([
            'user_id'   => $user->id,
            'type'      => 'promo',
            'amount'    => $bonusAmount,
            'reason'    => 'Регистрация в приложении',
            'expire_at' => $expireAt,
        ]);
        $token = $user->createToken('auth_token')->plainTextToken;
        $user->update(['last_login_at' => now()]);
        return response()->json(['token' => $token], 201);
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        if (!Auth::attempt($data)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $user = Auth::user();
        $token = $user->createToken('auth_token')->plainTextToken;
        $user->update(['last_login_at' => now()]);
        return response()->json(['token'   => $token]);
    }

    public function show()
    {
        $user = Auth::user();
        return new UserResource($user);
    }

    public function myBonuses()
    {
        return new BonusResource(auth()->user());
    }

    public function saveDeviceToken(DeviceTokenRequest $request)
    {
        $user = auth()->user();
        $user->update(['device_token' => $request->device_token]);
        return response()->json(['message' => 'FCM token saved successfully']);
    }

    public function deleteAccount(Request $request)
    {
        $user = auth()->user();
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            // $user->bonusTransactions()->delete();
            $user->cartItems()->delete();
            $user->favorites()->delete();
            // $user->addresses()->delete();
            $user->gameTokens()->delete();
            $user->segments()->detach();
            $user->delete();
        });
        return response()->json(['message' => 'Аккаунт успешно удалён']);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')
                ->store('avatars', 'public');
        }
        $user->update($data);
        return new UserResource($user->refresh());
    }
}
