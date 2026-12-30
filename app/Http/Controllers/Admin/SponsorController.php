<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SponsorController extends Controller
{
    public function index(): View
    {
        return view('admin.sponsors.index', [
            'sponsors' => $this->allSponsors(),
        ]);
    }

    public function reactIndex(): View
    {
        return view('react.admin-sponsors', [
            'reactAdminSponsorsProps' => [
                'csrfToken' => csrf_token(),
                'sponsors' => $this->allSponsors()->map(fn (Sponsor $sponsor): array => [
                    'id' => $sponsor->id,
                    'submittedAt' => $sponsor->created_at->format('d/m/Y H:i'),
                    'brandName' => $sponsor->brand_name,
                    'typeLabel' => $sponsor->type === Sponsor::TYPE_WEB ? 'Sponsor website' : 'Sponsor event',
                    'priceLabel' => $sponsor->priceLabel(),
                    'amountLabel' => $sponsor->amount ? 'total Rp '.number_format($sponsor->amount, 0, ',', '.') : null,
                    'contactName' => $sponsor->contact_name,
                    'phone' => $sponsor->phone,
                    'email' => $sponsor->email,
                    'status' => $sponsor->status,
                    'statusLabel' => ucfirst($sponsor->status),
                    'package' => $sponsor->package,
                    'eventName' => $sponsor->event?->name,
                    'period' => $sponsor->start_date
                        ? $sponsor->start_date->format('d/m/Y').'—'.$sponsor->end_date?->format('d/m/Y')
                        : null,
                    'websiteUrl' => $sponsor->website_url,
                    'logoUrl' => $sponsor->logo_path ? Illuminate\Support\Facades\Storage::url($sponsor->logo_path) : null,
                    'message' => $sponsor->message,
                    'reviewedBy' => $sponsor->reviewer?->name ?? 'Admin',
                    'reviewedAt' => $sponsor->reviewed_at?->format('d/m/Y H:i'),
                    'approveUrl' => route('admin.sponsors.approve', $sponsor),
                    'rejectUrl' => route('admin.sponsors.reject', $sponsor),
                ])->values()->all(),
                'routes' => [
                    'dashboard' => route('admin.dashboard'),
                ],
            ],
        ]);
    }

    private function allSponsors()
    {
        return Sponsor::query()
            ->with(['event', 'reviewer'])
            ->latest()
            ->get();
    }

    public function approve(Sponsor $sponsor): RedirectResponse
    {
        $sponsor->update([
            'status' => Sponsor::STATUS_APPROVED,
            'reviewed_by' => request()->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.sponsors.index')
            ->with('status', "Sponsor {$sponsor->brand_name} disetujui dan tampil sesuai periode.");
    }

    public function reject(Sponsor $sponsor): RedirectResponse
    {
        $sponsor->update([
            'status' => Sponsor::STATUS_REJECTED,
            'reviewed_by' => request()->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.sponsors.index')
            ->with('status', "Pengajuan sponsor {$sponsor->brand_name} ditolak.");
    }
}
