<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Member::query()->latest('id');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('member_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_code' => ['nullable', 'string', 'max:50', 'unique:members,member_code'],
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'address'     => ['nullable', 'string'],
        ]);

        if (empty($validated['member_code'])) {
            $nextNumber = ((int) Member::max('id')) + 1;
            $validated['member_code'] = 'AGT-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        $member = Member::create($validated);

        return response()->json([
            'message' => 'Data anggota berhasil disimpan.',
            'data'    => $member,
        ], 201);
    }

    public function show(string $id)
    {
        $member = Member::findOrFail($id);

        return response()->json([
            'data' => $member,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $member = Member::findOrFail($id);

        $validated = $request->validate([
            'member_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('members', 'member_code')->ignore($member->id),
            ],
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'address'     => ['nullable', 'string'],
        ]);

        if (array_key_exists('member_code', $validated) && empty($validated['member_code'])) {
            $validated['member_code'] = $member->member_code;
        }

        $member->update($validated);

        return response()->json([
            'message' => 'Data anggota berhasil diperbarui.',
            'data'    => $member->fresh(),
        ]);
    }

    public function destroy(string $id)
    {
        $member = Member::findOrFail($id);

        if (method_exists($member, 'loans') && $member->loans()->whereNull('returned_at')->exists()) {
            return response()->json([
                'message' => 'Anggota masih memiliki peminjaman aktif.',
            ], 422);
        }

        $member->delete();

        return response()->json([
            'message' => 'Data anggota berhasil dihapus.',
        ]);
    }
}