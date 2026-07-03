<?php

namespace App\Http\Controllers;

use App\Models\CompanyMemberGcp;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class CompanyMemberGcpController extends Controller
{
    /**
     * Lista o proprietário de uma empresa.
     */
    public function companyOwnerMember(int $companyId): JsonResponse
    {
        try {
            $member = CompanyMemberGcp::where('company_id', $companyId)
              ->where('user_profile', 'Proprietário (a)')
              ->first();

            return response()->json([
                'success' => true,
                'data' => $member ? [
                    'id' => $member->id,
                    'name' => $member->name,
                    'last_name' => $member->last_name,
                    'email' => $member->email,
                    'position' => $member->position,
                ] : null,
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao buscar membros da empresa: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar membros da empresa.',
            ], 500);
        }
    }
}
