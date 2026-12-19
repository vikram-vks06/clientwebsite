'use client';

import {useEffect, useRef, type MouseEvent, type ReactNode} from 'react';
import {usePathname, useRouter} from 'next/navigation';

export default function ClientNavigation({children}: {children: ReactNode}) {
  const router = useRouter();
  const pathname = usePathname();
  const previousPath = useRef(pathname);

  useEffect(() => {
    const normalize = (path: string) => path.replace(/\/+$/, '') || '/';
    const currentPath = normalize(pathname || '/');
    const links = document.querySelectorAll<HTMLAnchorElement>('.nav-links a, .mobile-menu a:not(.btn-full)');
    links.forEach(link => {
      link.classList.remove('active');
      link.removeAttribute('aria-current');
    });
    links.forEach(link => {
      const raw = link.getAttribute('href') || '';
      if (!raw || raw.startsWith('#')) return;
      const url = new URL(link.href, window.location.href);
      if (url.origin !== window.location.origin || normalize(url.pathname) !== currentPath) return;
      if (url.search && url.search !== window.location.search) return;
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
      let parent = link.closest('ul')?.closest('li');
      while (parent) {
        parent.querySelector<HTMLAnchorElement>(':scope > a')?.classList.add('active');
        parent = parent.parentElement?.closest('li') || null;
      }
    });
  }, [pathname]);

  useEffect(() => {
    if (previousPath.current === pathname) return;
    previousPath.current = pathname;
    window.dispatchEvent(new Event('rajni:route-change'));
  }, [pathname]);

  function navigateInternally(event: MouseEvent<HTMLDivElement>) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const anchor = event.target.closest('a');
    if (!anchor || anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) return;

    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

    event.preventDefault();
    router.push(`${url.pathname}${url.search}${url.hash}`);
  }

  return <div onClick={navigateInternally}>{children}</div>;
}
