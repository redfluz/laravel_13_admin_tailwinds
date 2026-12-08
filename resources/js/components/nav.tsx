import { Link, router, usePage, usePoll } from '@inertiajs/react';
import {
    Activity,
    BookOpen,
    KeyRound,
    LayoutDashboard,
    LayoutList,
    Link2,
    LogOut,
    LucideIcon,
    MessageCircle,
    ShieldCheck,
    SlidersHorizontal,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    playNotificationSound,
    registerNotificationSoundUnlock,
} from '../lib/notification-sound';

import { useAuthUser, useNav, useRoles, useUnreadMessageCount, useUnreadMessages } from './auth';

const ICON_MAP: Record<string, LucideIcon> = {
    'layout-dashboard': LayoutDashboard,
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
    const unreadMessages = useUnreadMessages();
    const [showUnreadMessages, setShowUnreadMessages] = useState(false);
    const { url } = usePage();

    usePoll(5000, { only: ['auth'] });

    const previousUnreadCount = useRef(unreadCount);

    useEffect(() => {
        if (unreadCount === 0) {
            setShowUnreadMessages(false);
        }
    }, [unreadCount]);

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
            <div className="mx-auto flex max-w-7xl flex-col gap-2 px-3 py-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-6 sm:py-3 lg:px-8">
                <nav className="flex min-w-0 items-center gap-1 overflow-x-auto whitespace-nowrap" aria-label="Main">
                    <Link
                        href="/dashboard"
                        className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition duration-150 ease-in-out ${
                            url === '/dashboard' || url.startsWith('/dashboard/')
                                ? 'bg-gray-100 text-gray-900'
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900'
                        }`}
                    >
                        <LayoutDashboard size={16} aria-hidden="true" />
                        Dashboard
                    </Link>
                    {nav
                        .filter((page) => page.route_path !== '/messages' && page.route_path !== '/dashboard')
                        .map((page) => {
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

                <div className="flex items-center justify-end gap-2 sm:gap-3">
                    {roles.length > 0 && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-red-50 px-1.5 py-1 text-[10px] font-medium tracking-wider text-red-700 uppercase sm:gap-1.5 sm:px-2 sm:text-xs">
                            <ShieldCheck size={13} aria-hidden="true" />
                            {roles.join(', ')}
                        </span>
                    )}

                    <div className="relative">
                        <button
                            type="button"
                            onClick={() => (unreadCount > 0 ? setShowUnreadMessages((open) => !open) : router.visit('/messages'))}
                            aria-expanded={showUnreadMessages}
                            aria-controls="unread-message-list"
                            title={
                                unreadCount > 0
                                    ? `${unreadCount} unread message${unreadCount === 1 ? '' : 's'}; open unread message list`
                                    : 'Messages'
                            }
                            className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition duration-150 ease-in-out ${
                                url.startsWith('/messages') || showUnreadMessages
                                    ? 'bg-gray-100 text-gray-900'
                                    : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900'
                            }`}
                        >
                            <MessageCircle size={16} aria-hidden="true" />
                            Messages
                            {unreadCount > 0 && (
                                <span className="inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] leading-none font-bold text-white">
                                    {unreadCount > 99 ? '99+' : unreadCount}
                                </span>
                            )}
                        </button>

                        {showUnreadMessages && unreadCount > 0 && (
                            <div
                                id="unread-message-list"
                                className="absolute top-full left-0 z-50 mt-2 w-[min(26rem,calc(100vw-2rem))] overflow-hidden rounded-lg border border-gray-200 bg-white text-left shadow-xl"
                            >
                                <div className="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                                    <div>
                                        <h2 className="text-sm font-semibold text-gray-900">Unread messages</h2>
                                        <p className="text-xs text-gray-500">Choose a message to open it in the conversation.</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowUnreadMessages(false)}
                                        aria-label="Close unread message list"
                                        className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                                    >
                                        <X size={16} aria-hidden="true" />
                                    </button>
                                </div>
                                {unreadMessages.length > 0 ? (
                                    <ul className="max-h-80 divide-y divide-gray-100 overflow-y-auto">
                                        {unreadMessages.map((message) => (
                                            <li key={message.messageId}>
                                                <Link
                                                    href={`/messages/${message.senderId}?message=${message.messageId}`}
                                                    onClick={() => setShowUnreadMessages(false)}
                                                    className="block px-4 py-3 hover:bg-gray-50"
                                                >
                                                    <span className="flex items-center justify-between gap-3">
                                                        <span className="truncate text-sm font-medium text-gray-900">{message.senderName}</span>
                                                        <time dateTime={message.createdAt} className="shrink-0 text-xs text-gray-400">
                                                            {new Date(message.createdAt).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })}
                                                        </time>
                                                    </span>
                                                    <span className="mt-1 block truncate text-sm text-gray-600">{message.preview}</span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="px-4 py-5 text-sm text-gray-500">No unread messages.</p>
                                )}
                                <Link
                                    href="/messages"
                                    onClick={() => setShowUnreadMessages(false)}
                                    className="block border-t border-gray-100 px-4 py-3 text-sm font-medium text-red-600 hover:bg-gray-50"
                                >
                                    Open inbox
                                </Link>
                            </div>
                        )}
                    </div>

                    <Link
                        href="/profile"
                        title="Edit profile"
                        className={`max-w-24 truncate text-sm sm:max-w-none ${url.startsWith('/profile') ? 'font-medium text-gray-900' : 'text-gray-600 hover:text-gray-900'}`}
                    >
                        {user?.name}
                    </Link>

                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className="inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-[10px] font-semibold tracking-widest text-gray-700 uppercase transition duration-150 ease-in-out hover:bg-gray-50 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:outline-none sm:gap-1.5 sm:px-3 sm:text-xs"
                    >
                        <LogOut size={14} aria-hidden="true" />
                        Sign out
                    </button>
                </div>
            </div>
        </header>
    );
}
