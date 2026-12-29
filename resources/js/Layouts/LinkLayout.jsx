import React from 'react';
import { router, usePage } from '@inertiajs/react';
import { ExternalLink, Link2, LogIn, LogOut } from 'lucide-react';

export default function LinkLayout({ children }) {
    const { props } = usePage();
    const user = props.auth?.user ?? null;
    const accessUrl = props.accessUrl ?? 'https://access.siyota.or.id';

    if (!user) {
        return (
            <div className="min-h-screen bg-[#F4F6F3] text-slate-900 flex flex-col font-sans">
                <header className="bg-[#0D381E] text-white border-b border-white/10">
                    <div className="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                        <div className="flex items-center gap-2.5">
                            <img src="/logo.png" alt="Yota Adiwidya Center" className="h-8 w-auto object-contain brightness-0 invert" />
                            <span className="h-6 w-px bg-white/25" />
                            <div>
                                <p className="font-extrabold tracking-wider text-sm leading-none">P</p>
                                <p className="text-[10px] text-emerald-200/85 mt-0.5">SIYOTA Short Link</p>
                            </div>
                        </div>
                        <a href="/auth/login" className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-[#0D381E] text-xs font-bold">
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
        <div className="min-h-screen bg-[#F4F6F3] text-slate-900 md:flex font-sans">
            <aside className="hidden md:flex md:w-[252px] md:flex-col md:fixed md:inset-y-0 bg-[#0D381E] text-white">
                <div className="px-5 pt-6 pb-5 flex items-center gap-2.5 border-b border-white/10">
                    <img src="/logo.png" alt="Yota Adiwidya Center" className="h-9 w-auto max-w-[110px] object-contain brightness-0 invert shrink-0" />
                    <div className="h-7 w-px bg-white/25 shrink-0" />
                    <div className="min-w-0">
                        <p className="font-extrabold tracking-wider text-base leading-none">P</p>
                        <p className="text-[10px] text-emerald-200/85 mt-0.5 truncate">Short Link Service</p>
                    </div>
                </div>

                <nav className="flex-1 px-3.5 py-4 space-y-1">
                    <div className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium bg-[#1D6B3B] text-white">
                        <Link2 className="w-[18px] h-[18px]" /> Kelola Tautan &amp; QR
                    </div>
                    <a href={accessUrl} className="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-emerald-100/80 hover:bg-white/10">
                        <ExternalLink className="w-[18px] h-[18px]" /> Kembali ke Access
                    </a>
                </nav>

                <div className="p-4 border-t border-white/10 space-y-2">
                    <div className="px-3 py-2 rounded-xl bg-white/10">
                        <p className="text-xs font-bold truncate">{user.full_name}</p>
                        <p className="text-[11px] font-mono text-emerald-200">{user.yota_id}</p>
                    </div>
                    <button onClick={() => router.post('/auth/logout')} className="w-full flex items-center justify-center gap-2 py-2 rounded-xl text-xs text-emerald-200 hover:bg-white/10">
                        <LogOut className="w-3.5 h-3.5" /> Keluar
                    </button>
                </div>
            </aside>

            <div className="flex-1 md:pl-[252px] flex flex-col min-h-screen">
                <main className="flex-1 px-4 py-6 md:px-8 max-w-6xl w-full mx-auto">
                    {props.flash?.success && (
                        <div className="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-[#144D29] font-medium">
                            {props.flash.success}
                        </div>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}
