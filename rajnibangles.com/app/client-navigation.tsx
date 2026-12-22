'use client';

import {useEffect, useRef, useState, type FormEvent, type MouseEvent, type ReactNode} from 'react';
import {usePathname, useRouter} from 'next/navigation';

export default function ClientNavigation({children}: {children: ReactNode}) {
  const router = useRouter();
  const pathname = usePathname();
  const previousPath = useRef(pathname);
  const [inquiryOpen, setInquiryOpen] = useState(false);
  const [inquiryBusy, setInquiryBusy] = useState(false);
  const [inquiryMessage, setInquiryMessage] = useState('');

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

  useEffect(() => {
    if (!inquiryOpen) return;
    const previousOverflow = document.body.style.overflow;
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setInquiryOpen(false);
    };
    document.body.style.overflow = 'hidden';
    document.addEventListener('keydown', closeOnEscape);
    return () => {
      document.body.style.overflow = previousOverflow;
      document.removeEventListener('keydown', closeOnEscape);
    };
  }, [inquiryOpen]);

  function navigateInternally(event: MouseEvent<HTMLDivElement>) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const anchor = event.target.closest('a');
    if (!anchor || anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) return;

    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    const path = url.pathname.replace(/\/+$/, '') || '/';
    const isNavigationLink = anchor.closest('.nav-links, .footer') || anchor.matches('.mobile-menu a:not(.btn-full)');
    const hasInquiryStyle = anchor.matches('.inquiry-btn, .nav-cta, .btn-full, .btn-inquiry');
    const hasInquiryLabel = /\b(inquiry|enquiry|quote|quotation|contact|get in touch)\b/i.test(anchor.textContent || '');
    if (path === '/contact' && !isNavigationLink && (hasInquiryStyle || hasInquiryLabel)) {
      event.preventDefault();
      setInquiryMessage('');
      setInquiryOpen(true);
      return;
    }
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

    event.preventDefault();
    router.push(`${url.pathname}${url.search}${url.hash}`);
  }

  async function submitInquiry(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    setInquiryBusy(true);
    setInquiryMessage('');
    try {
      const response = await fetch('/api/inquiries', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(Object.fromEntries(new FormData(form))),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) {
        throw new Error(typeof result.message === 'string' ? result.message : 'Unable to send your inquiry.');
      }
      form.reset();
      setInquiryMessage('Thank you. Your inquiry has been sent.');
    } catch (error) {
      setInquiryMessage(error instanceof Error ? error.message : 'Unable to send your inquiry. Please try again.');
    } finally {
      setInquiryBusy(false);
    }
  }

  return (
    <div onClick={navigateInternally}>
      {children}
      {inquiryOpen && (
        <div
          className="modal-overlay open"
          role="presentation"
          onMouseDown={event => {
            if (event.target === event.currentTarget) setInquiryOpen(false);
          }}
        >
          <section className="modal inquiry-modal" role="dialog" aria-modal="true" aria-labelledby="inquiry-modal-title">
            <button type="button" className="modal-close" aria-label="Close inquiry form" onClick={() => setInquiryOpen(false)}>
              <i className="fas fa-times" aria-hidden="true" />
            </button>
            <header className="inquiry-modal-header">
              <span className="inquiry-modal-icon"><i className="fas fa-gem" aria-hidden="true" /></span>
              <div>
                <p className="inquiry-modal-eyebrow">RAJNI BANGLES</p>
                <h3 id="inquiry-modal-title">Quick Inquiry</h3>
                <p className="inquiry-modal-description">Tell us what you are looking for.</p>
              </div>
            </header>
            <div className="modal-body">
              <form onSubmit={submitInquiry}>
                <input type="hidden" name="subject" value="Website inquiry" />
                <div className="inquiry-fields">
                  <label className="inquiry-field" htmlFor="inquiry-name">
                    <span className="inquiry-field-label"><i className="fas fa-user" aria-hidden="true" /> Your name *</span>
                    <span className="inquiry-control"><i className="fas fa-user" aria-hidden="true" /><input id="inquiry-name" name="name" type="text" maxLength={120} placeholder="Enter your name" required /></span>
                  </label>
                  <label className="inquiry-field" htmlFor="inquiry-phone">
                    <span className="inquiry-field-label"><i className="fas fa-phone-alt" aria-hidden="true" /> Phone number *</span>
                    <span className="inquiry-control"><i className="fas fa-phone-alt" aria-hidden="true" /><input id="inquiry-phone" name="phone" type="tel" maxLength={30} placeholder="Enter your phone" required /></span>
                  </label>
                  <label className="inquiry-field inquiry-field-message" htmlFor="inquiry-message">
                    <span className="inquiry-field-label"><i className="fas fa-comment-dots" aria-hidden="true" /> How can we help? *</span>
                    <span className="inquiry-control inquiry-control-message"><i className="fas fa-pen" aria-hidden="true" /><textarea id="inquiry-message" name="message" rows={2} maxLength={5000} placeholder="Share a few details..." required /></span>
                  </label>
                </div>
                <button type="submit" className="btn-primary inquiry-submit" disabled={inquiryBusy}>
                  <i className={`fas ${inquiryBusy ? 'fa-spinner fa-spin' : 'fa-paper-plane'}`} aria-hidden="true" />
                  {inquiryBusy ? 'Sending...' : 'Send inquiry'}
                </button>
                {inquiryMessage && <p className="inquiry-feedback" role="status" aria-live="polite">{inquiryMessage}</p>}
              </form>
            </div>
          </section>
        </div>
      )}
    </div>
  );
}
