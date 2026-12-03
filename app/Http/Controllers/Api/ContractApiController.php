<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientContract;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ContractApiController extends Controller
{
    /**
     * List Client Contracts & MoU Reminders (Read-Only for Sekretaris, Direktur, HR Manager, Bisnis Development)
     */
    public function index(Request $request)
    {
        $authUser = $request->user();
        if (!$authUser->canViewClientContracts()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Fitur pemantauan kontrak & MoU hanya untuk Sekretaris, Direktur, Manager HR, dan Divisi Bisnis Development.',
            ], 403);
        }

        $filter = $request->query('filter'); // all | active | expiring_soon | expired
        $query = ClientContract::orderBy('end_date', 'asc');

        $today = now()->toDateString();
        $in30Days = now()->addDays(30)->toDateString();
        $in14Days = now()->addDays(14)->toDateString();

        if ($filter === 'active') {
            $query->where('status', 'active')->where('end_date', '>=', $today);
        } elseif ($filter === 'expiring_soon') {
            $query->where('status', 'active')->whereBetween('end_date', [$today, $in30Days]);
        } elseif ($filter === 'expired') {
            $query->where(function ($q) use ($today) {
                $q->where('status', 'expired')
                  ->orWhere(function ($sq) use ($today) {
                      $sq->where('status', 'active')->where('end_date', '<', $today);
                  });
            });
        }

        $contracts = $query->take(50)->get()->map(function (ClientContract $c) {
            return [
                'id' => $c->id,
                'contract_number' => $c->contract_number,
                'title' => $c->title,
                'client_name' => $c->client_name,
                'client_category' => $c->client_category,
                'category_label' => $c->category_label,
                'contract_type' => $c->contract_type,
                'type_label' => $c->type_label,
                'client_pic_name' => $c->client_pic_name,
                'client_pic_phone' => $c->client_pic_phone,
                'start_date' => $c->start_date ? Carbon::parse($c->start_date)->toDateString() : null,
                'end_date' => $c->end_date ? Carbon::parse($c->end_date)->toDateString() : null,
                'end_date_formatted' => $c->end_date ? Carbon::parse($c->end_date)->locale('id')->isoFormat('D MMM Y') : '-',
                'days_remaining' => $c->days_remaining,
                'computed_status' => $c->computed_status,
                'auto_renewal' => (bool) $c->auto_renewal,
                'has_draft' => !empty($c->draft_file_path),
                'has_signed' => !empty($c->signed_file_path),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_active' => ClientContract::where('status', 'active')->where('end_date', '>=', $today)->count(),
                    'expiring_soon' => ClientContract::where('status', 'active')->whereBetween('end_date', [$today, $in30Days])->count(),
                    'critical' => ClientContract::where('status', 'active')->whereBetween('end_date', [$today, $in14Days])->count(),
                    'expired' => ClientContract::where(function ($q) use ($today) {
                        $q->where('status', 'expired')
                          ->orWhere(function ($sq) use ($today) {
                              $sq->where('status', 'active')->where('end_date', '<', $today);
                          });
                    })->count(),
                ],
                'contracts' => $contracts,
            ],
        ]);
    }
}

