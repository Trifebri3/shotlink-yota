<?php

namespace App\Http\Controllers;

use App\Models\LinkClick;
use App\Models\ShortLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ShortLinkController extends Controller
{
    private const RESERVED_SLUGS = ['auth', 'links', 'api', 'up', 'admin', 'login', 'logout'];

    public function dashboard(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            // Semua tim internal cukup 1x login lewat SIYOTA Access
            if (! app()->environment('testing')) {
                return redirect()->away(rtrim((string) config('yota.access_url', 'https://access.siyota.or.id'), '/').'/?next=p');
            }

            return Inertia::render('Dashboard', [
                'links' => [],
                'stats' => ['total_links' => 0, 'total_clicks' => 0, 'active_links' => 0],
            ]);
        }

        $query = ShortLink::query()->latest();
        if (! $user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('owner_core_user_id', $user->core_user_id)
                    ->orWhereIn('workspace_type', ['organization', 'project', 'campaign']);
            });
        }

        $links = $query->get();

        return Inertia::render('Dashboard', [
            'links' => $links,
            'stats' => [
                'total_links' => $links->count(),
                'total_clicks' => (int) $links->sum('clicks_count'),
                'active_links' => $links->where('is_active', true)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'target_url' => ['required', 'url', 'max:2000'],
            'slug' => ['required', 'alpha_dash', 'min:2', 'max:80', Rule::notIn(self::RESERVED_SLUGS), Rule::unique('short_links', 'slug')],
            'title' => ['nullable', 'string', 'max:180'],
            'workspace_type' => ['required', Rule::in(['personal', 'organization', 'project', 'campaign'])],
            'workspace_ref' => ['nullable', 'string', 'max:120'],
            'utm_source' => ['nullable', 'string', 'max:80'],
            'utm_medium' => ['nullable', 'string', 'max:80'],
            'utm_campaign' => ['nullable', 'string', 'max:80'],
            'expires_at' => ['nullable', 'date'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
        ], [
            'target_url.required' => 'URL tujuan wajib diisi.',
            'target_url.url' => 'URL tujuan harus diawali dengan https:// atau http:// yang valid.',
            'slug.required' => 'Custom slug wajib diisi (misal: volunteer-2027).',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'slug.min' => 'Slug minimal terdiri dari 2 karakter.',
            'slug.not_in' => 'Nama slug tersebut dicadangkan oleh sistem. Silakan gunakan nama lain.',
            'slug.unique' => 'Slug tersebut sudah dipakai oleh tautan lain. Silakan pilih slug lain.',
            'workspace_type.required' => 'Kategori workspace wajib dipilih.',
        ]);

        $slug = strtolower(trim((string) $validated['slug']));

        try {
            ShortLink::create([
                ...$validated,
                'slug' => $slug,
                'owner_core_user_id' => $user->core_user_id,
                'owner_name' => $user->full_name,
                'is_active' => true,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('flash_error', 'Tautan belum dapat disimpan karena kendala teknis pada penyimpanan data. Silakan coba lagi beberapa saat lagi.');
        }

        return back()->with('flash_success', "Tautan pendek /{$slug} berhasil dibuat.");
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'workspace_type' => ['required', Rule::in(['personal', 'organization', 'project', 'campaign'])],
            'bulk_lines' => ['required', 'string'],
        ]);

        $created = 0;
        foreach (preg_split('/\r\n|\r|\n/', trim($validated['bulk_lines'])) as $line) {
            $parts = array_map('trim', explode(',', $line));
            $url = $parts[0] ?? '';
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) ($parts[1] ?? '')) ?: Str::lower(Str::random(6)));
            if (in_array($slug, self::RESERVED_SLUGS, true) || ShortLink::where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(3));
            }
            ShortLink::create([
                'slug' => $slug,
                'target_url' => $url,
                'title' => $parts[2] ?? "Bulk Link /{$slug}",
                'workspace_type' => $validated['workspace_type'],
                'owner_core_user_id' => $user->core_user_id,
                'owner_name' => $user->full_name,
                'is_active' => true,
            ]);
            $created++;
        }

        return back()->with('flash_success', "{$created} tautan pendek berhasil dibuat sekaligus.");
    }

    public function downloadQr(Request $request, ShortLink $link): HttpResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $format = strtolower((string) $request->query('format', 'png')) === 'svg' ? 'svg' : 'png';
        $shortUrl = rtrim((string) config('app.url'), '/').'/'.$link->slug;

        $qrEndpoint = 'https://api.qrserver.com/v1/create-qr-code/?'.http_build_query([
            'size' => '1000x1000',
            'margin' => 24,
            'color' => '144D29',
            'bgcolor' => 'FFFFFF',
            'format' => $format,
            'data' => $shortUrl,
        ]);

        try {
            $res = Http::timeout(15)->get($qrEndpoint);
            if (! $res->successful()) {
                return back()->with('flash_error', 'Gagal mengunduh gambar QR Code saat ini. Silakan coba lagi.');
            }

            $safeSlug = preg_replace('/[^a-zA-Z0-9\-_]/', '-', $link->slug) ?: 'yota-link';
            $mime = $format === 'svg' ? 'image/svg+xml' : 'image/png';

            return response($res->body(), 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => "attachment; filename=\"qr-{$safeSlug}.{$format}\"",
                'Cache-Control' => 'private, max-age=300',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('flash_error', 'Layanan pembuat QR Code sedang tidak dapat dijangkau. Silakan coba beberapa saat lagi.');
        }
    }

    public function toggle(Request $request, ShortLink $link): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->isAdmin() || $link->owner_core_user_id === $user->core_user_id), 403);

        $link->update(['is_active' => ! $link->is_active]);

        return back()->with('flash_success', 'Status tautan diperbarui.');
    }

    public function destroy(Request $request, ShortLink $link): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->isAdmin() || $link->owner_core_user_id === $user->core_user_id), 403);

        $link->delete();

        return back()->with('flash_success', 'Tautan berhasil dihapus.');
    }

    public function apiCreate(Request $request): JsonResponse
    {
        $token = (string) ($request->bearerToken() ?: $request->header('X-SIYOTA-SERVICE-KEY', ''));
        abort_unless($token !== '' && hash_equals((string) config('yota.service_token'), $token), 401, 'Invalid service token.');

        $validated = $request->validate([
            'target_url' => ['required', 'url', 'max:2000'],
            'slug' => ['nullable', 'alpha_dash', 'min:2', 'max:80', Rule::notIn(self::RESERVED_SLUGS)],
            'title' => ['nullable', 'string', 'max:180'],
            'workspace_type' => ['nullable', Rule::in(['personal', 'organization', 'project', 'campaign'])],
            'workspace_ref' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:80'],
        ]);

        $slug = strtolower(trim((string) ($validated['slug'] ?? '')));
        if ($slug === '' || ShortLink::where('slug', $slug)->exists()) {
            $slug = ($slug !== '' ? $slug.'-' : '').Str::lower(Str::random(5));
        }

        $link = ShortLink::create([
            'slug' => $slug,
            'target_url' => $validated['target_url'],
            'title' => $validated['title'] ?? $slug,
            'workspace_type' => $validated['workspace_type'] ?? 'campaign',
            'workspace_ref' => $validated['workspace_ref'] ?? 'api',
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'owner_name' => 'SIYOTA API',
            'is_active' => true,
        ]);

        return response()->json([
            'id' => $link->id,
            'slug' => $link->slug,
            'short_url' => rtrim((string) config('app.url'), '/').'/'.$link->slug,
            'target_url' => $link->resolvedUrl(),
        ], 201);
    }

    public function resolve(Request $request, string $slug): RedirectResponse
    {
        $link = ShortLink::where('slug', strtolower($slug))->firstOrFail();
        abort_if(! $link->is_active || $link->isExpired(), 410, 'Tautan ini sudah tidak aktif atau kedaluwarsa.');

        $ua = strtolower((string) $request->userAgent());
        $device = str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone') ? 'mobile' : 'desktop';

        LinkClick::create([
            'short_link_id' => $link->id,
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'device_type' => $device,
            'referer' => Str::limit((string) $request->headers->get('referer', ''), 280) ?: null,
            'clicked_at' => now(),
        ]);

        $link->increment('clicks_count');

        return redirect()->away($link->resolvedUrl());
    }
}
