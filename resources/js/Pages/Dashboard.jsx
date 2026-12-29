import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import LinkLayout from '../Layouts/LinkLayout';
import { BarChart3, Check, Copy, Download, Link2, Plus, Power, QrCode, Trash2 } from 'lucide-react';

const workspaceLabels = {
    personal: 'Pribadi',
    organization: 'Organisasi',
    project: 'Proyek',
    campaign: 'Kampanye',
};

export default function Dashboard({ links = [], stats = {} }) {
    const { props } = usePage();
    const user = props.auth?.user ?? null;
    const appUrl = props.appUrl ?? 'https://p.siyota.or.id';
    const demoAuthEnabled = Boolean(props.demoAuthEnabled);

    const [filterWs, setFilterWs] = useState('all');
    const [copiedId, setCopiedId] = useState(null);
    const [qrLink, setQrLink] = useState(null);
    const [showBulk, setShowBulk] = useState(false);

    const form = useForm({
        target_url: '',
        slug: '',
        title: '',
        workspace_type: 'campaign',
        workspace_ref: '',
        utm_source: '',
        utm_medium: '',
        utm_campaign: '',
        expires_at: '',
    });

    const bulkForm = useForm({
        workspace_type: 'campaign',
        bulk_lines: '',
    });

    if (!user) {
        return (
            <LinkLayout>
                <Head title="SIYOTA Short Link (p.siyota.or.id)" />
                <div className="rounded-3xl bg-gradient-to-br from-[#0D381E] to-[#1D6B3B] text-white p-8 sm:p-10 space-y-5 shadow-lg">
                    <span className="inline-block px-3 py-1 rounded-full bg-white/15 text-xs font-bold">SIYOTA INTERNAL · SHORT LINK SERVICE</span>
                    <h1 className="text-3xl font-extrabold">Pemendek Tautan, QR Code &amp; Campaign Analytics</h1>
                    <p className="text-sm text-emerald-100/90">Kelola short link resmi seperti <code>p.siyota.or.id/magang</code>, <code>p.siyota.or.id/volunteer</code>, dan tautan proyek dengan kepemilikan berbasis workspace.</p>
                    <div className="flex flex-wrap gap-3">
                        <a href="/auth/login" className="px-6 py-3 rounded-xl bg-white text-[#0D381E] text-sm font-bold">Masuk dengan Google (YOTA ID) →</a>
                        {demoAuthEnabled && (
                            <button onClick={() => router.post('/auth/demo-login')} className="px-5 py-3 rounded-xl bg-white/15 border border-white/25 text-sm font-semibold">Demo Lokal</button>
                        )}
                    </div>
                </div>
            </LinkLayout>
        );
    }

    const filteredLinks = filterWs === 'all' ? links : links.filter((l) => l.workspace_type === filterWs);

    const copyShortUrl = (link) => {
        navigator.clipboard?.writeText(`${appUrl}/${link.slug}`);
        setCopiedId(link.id);
        setTimeout(() => setCopiedId(null), 2000);
    };

    const submitCreate = (e) => {
        e.preventDefault();
        form.post('/links', { onSuccess: () => form.reset() });
    };

    const submitBulk = (e) => {
        e.preventDefault();
        bulkForm.post('/links/bulk', {
            onSuccess: () => {
                bulkForm.reset('bulk_lines');
                setShowBulk(false);
            },
        });
    };

    return (
        <LinkLayout>
            <Head title="Kelola Short Link" />
            <div className="space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">SIYOTA Short Link (p.siyota.or.id)</h1>
                        <p className="text-sm text-slate-600">Workspace-based short URL, QR Code otomatis, UTM tracking, dan REST API internal.</p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setShowBulk((v) => !v)}
                        className="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50"
                    >
                        {showBulk ? 'Tutup Bulk Create' : '+ Bulk Create (Banyak Link)'}
                    </button>
                </div>

                {/* Stats */}
                <div className="grid grid-cols-3 gap-4">
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Total Tautan</p>
                        <p className="text-2xl font-extrabold text-slate-900 mt-1">{stats.total_links ?? 0}</p>
                    </div>
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Total Klik</p>
                        <p className="text-2xl font-extrabold text-[#144D29] mt-1">{stats.total_clicks ?? 0}</p>
                    </div>
                    <div className="rounded-2xl bg-white border border-slate-200/80 p-4">
                        <p className="text-xs text-slate-500 font-semibold">Tautan Aktif</p>
                        <p className="text-2xl font-extrabold text-slate-900 mt-1">{stats.active_links ?? 0}</p>
                    </div>
                </div>

                {/* Bulk Form */}
                {showBulk && (
                    <form onSubmit={submitBulk} className="rounded-2xl bg-white border border-emerald-200 p-5 space-y-3">
                        <h2 className="font-bold text-sm text-slate-900">Bulk Link Creation (Format per baris: <code>URL, slug_opsional, judul_opsional</code>)</h2>
                        <textarea
                            rows={4}
                            value={bulkForm.data.bulk_lines}
                            onChange={(e) => bulkForm.setData('bulk_lines', e.target.value)}
                            placeholder={"https://form.siyota.or.id/f/magang-2027, magang27, Pendaftaran Magang\nhttps://hub.siyota.or.id/kegiatan, event-yota, Daftar Kegiatan"}
                            className="w-full rounded-xl border border-slate-200 p-3 text-xs font-mono"
                            required
                        />
                        <button type="submit" disabled={bulkForm.processing} className="px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold">
                            Buat Banyak Link
                        </button>
                    </form>
                )}

                {/* Link Generator Form */}
                <form onSubmit={submitCreate} className="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-4">
                    <h2 className="font-bold text-base text-slate-900 flex items-center gap-2">
                        <Plus className="w-4 h-4 text-[#144D29]" /> Buat Tautan Pendek Baru
                    </h2>
                    <div className="grid md:grid-cols-2 gap-3.5">
                        <input
                            type="url"
                            value={form.data.target_url}
                            onChange={(e) => form.setData('target_url', e.target.value)}
                            placeholder="https://form.siyota.or.id/f/pendaftaran..."
                            className="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                            required
                        />
                        <div className="flex items-center rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                            <span className="px-3 text-xs font-mono text-slate-500">p.siyota.or.id/</span>
                            <input
                                type="text"
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                                placeholder="custom-slug (wajib, misal: volunteer-2027)"
                                className="flex-1 bg-white px-3 py-2.5 text-sm focus:outline-none"
                                required
                            />
                        </div>
                        <input
                            type="text"
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder="Judul tautan (misal: Pendaftaran Volunteer 2027)"
                            className="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"
                        />
                        <div className="grid grid-cols-2 gap-2">
                            <select
                                value={form.data.workspace_type}
                                onChange={(e) => form.setData('workspace_type', e.target.value)}
                                className="rounded-xl border border-slate-200 px-3 py-2.5 text-sm bg-white"
                            >
                                <option value="personal">Workspace: Pribadi</option>
                                <option value="organization">Workspace: Organisasi</option>
                                <option value="project">Workspace: Proyek</option>
                                <option value="campaign">Workspace: Kampanye</option>
                            </select>
                            <input
                                type="text"
                                value={form.data.utm_campaign}
                                onChange={(e) => form.setData('utm_campaign', e.target.value)}
                                placeholder="utm_campaign (opsional)"
                                className="rounded-xl border border-slate-200 px-3 py-2.5 text-sm"
                            />
                        </div>
                    </div>
                    {form.errors.slug && <p className="text-xs text-rose-600 font-semibold">{form.errors.slug}</p>}
                    <button type="submit" disabled={form.processing} className="px-5 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-bold hover:bg-[#0D381E]">
                        Generate Short Link &amp; QR
                    </button>
                </form>

                {/* Filter Tabs + Links Table */}
                <div className="space-y-3">
                    <div className="flex flex-wrap gap-2">
                        {['all', 'personal', 'organization', 'project', 'campaign'].map((ws) => (
                            <button
                                key={ws}
                                onClick={() => setFilterWs(ws)}
                                className={`px-3.5 py-1.5 rounded-full text-xs font-bold transition ${
                                    filterWs === ws ? 'bg-[#144D29] text-white' : 'bg-white border border-slate-200 text-slate-600'
                                }`}
                            >
                                {ws === 'all' ? 'Semua Workspace' : workspaceLabels[ws]}
                            </button>
                        ))}
                    </div>

                    <div className="space-y-2.5">
                        {filteredLinks.map((link) => (
                            <div key={link.id} className="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <a href={`/${link.slug}`} target="_blank" rel="noreferrer" className="font-mono font-bold text-sm text-[#144D29] hover:underline">
                                            p.siyota.or.id/{link.slug}
                                        </a>
                                        <span className="px-2 py-0.5 rounded-full bg-emerald-50 text-[#144D29] text-[10px] font-bold">
                                            {workspaceLabels[link.workspace_type] ?? link.workspace_type}
                                        </span>
                                        {!link.is_active && <span className="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">Nonaktif</span>}
                                    </div>
                                    <p className="text-xs font-semibold text-slate-800 mt-1">{link.title || link.slug}</p>
                                    <p className="text-[11px] text-slate-400 truncate max-w-xl">{link.target_url}</p>
                                </div>
                                <div className="flex items-center gap-2 shrink-0">
                                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">
                                        <BarChart3 className="w-3.5 h-3.5 text-[#144D29]" /> {link.clicks_count} klik
                                    </span>
                                    <button onClick={() => copyShortUrl(link)} className="p-2 rounded-lg border border-slate-200 hover:bg-slate-50" title="Salin">
                                        {copiedId === link.id ? <Check className="w-4 h-4 text-emerald-600" /> : <Copy className="w-4 h-4 text-slate-600" />}
                                    </button>
                                    <button onClick={() => setQrLink(link)} className="p-2 rounded-lg border border-slate-200 hover:bg-slate-50" title="QR Code">
                                        <QrCode className="w-4 h-4 text-[#144D29]" />
                                    </button>
                                    <button onClick={() => router.patch(`/links/${link.id}/toggle`, {}, { preserveScroll: true })} className="p-2 rounded-lg border border-slate-200 hover:bg-slate-50" title="Aktif/Nonaktif">
                                        <Power className="w-4 h-4 text-slate-600" />
                                    </button>
                                    <button onClick={() => router.delete(`/links/${link.id}`, { preserveScroll: true })} className="p-2 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50" title="Hapus">
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Simple QR Modal */}
                {qrLink && (
                    <div className="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4" onClick={() => setQrLink(null)}>
                        <div className="bg-white rounded-3xl p-6 max-w-sm w-full text-center space-y-4 shadow-2xl" onClick={(e) => e.stopPropagation()}>
                            <div>
                                <h3 className="font-bold text-slate-900">QR Code — p.siyota.or.id/{qrLink.slug}</h3>
                                {qrLink.title && <p className="text-xs text-slate-500 mt-1">{qrLink.title}</p>}
                            </div>
                            <img
                                src={`https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=12&color=144D29&data=${encodeURIComponent(`${appUrl}/${qrLink.slug}`)}`}
                                alt={`QR Code ${qrLink.slug}`}
                                className="mx-auto rounded-xl border border-slate-200 p-2 bg-white"
                            />
                            <div className="grid grid-cols-2 gap-2.5">
                                <a
                                    href={`/links/${qrLink.id}/qr?format=png`}
                                    download={`qr-${qrLink.slug}.png`}
                                    className="inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-[#144D29] text-white text-xs font-bold hover:bg-[#0D381E] transition"
                                >
                                    <Download className="w-4 h-4" /> Unduh PNG (HD)
                                </a>
                                <a
                                    href={`/links/${qrLink.id}/qr?format=svg`}
                                    download={`qr-${qrLink.slug}.svg`}
                                    className="inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[#144D29] text-xs font-bold hover:bg-emerald-100 transition"
                                >
                                    <Download className="w-4 h-4" /> Unduh SVG
                                </a>
                            </div>
                            <button onClick={() => setQrLink(null)} className="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">
                                Tutup
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </LinkLayout>
    );
}
