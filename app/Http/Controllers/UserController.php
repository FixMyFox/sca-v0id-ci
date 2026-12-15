<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
            'current_password' => ['nullable', 'required_with:password'],
            'password' => ['nullable', 'min:8', 'confirmed'],
        ]);
        if ($request->filled('password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['WRONG_CURRENT_KEY'],
                ]);
            }
            $user->password = Hash::make($request->password);
        }
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar_path = $path;
        }
        $user->name = $request->name;
        $user->save();

        return response()->json([
            'message' => 'DATA_OVERWRITTEN_SUCCESSFULLY',
            'user' => $user
        ]);
    }
    public function getPublicKeys(Request $request)
    {
        $userIds = $request->input('user_ids');
    
        return User::whereIn('id', $userIds)
            ->select('id', 'public_key_jwk')
            ->get();
    }
}