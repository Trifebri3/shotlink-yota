import React from 'react';
import { router, usePage } from '@inertiajs/react';
import { ExternalLink, Link2, LogIn, LogOut } from 'lucide-react';

export default function LinkLayout({ children }) {
    const { props } = usePage();
    const user = props.auth?.user ?? null;
    const accessUrl = props.accessUrl ?? 'https://access.siyota.or.id';

    if (!user) {
        return (
            <div className="min-h-screen bg-[#F3F8F9] text-slate-900 flex flex-col font-sans">
                <header className="bg-[#0F2933] text-white border-b border-teal-400/20">
                    <div className="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <img src="/logo.png" alt="Yota Adiwidya Center" className="h-8 w-auto object-contain brightness-0 invert" />
                            <span className="h-6 w-px bg-white/25" />
                            <div>
                                <div className="flex items-center gap-2">
                                    <p className="font-extrabold tracking-wider text-sm leading-none">P · SHORT LINK</p>
                                    <span className="px-2 py-0.5 rounded-full bg-teal-400/20 border border-teal-300/30 text-[9px] font-bold text-teal-100">
                                        p.siyota.or.id
                                    </span>
                                </div>
                                <p className="text-[10px] text-teal-200/85 mt-0.5">Pemendek Tautan &amp; QR Code Resmi</p>
                            </div>
                        </div>
                        <a href="/auth/login" className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-[#0F2933] text-xs font-bold hover:bg-teal-50 transition">
                            <LogIn className="w-4 h-4" /> Masuk YOTA ID
                        </a>
                    </div>
                </header>
                <main className="flex-1 flex items-center justify-center p-6">
                    <div className="w-full max-w-3xl">{children}</div>
                </main>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[#F3F8F9] text-slate-900 md:flex font-sans">
            <aside className="hidden md:flex md:w-[252px] md:flex-col md:fixed md:inset-y-0 bg-[#0F2933] text-white border-r border-teal-950">
                <div className="px-5 pt-6 pb-5 flex items-center gap-2.5 border-b border-white/10">
                    <img src="/logo.png" alt="Yota Adiwidya Center" className="h-9 w-auto max-w-[100px] object-contain brightness-0 invert shrink-0" />
                    <div className="h-7 w-px bg-white/25 shrink-0" />
                    <div className="min-w-0">
                        <div className="flex items-center gap-1.5">
                            <p className="font-extrabold tracking-wider text-base leading-none text-white">P</p>
                            <span className="px-1.5 py-0.5 rounded bg-teal-400/20 text-teal-200 text-[9px] font-bold">LINK &amp; QR</span>
                        </div>
                        <p className="text-[10px] text-teal-200/85 mt-0.5 truncate">p.siyota.or.id</p>
                    </div>
                </div>

                <nav className="flex-1 px-3.5 py-4 space-y-1.5">
                    <div className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold bg-teal-700 text-white shadow-xs">
                        <Link2 className="w-[18px] h-[18px]" /> Kelola Tautan &amp; QR
                    </div>
                    <a href={accessUrl} className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-teal-100/80 hover:bg-white/10 hover:text-white transition">
                        <ExternalLink className="w-[18px] h-[18px]" /> Kembali ke Access
                    </a>
                </nav>

                <div className="p-4 border-t border-white/10 space-y-2">
                    <div className="px-3 py-2.5 rounded-xl bg-teal-950/70 border border-teal-400/20">
                        <p className="text-[10px] font-bold uppercase tracking-wider text-teal-300">SIYOTA Short Link</p>
                        <p className="text-xs font-bold truncate mt-0.5">{user.full_name}</p>
                        <p className="text-[11px] font-mono text-teal-200">{user.yota_id}</p>
                    </div>
                    <button onClick={() => router.post('/auth/logout')} className="w-full flex items-center justify-center gap-2 py-2 rounded-xl text-xs text-teal-200 hover:bg-white/10 transition">
                        <LogOut className="w-3.5 h-3.5" /> Keluar
                    </button>
                </div>
            </aside>

            <div className="flex-1 md:pl-[252px] flex flex-col min-h-screen">
                <header className="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-teal-100 px-4 py-2.5 md:px-8 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2.5">
                        <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-teal-50 border border-teal-200 text-[#0F2933] text-[11px] font-extrabold tracking-wide">
                            SIYOTA P · SHORT LINK
                        </span>
                        <span className="hidden sm:inline text-xs font-medium text-slate-500">
                            Pemendek Tautan, QR Code HD &amp; UTM · <span className="font-mono text-teal-700">p.siyota.or.id</span>
                        </span>
                    </div>
                    <div className="flex items-center gap-2">
                        <a href={accessUrl} className="md:hidden px-2.5 py-1 rounded-lg bg-teal-50 text-[#0F2933] text-[11px] font-bold">
                            Access ↗
                        </a>
                        <span className="text-xs font-bold text-slate-700 hidden sm:inline">{user.full_name}</span>
                    </div>
                </header>

                <main className="flex-1 px-4 py-6 md:px-8 max-w-6xl w-full mx-auto">
                    {props.flash?.success && (
                        <div className="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-[#144D29] font-medium">
                            {props.flash.success}
                        </div>
                    )}
                    {props.flash?.error && (
                        <div className="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium">
                            {props.flash.error}
                        </div>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
