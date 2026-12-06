<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Http\Resources\OrderResource;
use App\Models\Member;
use App\Models\MemberToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MemberAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:members,email'],
            'phone' => ['required', 'string', 'regex:/^\d{10}$/'],
            'whatsapp' => ['required', 'string', 'regex:/^\d{10}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $member = Member::query()->create($data);
        $member->backfillOrdersByEmail();
        $token = $member->issueToken();

        return response()->json([
            'data' => [
                'token' => $token,
                'member' => (new MemberResource($member))->resolve(),
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $member = Member::query()->where('email', $data['email'])->first();
        if (! $member || ! $member->verifyPassword($data['password'])) {
            return response()->json(['message' => 'Invalid email or password.'], 422);
        }

        $token = $member->issueToken();

        return response()->json([
            'data' => [
                'token' => $token,
                'member' => (new MemberResource($member))->resolve(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var MemberToken|null $token */
        $token = $request->attributes->get('member_token');
        $token?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): MemberResource
    {
        /** @var Member $member */
        $member = $request->attributes->get('member');

        return new MemberResource($member);
    }

    public function updateProfile(Request $request): MemberResource
    {
        /** @var Member $member */
        $member = $request->attributes->get('member');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:120',
                Rule::unique('members', 'email')->ignore($member->id),
            ],
            'phone' => ['required', 'string', 'regex:/^\d{10}$/'],
            'whatsapp' => ['required', 'string', 'regex:/^\d{10}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $member->fill($data)->save();

        return new MemberResource($member->fresh());
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->attributes->get('member');

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! $member->verifyPassword($data['current_password'])) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors' => ['current_password' => ['Current password is incorrect.']],
            ], 422);
        }

        $member->forceFill(['password' => $data['password']])->save();

        return response()->json(['message' => 'Password updated.']);
    }

    public function orders(Request $request): AnonymousResourceCollection
    {
        /** @var Member $member */
        $member = $request->attributes->get('member');

        $orders = $member->orders()
            ->with('items')
            ->latest()
            ->get();

        return OrderResource::collection($orders);
    }
}
