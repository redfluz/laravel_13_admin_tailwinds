import { Link, router, usePage, usePoll } from '@inertiajs/react';
import {
    Activity,
    BookOpen,
    KeyRound,
    LayoutList,
    Link2,
    LogOut,
    LucideIcon,
    MessageCircle,
    ShieldCheck,
    SlidersHorizontal,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import * as MessageController from '../actions/App/Http/Controllers/MessageController';
import {
    playNotificationSound,
    registerNotificationSoundUnlock,
} from '../lib/notification-sound';

import { useAuthUser, useNav, useRoles, useUnreadMessageCount } from './auth';

const ICON_MAP: Record<string, LucideIcon> = {
    'layout-list': LayoutList,
    'shield-check': ShieldCheck,
    'key-round': KeyRound,
    'book-open': BookOpen,
    'sliders-horizontal': SlidersHorizontal,
    'link-2': Link2,
    activity: Activity,
};

function NavIcon({ name }: { name: string }) {
    const Icon = ICON_MAP[name] ?? LayoutList;
    return <Icon size={16} aria-hidden="true" />;
}

export function Nav() {
    const user = useAuthUser();
    const roles = useRoles();
    const nav = useNav();
    const unreadCount = useUnreadMessageCount();
    const { url } = usePage();

    usePoll(5000, { only: ['auth'] });

    const previousUnreadCount = useRef(unreadCount);

    useEffect(() => {
        registerNotificationSoundUnlock();
    }, []);

    useEffect(() => {
        if (unreadCount > previousUnreadCount.current) {
            playNotificationSound();
        }
        previousUnreadCount.current = unreadCount;
    }, [unreadCount]);

    return (
        <header className="border-b border-gray-200 bg-white">
            <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <nav className="flex items-center gap-1" aria-label="Main">
                    {nav.map((page) => {
                        const active =
                            url === page.route_path ||
                            url.startsWith(page.route_path + '/');
                        return (
                            <Link
                                key={page.route_path}
                                href={page.route_path}
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition duration-150 ease-in-out ${
                                    active
                                        ? 'bg-gray-100 text-gray-900'
                                        : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900'
                                }`}
                            >
                                <NavIcon name={page.icon} />
                                {page.name}
                            </Link>
                        );
                    })}
                </nav>

                <div className="flex items-center gap-3">
                    {roles.length > 0 && (
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2 py-1 text-xs font-medium tracking-wider text-red-700 uppercase">
                            <ShieldCheck size={13} aria-hidden="true" />
                            {roles.join(', ')}
                        </span>
                    )}

                    <Link
                        href={MessageController.index.url()}
                        className={`relative inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition duration-150 ease-in-out ${
                            url.startsWith('/messages')
                                ? 'bg-gray-100 text-gray-900'
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900'
                        }`}
                        title="Messages"
                    >
                        <MessageCircle size={16} aria-hidden="true" />
                        Messages
                        {unreadCount > 0 && (
                            <span className="absolute -top-1 -right-1 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] leading-none font-bold text-white">
                                {unreadCount > 99 ? '99+' : unreadCount}
                            </span>
                        )}
                    </Link>

                    <Link
                        href="/profile"
                        title="Edit profile"
                        className={`truncate text-sm ${url.startsWith('/profile') ? 'font-medium text-gray-900' : 'text-gray-600 hover:text-gray-900'}`}
                    >
                        {user?.name}
                    </Link>

                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold tracking-widest text-gray-700 uppercase transition duration-150 ease-in-out hover:bg-gray-50 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:outline-none"
                    >
                        <LogOut size={14} aria-hidden="true" />
                        Sign out
                    </button>
                </div>
            </div>
        </header>
    );
}
