<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\PublicInquiry;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublicPortalController extends Controller
{
    private const DISTRICTS = ['Lowokwaru', 'Klojen', 'Blimbing', 'Sukun', 'Kedungkandang'];

    public function overview(): JsonResponse
    {
        $activeOrgs = Organization::query()
            ->where('status', 'active')
            ->with([
                'periods' => fn ($query) => $query
                    ->where('approval_status', 'approved')
                    ->orderByDesc('ends_at'),
            ])
            ->get(['id', 'parent_id', 'body', 'level', 'name', 'address', 'status']);

        $levelCounts = $activeOrgs->countBy('level');
        $pacOrgs = $activeOrgs->where('level', 'PAC');
        $childrenByParent = $activeOrgs->whereIn('level', ['PR', 'PK'])->groupBy('parent_id');

        $pacs = collect(self::DISTRICTS)->map(function (string $district) use ($pacOrgs, $childrenByParent) {
            $needle = mb_strtolower($district);
            $matched = $pacOrgs->filter(
                fn (Organization $org) => str_contains(mb_strtolower($org->name), $needle)
                    || str_contains(mb_strtolower((string) $org->address), $needle)
            );

            $prCount = 0;
            $pkCount = 0;
            foreach ($matched as $pac) {
                $children = $childrenByParent->get($pac->id, collect());
                $prCount += $children->where('level', 'PR')->count();
                $pkCount += $children->where('level', 'PK')->count();
            }

            $activePeriod = $matched
                ->flatMap(fn (Organization $pac) => $pac->periods)
                ->sortByDesc('ends_at')
                ->first();

            return [
                'id' => $needle,
                'district' => $district,
                'name' => "PAC {$district}",
                'bodies' => $matched->pluck('body')->unique()->values()->all(),
                'organization_count' => $matched->count(),
                'pr_count' => $prCount,
                'pk_count' => $pkCount,
                'active_period' => $activePeriod?->name,
                'address' => $matched->first()?->address,
            ];
        })->values()->all();

        $trainingTypes = TrainingType::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['body', 'code', 'name', 'minimum_organizer_level'])
            ->groupBy('code')
            ->map(function ($group, string $code) {
                $first = $group->first();

                return [
                    'code' => $code,
                    'name' => $first->name,
                    'minimum_organizer_level' => $first->minimum_organizer_level,
                    'bodies' => $group->pluck('body')->unique()->values()->all(),
                ];
            })
            ->values()
            ->all();

        $approvedTrainings = TrainingEvent::query()
            ->where('approval_status', 'approved')
            ->with([
                'organization:id,body,level,name',
                'type:id,body,code,name',
            ])
            ->orderBy('starts_at')
            ->limit(12)
            ->get(['id', 'organization_id', 'training_type_id', 'name', 'starts_at', 'ends_at', 'location'])
            ->map(fn (TrainingEvent $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'type_code' => $event->type?->code,
                'type_name' => $event->type?->name,
                'body' => $event->type?->body ?? $event->organization?->body,
                'organizer_name' => $event->organization?->name,
                'starts_at' => $event->starts_at?->toDateString(),
                'ends_at' => $event->ends_at?->toDateString(),
                'location' => $event->location,
            ])
            ->values()
            ->all();

        $isDemoData = $activeOrgs->contains(fn (Organization $org) => str_contains($org->name, '[DEMO]'))
            || collect($approvedTrainings)->contains(fn (array $t) => str_contains((string) $t['name'], '[DEMO]'));

        return response()->json([
            'ok' => true,
            'source' => 'WebsiteAdminIpnu',
            'is_demo_data' => $isDemoData,
            'summary' => [
                'pc_count' => (int) ($levelCounts['PC'] ?? 0),
                'pac_count' => (int) ($levelCounts['PAC'] ?? 0),
                'pr_count' => (int) ($levelCounts['PR'] ?? 0),
                'pk_count' => (int) ($levelCounts['PK'] ?? 0),
                'approved_training_count' => count($approvedTrainings),
            ],
            'pacs' => $pacs,
            'training_types' => $trainingTypes,
            'trainings' => $approvedTrainings,
        ]);
    }

    public function storeInquiry(Request $request): JsonResponse
    {
        $configuredKey = (string) config('services.public_portal.api_key', '');
        if ($configuredKey !== '') {
            $providedKey = (string) $request->header('X-Public-Api-Key', '');
            if (! hash_equals($configuredKey, $providedKey)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Kunci integrasi portal publik tidak valid.',
                ], 401);
            }
        }

        $validated = $request->validate([
            'service_type' => ['required', Rule::in(['makesta', 'sirekan', 'cbp', 'administrasi'])],
            'body' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'institution' => ['required', 'string', 'min:2', 'max:120'],
            'pac_name' => ['required', 'string', 'max:80'],
            'whatsapp' => ['required', 'regex:/^08[0-9]{8,13}$/'],
            'notes' => ['nullable', 'string', 'max:400'],
        ], [
            'whatsapp.regex' => 'Masukkan nomor WhatsApp valid diawali 08 (10–15 digit angka).',
        ]);

        $districtNeedle = mb_strtolower(trim(str_ireplace('PAC', '', $validated['pac_name'])));

        $matchedOrganization = Organization::query()
            ->where('status', 'active')
            ->where('body', $validated['body'])
            ->where('level', 'PAC')
            ->get(['id', 'name', 'address'])
            ->first(fn (Organization $org) => $districtNeedle !== ''
                && (str_contains(mb_strtolower($org->name), $districtNeedle)
                    || str_contains(mb_strtolower((string) $org->address), $districtNeedle)));

        if (! $matchedOrganization) {
            $matchedOrganization = Organization::query()
                ->where('status', 'active')
                ->where('body', $validated['body'])
                ->where('level', 'PC')
                ->first(['id', 'name']);
        }

        $referenceCode = sprintf('PUB-%s-%s', now()->format('Ymd'), Str::upper(Str::random(6)));

        $inquiry = DB::transaction(function () use ($validated, $matchedOrganization, $referenceCode) {
            $record = PublicInquiry::create([
                'reference_code' => $referenceCode,
                'organization_id' => $matchedOrganization?->id,
                'service_type' => $validated['service_type'],
                'body' => $validated['body'],
                'full_name' => trim($validated['full_name']),
                'institution' => trim($validated['institution']),
                'pac_name' => trim($validated['pac_name']),
                'whatsapp' => $validated['whatsapp'],
                'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
                'status' => 'new',
            ]);

            AuditLog::create([
                'user_id' => null,
                'action' => 'public_inquiry_created',
                'entity_type' => PublicInquiry::class,
                'entity_id' => $record->id,
                'before_data' => null,
                'after_data' => [
                    'reference_code' => $record->reference_code,
                    'service_type' => $record->service_type,
                    'body' => $record->body,
                    'organization_id' => $record->organization_id,
                    'status' => $record->status,
                ],
                'created_at' => now(),
            ]);

            return $record;
        });

        return response()->json([
            'ok' => true,
            'reference_code' => $inquiry->reference_code,
            'status' => $inquiry->status,
            'organization_name' => $matchedOrganization?->name ?? "PC {$inquiry->body} Kota Malang",
            'created_at' => $inquiry->created_at?->toIso8601String(),
        ], 201);
    }
}
